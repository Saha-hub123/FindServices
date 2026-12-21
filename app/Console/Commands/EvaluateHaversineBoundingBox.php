<?php

namespace App\Console\Commands;

use App\Services\ServiceRankingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Benchmark perbandingan performa Haversine Formula tanpa Bounding Box vs
 * Bounding Box (tanpa indeks) vs Bounding Box dengan indeks numerik standar
 * (status, latitude, longitude) pada MySQL.
 *
 * Mengacu pada perbandingan eksekusi SQL Haversine tanpa vs dengan Bounding Box
 * pada Jovanovic, Lazovic & Minic (2015) [SYNTHESIS 2015, hlm. 624-628] serta
 * skema dua tahap filter-and-refine (Pandey dkk., 2021) sesuai Bab 2.3 FindServices.
 */
class EvaluateHaversineBoundingBox extends Command
{
    protected $signature = 'spatial:evaluate
        {--scales=5000,50000,200000 : Daftar skala jumlah baris tabel uji (pisahkan koma)}
        {--radii=1,5,10,25 : Daftar radius pencarian dalam km (pisahkan koma)}
        {--iterations=7 : Jumlah pengulangan per variasi kueri (setelah 1 warm-up)}
        {--out=storage/app/haversine_benchmark_results.json : Path output JSON hasil benchmark}
        {--report=storage/app/haversine_benchmark_report.md : Path output Markdown laporan benchmark}';

    protected $description = 'Menjalankan benchmark waktu eksekusi Haversine Formula dan Bounding Box Pre-Filtering pada MySQL';

    private const BENCH_TABLE = 'bench_spatial_services';
    private const CENTER_LAT = -6.9175;
    private const CENTER_LNG = 107.6191;

    public function handle(ServiceRankingService $rankingService): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Command spatial:evaluate hanya mendukung driver MySQL.');

