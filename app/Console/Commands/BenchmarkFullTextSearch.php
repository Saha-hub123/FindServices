<?php

namespace App\Console\Commands;

use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BenchmarkFullTextSearch extends Command
{
    protected $signature = 'fts:benchmark
        {--rows=50000 : Jumlah baris data uji pada masing-masing tabel pembanding}
        {--iterations=5 : Jumlah pengulangan per kata kunci}
        {--limit=1000 : Batas LIMIT hasil kueri (misal 1000 sesuai Thoib dkk. atau 12 sesuai UI)}
        {--insert-batch=1000 : Jumlah baris uji kecepatan INSERT (meniru Hajar dkk.)}
        {--keep-tables : Jangan hapus tabel benchmark sementara setelah selesai}';

    protected $description = 'Menjalankan benchmark perbandingan SQL LIKE vs MySQL Full-Text Search (meniru metodologi Thoib dkk. 2024 & Hajar dkk. 2022)';

    private const TABLE_LIKE = 'bench_services_like';
    private const TABLE_FTS = 'bench_services_fts';

    /**
     * 30 kata kunci uji (10 satu kata, 10 dua kata, 10 tiga kata) dengan token >= 3 karakter.
     *
     * @return array<int, list<string>>
     */
    private function keywordGroups(): array
    {
        return [
            1 => [
                'servis', 'kulkas', 'listrik', 'desain', 'laptop',
                'renovasi', 'bersih', 'website', 'fotografi', 'kunci',
            ],
            2 => [
                'servis kulkas', 'tukang listrik', 'cuci sofa', 'ahli kunci', 'pembuatan website',
                'servis laptop', 'desain logo', 'pompa air', 'perbaikan atap', 'pijat panggilan',
            ],
            3 => [
                'service kulkas bandung', 'jasa cuci sofa', 'jasa ahli kunci', 'jasa pembuatan website', 'pasang keramik rumah',
                'tukang listrik bandung', 'servis laptop bandung', 'jasa desain logo', 'perbaikan atap bocor', 'jasa pijat panggilan',
            ],
        ];
    }

    public function handle(): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Command benchmark ini hanya mendukung driver MySQL.');

            return self::FAILURE;
        }

        $targetRows = max(100, (int) $this->option('rows'));
        $iterations = max(1, (int) $this->option('iterations'));
        $limit = max(1, (int) $this->option('limit'));
        $insertBatch = max(100, (int) $this->option('insert-batch'));
        $keepTables = (bool) $this->option('keep-tables');

        $version = DB::selectOne('SELECT VERSION() AS v')->v ?? '-';
        $minToken = DB::selectOne("SHOW VARIABLES LIKE 'innodb_ft_min_token_size'")->Value ?? '-';
        $this->info("MySQL Version: {$version} | innodb_ft_min_token_size: {$minToken}");
        $this->info("Menyiapkan tabel benchmark terisolasi ({$targetRows} baris identik) tanpa menyentuh tabel services asli...");

        try {
            $this->prepareBenchmarkTables($targetRows);

            $results = $this->runKeywordBenchmarks($iterations, $limit);
            $insertStats = $this->runInsertBenchmark($insertBatch);
            $relevanceSamples = $this->collectRelevanceSamples();

            $reportPath = storage_path('app/fts_benchmark_report.md');
            $this->writeMarkdownReport($reportPath, $version, $minToken, $targetRows, $iterations, $limit, $results, $insertStats, $relevanceSamples);

            $this->renderSummary($results, $insertStats, $reportPath);
        } finally {
            if (! $keepTables) {
                DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_LIKE . '`');
                DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_FTS . '`');
            }
        }

        return self::SUCCESS;
    }

    private function prepareBenchmarkTables(int $targetRows): void
    {
        DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_LIKE . '`');
        DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_FTS . '`');

        $schemaSql = 'CREATE TABLE `%s` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `status` ENUM(\'active\',\'inactive\',\'pending\') DEFAULT \'active\',
            `created_at` TIMESTAMP NULL DEFAULT NULL,
            `deleted_at` TIMESTAMP NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        DB::statement(sprintf($schemaSql, self::TABLE_LIKE));
        DB::statement(sprintf($schemaSql, self::TABLE_FTS));
        DB::statement('CREATE FULLTEXT INDEX bench_fts_idx ON `' . self::TABLE_FTS . '` (`title`, `description`)');

        $templates = $this->loadSeedTemplates();
        $templateCount = count($templates);
        $chunkSize = 1000;
        $now = now()->format('Y-m-d H:i:s');

        DB::disableQueryLog();

        for ($offset = 0; $offset < $targetRows; $offset += $chunkSize) {
            $batch = [];
            $upper = min($chunkSize, $targetRows - $offset);

            for ($i = 0; $i < $upper; $i++) {
                $idx = $offset + $i;
                $tpl = $templates[$idx % $templateCount];
                $suffix = $idx >= $templateCount ? ' #' . ($idx + 1) : '';
                $batch[] = [
                    'title' => mb_substr($tpl['title'] . $suffix, 0, 150),
                    'description' => $tpl['description'] . " (Ref #{$idx})",
                    'status' => 'active',
                    'created_at' => $now,
                    'deleted_at' => null,
                ];
            }

            DB::table(self::TABLE_LIKE)->insert($batch);
            DB::table(self::TABLE_FTS)->insert($batch);
        }

        DB::statement('ANALYZE TABLE `' . self::TABLE_LIKE . '`, `' . self::TABLE_FTS . '`');
    }

    /**
     * Mengambil template data dari tabel services eksisting (findservice.sql) ditambah variasi kata kunci jasa.
     *
     * @return list<array{title: string, description: string}>
     */
    private function loadSeedTemplates(): array
    {
        $existing = DB::table('services')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->select('title', 'description')
            ->get()
            ->map(fn ($row) => [
                'title' => (string) $row->title,
                'description' => (string) ($row->description ?? ''),
            ])
            ->all();

        $extra = [
            ['title' => 'Servis Kulkas dan Freezer Bandung', 'description' => 'Perbaikan kulkas tidak dingin, ganti kompresor, isi freon, dan servis kulkas panggilan rumah.'],
            ['title' => 'Tukang Listrik Panggilan Bandung', 'description' => 'Instalasi listrik rumah, perbaikan korsleting, tambah daya, pasang lampu dan stop kontak.'],
            ['title' => 'Jasa Cuci Sofa dan Karpet Express', 'description' => 'Cuci sofa bersih wangi bebas tungau untuk rumah, kantor, dan apartemen.'],
            ['title' => 'Jasa Ahli Kunci Mobil dan Rumah', 'description' => 'Duplikat kunci immobilizer, buka pintu terkunci 24 jam, dan perbaikan kunci rusak.'],
            ['title' => 'Jasa Pembuatan Website UMKM dan Toko Online', 'description' => 'Pembuatan website company profile, landing page, dan sistem katalog bisnis profesional.'],
            ['title' => 'Servis Laptop dan Komputer Panggilan', 'description' => 'Perbaikan laptop mati total, ganti keyboard, upgrade SSD, dan instalasi ulang sistem.'],
            ['title' => 'Jasa Desain Logo dan Branding Bisnis', 'description' => 'Desain logo profesional, kemasan produk, banner promosi, dan identitas visual UMKM.'],
            ['title' => 'Service Pompa Air dan Sumur Bor', 'description' => 'Perbaikan pompa air mati, pasang jet pump, dan kuras toren air bersih.'],
            ['title' => 'Perbaikan Atap Bocor dan Renovasi Rumah', 'description' => 'Tukang perbaikan atap bocor, pasang baja ringan, pasang keramik rumah, dan cat dinding.'],
            ['title' => 'Jasa Pijat Panggilan dan Refleksi Keluarga', 'description' => 'Layanan pijat tradisional dan refleksi syaraf berpengalaman khusus panggilan ke rumah.'],
            ['title' => 'Jasa Fotografi Produk dan Prewedding', 'description' => 'Layanan fotografi produk katalog makanan, dokumentasi acara, dan editing profesional.'],
        ];

        return array_merge($existing, $extra);
    }

    /**
     * @return array<int, list<array{keyword: string, words: int, like_ms: float, fts_ms: float, diff_ms: float}>>
     */
    private function runKeywordBenchmarks(int $iterations, int $limit): array
    {
        $likeSql = 'SELECT id, title FROM `' . self::TABLE_LIKE . "` WHERE status = 'active' AND deleted_at IS NULL AND (title LIKE ? OR description LIKE ?) LIMIT {$limit}";
        $ftsSql = 'SELECT id, title FROM `' . self::TABLE_FTS . "` WHERE status = 'active' AND deleted_at IS NULL AND MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE) LIMIT {$limit}";

        $grouped = [];

        foreach ($this->keywordGroups() as $wordCount => $keywords) {
            $grouped[$wordCount] = [];
            foreach ($keywords as $keyword) {
                $likePattern = '%' . $keyword . '%';

                // Warm-up ringan 1x agar adil tanpa cold cache sesaat
                DB::select($likeSql, [$likePattern, $likePattern]);
                DB::select($ftsSql, [$keyword]);

                $likeTotal = 0.0;
                $ftsTotal = 0.0;

                for ($iter = 0; $iter < $iterations; $iter++) {
                    $t0 = hrtime(true);
                    DB::select($likeSql, [$likePattern, $likePattern]);
                    $likeTotal += (hrtime(true) - $t0) / 1_000_000;

                    $t1 = hrtime(true);
                    DB::select($ftsSql, [$keyword]);
                    $ftsTotal += (hrtime(true) - $t1) / 1_000_000;
                }

                $likeAvg = $likeTotal / $iterations;
                $ftsAvg = $ftsTotal / $iterations;

                $grouped[$wordCount][] = [
                    'keyword' => $keyword,
                    'words' => $wordCount,
                    'like_ms' => round($likeAvg, 2),
                    'fts_ms' => round($ftsAvg, 2),
                    'diff_ms' => round($likeAvg - $ftsAvg, 2),
                ];
            }
        }

        return $grouped;
    }

    /**
     * Mengukur waktu insert batch pada tabel non-index vs tabel berindeks FULLTEXT (inspirasi Hajar dkk. 2022).
     *
     * @return array{batch: int, like_insert_ms: float, fts_insert_ms: float, diff_ms: float}
     */
    private function runInsertBenchmark(int $insertBatch): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $rows = [];
        for ($i = 0; $i < $insertBatch; $i++) {
            $rows[] = [
                'title' => "Jasa Uji Insert Servis Elektronik #{$i}",
                'description' => 'Pengujian kecepatan insert data dengan dan tanpa fulltext index pada MySQL.',
                'status' => 'active',
                'created_at' => $now,
                'deleted_at' => null,
            ];
        }

        $t0 = hrtime(true);
        DB::table(self::TABLE_LIKE)->insert($rows);
        $likeInsertMs = (hrtime(true) - $t0) / 1_000_000;

        $t1 = hrtime(true);
        DB::table(self::TABLE_FTS)->insert($rows);
        $ftsInsertMs = (hrtime(true) - $t1) / 1_000_000;

        return [
            'batch' => $insertBatch,
            'like_insert_ms' => round($likeInsertMs, 2),
            'fts_insert_ms' => round($ftsInsertMs, 2),
            'diff_ms' => round($ftsInsertMs - $likeInsertMs, 2),
        ];
    }

    /**
     * Membandingkan urutan hasil top-5 pada data services eksisting: LIKE + latest() vs FTS + relevance_score DESC.
     *
     * @return array<string, array{like: list<string>, fts: list<string>}>
     */
    private function collectRelevanceSamples(): array
    {
        $samples = [];
        foreach (['servis kulkas', 'pembuatan website', 'AC'] as $kw) {
            $likeTop = Service::query()
                ->where('status', 'active')
                ->where(fn ($q) => $q->where('title', 'like', "%{$kw}%")->orWhere('description', 'like', "%{$kw}%"))
                ->latest()
                ->limit(5)
                ->pluck('title')
                ->all();

            $ftsTop = Service::query()
                ->where('status', 'active')
                ->fullTextSearch($kw)
                ->orderByDesc('relevance_score')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn ($s) => $s->title . ' (skor: ' . round((float) $s->relevance_score, 4) . ')')
                ->all();

            $samples[$kw] = ['like' => $likeTop, 'fts' => $ftsTop];
        }

        return $samples;
    }

    /**
     * @param  array<int, list<array{keyword: string, words: int, like_ms: float, fts_ms: float, diff_ms: float}>>  $grouped
     * @return array{n: int, mean_like: float, mean_fts: float, mean_diff: float, t_stat: float, df: int, p_two_tail: float, fts_wins: int}
     */
    private function computePairedTTest(array $grouped): array
    {
        $all = array_merge(...array_values($grouped));
        $n = count($all);
        $diffs = array_column($all, 'diff_ms');
        $likes = array_column($all, 'like_ms');
        $ftss = array_column($all, 'fts_ms');

        $meanDiff = array_sum($diffs) / $n;
        $variance = array_sum(array_map(fn ($d) => ($d - $meanDiff) ** 2, $diffs)) / ($n - 1);
        $stdErr = sqrt($variance / $n);
        $tStat = $stdErr > 0 ? $meanDiff / $stdErr : 0.0;
        $df = $n - 1;
        $pTwoTail = $this->studentTTwoTailPValue($tStat, $df);
        $ftsWins = count(array_filter($all, fn ($r) => $r['fts_ms'] < $r['like_ms']));

        return [
            'n' => $n,
            'mean_like' => round(array_sum($likes) / $n, 2),
            'mean_fts' => round(array_sum($ftss) / $n, 2),
            'mean_diff' => round($meanDiff, 2),
            't_stat' => round($tStat, 4),
            'df' => $df,
            'p_two_tail' => $pTwoTail,
            'fts_wins' => $ftsWins,
        ];
    }

    private function studentTTwoTailPValue(float $t, int $df): float
    {
        $absT = abs($t);
        if ($absT === 0.0) {
            return 1.0;
        }
        // Integrasi numerik Simpson pada PDF distribusi t dari 0 s.d. |t|
        $steps = 2000;
        $h = $absT / $steps;
        $sum = 0.0;
        $coeff = exp($this->logGamma(($df + 1) / 2) - $this->logGamma($df / 2)) / sqrt($df * M_PI);

        for ($i = 0; $i <= $steps; $i++) {
            $x = $i * $h;
            $y = $coeff * ((1 + ($x * $x) / $df) ** (-($df + 1) / 2));
            $weight = ($i === 0 || $i === $steps) ? 1 : (($i % 2 === 0) ? 2 : 4);
            $sum += $weight * $y;
        }

        $cdfHalf = ($h / 3) * $sum;

        return max(0.0, min(1.0, 1.0 - 2.0 * $cdfHalf));
    }

    private function logGamma(float $z): float
    {
        if (function_exists('lgamma')) {
            return lgamma($z);
        }
        $coeffs = [
            76.18009172947146, -86.50532032941677, 24.01409824083091,
            -1.231739572450155, 0.1208650973866179e-2, -0.5395239384953e-5,
        ];
        $x = $z;
        $y = $z;
        $tmp = $x + 5.5 - ($x + 0.5) * log($x + 5.5);
        $ser = 1.000000000190015;
        foreach ($coeffs as $c) {
            $ser += $c / ++$y;
        }

        return -$tmp + log(2.5066282746310005 * $ser / $x);
    }

    private function renderSummary(array $grouped, array $insertStats, string $reportPath): void
    {
        $tTest = $this->computePairedTTest($grouped);

        $rows = [];
        foreach ($grouped as $words => $items) {
            $avgLike = round(array_sum(array_column($items, 'like_ms')) / count($items), 2);
            $avgFts = round(array_sum(array_column($items, 'fts_ms')) / count($items), 2);
            $wins = count(array_filter($items, fn ($r) => $r['fts_ms'] < $r['like_ms']));
            $rows[] = ["{$words} kata (10 uji)", "{$avgLike} ms", "{$avgFts} ms", round($avgLike - $avgFts, 2) . ' ms', "{$wins}/10"];
        }
        $rows[] = ['Total (30 uji)', "{$tTest['mean_like']} ms", "{$tTest['mean_fts']} ms", "{$tTest['mean_diff']} ms", "{$tTest['fts_wins']}/30"];

        $this->table(['Kelompok', 'Rata-rata LIKE', 'Rata-rata FTS', 'Selisih', 'FTS Unggul'], $rows);

        $pFormatted = sprintf('%.8f', $tTest['p_two_tail']);
        $sig = $tTest['p_two_tail'] < 0.05 ? 'SIGNIFIKAN (p < 0,05)' : 'TIDAK SIGNIFIKAN (p >= 0,05)';
        $this->info("Paired t-test (df={$tTest['df']}): t Stat = {$tTest['t_stat']} | p two-tail = {$pFormatted} -> {$sig}");
        $insertSign = $insertStats['diff_ms'] >= 0 ? '+' : '';
        $this->info("Trade-off Insert ({$insertStats['batch']} baris): Non-Index = {$insertStats['like_insert_ms']} ms vs Fulltext = {$insertStats['fts_insert_ms']} ms (selisih {$insertSign}{$insertStats['diff_ms']} ms)");
        $this->info("Laporan lengkap tersimpan di: {$reportPath}");
    }

    private function writeMarkdownReport(
        string $path,
        string $version,
        string $minToken,
        int $targetRows,
        int $iterations,
        int $limit,
        array $grouped,
        array $insertStats,
        array $relevanceSamples
    ): void {
        $tTest = $this->computePairedTTest($grouped);
        $lines = [
            '# LAPORAN PENGUJIAN FULL-TEXT SEARCH (LIKE vs FTS)',
            '',
            "- **Tanggal:** " . now()->format('Y-m-d H:i:s'),
            "- **MySQL Version:** {$version} (`innodb_ft_min_token_size = {$minToken}`)",
            "- **Jumlah Baris Uji:** {$targetRows} baris identik per tabel | **Pengulangan:** {$iterations}x per kata kunci | **LIMIT:** {$limit}",
            '',
            '## 1. Ringkasan Per Kelompok & Uji Statistik Paired t-Test',
            '',
            '| Kelompok | Rata-rata LIKE (ms) | Rata-rata FTS (ms) | Selisih (ms) | FTS Unggul |',
            '| :--- | ---: | ---: | ---: | :---: |',
        ];

        foreach ($grouped as $words => $items) {
            $avgLike = round(array_sum(array_column($items, 'like_ms')) / count($items), 2);
            $avgFts = round(array_sum(array_column($items, 'fts_ms')) / count($items), 2);
            $diff = round($avgLike - $avgFts, 2);
            $wins = count(array_filter($items, fn ($r) => $r['fts_ms'] < $r['like_ms']));
            $lines[] = "| {$words} kata | {$avgLike} | {$avgFts} | {$diff} | {$wins}/10 |";
        }

        $pFormatted = sprintf('%.10f', $tTest['p_two_tail']);
        $lines[] = "| **Total 30 Uji** | **{$tTest['mean_like']}** | **{$tTest['mean_fts']}** | **{$tTest['mean_diff']}** | **{$tTest['fts_wins']}/30** |";
        $lines[] = '';
        $lines[] = "- **t Stat:** `{$tTest['t_stat']}` (`df = {$tTest['df']}`, `t Critical two-tail (alpha=0.05) = 2.0452`)";
        $lines[] = "- **P-value (two-tail):** `{$pFormatted}` (" . ($tTest['p_two_tail'] < 0.05 ? '**Signifikan < 0,05**' : 'Tidak signifikan') . ')';
        $lines[] = "- **Uji Insert ({$insertStats['batch']} baris):** Non-Index = `{$insertStats['like_insert_ms']} ms` vs Fulltext = `{$insertStats['fts_insert_ms']} ms` (selisih `{$insertStats['diff_ms']} ms`)";
        $lines[] = '';
        $lines[] = '## 2. Detail 30 Kata Kunci';
        $lines[] = '';
        $lines[] = '| Kelompok | Kata Kunci | LIKE (ms) | FTS (ms) | Selisih (ms) |';
        $lines[] = '| :---: | :--- | ---: | ---: | ---: |';

        foreach ($grouped as $words => $items) {
            foreach ($items as $r) {
                $lines[] = "| {$words} kata | {$r['keyword']} | {$r['like_ms']} | {$r['fts_ms']} | {$r['diff_ms']} |";
            }
        }

        $lines[] = '';
        $lines[] = '## 3. Perbandingan Kualitas Urutan Hasil (Top-5 pada Tabel `services` Asli)';
        $lines[] = '';
        foreach ($relevanceSamples as $kw => $pair) {
            $lines[] = "### Kata Kunci: `{$kw}`";
            $lines[] = '- **Algoritma Lama (`LIKE` + `latest()`):** ' . ($pair['like'] ? implode(' | ', $pair['like']) : '*(kosong)*');
            $lines[] = '- **Algoritma Baru (`FTS` + `relevance_score DESC`):** ' . ($pair['fts'] ? implode(' | ', $pair['fts']) : '*(kosong)*');
            $lines[] = '';
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, implode(PHP_EOL, $lines) . PHP_EOL);
    }
}
