<?php

namespace App\Console\Commands;

use App\Services\ServiceRankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Evaluasi komprehensif algoritma Haversine Formula & Bounding Box Pre-Filtering
 * mengacu langsung pada dua jurnal rujukan:
 * - Jovanovic, Lazovic & Minic (2015) [624-628.pdf]: Akurasi Haversine vs Great Circle
 *   serta perbandingan waktu eksekusi SQL (Code 1-4: non-bbox vs bbox, indexed vs non-indexed, stored procedure).
 * - Pandey dkk. (2021) [s41019-020-00147-9.pdf]: Paradigma Filter-and-Refine, False Drops Ratio,
 *   Pruning Efficiency, serta distorsi Planar Euclidean vs Spherical Geometry.
 */
class EvaluateHaversineBoundingBox extends Command
{
    protected $signature = 'spatial:evaluate
        {--rows=50000 : Jumlah baris maksimum pada tabel uji terisolasi (default 50000)}
        {--iterations=7 : Jumlah pengulangan per variasi query untuk median/rata-rata}
        {--out=proyek3/haversine & bounding box/haversine_evaluation_results.json : Path output JSON}';

    protected $description = 'Menjalankan benchmark akurasi geodesik, pruning/false-drops, dan kecepatan query Haversine + Bounding Box (MySQL)';

    private const BENCH_TABLE = 'bench_spatial_services';
    private const BENCH_PROC = 'bench_sp_haversine_bbox';

    public function handle(ServiceRankingService $rankingService): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Command spatial:evaluate membutuhkan koneksi MySQL untuk menguji index B-Tree & Stored Procedure.');