            return self::FAILURE;
        }

        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        DB::disableQueryLog();

        $scales = array_values(array_filter(
            array_map(static fn (string $v): int => max(1000, (int) trim($v)), explode(',', (string) $this->option('scales')))
        ));
        $radii = array_values(array_filter(
            array_map(static fn (string $v): float => max(0.5, (float) trim($v)), explode(',', (string) $this->option('radii')))
        ));
        $iterations = max(1, (int) $this->option('iterations'));

        $version = DB::selectOne('SELECT VERSION() AS v')->v ?? '-';
        $this->info("MySQL Version: {$version} | Skala: " . implode(', ', $scales) . ' baris | Radius: ' . implode(', ', $radii) . " km | Pengulangan: {$iterations}x");

        $allResults = [];
        $scaleSummaries = [];

        try {
            foreach ($scales as $totalRows) {
                $this->info('');
                $this->info('Menyiapkan tabel uji terisolasi (' . number_format($totalRows, 0, ',', '.') . ' baris) tanpa menyentuh tabel services asli...');
                $loadSec = $this->prepareSpatialTable($totalRows);
                $this->line("  Data dimuat dalam {$loadSec} detik.");

                $scaleRows = $this->benchmarkScale($rankingService, $totalRows, $radii, $iterations);
                $allResults = array_merge($allResults, $scaleRows);
                $scaleSummaries[] = $this->summarizeScale($totalRows, $scaleRows);
            }
        } finally {
            DB::statement('DROP TABLE IF EXISTS `' . self::BENCH_TABLE . '`');
        }

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'environment' => [
                'mysql_version' => $version,
                'php_version' => PHP_VERSION,
                'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
            ],
            'config' => [
                'scales' => $scales,
                'radii_km' => $radii,
                'iterations_per_query' => $iterations,
                'warmup_runs' => 1,
                'center_point' => [
                    'label' => 'Kota Bandung',
                    'latitude' => self::CENTER_LAT,
                    'longitude' => self::CENTER_LNG,
                ],
                'earth_radius_km' => ServiceRankingService::EARTH_RADIUS_KM,
            ],
            'scale_summaries' => $scaleSummaries,
            'details' => $allResults,
        ];

        $jsonPath = base_path((string) $this->option('out'));
        $reportPath = base_path((string) $this->option('report'));

        File::ensureDirectoryExists(dirname($jsonPath));
        File::put($jsonPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        File::ensureDirectoryExists(dirname($reportPath));
        $this->writeMarkdownReport($reportPath, $payload);

        $this->renderSummary($allResults, $reportPath, $jsonPath);

        return self::SUCCESS;
    }

    /**
     * Membuat tabel uji sementara berisi koordinat realistis layanan di sekitar Bandung dan Pulau Jawa.
     */
    private function prepareSpatialTable(int $totalRows): float
    {
        $t0 = hrtime(true);

        DB::statement('DROP TABLE IF EXISTS `' . self::BENCH_TABLE . '`');
        DB::statement('CREATE TABLE `' . self::BENCH_TABLE . '` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `status` ENUM(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
            `latitude` DECIMAL(10, 8) NOT NULL,
            `longitude` DECIMAL(11, 8) NOT NULL
        ) ENGINE=InnoDB');

        mt_srand(424242);
        $chunkSize = 2000;

        DB::beginTransaction();
        try {
            for ($offset = 0; $offset < $totalRows; $offset += $chunkSize) {
                $batch = [];
                $upper = min($chunkSize, $totalRows - $offset);
                for ($i = 0; $i < $upper; $i++) {
                    // 30% terkonsentrasi di sekitar Bandung (+/- 0,22 deg ~24 km), 70% tersebar di Pulau Jawa
                    if (($offset + $i) % 10 < 3) {
                        $lat = self::CENTER_LAT + (mt_rand(-2200, 2200) / 10000.0);
                        $lng = self::CENTER_LNG + (mt_rand(-2200, 2200) / 10000.0);
                    } else {
                        $lat = self::CENTER_LAT + (mt_rand(-15000, 15000) / 10000.0);
                        $lng = self::CENTER_LNG + (mt_rand(-25000, 25000) / 10000.0);
                    }

                    $batch[] = [
                        'status' => ($offset + $i) % 10 === 9 ? 'inactive' : 'active',
                        'latitude' => round($lat, 8),
                        'longitude' => round($lng, 8),
                    ];
                }
                DB::table(self::BENCH_TABLE)->insert($batch);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        DB::statement('ANALYZE TABLE `' . self::BENCH_TABLE . '`');

        return round((hrtime(true) - $t0) / 1e9, 2);
    }

    /**
     * Mengukur 3 konfigurasi kueri untuk seluruh radius pada 1 skala jumlah baris:
     * 1) Haversine tanpa Bounding Box (baseline)
     * 2) Haversine + Bounding Box tanpa indeks koordinat
     * 3) Haversine + Bounding Box + indeks numerik standar (status, latitude, longitude)
     *
     * @param  list<float>  $radii
     * @return list<array<string, mixed>>
     */
    private function benchmarkScale(ServiceRankingService $rankingService, int $totalRows, array $radii, int $iterations): array
    {
        $lat = self::CENTER_LAT;
        $lng = self::CENTER_LNG;
        $havExpr = $this->haversineSql();

        $sqlNoBox = "SELECT id, {$havExpr} AS distance FROM `" . self::BENCH_TABLE . "` WHERE status = 'active' HAVING distance <= ? ORDER BY distance ASC";
        $sqlWithBox = "SELECT id, {$havExpr} AS distance FROM `" . self::BENCH_TABLE . "` WHERE status = 'active' AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ? HAVING distance <= ? ORDER BY distance ASC";

        $activeRows = (int) DB::table(self::BENCH_TABLE)->where('status', 'active')->count();
        $perRadius = [];

        // Tahap A: sebelum indeks (Tanpa Bounding Box & Bounding Box Tanpa Indeks)
        foreach ($radii as $radius) {
            $box = $rankingService->computeBoundingBox($lat, $lng, $radius);

            [$noBoxMs, $noBoxCount] = $this->measureQuery(
                fn () => DB::select($sqlNoBox, [$lat, $lat, $lng, $radius]),
                $iterations
            );

            [$bboxNoIdxMs, $bboxNoIdxCount] = $this->measureQuery(
                fn () => DB::select($sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]),
                $iterations
            );

            $bboxCandidates = (int) DB::table(self::BENCH_TABLE)
                ->where('status', 'active')
                ->whereBetween('latitude', [$box['min_lat'], $box['max_lat']])
                ->whereBetween('longitude', [$box['min_lng'], $box['max_lng']])
                ->count();

            $perRadius[(string) $radius] = [
                'total_rows' => $totalRows,
                'active_rows' => $activeRows,
                'radius_km' => $radius,
                'box' => $box,
                'no_bbox_ms' => $noBoxMs,
                'bbox_no_index_ms' => $bboxNoIdxMs,
                'no_bbox_rows' => $noBoxCount,
                'bbox_no_index_rows' => $bboxNoIdxCount,
                'bbox_candidates' => $bboxCandidates,
            ];
        }

        // Tahap B: tambahkan indeks numerik standar (status, latitude, longitude) sesuai migrasi FindServices
        DB::statement('ALTER TABLE `' . self::BENCH_TABLE . '` ADD INDEX `bench_status_lat_lng_idx` (`status`, `latitude`, `longitude`)');
        DB::statement('ANALYZE TABLE `' . self::BENCH_TABLE . '`');

        $rows = [];
        foreach ($radii as $radius) {
            $rec = $perRadius[(string) $radius];
            $box = $rec['box'];

            [$bboxIdxMs, $bboxIdxCount] = $this->measureQuery(
                fn () => DB::select($sqlWithBox, [$lat, $lat, $lng, $box['min_lat'], $box['max_lat'], $box['min_lng'], $box['max_lng'], $radius]),
                $iterations
            );

            $noBoxMs = $rec['no_bbox_ms'];
            $bboxNoIdxMs = $rec['bbox_no_index_ms'];
            $bboxCandidates = $rec['bbox_candidates'];
            $hits = $bboxIdxCount;
            $cornerExcluded = max(0, $bboxCandidates - $hits);
            $filteredOutPct = round((($totalRows - $bboxCandidates) / $totalRows) * 100, 2);
            $exactMatch = ($rec['no_bbox_rows'] === $rec['bbox_no_index_rows']) && ($rec['no_bbox_rows'] === $hits);

            $rows[] = [
                'total_rows' => $totalRows,
                'active_rows' => $activeRows,
                'radius_km' => $radius,
                'no_bbox_ms' => $noBoxMs,
                'bbox_no_index_ms' => $bboxNoIdxMs,
                'bbox_indexed_ms' => $bboxIdxMs,
                'diff_no_index_ms' => round($noBoxMs - $bboxNoIdxMs, 2),
                'speedup_no_index_x' => $bboxNoIdxMs > 0 ? round($noBoxMs / $bboxNoIdxMs, 2) : 0.0,
                'diff_indexed_ms' => round($noBoxMs - $bboxIdxMs, 2),
                'speedup_indexed_x' => $bboxIdxMs > 0 ? round($noBoxMs / $bboxIdxMs, 2) : 0.0,
                'bbox_candidates' => $bboxCandidates,
                'within_radius_rows' => $hits,
                'corner_excluded_rows' => $cornerExcluded,
                'bbox_filtered_out_pct' => $filteredOutPct,
                'exact_result_match' => $exactMatch,
            ];

            $this->line(sprintf(
                '  [N=%7s | r=%2skm] Tanpa BBox: %7.2f ms | BBox (Tanpa Idx): %7.2f ms | BBox + Indeks: %6.2f ms (%.2fx) | BBox: %6d -> Hasil: %5d',
                number_format($totalRows, 0, ',', '.'),
                (string) $radius,
                $noBoxMs,
                $bboxNoIdxMs,
                $bboxIdxMs,
                $bboxIdxMs > 0 ? $noBoxMs / $bboxIdxMs : 0.0,
                $bboxCandidates,
                $hits
            ));
        }

        return $rows;
    }

    /**
     * Rumus SQL Haversine sesuai Persamaan Bab 2.3 (R = 6.371 km) dengan pembatasan domain [0, 1].
     */
    private function haversineSql(): string
    {
        return '(2 * ' . ServiceRankingService::EARTH_RADIUS_KM . ' * ASIN(SQRT(LEAST(1.0, GREATEST(0.0, '
            . 'POW(SIN((RADIANS(latitude) - RADIANS(?)) / 2), 2) + '
            . 'COS(RADIANS(?)) * COS(RADIANS(latitude)) * '
            . 'POW(SIN((RADIANS(longitude) - RADIANS(?)) / 2), 2))))))';
    }

    /**
     * @return array{0: float, 1: int}
     */
    private function measureQuery(callable $fn, int $iterations): array
    {
        // 1 warm-up agar cache halaman & statement stabil
        $warm = $fn();
        $rowCount = is_array($warm) ? count($warm) : 0;

        $totalMs = 0.0;
        for ($i = 0; $i < $iterations; $i++) {
            $t0 = hrtime(true);
            $res = $fn();
            $totalMs += (hrtime(true) - $t0) / 1_000_000.0;
            $rowCount = is_array($res) ? count($res) : $rowCount;
        }

        return [round($totalMs / $iterations, 2), $rowCount];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summarizeScale(int $totalRows, array $rows): array
    {
        $n = count($rows);
        $avgNoBox = array_sum(array_column($rows, 'no_bbox_ms')) / $n;
        $avgBBoxNoIdx = array_sum(array_column($rows, 'bbox_no_index_ms')) / $n;
        $avgBBoxIdx = array_sum(array_column($rows, 'bbox_indexed_ms')) / $n;

        return [
            'total_rows' => $totalRows,
            'mean_no_bbox_ms' => round($avgNoBox, 2),
            'mean_bbox_no_index_ms' => round($avgBBoxNoIdx, 2),
            'mean_bbox_indexed_ms' => round($avgBBoxIdx, 2),
            'diff_indexed_ms' => round($avgNoBox - $avgBBoxIdx, 2),
            'speedup_indexed_x' => $avgBBoxIdx > 0 ? round($avgNoBox / $avgBBoxIdx, 2) : 0.0,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $details
     */
    private function renderSummary(array $details, string $reportPath, string $jsonPath): void
    {
        $tableRows = [];
        foreach ($details as $r) {
            $tableRows[] = [
                number_format($r['total_rows'], 0, ',', '.'),
                "{$r['radius_km']} km",
                "{$r['no_bbox_ms']} ms",
                "{$r['bbox_no_index_ms']} ms",
                "{$r['bbox_indexed_ms']} ms",
                "{$r['diff_indexed_ms']} ms",
                "{$r['speedup_indexed_x']}x",
                number_format($r['bbox_candidates'], 0, ',', '.') . ' -> ' . number_format($r['within_radius_rows'], 0, ',', '.'),
                "{$r['bbox_filtered_out_pct']}%",
            ];
        }

        $this->info('');
        $this->table(
            ['Baris', 'Radius', 'Tanpa BBox', 'BBox (No Idx)', 'BBox + Indeks', 'Selisih', 'Percepatan', 'Lolos BBox -> Hasil', 'Tersaring BBox'],
            $tableRows
        );
        $this->info("JSON: {$jsonPath}");
        $this->info("Markdown: {$reportPath}");
    }

    /**
     * Menulis laporan Markdown ringkas di storage/app/haversine_benchmark_report.md
     * dengan struktur seragam terhadap storage/app/fts_benchmark_report.md.
     *
     * @param  array<string, mixed>  $payload
     */
    private function writeMarkdownReport(string $path, array $payload): void
    {
        $env = $payload['environment'];
        $cfg = $payload['config'];
        $scalesText = implode(', ', array_map(static fn (int $s): string => number_format($s, 0, ',', '.'), $cfg['scales']));
        $radiiText = implode(', ', array_map(static fn (float $r): string => "{$r} km", $cfg['radii_km']));

        $lines = [
            '# LAPORAN PENGUJIAN HAVERSINE FORMULA & BOUNDING BOX (FINDSERVICES)',
            '',
            "- **Tanggal:** {$payload['generated_at']}",
            "- **Lingkungan:** MySQL {$env['mysql_version']} | PHP {$env['php_version']} | {$env['os']}",
            "- **Skala Data Uji:** {$scalesText} baris | **Radius Uji:** {$radiiText} | **Pengulangan:** {$cfg['iterations_per_query']}x (setelah {$cfg['warmup_runs']}x warm-up)",
            "- **Titik Pusat Uji:** {$cfg['center_point']['label']} ({$cfg['center_point']['latitude']}, {$cfg['center_point']['longitude']}) | **Radius Bumi (R):** {$cfg['earth_radius_km']} km",
            '',
            '## 1. Ringkasan Rata-Rata Per Skala Data',
            '',
            '| Skala Data | Rata-rata Tanpa BBox (ms) | Rata-rata BBox Tanpa Indeks (ms) | Rata-rata BBox + Indeks (ms) | Selisih (ms) | Percepatan |',
            '| :--- | ---: | ---: | ---: | ---: | :---: |',
        ];

        foreach ($payload['scale_summaries'] as $s) {
            $rowsFmt = number_format($s['total_rows'], 0, ',', '.');
            $lines[] = "| {$rowsFmt} baris | {$s['mean_no_bbox_ms']} | {$s['mean_bbox_no_index_ms']} | {$s['mean_bbox_indexed_ms']} | {$s['diff_indexed_ms']} | {$s['speedup_indexed_x']}x |";
        }

        $lines[] = '';
        $lines[] = '## 2. Detail Waktu Eksekusi per Skala Data dan Radius';
        $lines[] = '';
        $lines[] = '| Skala Data | Radius | Tanpa BBox (ms) | BBox Tanpa Indeks (ms) | BBox + Indeks (ms) | Selisih vs Baseline (ms) | Percepatan |';
        $lines[] = '| ---: | :---: | ---: | ---: | ---: | ---: | :---: |';

        foreach ($payload['details'] as $r) {
            $rowsFmt = number_format($r['total_rows'], 0, ',', '.');
            $lines[] = "| {$rowsFmt} | {$r['radius_km']} km | {$r['no_bbox_ms']} | {$r['bbox_no_index_ms']} | {$r['bbox_indexed_ms']} | {$r['diff_indexed_ms']} | {$r['speedup_indexed_x']}x |";
        }

        $lines[] = '';
        $lines[] = '## 3. Penyaringan Kandidat Bounding Box dan Haversine';
        $lines[] = '';
        $lines[] = '| Skala Data | Radius | Total Baris | Lolos Bounding Box | Masuk Radius (Hasil Akhir) | Gugur di Sudut Kotak | Tersaring oleh BBox | Hasil Sama Persis |';
        $lines[] = '| ---: | :---: | ---: | ---: | ---: | ---: | :---: | :---: |';

        foreach ($payload['details'] as $r) {
            $rowsFmt = number_format($r['total_rows'], 0, ',', '.');
            $bboxFmt = number_format($r['bbox_candidates'], 0, ',', '.');
            $hitsFmt = number_format($r['within_radius_rows'], 0, ',', '.');
            $cornerFmt = number_format($r['corner_excluded_rows'], 0, ',', '.');
            $matchTxt = $r['exact_result_match'] ? 'Ya' : 'Tidak';
            $lines[] = "| {$rowsFmt} | {$r['radius_km']} km | {$rowsFmt} | {$bboxFmt} | {$hitsFmt} | {$cornerFmt} | {$r['bbox_filtered_out_pct']}% | {$matchTxt} |";
        }

        File::put($path, implode(PHP_EOL, $lines) . PHP_EOL);
    }
}
