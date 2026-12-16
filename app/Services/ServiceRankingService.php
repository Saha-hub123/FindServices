<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola komputasi Multi-Criteria Weighted Ranking (SAW),
 * Bayesian Weighted Rating, dan Spatial Filter-and-Refine (Bounding Box + Haversine).
 *
 * Landasan ilmiah:
 * - Narulita dkk. (2024): Normalisasi matriks & Simple Additive Weighting (SAW)
 * - Ma dkk. (2025): Prior-Weighted / Bayesian Rating System (m = 5)
 * - Cong dkk. (2009): Penggabungan skor relevansi teks & kedekatan spasial terbobot
 * - Jovanovic dkk. (2015) & Pandey dkk. (2021): Bounding Box pre-filtering + Haversine
 */
class ServiceRankingService
{
    public const EARTH_RADIUS_KM = 6371.0;
    public const BAYESIAN_PRIOR_STRENGTH = 5;
    public const DEFAULT_PRIOR_RATING = 4.0;
    public const DEFAULT_RADIUS_KM = 10.0;

    /**
     * Skenario bobot adaptif SAW berdasarkan ketersediaan input pencarian & lokasi.
     * Setiap skenario menjamin jumlah bobot = 1.00.
     *
     * @return array{text: float, distance: float, bayesian: float, popularity: float}
     */
    public function resolveWeights(bool $hasSearch, bool $hasLocation): array
    {
        if ($hasSearch && $hasLocation) {
            return [
                'text' => 0.35,
                'distance' => 0.30,
                'bayesian' => 0.20,
                'popularity' => 0.15,
            ];
        }

        if ($hasSearch) {
            return [
                'text' => 0.50,
                'distance' => 0.0,
                'bayesian' => 0.30,
                'popularity' => 0.20,
            ];
        }

        if ($hasLocation) {
            return [
                'text' => 0.0,
                'distance' => 0.45,
                'bayesian' => 0.35,
                'popularity' => 0.20,
            ];
        }

        return [
            'text' => 0.0,
            'distance' => 0.0,
            'bayesian' => 0.60,
            'popularity' => 0.40,
        ];
    }

    /**
     * Menghitung prior global C hanya dari jasa aktif yang benar-benar memiliki ulasan
     * agar nilai rata-rata global tidak terdistorsi ke bawah oleh rating_avg = 0.
     */
    public function getGlobalPriorMean(): float
    {
        $avg = Service::query()
            ->where('status', 'active')
            ->where('total_reviews', '>', 0)
            ->where('rating_avg', '>', 0)
            ->avg('rating_avg');

        return $avg !== null ? (float) $avg : self::DEFAULT_PRIOR_RATING;
    }

    /**
     * Menghitung Bayesian Weighted Rating q = (v * R + m * C) / (v + m).
     */
    public function computeBayesianScore(
        float $ratingAvg,
        int $totalReviews,
        float $priorC,
        int $m = self::BAYESIAN_PRIOR_STRENGTH
    ): float {
        return (($totalReviews * $ratingAvg) + ($m * $priorC)) / ($totalReviews + $m);
    }

    /**
     * Menghitung batas kotak persegi (Bounding Box) di sekitar koordinat user
     * untuk tahap pre-filtering indeks sebelum perhitungan Haversine.
     *
     * @return array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}
     */
    public function computeBoundingBox(float $latitude, float $longitude, float $radiusKm): array
    {
        $safeRadius = max(0.1, $radiusKm);
        $latDelta = rad2deg($safeRadius / self::EARTH_RADIUS_KM);
        $cosLat = max(0.0001, abs(cos(deg2rad($latitude))));
        $lngDelta = rad2deg($safeRadius / (self::EARTH_RADIUS_KM * $cosLat));

        return [
            'min_lat' => max(-90.0, $latitude - $latDelta),
            'max_lat' => min(90.0, $latitude + $latDelta),
            'min_lng' => max(-180.0, $longitude - $lngDelta),
            'max_lng' => min(180.0, $longitude + $lngDelta),
        ];
    }