            return self::FAILURE;
        }

        $maxRows = max(5000, (int) $this->option('rows'));
        $iterations = max(3, (int) $this->option('iterations'));

        $this->info('=== EVALUASI ALGORITMA HAVERSINE & BOUNDING BOX ===');

        $geodesicAccuracy = $this->runGeodesicAccuracyComparison();
        $planarDistortion = $this->runPlanarVsSphericalDistortion();

        $filterAndRefine = [];
        $sqlBenchmarks = [];

        try {
            // Skala 1: N = 5.000 (meniru skala > 5.000 record pada Jovanovic dkk., 2015)
            $this->prepareSpatialTable(5000);
            $sqlBenchmarks['n_5000'] = $this->runSqlQueryBenchmarks($rankingService, 5000, $iterations);
            $filterAndRefine['n_5000'] = $this->runFilterAndRefineMetrics($rankingService, 5000);

            // Skala 2: N = maxRows (default 50.000, meniru uji variasi kardinalitas & selektivitas Pandey dkk., 2021)
            $this->prepareSpatialTable($maxRows);
            $sqlBenchmarks['n_' . $maxRows] = $this->runSqlQueryBenchmarks($rankingService, $maxRows, $iterations);
            $filterAndRefine['n_' . $maxRows] = $this->runFilterAndRefineMetrics($rankingService, $maxRows);
        } finally {
            DB::statement('DROP PROCEDURE IF EXISTS `' . self::BENCH_PROC . '`');
            DB::statement('DROP TABLE IF EXISTS `' . self::BENCH_TABLE . '`');
        }

        $report = [
            'generated_at' => now()->toIso8601String(),
            'mysql_version' => DB::selectOne('SELECT VERSION() AS v')->v ?? '-',
            'earth_radius_findservices_km' => ServiceRankingService::EARTH_RADIUS_KM,
            'iterations_per_query' => $iterations,
            'geodesic_accuracy_jovanovic_2015' => $geodesicAccuracy,
            'planar_vs_spherical_distortion_pandey_2021' => $planarDistortion,
            'filter_and_refine_pandey_2021' => $filterAndRefine,
            'sql_execution_benchmarks_jovanovic_2015' => $sqlBenchmarks,
        ];

        $outPath = base_path((string) $this->option('out'));
        File::ensureDirectoryExists(dirname($outPath));
        File::put($outPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Hasil evaluasi Haversine & Bounding Box tersimpan di: {$outPath}");

        return self::SUCCESS;
    }

    /**
     * Menguji 6 pasangan koordinat Belgrade asli dari Tabel Examples 1-6 Jovanovic dkk. (2015) hlm. 626-627
     * serta 3 pasangan koordinat lokal FindServices.
     */
    private function runGeodesicAccuracyComparison(): array
    {
        $examples = [
            ['label' => 'Ex 1: Slavija <-> 261 Kumodraska', 'lat1' => 44.8025144, 'lon1' => 20.46637058, 'lat2' => 44.75934854, 'lon2' => 20.49657059, 'vincenty_m' => 5359.439, 'paper_hav_m' => 5359.086],
            ['label' => 'Ex 2: Slavija <-> 32 Danijelova', 'lat1' => 44.8025144, 'lon1' => 20.46637058, 'lat2' => 44.78217773, 'lon2' => 20.47881603, 'vincenty_m' => 2465.224, 'paper_hav_m' => 2465.385],
            ['label' => 'Ex 3: Slavija <-> 7 Dusana Popovica', 'lat1' => 44.8025144, 'lon1' => 20.46637058, 'lat2' => 44.79060716, 'lon2' => 20.51792264, 'vincenty_m' => 4288.330, 'paper_hav_m' => 4277.791],
            ['label' => 'Ex 4: 32 Danijelova <-> 261 Kumodraska', 'lat1' => 44.78217773, 'lon1' => 20.47881603, 'lat2' => 44.75934854, 'lon2' => 20.49657059, 'vincenty_m' => 2900.245, 'paper_hav_m' => 2899.706],
            ['label' => 'Ex 5: 32 Danijelova <-> 7 Dusana Popovica', 'lat1' => 44.78217773, 'lon1' => 20.47881603, 'lat2' => 44.79060716, 'lon2' => 20.51792264, 'vincenty_m' => 3233.526, 'paper_hav_m' => 3225.458],
            ['label' => 'Ex 6: 261 Kumodraska <-> 7 Dusana Popovica', 'lat1' => 44.75934854, 'lon1' => 20.49657059, 'lat2' => 44.79060716, 'lon2' => 20.51792264, 'vincenty_m' => 3863.032, 'paper_hav_m' => 3862.879],
        ];

        $rows = [];
        foreach ($examples as $ex) {
            // Gunakan R = 6378 km seperti Jovanovic Sec 3.3, plus evaluasi R = 6371 km (FindServices) via MySQL SQL
            $sqlRow = DB::selectOne(
                'SELECT
                    (2 * 6378000 * ASIN(SQRT(POW(SIN((RADIANS(?) - RADIANS(?))/2), 2) + COS(RADIANS(?)) * COS(RADIANS(?)) * POW(SIN((RADIANS(?) - RADIANS(?))/2), 2)))) AS hav_6378_m,
                    (2 * 6371000 * ASIN(SQRT(POW(SIN((RADIANS(?) - RADIANS(?))/2), 2) + COS(RADIANS(?)) * COS(RADIANS(?)) * POW(SIN((RADIANS(?) - RADIANS(?))/2), 2)))) AS hav_6371_m,
                    (6378000 * ACOS(LEAST(1.0, COS(RADIANS(?)) * COS(RADIANS(?)) * COS(RADIANS(?) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(?))))) AS gc_6378_m',
                [
                    $ex['lat2'], $ex['lat1'], $ex['lat1'], $ex['lat2'], $ex['lon2'], $ex['lon1'],
                    $ex['lat2'], $ex['lat1'], $ex['lat1'], $ex['lat2'], $ex['lon2'], $ex['lon1'],
                    $ex['lat1'], $ex['lat2'], $ex['lon2'], $ex['lon1'], $ex['lat1'], $ex['lat2'],
                ]
            );

            $rows[] = [
                'pair' => $ex['label'],
                'vincenty_ref_m' => $ex['vincenty_m'],
                'sql_haversine_6378_m' => round((float) $sqlRow->hav_6378_m, 3),
                'sql_great_circle_6378_m' => round((float) $sqlRow->gc_6378_m, 3),
                'sql_haversine_6371_m' => round((float) $sqlRow->hav_6371_m, 3),
                'diff_vs_vincenty_6378_m' => round(abs((float) $sqlRow->hav_6378_m - $ex['vincenty_m']), 3),
                'diff_pct_6371_vs_vincenty' => round((abs((float) $sqlRow->hav_6371_m - $ex['vincenty_m']) / $ex['vincenty_m']) * 100, 3),
            ];
        }

        // Uji titik identik (0 meter) pada MySQL untuk memastikan anti-NaN
        $zeroCheck = DB::selectOne(
            'SELECT (2 * 6371 * ASIN(SQRT(CASE WHEN (POW(SIN((RADIANS(-6.9175) - RADIANS(-6.9175))/2), 2) + COS(RADIANS(-6.9175)) * COS(RADIANS(-6.9175)) * POW(SIN((RADIANS(107.6191) - RADIANS(107.6191))/2), 2)) > 1.0 THEN 1.0 ELSE (POW(SIN((RADIANS(-6.9175) - RADIANS(-6.9175))/2), 2) + COS(RADIANS(-6.9175)) * COS(RADIANS(-6.9175)) * POW(SIN((RADIANS(107.6191) - RADIANS(107.6191))/2), 2)) END))) AS zero_km'
        );

        return [
            'belgrade_pairs' => $rows,
            'identical_point_distance_km' => (float) $zeroCheck->zero_km,
        ];
    }

    /**
     * Membandingkan distorsi Euclidean datar vs Haversine bola pada lintang ekuator (Bandung)
     * dan lintang tinggi (mengilustrasikan argumen Pandey dkk., 2021 Bagian 2.2).
     */
    private function runPlanarVsSphericalDistortion(): array
    {
        $cases = [
            ['label' => 'Bandung Timur-Barat (delta_lon = 0.09 deg)', 'lat1' => -6.9175, 'lon1' => 107.5741, 'lat2' => -6.9175, 'lon2' => 107.6641],
            ['label' => 'Jakarta Utara-Selatan (delta_lat = 0.09 deg)', 'lat1' => -6.1500, 'lon1' => 106.8166, 'lat2' => -6.2400, 'lon2' => 106.8166],
            ['label' => 'Lintang Tinggi 60 deg LU (Oslo, delta_lon = 0.09 deg)', 'lat1' => 59.9139, 'lon1' => 10.7000, 'lat2' => 59.9139, 'lon2' => 10.7900],
        ];

        $out = [];
        foreach ($cases as $c) {
            $dLat = deg2rad($c['lat2'] - $c['lat1']);
            $dLon = deg2rad($c['lon2'] - $c['lon1']);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($c['lat1'])) * cos(deg2rad($c['lat2'])) * (sin($dLon / 2) ** 2);
            $haversineKm = 2.0 * ServiceRankingService::EARTH_RADIUS_KM * asin(sqrt($a));

            // Jarak Euclidean naif pada koordinat derajat lalu dikali konversi ekuator 111.32 km/deg
            $naiveDeg = sqrt(($c['lat2'] - $c['lat1']) ** 2 + ($c['lon2'] - $c['lon1']) ** 2);
            $naivePlanarKm = $naiveDeg * 111.32;
            $errorPct = $haversineKm > 0 ? abs($naivePlanarKm - $haversineKm) / $haversineKm * 100.0 : 0.0;

            $out[] = [
                'case' => $c['label'],
                'raw_euclidean_deg' => round($naiveDeg, 5),
                'naive_planar_equatorial_km' => round($naivePlanarKm, 3),
                'haversine_spherical_km' => round($haversineKm, 3),
                'naive_planar_error_pct' => round($errorPct, 2),
            ];
        }

        return $out;
    }

    private function prepareSpatialTable(int $rows): void
    {
        DB::statement('DROP PROCEDURE IF EXISTS `' . self::BENCH_PROC . '`');
        DB::statement('DROP TABLE IF EXISTS `' . self::BENCH_TABLE . '`');

        DB::statement('CREATE TABLE `' . self::BENCH_TABLE . '` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `status` ENUM(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
            `latitude` DECIMAL(10, 8) NOT NULL,
            `longitude` DECIMAL(11, 8) NOT NULL
        ) ENGINE=InnoDB');

        // Sebar koordinat realistis di sekitar Pulau Jawa (radius +/- 1.5 deg ~165 km dari Bandung)
        mt_srand(424242);
        $chunkSize = 1000;
        for ($offset = 0; $offset < $rows; $offset += $chunkSize) {
            $batch = [];
            $upper = min($chunkSize, $rows - $offset);
            for ($i = 0; $i < $upper; $i++) {
                // 30% klaster Bandung/Jakarta (agar ada kandidat dekat), 70% menyebar di Jawa
                if (($offset + $i) % 10 < 3) {
                    $lat = -6.9175 + (mt_rand(-2200, 2200) / 10000.0); // +/- 0.22 deg (~24 km)
                    $lng = 107.6191 + (mt_rand(-2200, 2200) / 10000.0);
                } else {
                    $lat = -6.9175 + (mt_rand(-15000, 15000) / 10000.0); // +/- 1.5 deg (~166 km)
                    $lng = 107.6191 + (mt_rand(-25000, 25000) / 10000.0);
                }

                $batch[] = [
                    'status' => ($offset + $i) % 10 === 9 ? 'inactive' : 'active',
                    'latitude' => round($lat, 8),
                    'longitude' => round($lng, 8),
                ];
            }
            DB::table(self::BENCH_TABLE)->insert($batch);
        }

        // Stored procedure meniru Code 4 Jovanovic dkk. (2015) hlm. 628
        DB::unprepared('
            CREATE PROCEDURE `' . self::BENCH_PROC . '`(IN orig_lat DOUBLE, IN orig_lon DOUBLE, IN rad_km DOUBLE, IN min_lat DOUBLE, IN max_lat DOUBLE, IN min_lon DOUBLE, IN max_lon DOUBLE)
            BEGIN
                SELECT id,
                    (2 * 6371 * ASIN(SQRT(
                        POW(SIN((RADIANS(latitude) - RADIANS(orig_lat)) / 2), 2) +
                        COS(RADIANS(orig_lat)) * COS(RADIANS(latitude)) *
                        POW(SIN((RADIANS(longitude) - RADIANS(orig_lon)) / 2), 2)
                    ))) AS distance
                FROM `' . self::BENCH_TABLE . '`
                WHERE status = \'active\'
                  AND latitude BETWEEN min_lat AND max_lat
                  AND longitude BETWEEN min_lon AND max_lon
                HAVING distance <= rad_km
                ORDER BY distance ASC;
            END
        ');
    }

    /**
     * Mengukur rasio False Drops & Pruning Efficiency per Pandey dkk. (2021) Bagian 7.1.
     */
    private function runFilterAndRefineMetrics(ServiceRankingService $rankingService, int $totalRows): array
    {
        $centerLat = -6.9175;
        $centerLng = 107.6191;
        $radii = [1.0, 5.0, 10.0, 25.0];
        $metrics = [];

        foreach ($radii as $r) {
            $box = $rankingService->computeBoundingBox($centerLat, $centerLng, $r);

            $bboxCandidates = (int) DB::table(self::BENCH_TABLE)
                ->where('status', 'active')
                ->whereBetween('latitude', [$box['min_lat'], $box['max_lat']])
                ->whereBetween('longitude', [$box['min_lng'], $box['max_lng']])
                ->count();

            $hitRow = DB::selectOne(
                'SELECT COUNT(*) AS hits FROM (
                    SELECT (2 * 6371 * ASIN(SQRT(
                        POW(SIN((RADIANS(latitude) - RADIANS(?)) / 2), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
                        POW(SIN((RADIANS(longitude) - RADIANS(?)) / 2), 2)
                    ))) AS distance
                    FROM `' . self::BENCH_TABLE . '`
                    WHERE status = \'active\'
                      AND latitude BETWEEN ? AND ?
                      AND longitude BETWEEN ? AND ?
                    HAVING distance <= ?
                ) AS refined',
                [$centerLat, $centerLat, $centerLng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $r]
            );
            $hits = (int) ($hitRow->hits ?? 0);
            $falseDrops = max(0, $bboxCandidates - $hits);

            $metrics[] = [
                'radius_km' => $r,
                'total_rows' => $totalRows,
                'bbox_candidates' => $bboxCandidates,
                'candidate_hits' => $hits,
                'false_drops' => $falseDrops,
                'false_drop_ratio' => $hits > 0 ? round($falseDrops / $hits, 4) : 0.0,
                'pruning_efficiency_pct' => round(((($totalRows - $bboxCandidates) / $totalRows) * 100), 2),
            ];
        }

        return $metrics;
    }

    /**
     * Benchmark waktu eksekusi SQL (Code 1-4 Jovanovic dkk., 2015) sebelum & sesudah penambahan index.
     */
    private function runSqlQueryBenchmarks(ServiceRankingService $rankingService, int $totalRows, int $iterations): array
    {
        $lat = -6.9175;
        $lng = 107.6191;
        $radius = 10.0;
        $box = $rankingService->computeBoundingBox($lat, $lng, $radius);

        $havFormula = '(2 * 6371 * ASIN(SQRT(POW(SIN((RADIANS(latitude) - RADIANS(?)) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(latitude)) * POW(SIN((RADIANS(longitude) - RADIANS(?)) / 2), 2))))';

        // 1. Tanpa Index B-Tree: uji Code 1 (tanpa Bounding Box) dan Code 2 (Bounding Box tanpa index)
        $sqlNoBox = "SELECT id, {$havFormula} AS distance FROM `" . self::BENCH_TABLE . "` WHERE status = 'active' HAVING distance <= ? ORDER BY distance ASC";
        $sqlWithBox = "SELECT id, {$havFormula} AS distance FROM `" . self::BENCH_TABLE . "` WHERE status = 'active' AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ? HAVING distance <= ? ORDER BY distance ASC";

        $timeNoBoxNoIdx = $this->measureAverageMs(fn () => DB::select($sqlNoBox, [$lat, $lat, $lng, $radius]), $iterations);
        $timeBoxNoIdx = $this->measureAverageMs(fn () => DB::select($sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]), $iterations);

        $explainNoBox = DB::selectOne('EXPLAIN ' . $sqlNoBox, [$lat, $lat, $lng, $radius]);

        // 2. Tambahkan composite index (status, latitude, longitude) seperti di migrasi FindServices
        DB::statement('ALTER TABLE `' . self::BENCH_TABLE . '` ADD INDEX `bench_status_lat_lng_idx` (`status`, `latitude`, `longitude`)');

        $timeBoxIndexed = $this->measureAverageMs(fn () => DB::select($sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]), $iterations);
        $timeProcIndexed = $this->measureAverageMs(
            fn () => DB::select('CALL `' . self::BENCH_PROC . '` (?, ?, ?, ?, ?, ?, ?)', [$lat, $lng, $radius, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng']]),
            $iterations
        );

        $explainBoxIndexed = DB::selectOne('EXPLAIN ' . $sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]);

        // EXPLAIN ANALYZE untuk metrik actual rows & execution time MySQL 8
        $analyzeNoBox = $this->extractExplainAnalyze('EXPLAIN ANALYZE ' . $sqlNoBox, [$lat, $lat, $lng, $radius]);
        $analyzeBoxIdx = $this->extractExplainAnalyze('EXPLAIN ANALYZE ' . $sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]);

        $speedupVsNoBox = $timeBoxIndexed > 0 ? round($timeNoBoxNoIdx / $timeBoxIndexed, 2) : 0.0;
        $reductionPct = $timeNoBoxNoIdx > 0 ? round((($timeNoBoxNoIdx - $timeBoxIndexed) / $timeNoBoxNoIdx) * 100, 2) : 0.0;

        return [
            'rows' => $totalRows,
            'radius_km' => $radius,
            'code1_no_bbox_no_index_ms' => $timeNoBoxNoIdx,
            'code2_bbox_no_index_ms' => $timeBoxNoIdx,
            'code2_bbox_with_index_ms' => $timeBoxIndexed,
            'code4_stored_proc_with_index_ms' => $timeProcIndexed,
            'speedup_indexed_bbox_vs_fullscan' => $speedupVsNoBox,
            'time_reduction_pct' => $reductionPct,
            'explain_no_bbox' => [
                'type' => $explainNoBox->type ?? null,
                'key' => $explainNoBox->key ?? null,
                'estimated_rows' => $explainNoBox->rows ?? null,
            ],
            'explain_bbox_indexed' => [
                'type' => $explainBoxIndexed->type ?? null,
                'key' => $explainBoxIndexed->key ?? null,
                'estimated_rows' => $explainBoxIndexed->rows ?? null,
            ],
            'explain_analyze_no_bbox' => $analyzeNoBox,
            'explain_analyze_bbox_indexed' => $analyzeBoxIdx,
        ];
    }

    private function measureAverageMs(callable $fn, int $iterations): float
    {
        // 1 warm-up agar buffer pool & statement cache terisi
        $fn();

        $samples = [];
        for ($i = 0; $i < $iterations; $i++) {
            $t0 = hrtime(true);
            $fn();
            $samples[] = (hrtime(true) - $t0) / 1_000_000.0;
        }

        return round(array_sum($samples) / count($samples), 3);
    }

    private function extractExplainAnalyze(string $sql, array $bindings): ?string
    {
        try {
            $row = DB::selectOne($sql, $bindings);
            if (!$row) {
                return null;
            }
            $vals = array_values((array) $row);

            return isset($vals[0]) ? trim((string) $vals[0]) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
