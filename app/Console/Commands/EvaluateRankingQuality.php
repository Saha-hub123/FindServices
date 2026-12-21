<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Services\ServiceRankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Evaluasi kualitas dan keadilan urutan hasil Multi-Criteria Weighted Ranking (SAW)
 * dan Bayesian Weighted Rating pada data aktual FindServices.
 *
 * Membandingkan urutan Top-5 sistem lama (latest(), distance ASC, rating_avg mentah)
 * terhadap urutan Top-5 sistem baru (SAW + Bayesian Rating, m = 5) secara read-only.
 */
class EvaluateRankingQuality extends Command
{
    protected $signature = 'ranking:evaluate
        {--top=5 : Jumlah peringkat teratas yang dibandingkan (default 5)}
        {--out=storage/app/ranking_benchmark_results.json : Path output JSON hasil evaluasi}
        {--report=storage/app/ranking_benchmark_report.md : Path output Markdown laporan evaluasi}';

    protected $description = 'Mengevaluasi perbandingan Top-5 urutan rekomendasi sistem lama vs Multi-Criteria SAW + Bayesian Rating pada data aktual MySQL';

    public function handle(ServiceRankingService $rankingService): int
    {
        $topK = max(3, (int) $this->option('top'));
        $priorC = $rankingService->getGlobalPriorMean();
        $m = ServiceRankingService::BAYESIAN_PRIOR_STRENGTH;
        $mysqlVersion = DB::getDriverName() === 'mysql'
            ? (DB::selectOne('SELECT VERSION() AS v')->v ?? '-')
            : DB::getDriverName();

        $activeCount = Service::query()->where('status', 'active')->count();
        $reviewedCount = Service::query()->where('status', 'active')->where('total_reviews', '>', 0)->count();
        $totalReviewsRows = (int) DB::table('reviews')->count();

        $this->info("MySQL: {$mysqlVersion} | Jasa aktif: {$activeCount} (berulasan: {$reviewedCount}) | Total ulasan: {$totalReviewsRows} | Prior global C = " . round($priorC, 4) . " | m = {$m}");

        $coldStartComparison = $this->evaluateColdStartComparison($rankingService, $priorC, $topK);
        $scenarioComparisons = $this->evaluateTopKScenarios($rankingService, $priorC, $topK);

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'environment' => [
                'mysql_version' => $mysqlVersion,
                'php_version' => PHP_VERSION,
                'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
            ],
            'dataset' => [
                'active_services' => $activeCount,
                'reviewed_services' => $reviewedCount,
                'unreviewed_services' => $activeCount - $reviewedCount,
                'total_review_rows' => $totalReviewsRows,
                'global_prior_c' => round($priorC, 4),
                'bayesian_m' => $m,
                'top_k' => $topK,
            ],
            'cold_start_comparison' => $coldStartComparison,
            'scenarios' => $scenarioComparisons,
        ];

        $jsonPath = base_path((string) $this->option('out'));
        $reportPath = base_path((string) $this->option('report'));

        File::ensureDirectoryExists(dirname($jsonPath));
        File::put($jsonPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        File::ensureDirectoryExists(dirname($reportPath));
        $this->writeMarkdownReport($reportPath, $payload);

        $this->renderSummary($payload, $reportPath, $jsonPath);

        return self::SUCCESS;
    }

    /**
     * Membandingkan Top-K pengurutan rating mentah (rating_avg) vs Bayesian Weighted Rating (m = 5).
     *
     * @return array<string, mixed>
     */
    private function evaluateColdStartComparison(ServiceRankingService $rankingService, float $priorC, int $topK): array
    {
        $oldRows = Service::query()
            ->select('services.*')
            ->where('status', 'active')
            ->where('total_reviews', '>', 0)
            ->orderByDesc('rating_avg')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($topK)
            ->get();

        $newQuery = Service::query()
            ->select('services.*')
            ->where('status', 'active')
            ->where('total_reviews', '>', 0);

        $rankingService->applyMarketplaceRanking($newQuery, [
            'has_search' => false,
            'search_term' => '',
            'has_location' => false,
            'latitude' => null,
            'longitude' => null,
            'radius' => ServiceRankingService::DEFAULT_RADIUS_KM,
            'sort' => 'rating',
        ]);

        $newRows = $newQuery->limit($topK)->get();

        $oldList = $this->formatServiceRows($oldRows, $rankingService, $priorC, false);
        $newList = $this->formatServiceRows($newRows, $rankingService, $priorC, true);

        return [
            'old_method' => 'Rating Mentah (rating_avg DESC)',
            'new_method' => 'Bayesian Weighted Rating (m = ' . ServiceRankingService::BAYESIAN_PRIOR_STRENGTH . ')',
            'old_top' => $oldList,
            'new_top' => $newList,
            'old_summary' => $this->summarizeList($oldList),
            'new_summary' => $this->summarizeList($newList),
        ];
    }