    /**
     * Menerapkan penyaringan spasial 2 tahap (Bounding Box -> Haversine) ke query.
     */
    public function applySpatialFilter(Builder $query, float $latitude, float $longitude, float $radiusKm): void
    {
        $this->ensureSqliteMathFunctions();

        $box = $this->computeBoundingBox($latitude, $longitude, $radiusKm);

        $query->whereNotNull('services.latitude')
            ->whereNotNull('services.longitude')
            ->whereBetween('services.latitude', [$box['min_lat'], $box['max_lat']])
            ->whereBetween('services.longitude', [$box['min_lng'], $box['max_lng']]);

        $haversineExpr = $this->haversineSqlExpression();
        $bindings = $this->haversineBindings($latitude, $longitude);

        $query->selectRaw("({$haversineExpr}) AS distance", $bindings);

        if (DB::getDriverName() === 'sqlite') {
            $query->whereRaw("({$haversineExpr}) <= (? + 0.0)", array_merge($bindings, [$radiusKm]));
        } else {
            $query->having('distance', '<=', $radiusKm);
        }
    }

    /**
     * Ekspresi SQL Haversine sejati (Jovanovic dkk., 2015 Eq. 3 & Code 2) dengan clamping [0, 1]
     * pada radicand a = sin^2(dLat/2) + cos(lat1)*cos(lat2)*sin^2(dLng/2) agar aman
     * dari overflow floating-point pada titik identik atau antipodal.
     */
    public function haversineSqlExpression(): string
    {
        $sinSqLat = 'pow(sin((radians(services.latitude) - radians(?)) / 2.0), 2)';
        $sinSqLng = 'pow(sin((radians(services.longitude) - radians(?)) / 2.0), 2)';
        $aExpr = "({$sinSqLat} + cos(radians(?)) * cos(radians(services.latitude)) * {$sinSqLng})";

        return '(2.0 * ' . self::EARTH_RADIUS_KM . ' * asin(sqrt(CASE '
            . "WHEN {$aExpr} > 1.0 THEN 1.0 "
            . "WHEN {$aExpr} < 0.0 THEN 0.0 "
            . "ELSE {$aExpr} END)))";
    }

    /**
     * Mengembalikan 9 parameter binding untuk 3 ekspresi aExpr pada haversineSqlExpression().
     * Urutan tiap blok aExpr: [lat, lat, lng].
     *
     * @return list<float>
     */
    public function haversineBindings(float $latitude, float $longitude): array
    {
        $triple = [$latitude, $latitude, $longitude];

        return array_merge($triple, $triple, $triple);
    }

