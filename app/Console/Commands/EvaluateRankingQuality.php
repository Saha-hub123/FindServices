<?php

namespace App\Console\Commands;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MarketplaceController;
use App\Models\Service;
use App\Services\ServiceRankingService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class EvaluateRankingQuality extends Command
{
    protected $signature = 'ranking:evaluate
        {--out=proyek3/perangkingan/ranking_evaluation_results.json : Path output JSON hasil evaluasi}';

    protected $description = 'Mengevaluasi Kualitas, Relevansi, dan Keadilan Peringkat Multi-Criteria SAW + Bayesian Rating vs Baseline (opsi pengujian #2)';

    public function handle(ServiceRankingService $rankingService): int
    {
        $this->info('=== EVALUASI KUALITAS, RELEVANSI & KEADILAN PERINGKAT ===');

        $liveCheck = $this->runLiveMysqlSmokeChecks($rankingService);
        $coldStartAudit = $this->runColdStartAndPriorSensitivity($rankingService);
        $responsiveFairness = $this->runResponsiveMarketplaceSimulation($rankingService);
        $rankingAccuracy = $this->runMultiCriteriaAccuracyEvaluation($rankingService);

        $report = [
            'generated_at' => now()->toIso8601String(),
            'db_driver' => DB::getDriverName(),
            'active_services_count' => Service::query()->where('status', 'active')->count(),
            'reviewed_services_count' => Service::query()->where('status', 'active')->where('total_reviews', '>', 0)->count(),
            'global_prior_c' => round($rankingService->getGlobalPriorMean(), 4),
            'bayesian_m' => ServiceRankingService::BAYESIAN_PRIOR_STRENGTH,
            'live_mysql_checks' => $liveCheck,
            'cold_start_and_sensitivity' => $coldStartAudit,
            'responsive_fairness_simulation' => $responsiveFairness,
            'multi_criteria_accuracy' => $rankingAccuracy,
        ];

        $outPath = base_path((string) $this->option('out'));
        File::ensureDirectoryExists(dirname($outPath));
        File::put($outPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Hasil evaluasi tersimpan di: {$outPath}");

        return self::SUCCESS;
    }

    /**
     * Memverifikasi seluruh skenario query ranking langsung ke database MySQL aktif tanpa mutasi data.
     */
    private function runLiveMysqlSmokeChecks(ServiceRankingService $rankingService): array
    {
        $marketplace = app(MarketplaceController::class);
        $dashboard = app(DashboardController::class);

        $cases = [
            ['label' => 'Browse Umum (SAW Default)', 'type' => 'marketplace', 'params' => []],
            ['label' => 'Search Teks ("Website") + SAW', 'type' => 'marketplace', 'params' => ['search' => 'Website', 'sort' => 'recommended']],
            ['label' => 'Short Token ("AC") + SAW', 'type' => 'marketplace', 'params' => ['search' => 'AC', 'sort' => 'recommended']],
            ['label' => 'Geo Bounding Box + Haversine (Jakarta 25km)', 'type' => 'marketplace', 'params' => ['latitude' => -6.200, 'longitude' => 106.816, 'radius' => 25, 'sort' => 'recommended']],
            ['label' => 'Full 4-Kriteria (Teks "Website" + Jakarta 50km)', 'type' => 'marketplace', 'params' => ['search' => 'Website', 'latitude' => -6.200, 'longitude' => 106.816, 'radius' => 50, 'sort' => 'recommended']],
            ['label' => 'Sort Rating Bayesian + Filter Rating >= 4', 'type' => 'marketplace', 'params' => ['rating_avg' => 4, 'sort' => 'rating']],
            ['label' => 'Dashboard Filter Popular', 'type' => 'dashboard', 'params' => ['filter' => 'popular']],
            ['label' => 'Dashboard Filter Rating Bayesian', 'type' => 'dashboard', 'params' => ['filter' => 'rating']],
        ];

        $results = [];
        foreach ($cases as $case) {
            $req = Request::create('/eval', 'GET', $case['params'], [], [], [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ]);

            $start = microtime(true);
            $res = $case['type'] === 'marketplace'
                ? $marketplace->index($req, $rankingService)
                : $dashboard->index($req, $rankingService);
            $elapsedMs = round((microtime(true) - $start) * 1000, 2);

            $payload = json_decode((string) $res->getContent(), true);
            $topItem = $payload['data'][0] ?? null;

            $results[] = [
                'scenario' => $case['label'],
                'http_status' => $res->getStatusCode(),
                'elapsed_ms' => $elapsedMs,
                'total_matched' => $payload['total'] ?? count($payload['data'] ?? []),
                'top_1_title' => $topItem['title'] ?? null,
                'top_1_rank_score' => isset($topItem['rank_score']) ? round((float) $topItem['rank_score'], 4) : null,
                'top_1_bayesian' => isset($topItem['bayesian_score']) ? round((float) $topItem['bayesian_score'], 4) : null,
            ];
        }

        // EXPLAIN index usage check pada Bounding Box MySQL
        $explainKey = null;
        if (DB::getDriverName() === 'mysql') {
            $box = $rankingService->computeBoundingBox(-6.200, 106.816, 25.0);
            $explain = DB::select(
                'EXPLAIN SELECT id FROM services WHERE status = ? AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?',
                ['active', $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng']]
            );
            $explainKey = $explain[0]->key ?? null;
        }

        return [
            'endpoints' => $results,
            'mysql_bounding_box_index_used' => $explainKey,
        ];
    }

    /**
     * Audit bias cold-start pada data layanan aktif FindServices serta uji sensitivitas m (Ma dkk., 2025).
     */
    private function runColdStartAndPriorSensitivity(ServiceRankingService $rankingService): array
    {
        $services = Service::query()
            ->where('status', 'active')
            ->where('total_reviews', '>', 0)
            ->get(['id', 'title', 'rating_avg', 'total_reviews', 'total_completed_orders'])
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'title' => (string) $s->title,
                'rating_avg' => (float) $s->rating_avg,
                'total_reviews' => (int) $s->total_reviews,
                'total_completed_orders' => (int) $s->total_completed_orders,
            ])
            ->values()
            ->all();

        $priorC = $rankingService->getGlobalPriorMean();
        $mValues = [0, 1, 3, 5, 10, 50, 100];
        $sensitivity = [];

        foreach ($mValues as $m) {
            $scored = array_map(function ($s) use ($m, $priorC) {
                $score = $m === 0
                    ? $s['rating_avg']
                    : (($s['total_reviews'] * $s['rating_avg']) + ($m * $priorC)) / ($s['total_reviews'] + $m);

                return array_merge($s, ['score' => $score]);
            }, $services);

            usort($scored, fn ($a, $b) => [$b['score'], $b['total_reviews']] <=> [$a['score'], $a['total_reviews']]);
            $top10 = array_slice($scored, 0, 10);
            $lowSampleInTop10 = count(array_filter($top10, fn ($s) => $s['total_reviews'] <= 3));
            $avgReviewsTop10 = count($top10) > 0
                ? array_sum(array_column($top10, 'total_reviews')) / count($top10)
                : 0.0;

            $sensitivity[] = [
                'prior_m' => $m,
                'top_10_low_review_count_le_3' => $lowSampleInTop10,
                'top_10_cold_start_domination_pct' => round(($lowSampleInTop10 / max(1, count($top10))) * 100, 2),
                'top_10_avg_reviews' => round($avgReviewsTop10, 2),
                'top_1_title' => $top10[0]['title'] ?? null,
                'top_1_reviews' => $top10[0]['total_reviews'] ?? 0,
                'top_1_raw_rating' => $top10[0]['rating_avg'] ?? 0,
            ];
        }

        // Fixed-horizon MSE estimation error (Ma dkk., 2025 Eq. 2-3): 50 item, kualitas q_v ~ Beta/Uniform [0.55..0.95] -> bintang 1-5
        mt_srand(20261216);
        $mseByM = [];
        $items = [];
        for ($i = 0; $i < 50; $i++) {
            $trueStar = 3.2 + (1.7 * ($i / 49.0)); // skala 3.2 - 4.9
            $items[] = ['true' => $trueStar, 'reviews' => []];
        }
        // Simulasi 3 ulasan awal per item (fase cold-start, t=3)
        foreach ($items as &$item) {
            for ($t = 0; $t < 3; $t++) {
                $noise = (mt_rand(-100, 100) / 100.0) * 1.1;
                $obs = max(1.0, min(5.0, round($item['true'] + $noise)));
                $item['reviews'][] = $obs;
            }
        }
        unset($item);

        $truePrior = 4.05;
        foreach ($mValues as $m) {
            $sqErrSum = 0.0;
            foreach ($items as $item) {
                $v = count($item['reviews']);
                $rBar = array_sum($item['reviews']) / $v;
                $est = $m === 0 ? $rBar : (($v * $rBar) + ($m * $truePrior)) / ($v + $m);
                $sqErrSum += ($est - $item['true']) ** 2;
            }
            $mseByM[] = [
                'prior_m' => $m,
                'cold_start_mse_t3' => round($sqErrSum / count($items), 4),
            ];
        }

        return [
            'live_reviewed_top10_sensitivity' => $sensitivity,
            'fixed_horizon_mse_t3' => $mseByM,
        ];
    }

    /**
     * Simulasi pasar responsif (mengadaptasi Ma dkk., 2025 Section 2.3 & 4.1-4.2)
     * untuk mengukur Producer Unfairness (SD selection rate penyedia berkualitas setara)
     * vs Consumer Regret pada skala rating 1-5 bintang.
     */
    private function runResponsiveMarketplaceSimulation(ServiceRankingService $rankingService): array
    {
        $mValues = [0, 1, 5, 10, 50, 100];
        $rounds = 20;
        $stepsPerRound = 400;
        $results = [];

        foreach ($mValues as $m) {
            $regrets = [];
            $topQualitySds = [];

            for ($seed = 1; $seed <= $rounds; $seed++) {
                mt_srand(9000 + $seed);
                // 12 penyedia: 6 penyedia berkualitas tinggi setara (true = 4.85) + 6 menengah/rendah (3.5..4.3)
                $providers = [];
                for ($p = 0; $p < 6; $p++) {
                    $providers[] = ['true' => 4.85, 'sum' => 0.0, 'n' => 0, 'high' => true];
                }
                for ($p = 0; $p < 6; $p++) {
                    $providers[] = ['true' => 3.5 + ($p * 0.16), 'sum' => 0.0, 'n' => 0, 'high' => false];
                }

                $priorC = 4.2;
                $totalRegret = 0.0;
                $maxTrue = 4.85;

                for ($step = 0; $step < $stepsPerRound; $step++) {
                    // Konsumen cenderung memilih dari kandidat skor tertinggi (epsilon-softmax realistis)
                    $scores = [];
                    foreach ($providers as $idx => $prov) {
                        $v = $prov['n'];
                        $r = $v > 0 ? ($prov['sum'] / $v) : 0.0;
                        $est = $m === 0
                            ? ($v > 0 ? $r : $priorC)
                            : (($v * $r) + ($m * $priorC)) / ($v + $m);
                        // Eksplorasi ringan +/-0.18 menyerupai variasi pilihan pengguna
                        $scores[$idx] = $est + ((mt_rand(-100, 100) / 100.0) * 0.18);
                    }
                    arsort($scores);
                    $chosenIdx = (int) array_key_first($scores);

                    $chosenTrue = $providers[$chosenIdx]['true'];
                    $totalRegret += max(0.0, $maxTrue - $chosenTrue);

                    // Ulasan noisy bintang 1..5
                    $noise = (mt_rand(-100, 100) / 100.0) * 1.1;
                    $star = max(1.0, min(5.0, round($chosenTrue + $noise)));
                    $providers[$chosenIdx]['sum'] += $star;
                    $providers[$chosenIdx]['n'] += 1;
                }

                $highRates = array_map(
                    fn ($p) => $p['n'] / $stepsPerRound,
                    array_values(array_filter($providers, fn ($p) => $p['high']))
                );
                $meanRate = array_sum($highRates) / count($highRates);
                $variance = array_sum(array_map(fn ($r) => ($r - $meanRate) ** 2, $highRates)) / count($highRates);

                $topQualitySds[] = sqrt($variance);
                $regrets[] = $totalRegret;
            }

            $results[] = [
                'prior_m' => $m,
                'mean_producer_unfairness_sd' => round(array_sum($topQualitySds) / count($topQualitySds), 4),
                'mean_total_regret' => round(array_sum($regrets) / count($regrets), 2),
            ];
        }

        // Hitung persentase reduksi unfairness m=5 vs m=0 (baseline sample mean)
        $baseSd = $results[0]['mean_producer_unfairness_sd'];
        $m5 = collect($results)->firstWhere('prior_m', 5);
        $unfairnessReductionPct = $baseSd > 0 && $m5
            ? round((($baseSd - $m5['mean_producer_unfairness_sd']) / $baseSd) * 100, 2)
            : 0.0;

        return [
            'pareto_curve' => $results,
            'unfairness_reduction_m5_vs_m0_pct' => $unfairnessReductionPct,
        ];
    }

    /**
     * Uji akurasi urutan peringkat (NDCG@5, NDCG@10, Precision@5, Spearman r_s, MSE korelasi m_r)
     * mengikuti Narulita dkk. (2024) Eq. (9)-(12) dan metrik standar Information Retrieval.
     */
    private function runMultiCriteriaAccuracyEvaluation(ServiceRankingService $rankingService): array
    {
        $dataset = $this->buildMultiCriteriaBenchmarkQueries();

        $methods = [
            'baseline_latest' => [],
            'baseline_raw_rating' => [],
            'baseline_distance_only' => [],
            'topsis_multi_criteria' => [],
            'saw_bayesian_optimized' => [],
        ];

        $perQueryComparison = [];

        foreach ($dataset as $queryCase) {
            $candidates = $queryCase['candidates'];
            $idealOrder = collect($candidates)->sortByDesc('ideal_grade')->values()->all();
            $idealIds = array_column($idealOrder, 'id');

            $rankedLists = [
                'baseline_latest' => collect($candidates)->sortByDesc('created_order')->values()->all(),
                'baseline_raw_rating' => collect($candidates)->sortByDesc('rating_avg')->values()->all(),
                'baseline_distance_only' => collect($candidates)->sortBy('distance_km')->values()->all(),
                'topsis_multi_criteria' => $this->rankByTopsis($candidates, $rankingService, $queryCase),
                'saw_bayesian_optimized' => $this->rankBySawBayesian($candidates, $rankingService, $queryCase),
            ];

            $queryRow = ['query' => $queryCase['name']];
            foreach ($rankedLists as $methodKey => $ranked) {
                $rankedIds = array_column($ranked, 'id');
                $ndcg5 = $this->computeNdcg($ranked, $idealOrder, 5);
                $ndcg10 = $this->computeNdcg($ranked, $idealOrder, 10);
                $prec5 = $this->computePrecisionAtK($ranked, 5, 2.0); // grade >= 2 dianggap relevan tinggi
                $top1Acc = ($rankedIds[0] ?? null) === ($idealIds[0] ?? null) ? 1.0 : 0.0;
                $spearman = $this->computeSpearman($rankedIds, $idealIds);
                $n = count($rankedIds);
                $mseCorr = $n > 0 ? (1.0 - ($spearman ** 2)) / sqrt($n) : 0.0;

                $methods[$methodKey][] = [
                    'ndcg5' => $ndcg5,
                    'ndcg10' => $ndcg10,
                    'p5' => $prec5,
                    'top1' => $top1Acc,
                    'spearman' => $spearman,
                    'mse_mr' => $mseCorr,
                ];
                $queryRow[$methodKey . '_ndcg5'] = round($ndcg5, 4);
                $queryRow[$methodKey . '_spearman'] = round($spearman, 4);
            }
            $perQueryComparison[] = $queryRow;
        }

        $summary = [];
        foreach ($methods as $methodKey => $rows) {
            $cnt = max(1, count($rows));
            $summary[$methodKey] = [
                'ndcg_at_5' => round(array_sum(array_column($rows, 'ndcg5')) / $cnt, 4),
                'ndcg_at_10' => round(array_sum(array_column($rows, 'ndcg10')) / $cnt, 4),
                'precision_at_5' => round(array_sum(array_column($rows, 'p5')) / $cnt, 4),
                'top1_accuracy_pct' => round((array_sum(array_column($rows, 'top1')) / $cnt) * 100, 2),
                'spearman_rs' => round(array_sum(array_column($rows, 'spearman')) / $cnt, 4),
                'mse_mr' => round(array_sum(array_column($rows, 'mse_mr')) / $cnt, 4),
            ];
        }

        return [
            'query_count' => count($dataset),
            'summary' => $summary,
            'per_query' => $perQueryComparison,
        ];
    }

    private function rankBySawBayesian(array $candidates, ServiceRankingService $rankingService, array $case): array
    {
        $weights = $rankingService->resolveWeights($case['has_search'], $case['has_location']);
        $maxRel = max(0.0001, max(array_column($candidates, 'text_score')));
        $maxLogOrd = log(1.0 + max(1, max(array_column($candidates, 'total_completed_orders'))));
        $priorC = 4.15;
        $m = ServiceRankingService::BAYESIAN_PRIOR_STRENGTH;
        $radius = $case['radius_km'];

        foreach ($candidates as &$c) {
            $rText = $case['has_search'] ? ($c['text_score'] / $maxRel) : 0.0;
            $rDist = $case['has_location'] ? max(0.0, 1.0 - ($c['distance_km'] / $radius)) : 0.0;
            $bayes = $rankingService->computeBayesianScore($c['rating_avg'], $c['total_reviews'], $priorC, $m);
            $rBayes = $bayes / 5.0;
            $rPop = log(1.0 + $c['total_completed_orders']) / $maxLogOrd;

            $c['eval_score'] = ($weights['text'] * $rText)
                + ($weights['distance'] * $rDist)
                + ($weights['bayesian'] * $rBayes)
                + ($weights['popularity'] * $rPop);
        }
        unset($c);

        usort($candidates, fn ($a, $b) => $b['eval_score'] <=> $a['eval_score']);

        return $candidates;
    }

    private function rankByTopsis(array $candidates, ServiceRankingService $rankingService, array $case): array
    {
        $weights = $rankingService->resolveWeights($case['has_search'], $case['has_location']);
        $priorC = 4.15;
        $m = ServiceRankingService::BAYESIAN_PRIOR_STRENGTH;
        $radius = $case['radius_km'];

        // Matriks keputusan mentah [text, proximity, bayesian, popularity]
        $matrix = [];
        foreach ($candidates as $i => $c) {
            $bayes = $rankingService->computeBayesianScore($c['rating_avg'], $c['total_reviews'], $priorC, $m);
            $matrix[$i] = [
                'text' => $case['has_search'] ? (float) $c['text_score'] : 0.0,
                'distance' => $case['has_location'] ? max(0.0, $radius - $c['distance_km']) : 0.0,
                'bayesian' => $bayes,
                'popularity' => (float) $c['total_completed_orders'],
            ];
        }

        // Normalisasi vektor TOPSIS (Narulita dkk., 2024 Eq. 3-8)
        $cols = ['text', 'distance', 'bayesian', 'popularity'];
        $denoms = [];
        foreach ($cols as $col) {
            $sumSq = array_sum(array_map(fn ($row) => $row[$col] ** 2, $matrix));
            $denoms[$col] = $sumSq > 0 ? sqrt($sumSq) : 1.0;
        }

        $weighted = [];
        foreach ($matrix as $i => $row) {
            foreach ($cols as $col) {
                $weighted[$i][$col] = ($row[$col] / $denoms[$col]) * $weights[$col];
            }
        }

        $idealPos = [];
        $idealNeg = [];
        foreach ($cols as $col) {
            $colVals = array_column($weighted, $col);
            $idealPos[$col] = max($colVals);
            $idealNeg[$col] = min($colVals);
        }

        foreach ($candidates as $i => &$c) {
            $dPos = sqrt(array_sum(array_map(fn ($col) => ($weighted[$i][$col] - $idealPos[$col]) ** 2, $cols)));
            $dNeg = sqrt(array_sum(array_map(fn ($col) => ($weighted[$i][$col] - $idealNeg[$col]) ** 2, $cols)));
            $c['eval_score'] = ($dPos + $dNeg) > 0 ? ($dNeg / ($dPos + $dNeg)) : 0.0;
        }
        unset($c);

        usort($candidates, fn ($a, $b) => $b['eval_score'] <=> $a['eval_score']);

        return $candidates;
    }

    private function computeNdcg(array $ranked, array $ideal, int $k): float
    {
        $dcg = 0.0;
        $idcg = 0.0;
        $limit = min($k, count($ranked));

        for ($i = 0; $i < $limit; $i++) {
            $rel = (float) $ranked[$i]['ideal_grade'];
            $idealRel = (float) $ideal[$i]['ideal_grade'];
            $denom = log($i + 2, 2);
            $dcg += ((2 ** $rel) - 1) / $denom;
            $idcg += ((2 ** $idealRel) - 1) / $denom;
        }

        return $idcg > 0 ? ($dcg / $idcg) : 0.0;
    }

    private function computePrecisionAtK(array $ranked, int $k, float $relevantThreshold): float
    {
        $slice = array_slice($ranked, 0, $k);
        if (empty($slice)) {
            return 0.0;
        }

        $hits = count(array_filter($slice, fn ($c) => $c['ideal_grade'] >= $relevantThreshold));

        return $hits / count($slice);
    }

    /**
     * Menghitung Spearman Rank Correlation Coefficient r_s (Narulita dkk., 2024 Eq. 10-11).
     */
    private function computeSpearman(array $rankedIds, array $idealIds): float
    {
        $n = count($rankedIds);
        if ($n <= 1) {
            return 1.0;
        }

        $idealPos = array_flip($idealIds);
        $d2Sum = 0.0;
        foreach ($rankedIds as $rankIdx => $id) {
            $d = ($rankIdx + 1) - ($idealPos[$id] + 1);
            $d2Sum += $d ** 2;
        }

        return 1.0 - ((6.0 * $d2Sum) / ($n * (($n ** 2) - 1)));
    }

    /**
     * Membangun 6 skenario uji multi-kriteria (masing-masing 10 kandidat realistis marketplace jasa lokal)
     * dengan skor ground-truth berbasis utilitas nyata konsumen & keadilan penyedia.
     *
     * @return list<array<string, mixed>>
     */
    private function buildMultiCriteriaBenchmarkQueries(): array
    {
        $scenarios = [
            ['name' => 'Q1: "Servis AC" + Radius 15 km (Bandung)', 'has_search' => true, 'has_location' => true, 'radius_km' => 15.0],
            ['name' => 'Q2: "Pembuatan Website" + Radius 25 km (Jakarta)', 'has_search' => true, 'has_location' => true, 'radius_km' => 25.0],
            ['name' => 'Q3: "Tukang Listrik" (Teks Saja, Tanpa Lokasi)', 'has_search' => true, 'has_location' => false, 'radius_km' => 15.0],
            ['name' => 'Q4: "Cuci Sofa" (Teks Saja, Tanpa Lokasi)', 'has_search' => true, 'has_location' => false, 'radius_km' => 15.0],
            ['name' => 'Q5: Radius 10 km Terdekat (Lokasi Saja, Tanpa Teks)', 'has_search' => false, 'has_location' => true, 'radius_km' => 10.0],
            ['name' => 'Q6: Browsing Katalog Umum (Tanpa Teks & Lokasi)', 'has_search' => false, 'has_location' => false, 'radius_km' => 15.0],
        ];

        // Profil 10 arketipe kandidat tetap yang diuji di tiap skenario:
        // 1: Ideal Balanced Champion (teks kuat, dekat, rating 4.9/85 rev, 140 orders)
        // 2: Reliable Local Expert (teks kuat, cukup dekat, 4.85/55 rev, 90 orders)
        // 3: Cold-Start Lucky 5-Star (teks sedang, sedang, 5.0/1 rev, 1 order) -> harus di bawah #1 & #2
        // 4: Nearby Low-Quality (teks lemah, paling dekat 0.4km, rating 3.4/18 rev, 6 orders)
        // 5: Newly Created Zero-Review Exact Match (teks kuat, dekat, 0/0 rev, 0 orders)
        // 6: Popular Far Veteran (teks sedang, agak jauh, 4.75/120 rev, 210 orders)
        // 7: Decent All-Rounder (teks sedang, dekat, 4.65/24 rev, 32 orders)
        // 8: Mediocre Keyword Stuffing (teks sangat kuat, jauh, rating 3.2/30 rev, 5 orders)
        // 9: Recent Fresh Listing Low Match (created paling baru #10, teks lemah, 0 rev)
        // 10: Average Mid-Tier (teks cukup, jarak sedang, 4.3/12 rev, 18 orders)
        $archetypes = [
            ['id' => 1, 'text' => 1.85, 'dist_frac' => 0.12, 'rating' => 4.90, 'reviews' => 85,  'orders' => 140, 'created' => 3,  'grade_full' => 3.0, 'grade_text' => 3.0, 'grade_loc' => 3.0, 'grade_browse' => 3.0],
            ['id' => 2, 'text' => 1.70, 'dist_frac' => 0.22, 'rating' => 4.85, 'reviews' => 55,  'orders' => 90,  'created' => 4,  'grade_full' => 3.0, 'grade_text' => 3.0, 'grade_loc' => 3.0, 'grade_browse' => 3.0],
            ['id' => 6, 'text' => 1.35, 'dist_frac' => 0.45, 'rating' => 4.75, 'reviews' => 120, 'orders' => 210, 'created' => 2,  'grade_full' => 2.5, 'grade_text' => 2.5, 'grade_loc' => 2.5, 'grade_browse' => 3.0],
            ['id' => 7, 'text' => 1.40, 'dist_frac' => 0.25, 'rating' => 4.65, 'reviews' => 24,  'orders' => 32,  'created' => 6,  'grade_full' => 2.5, 'grade_text' => 2.2, 'grade_loc' => 2.6, 'grade_browse' => 2.2],
            ['id' => 3, 'text' => 1.25, 'dist_frac' => 0.48, 'rating' => 5.00, 'reviews' => 1,   'orders' => 1,   'created' => 8,  'grade_full' => 1.6, 'grade_text' => 1.6, 'grade_loc' => 1.8, 'grade_browse' => 1.5],
            ['id' => 10,'text' => 1.10, 'dist_frac' => 0.40, 'rating' => 4.30, 'reviews' => 12,  'orders' => 18,  'created' => 5,  'grade_full' => 1.5, 'grade_text' => 1.5, 'grade_loc' => 1.9, 'grade_browse' => 1.8],
            ['id' => 5, 'text' => 1.65, 'dist_frac' => 0.28, 'rating' => 0.00, 'reviews' => 0,   'orders' => 0,   'created' => 9,  'grade_full' => 1.4, 'grade_text' => 1.4, 'grade_loc' => 1.5, 'grade_browse' => 0.8],
            ['id' => 8, 'text' => 2.00, 'dist_frac' => 0.82, 'rating' => 3.20, 'reviews' => 30,  'orders' => 5,   'created' => 1,  'grade_full' => 1.0, 'grade_text' => 1.2, 'grade_loc' => 0.5, 'grade_browse' => 0.5],
            ['id' => 4, 'text' => 0.55, 'dist_frac' => 0.04, 'rating' => 3.40, 'reviews' => 18,  'orders' => 6,   'created' => 7,  'grade_full' => 0.8, 'grade_text' => 0.5, 'grade_loc' => 1.4, 'grade_browse' => 0.6],
            ['id' => 9, 'text' => 0.45, 'dist_frac' => 0.70, 'rating' => 0.00, 'reviews' => 0,   'orders' => 0,   'created' => 10, 'grade_full' => 0.2, 'grade_text' => 0.2, 'grade_loc' => 0.3, 'grade_browse' => 0.2],
        ];

        $dataset = [];
        foreach ($scenarios as $sIdx => $sc) {
            $cands = [];
            foreach ($archetypes as $a) {
                $jitter = (($sIdx % 3) - 1) * 0.03;
                $gradeKey = match (true) {
                    $sc['has_search'] && $sc['has_location'] => 'grade_full',
                    $sc['has_search'] => 'grade_text',
                    $sc['has_location'] => 'grade_loc',
                    default => 'grade_browse',
                };

                $cands[] = [
                    'id' => $a['id'],
                    'text_score' => round(max(0.2, $a['text'] + $jitter), 3),
                    'distance_km' => round(max(0.2, $a['dist_frac'] * $sc['radius_km']), 2),
                    'rating_avg' => $a['rating'],
                    'total_reviews' => $a['reviews'],
                    'total_completed_orders' => $a['orders'],
                    'created_order' => $a['created'],
                    'ideal_grade' => $a[$gradeKey],
                ];
            }

            $dataset[] = array_merge($sc, ['candidates' => $cands]);
        }

        return $dataset;
    }
}