    /**
     * Membandingkan Top-K urutan cara lama vs Multi-Criteria Weighted Ranking (SAW + Bayesian)
     * pada 4 skenario utama input pengguna FindServices.
     *
     * @return list<array<string, mixed>>
     */
    private function evaluateTopKScenarios(ServiceRankingService $rankingService, float $priorC, int $topK): array
    {
        $definitions = [
            [
                'code' => 'S1',
                'name' => 'Pencarian Teks + Lokasi ("website", Jakarta radius 25 km)',
                'search' => 'website',
                'latitude' => -6.200,
                'longitude' => 106.816,
                'radius' => 25.0,
                'old_sort' => 'latest',
                'old_label' => 'Urutan Lama (latest())',
            ],
            [
                'code' => 'S2',
                'name' => 'Pencarian Teks Saja ("website")',
                'search' => 'website',
                'latitude' => null,
                'longitude' => null,
                'radius' => ServiceRankingService::DEFAULT_RADIUS_KM,
                'old_sort' => 'latest',
                'old_label' => 'Urutan Lama (latest())',
            ],
            [
                'code' => 'S3',
                'name' => 'Filter Lokasi Saja (Bandung radius 15 km)',
                'search' => '',
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'radius' => 15.0,
                'old_sort' => 'distance',
                'old_label' => 'Urutan Lama (distance ASC)',
            ],
            [
                'code' => 'S4',
                'name' => 'Katalog Umum (Tanpa Kata Kunci & Lokasi)',
                'search' => '',
                'latitude' => null,
                'longitude' => null,
                'radius' => ServiceRankingService::DEFAULT_RADIUS_KM,
                'old_sort' => 'latest',
                'old_label' => 'Urutan Lama (latest())',
            ],
        ];

        $results = [];

        foreach ($definitions as $def) {
            $hasSearch = $def['search'] !== '';
            $hasLocation = $def['latitude'] !== null && $def['longitude'] !== null;
            $weights = $rankingService->resolveWeights($hasSearch, $hasLocation);

            // Hitung total kandidat yang lolos penyaringan
            $countQuery = Service::query()->select('services.*')->where('services.status', 'active');
            if ($hasSearch) {
                $countQuery->fullTextSearch($def['search']);
            }
            if ($hasLocation) {
                $rankingService->applySpatialFilter($countQuery, $def['latitude'], $def['longitude'], $def['radius']);
            }
            $totalMatched = $countQuery->get()->count();

            // Query Cara Lama
            $oldQuery = Service::query()->select('services.*')->where('services.status', 'active');
            if ($hasSearch) {
                $oldQuery->fullTextSearch($def['search']);
            }
            if ($hasLocation) {
                $rankingService->applySpatialFilter($oldQuery, $def['latitude'], $def['longitude'], $def['radius']);
            }
            if ($def['old_sort'] === 'distance' && $hasLocation) {
                $oldQuery->orderBy('distance', 'asc')->orderByDesc('services.id');
            } else {
                $oldQuery->orderByDesc('services.created_at')->orderByDesc('services.id');
            }
            $oldList = $this->formatServiceRows($oldQuery->limit($topK)->get(), $rankingService, $priorC, false);

            // Query Cara Baru (Multi-Criteria SAW + Bayesian)
            $newQuery = Service::query()->select('services.*')->where('services.status', 'active');
            if ($hasSearch) {
                $newQuery->fullTextSearch($def['search']);
            }
            if ($hasLocation) {
                $rankingService->applySpatialFilter($newQuery, $def['latitude'], $def['longitude'], $def['radius']);
            }
            $rankingService->applyMarketplaceRanking($newQuery, [
                'has_search' => $hasSearch,
                'search_term' => $def['search'],
                'has_location' => $hasLocation,
                'latitude' => $def['latitude'],
                'longitude' => $def['longitude'],
                'radius' => $def['radius'],
                'sort' => 'recommended',
            ]);
            $newList = $this->formatServiceRows($newQuery->limit($topK)->get(), $rankingService, $priorC, true);

            $results[] = [
                'code' => $def['code'],
                'name' => $def['name'],
                'has_search' => $hasSearch,
                'has_location' => $hasLocation,
                'weights' => $weights,
                'total_matched' => $totalMatched,
                'old_label' => $def['old_label'],
                'new_label' => 'Urutan Baru (SAW + Bayesian)',
                'old_top' => $oldList,
                'new_top' => $newList,
                'old_summary' => $this->summarizeList($oldList),
                'new_summary' => $this->summarizeList($newList),
            ];
        }

        return $results;
    }