    /**
     * Menerapkan perhitungan skor Multi-Criteria Weighted Ranking (SAW + Bayesian)
     * dan pengurutan pada query MarketplaceController.
     *
     * @param  array{has_search: bool, search_term?: string, has_location: bool, latitude: ?float, longitude: ?float, radius: float, sort: string}  $options
     */
    public function applyMarketplaceRanking(Builder $query, array $options): void
    {
        $this->ensureSqliteMathFunctions();

        $hasSearch = $options['has_search'];
        $searchTerm = (string) ($options['search_term'] ?? '');
        $hasLocation = $options['has_location'];
        $radius = max(1.0, (float) $options['radius']);
        $sort = $options['sort'] ?: 'recommended';

        $priorC = $this->getGlobalPriorMean();
        $m = self::BAYESIAN_PRIOR_STRENGTH;
        $maxOrders = (int) (Service::query()->where('status', 'active')->max('total_completed_orders') ?? 0);
        $maxLogOrders = $maxOrders > 0 ? log(1.0 + $maxOrders) : 0.0;

        $bayesianExpr = $this->bayesianSqlExpression();
        $bayesianBindings = [$m, $priorC, $m];

        $query->selectRaw("({$bayesianExpr}) AS bayesian_score", $bayesianBindings);

        $weights = $this->resolveWeights($hasSearch, $hasLocation);

        $scoreParts = [];
        $scoreBindings = [];

        if ($hasSearch && $weights['text'] > 0 && $searchTerm !== '') {
            $maxRelevance = $this->resolveMaxRelevance($query);
            $safeMaxRel = max(0.0001, $maxRelevance);
            [$relExpr, $relBindings] = Service::relevanceSqlExpression($searchTerm);

            // Normalisasi linear SAW (Narulita 2024 Eq. 1) terhadap skor FTS maksimum kandidat
            $scoreParts[] = "(? * (CASE WHEN COALESCE(({$relExpr}), 0) / ? > 1.0 THEN 1.0 ELSE COALESCE(({$relExpr}), 0) / ? END))";
            $scoreBindings[] = $weights['text'];
            $scoreBindings = array_merge($scoreBindings, $relBindings, [$safeMaxRel], $relBindings, [$safeMaxRel]);
        }

        if ($hasLocation && $weights['distance'] > 0) {
            $lat = (float) $options['latitude'];
            $lng = (float) $options['longitude'];
            $distExpr = '(' . $this->haversineSqlExpression() . ')';
            $distBindings = $this->haversineBindings($lat, $lng);

            // Normalisasi kedekatan spasial [0, 1] terhadap radius maksimum
            $proxExpr = "(CASE WHEN 1.0 - ({$distExpr} / ?) < 0.0 THEN 0.0 ELSE 1.0 - ({$distExpr} / ?) END)";
            $scoreParts[] = "(? * {$proxExpr})";

            $scoreBindings[] = $weights['distance'];
            $scoreBindings = array_merge($scoreBindings, $distBindings, [$radius], $distBindings, [$radius]);
        }

        // Kriteria Bayesian Rating ternormalisasi ke [0, 1]
        $scoreParts[] = "(? * (({$bayesianExpr}) / 5.0))";
        $scoreBindings[] = $weights['bayesian'];
        $scoreBindings = array_merge($scoreBindings, $bayesianBindings);

        // Kriteria Popularitas (log-normalized completed orders)
        if ($maxLogOrders > 0) {
            $scoreParts[] = '(? * (LN(1.0 + COALESCE(services.total_completed_orders, 0)) / ?))';
            $scoreBindings[] = $weights['popularity'];
            $scoreBindings[] = $maxLogOrders;
        }

        $rankSql = implode(' + ', $scoreParts);
        $query->selectRaw("({$rankSql}) AS rank_score", $scoreBindings);

        match ($sort) {
            'nearest' => $hasLocation
                ? $query->orderBy('distance', 'asc')->orderByDesc('rank_score')
                : $query->orderByDesc('rank_score')->orderByDesc('bayesian_score'),
            'rating' => $query->orderByDesc('bayesian_score')
                ->orderByDesc('services.total_reviews')
                ->orderByDesc('services.id'),
            'popular' => $query->orderByDesc('services.total_completed_orders')
                ->orderByDesc('bayesian_score')
                ->orderByDesc('services.id'),
            'price_asc' => $query->orderBy('services.price_min', 'asc')
                ->orderByDesc('bayesian_score')
                ->orderByDesc('services.id'),
            'latest' => $query->orderByDesc('services.created_at')
                ->orderByDesc('services.id'),
            default => $query->orderByDesc('rank_score')
                ->orderByDesc('bayesian_score')
                ->orderByDesc('services.total_reviews')
                ->orderByDesc('services.id'),
        };
    }

    /**
     * Menghitung dan mengurutkan query halaman Dashboard sesuai filter.
     */
    public function applyDashboardRanking(Builder $query, string $filter): void
    {
        $this->ensureSqliteMathFunctions();

        $priorC = $this->getGlobalPriorMean();
        $m = self::BAYESIAN_PRIOR_STRENGTH;
        $bayesianExpr = $this->bayesianSqlExpression();

        $query->select('services.*')
            ->selectRaw("({$bayesianExpr}) AS bayesian_score", [$m, $priorC, $m]);

        switch ($filter) {
            case 'popular':
                $query->orderByDesc('services.total_completed_orders')
                    ->orderByDesc('bayesian_score')
                    ->orderByDesc('services.id');
                break;
            case 'rating':
                $query->orderByDesc('bayesian_score')
                    ->orderByDesc('services.total_reviews')
                    ->orderByDesc('services.id');
                break;
            case 'latest':
            default:
                $query->latest('services.created_at')->orderByDesc('services.id');
                break;
        }
    }

    /**
     * Mengambil layanan populer sidebar Dashboard berdasarkan kombinasi Bayesian Rating
     * dan total pesanan selesai (menggantikan orderByDesc raw rating_avg).
     */
    public function getPopularServices(int $limit = 4): Collection
    {
        $this->ensureSqliteMathFunctions();

        $priorC = $this->getGlobalPriorMean();
        $m = self::BAYESIAN_PRIOR_STRENGTH;
        $maxOrders = (int) (Service::query()->where('status', 'active')->max('total_completed_orders') ?? 0);
        $maxLogOrders = $maxOrders > 0 ? log(1.0 + $maxOrders) : 0.0;
        $bayesianExpr = $this->bayesianSqlExpression();

        $query = Service::with('galleries')
            ->select('services.*')
            ->where('status', 'active')
            ->selectRaw("({$bayesianExpr}) AS bayesian_score", [$m, $priorC, $m]);

        if ($maxLogOrders > 0) {
            $query->selectRaw(
                "(0.60 * (({$bayesianExpr}) / 5.0) + 0.40 * (LN(1.0 + COALESCE(services.total_completed_orders, 0)) / ?)) AS popular_rank_score",
                [$m, $priorC, $m, $maxLogOrders]
            )->orderByDesc('popular_rank_score');
        } else {
            $query->orderByDesc('bayesian_score');
        }

        return $query->orderByDesc('services.total_reviews')
            ->orderByDesc('services.id')
            ->take($limit)
            ->get();
    }

    /**
     * Mengambil penyedia jasa terbaik secara deterministik berbasis agregat Bayesian Rating
     * dan total pesanan selesai (menggantikan inRandomOrder()).
     */
    public function getTopProviders(int $limit = 3): Collection
    {
        $priorC = $this->getGlobalPriorMean();
        $m = self::BAYESIAN_PRIOR_STRENGTH;

        return User::query()
            ->select([
                'users.id',
                'users.name',
                'users.avatar',
                'users.working_hours',
            ])
            ->join('services', function ($join) {
                $join->on('services.user_id', '=', 'users.id')
                    ->where('services.status', '=', 'active')
                    ->whereNull('services.deleted_at');
            })
            ->groupBy([
                'users.id',
                'users.name',
                'users.avatar',
                'users.working_hours',
            ])
            ->selectRaw('COALESCE(SUM(services.total_completed_orders), 0) AS provider_completed_orders')
            ->selectRaw('COALESCE(SUM(services.total_reviews), 0) AS provider_total_reviews')
            ->selectRaw(
                '((COALESCE(SUM(services.rating_avg * services.total_reviews), 0) + ? * ?) / (COALESCE(SUM(services.total_reviews), 0) + ?)) AS provider_bayesian_rating',
                [$m, $priorC, $m]
            )
            ->orderByDesc('provider_bayesian_rating')
            ->orderByDesc('provider_completed_orders')
            ->orderBy('users.id')
            ->take($limit)
            ->get();
    }

    /**
     * Ekspresi SQL Bayesian Weighted Rating: (v * R + m * C) / (v + m).
     */
    private function bayesianSqlExpression(): string
    {
        return '((COALESCE(services.total_reviews, 0) * COALESCE(services.rating_avg, 0) + ? * ?) / (COALESCE(services.total_reviews, 0) + ?))';
    }

    /**
     * Mengambil skor FTS maksimum dari kandidat query saat ini untuk normalisasi [0, 1].
     */
    private function resolveMaxRelevance(Builder $query): float
    {
        $max = DB::query()
            ->fromSub((clone $query)->toBase(), 'fts_candidates')
            ->max('relevance_score');

        return $max !== null ? (float) $max : 1.0;
    }

    /**
     * Mendaftarkan fungsi matematika di koneksi SQLite agar unit test & benchmark
     * memiliki paritas ekspresi matematis (LN + trigonometri Haversine) dengan MySQL 8.
     */
    private function ensureSqliteMathFunctions(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $pdo = DB::connection()->getPdo();
        if (!method_exists($pdo, 'sqliteCreateFunction')) {
            return;
        }

        $pdo->sqliteCreateFunction('LN', static fn ($v): float => log(max(1e-9, (float) $v)), 1);
        $pdo->sqliteCreateFunction('RADIANS', static fn ($v): float => deg2rad((float) $v), 1);
        $pdo->sqliteCreateFunction('SIN', static fn ($v): float => sin((float) $v), 1);
        $pdo->sqliteCreateFunction('COS', static fn ($v): float => cos((float) $v), 1);
        $pdo->sqliteCreateFunction('POW', static fn ($b, $e): float => pow((float) $b, (float) $e), 2);
        $pdo->sqliteCreateFunction('ASIN', static fn ($v): float => asin(max(-1.0, min(1.0, (float) $v))), 1);
        $pdo->sqliteCreateFunction('ACOS', static fn ($v): float => acos(max(-1.0, min(1.0, (float) $v))), 1);
        $pdo->sqliteCreateFunction('SQRT', static fn ($v): float => sqrt(max(0.0, (float) $v)), 1);
    }
}