    /**
     * @param  iterable<int, Service>  $rows
     * @return list<array<string, mixed>>
     */
    private function formatServiceRows(iterable $rows, ServiceRankingService $rankingService, float $priorC, bool $hasRankScore): array
    {
        $list = [];
        $rank = 1;
        foreach ($rows as $s) {
            $bayesian = isset($s->bayesian_score)
                ? (float) $s->bayesian_score
                : $rankingService->computeBayesianScore((float) $s->rating_avg, (int) $s->total_reviews, $priorC);

            $list[] = [
                'rank' => $rank++,
                'id' => (int) $s->id,
                'title' => (string) $s->title,
                'relevance_score' => isset($s->relevance_score) ? round((float) $s->relevance_score, 4) : null,
                'distance_km' => isset($s->distance) ? round((float) $s->distance, 2) : null,
                'rating_avg' => round((float) $s->rating_avg, 2),
                'total_reviews' => (int) $s->total_reviews,
                'total_completed_orders' => (int) $s->total_completed_orders,
                'bayesian_score' => round($bayesian, 4),
                'rank_score' => ($hasRankScore && isset($s->rank_score)) ? round((float) $s->rank_score, 4) : null,
            ];
        }

        return $list;
    }

    /**
     * @param  list<array<string, mixed>>  $list
     * @return array<string, float|int|null>
     */
    private function summarizeList(array $list): array
    {
        $n = max(1, count($list));
        $rels = array_values(array_filter(array_column($list, 'relevance_score'), static fn ($v) => $v !== null));
        $dists = array_values(array_filter(array_column($list, 'distance_km'), static fn ($v) => $v !== null));

        return [
            'avg_relevance' => count($rels) > 0 ? round(array_sum($rels) / count($rels), 4) : null,
            'avg_distance_km' => count($dists) > 0 ? round(array_sum($dists) / count($dists), 2) : null,
            'avg_raw_rating' => round(array_sum(array_column($list, 'rating_avg')) / $n, 2),
            'avg_reviews' => round(array_sum(array_column($list, 'total_reviews')) / $n, 1),
            'avg_completed_orders' => round(array_sum(array_column($list, 'total_completed_orders')) / $n, 1),
            'avg_bayesian_score' => round(array_sum(array_column($list, 'bayesian_score')) / $n, 4),
            'low_review_count_le_3' => count(array_filter($list, static fn ($r) => $r['total_reviews'] <= 3)),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function renderSummary(array $payload, string $reportPath, string $jsonPath): void
    {
        $rows = [];
        $cs = $payload['cold_start_comparison'];
        $rows[] = [
            'Cold-Start Rating',
            "Rata-rata ulasan: {$cs['old_summary']['avg_reviews']} (Bayes: {$cs['old_summary']['avg_bayesian_score']})",
            "Rata-rata ulasan: {$cs['new_summary']['avg_reviews']} (Bayes: {$cs['new_summary']['avg_bayesian_score']})",
        ];

        foreach ($payload['scenarios'] as $sc) {
            $oldTop1 = $sc['old_top'][0]['title'] ?? '-';
            $newTop1 = $sc['new_top'][0]['title'] ?? '-';
            $rows[] = [
                "{$sc['code']}: {$sc['name']}",
                '#1 ' . mb_substr($oldTop1, 0, 34) . " (rev:{$sc['old_summary']['avg_reviews']})",
                '#1 ' . mb_substr($newTop1, 0, 34) . " (rev:{$sc['new_summary']['avg_reviews']})",
            ];
        }

        $this->info('');
        $this->table(['Skenario Evaluasi', 'Top-5 Cara Lama', 'Top-5 Cara Baru (SAW + Bayesian)'], $rows);
        $this->info("JSON: {$jsonPath}");
        $this->info("Markdown: {$reportPath}");
    }

    /**
     * Menulis laporan Markdown ringkas di storage/app/ranking_benchmark_report.md
     * dengan struktur seragam terhadap fts_benchmark_report.md dan haversine_benchmark_report.md.
     *
     * @param  array<string, mixed>  $payload
     */
    private function writeMarkdownReport(string $path, array $payload): void
    {
        $env = $payload['environment'];
        $ds = $payload['dataset'];
        $cs = $payload['cold_start_comparison'];

        $lines = [
            '# LAPORAN PENGUJIAN PERANKINGAN MULTI-KRITERIA (SAW & BAYESIAN RATING — FINDSERVICES)',
            '',
            "- **Tanggal:** {$payload['generated_at']}",
            "- **Lingkungan:** MySQL {$env['mysql_version']} | PHP {$env['php_version']} | {$env['os']}",
            "- **Dataset Aktual:** {$ds['active_services']} jasa aktif ({$ds['reviewed_services']} berulasan, {$ds['unreviewed_services']} tanpa ulasan) | {$ds['total_review_rows']} baris ulasan",
            "- **Parameter Bayesian:** Prior global `C = {$ds['global_prior_c']}` | Ambang batas prior `m = {$ds['bayesian_m']}` | Pembanding: Top-{$ds['top_k']}",
            '',
            '## 1. Uji Cold-Start: Rating Mentah vs Bayesian Weighted Rating',
            '',
            '### Cara Lama — Rating Mentah (`rating_avg DESC`)',
            '',
            '| Peringkat | Nama Layanan | Rating Mentah | Jumlah Ulasan | Pesanan Selesai | Skor Bayesian |',
            '| :---: | :--- | :---: | :---: | :---: | :---: |',
        ];

        foreach ($cs['old_top'] as $r) {
            $lines[] = "| {$r['rank']} | {$r['title']} | {$r['rating_avg']} | {$r['total_reviews']} | {$r['total_completed_orders']} | {$r['bayesian_score']} |";
        }

        $lines[] = '';
        $lines[] = "### Cara Baru — Bayesian Weighted Rating (`m = {$ds['bayesian_m']}`)";
        $lines[] = '';
        $lines[] = '| Peringkat | Nama Layanan | Rating Mentah | Jumlah Ulasan | Pesanan Selesai | Skor Bayesian |';
        $lines[] = '| :---: | :--- | :---: | :---: | :---: | :---: |';

        foreach ($cs['new_top'] as $r) {
            $lines[] = "| {$r['rank']} | {$r['title']} | {$r['rating_avg']} | {$r['total_reviews']} | {$r['total_completed_orders']} | {$r['bayesian_score']} |";
        }

        $lines[] = '';
        $lines[] = '## 2. Perbandingan Top-5 Rekomendasi per Skenario Input Marketplace';

        foreach ($payload['scenarios'] as $sc) {
            $w = $sc['weights'];
            $lines[] = '';
            $lines[] = "### {$sc['code']} — {$sc['name']} ({$sc['total_matched']} layanan cocok)";
            $lines[] = "- **Bobot SAW:** Teks `{$w['text']}` | Jarak `{$w['distance']}` | Bayesian `{$w['bayesian']}` | Popularitas `{$w['popularity']}`";
            $lines[] = '';
            $lines[] = "**{$sc['old_label']}**";
            $lines[] = '';
            $lines[] = '| # | Nama Layanan | Skor Teks | Jarak (km) | Rating (Ulasan) | Pesanan | Skor Bayesian |';
            $lines[] = '| :---: | :--- | :---: | :---: | :---: | :---: | :---: |';
            foreach ($sc['old_top'] as $r) {
                $rel = $r['relevance_score'] !== null ? (string) $r['relevance_score'] : '-';
                $dist = $r['distance_km'] !== null ? (string) $r['distance_km'] : '-';
                $lines[] = "| {$r['rank']} | {$r['title']} | {$rel} | {$dist} | {$r['rating_avg']} ({$r['total_reviews']}) | {$r['total_completed_orders']} | {$r['bayesian_score']} |";
            }

            $lines[] = '';
            $lines[] = "**{$sc['new_label']}**";
            $lines[] = '';
            $lines[] = '| # | Nama Layanan | Skor Teks | Jarak (km) | Rating (Ulasan) | Pesanan | Skor Bayesian | Skor Akhir (V) |';
            $lines[] = '| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: |';
            foreach ($sc['new_top'] as $r) {
                $rel = $r['relevance_score'] !== null ? (string) $r['relevance_score'] : '-';
                $dist = $r['distance_km'] !== null ? (string) $r['distance_km'] : '-';
                $lines[] = "| {$r['rank']} | {$r['title']} | {$rel} | {$dist} | {$r['rating_avg']} ({$r['total_reviews']}) | {$r['total_completed_orders']} | {$r['bayesian_score']} | {$r['rank_score']} |";
            }
        }

        File::put($path, implode(PHP_EOL, $lines) . PHP_EOL);
    }
}
