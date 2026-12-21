<?php

namespace App\Console\Commands;

use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Benchmark perbandingan performa SQL LIKE vs MySQL Full-Text Search (Natural Language Mode)
 * mereplikasi metodologi Thoib dkk. (2024) [INSOLOGI, Vol. 3 No. 6, hlm. 663-673]:
 * - Dua tabel identik: tanpa indeks (LIKE) vs FULLTEXT INDEX (MATCH ... AGAINST)
 * - Skala dataset default 2.300.000 baris realistis domain marketplace jasa FindServices
 * - 30 kata kunci bertingkat (10 satu kata, 10 dua kata, 10 tiga kata) dengan LIMIT 1000
 * - Uji beda statistik Paired Two-Sample t-Test (alpha = 0,05, df = 29)
 */
class BenchmarkFullTextSearch extends Command
{
    protected $signature = 'fts:benchmark
        {--rows=2300000 : Jumlah baris data uji pada masing-masing tabel pembanding (default 2.300.000 sesuai Thoib dkk. 2024)}
        {--iterations=3 : Jumlah pengulangan pengukuran per kata kunci}
        {--limit=1000 : Batas LIMIT hasil kueri (default 1000 sesuai Thoib dkk. 2024)}
        {--out=storage/app/fts_benchmark_results.json : Path output JSON hasil benchmark}
        {--keep-tables : Jangan hapus tabel benchmark sementara setelah selesai}';

    protected $description = 'Menjalankan benchmark perbandingan SQL LIKE vs MySQL Full-Text Search (metodologi Thoib dkk. 2024 pada 2,3 juta baris)';

    private const TABLE_POOL = 'bench_services_pool';
    private const TABLE_LIKE = 'bench_services_like';
    private const TABLE_FTS = 'bench_services_fts';
    private const POOL_SIZE = 10000;

    /**
     * 30 kata kunci uji bertingkat (1 kata -> 2 kata -> 3 kata) meniru Tabel 1 Thoib dkk. (2024).
     * Seluruh token >= 3 karakter sesuai innodb_ft_min_token_size = 3.
     *
     * @return array<int, list<string>>
     */
    private function keywordGroups(): array
    {
        return [
            1 => [
                'kulkas', 'listrik', 'laptop', 'website', 'desain',
                'sofa', 'kunci', 'atap', 'pompa', 'pijat',
            ],
            2 => [
                'servis kulkas', 'tukang listrik', 'servis laptop', 'pembuatan website', 'desain logo',
                'cuci sofa', 'ahli kunci', 'perbaikan atap', 'pompa air', 'pijat refleksi',
            ],
            3 => [
                'servis kulkas bandung', 'tukang listrik panggilan', 'servis laptop bandung', 'pembuatan website umkm', 'desain logo umkm',
                'cuci sofa express', 'ahli kunci mobil', 'perbaikan atap bocor', 'service pompa air', 'pijat refleksi keluarga',
            ],
        ];
    }

    public function handle(): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Command benchmark ini hanya mendukung driver MySQL.');

            return self::FAILURE;
        }

        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $targetRows = max(1000, (int) $this->option('rows'));
        $iterations = max(1, (int) $this->option('iterations'));
        $limit = max(1, (int) $this->option('limit'));
        $keepTables = (bool) $this->option('keep-tables');

        $version = DB::selectOne('SELECT VERSION() AS v')->v ?? '-';
        $minToken = DB::selectOne("SHOW VARIABLES LIKE 'innodb_ft_min_token_size'")->Value ?? '-';
        $bufferPool = (int) (DB::selectOne("SHOW VARIABLES LIKE 'innodb_buffer_pool_size'")->Value ?? 0);

        $this->info("MySQL Version: {$version} | innodb_ft_min_token_size: {$minToken} | Buffer Pool: " . round($bufferPool / 1048576) . ' MB');
        $this->info('Menyiapkan 2 tabel identik (' . number_format($targetRows, 0, ',', '.') . ' baris per tabel) tanpa menyentuh tabel services asli...');

        try {
            $prepTiming = $this->prepareBenchmarkTables($targetRows);
            $this->info("Persiapan data selesai: load LIKE = {$prepTiming['load_like_s']} dtk | duplikasi FTS = {$prepTiming['clone_fts_s']} dtk | build FULLTEXT INDEX = {$prepTiming['build_index_s']} dtk");

            $explain = $this->collectExplainPlans($limit);
            $results = $this->runKeywordBenchmarks($iterations, $limit);
            $tTest = $this->computePairedTTest($results);
            $relevanceSamples = $this->collectRelevanceSamples();

            $reportJsonPath = base_path((string) $this->option('out'));
            $reportMdPath = storage_path('app/fts_benchmark_report.md');

            $payload = [
                'generated_at' => now()->toIso8601String(),
                'environment' => [
                    'mysql_version' => $version,
                    'php_version' => PHP_VERSION,
                    'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
                    'innodb_ft_min_token_size' => (int) $minToken,
                    'innodb_buffer_pool_mb' => round($bufferPool / 1048576, 1),
                ],
                'config' => [
                    'rows_per_table' => $targetRows,
                    'iterations_per_keyword' => $iterations,
                    'limit' => $limit,
                    'mode' => 'IN NATURAL LANGUAGE MODE',
                ],
                'preparation_seconds' => $prepTiming,
                'table_sizes_mb' => $this->measureTableSizesMb(),
                'explain_plans' => $explain,
                'groups' => $this->summarizeGroups($results),
                'paired_t_test' => $tTest,
                'details' => $results,
                'relevance_samples' => $relevanceSamples,
            ];

            File::ensureDirectoryExists(dirname($reportJsonPath));
            File::put($reportJsonPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $this->writeMarkdownReport($reportMdPath, $payload);
            $this->renderSummary($results, $tTest, $reportMdPath, $reportJsonPath);
        } finally {
            DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_POOL . '`');
            if (! $keepTables) {
                DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_LIKE . '`');
                DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_FTS . '`');
            }
        }

        return self::SUCCESS;
    }

    /**
     * Membangun pool 10.000 baris realistis lalu menggandakannya cepat di sisi MySQL hingga $targetRows,
     * menduplikasi tabel identik (seperti produk1 & produk2 pada Thoib dkk., 2024), lalu membangun FULLTEXT INDEX.
     *
     * @return array{load_like_s: float, clone_fts_s: float, build_index_s: float, actual_rows_like: int, actual_rows_fts: int}
     */
    private function prepareBenchmarkTables(int $targetRows): array
    {
        DB::disableQueryLog();
        DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_POOL . '`');
        DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_LIKE . '`');
        DB::statement('DROP TABLE IF EXISTS `' . self::TABLE_FTS . '`');

        $schemaSql = 'CREATE TABLE `%s` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `price_min` DECIMAL(12,2) NOT NULL DEFAULT 100000.00,
            `status` ENUM(\'active\',\'inactive\',\'pending\') DEFAULT \'active\',
            `created_at` TIMESTAMP NULL DEFAULT NULL,
            `deleted_at` TIMESTAMP NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        DB::statement(sprintf($schemaSql, self::TABLE_POOL));
        DB::statement(sprintf($schemaSql, self::TABLE_LIKE));

        $tLoad = hrtime(true);
        $poolRows = $this->buildRealisticSeedPool(self::POOL_SIZE);
        foreach (array_chunk($poolRows, 1000) as $chunk) {
            DB::table(self::TABLE_POOL)->insert($chunk);
        }

        // Gandakan cepat di dalam MySQL (setiap siklus 10.000 baris, tepat sampai $targetRows)
        $inserted = 0;
        $batchNum = 0;
        while ($inserted < $targetRows) {
            $take = min(self::POOL_SIZE, $targetRows - $inserted);
            $batchNum++;
            DB::statement(
                'INSERT INTO `' . self::TABLE_LIKE . '` (title, description, price_min, status, created_at, deleted_at) '
                . 'SELECT title, CONCAT(description, \' [B\', ?, \']\'), price_min, status, created_at, deleted_at '
                . 'FROM `' . self::TABLE_POOL . '` ORDER BY id ASC LIMIT ?',
                [$batchNum, $take]
            );
            $inserted += $take;
        }
        $loadLikeS = round((hrtime(true) - $tLoad) / 1e9, 2);

        // Duplikasi tabel identik (persis konsep produk1 & produk2 di Thoib dkk., 2024)
        $tClone = hrtime(true);
        DB::statement('CREATE TABLE `' . self::TABLE_FTS . '` LIKE `' . self::TABLE_LIKE . '`');
        DB::statement('INSERT INTO `' . self::TABLE_FTS . '` SELECT * FROM `' . self::TABLE_LIKE . '`');
        $cloneFtsS = round((hrtime(true) - $tClone) / 1e9, 2);

        // Bangun FULLTEXT INDEX pada kolom title dan description
        $this->info('Membangun FULLTEXT INDEX pada `' . self::TABLE_FTS . '` (`title`, `description`)...');
        $tIdx = hrtime(true);
        DB::statement('CREATE FULLTEXT INDEX bench_fts_idx ON `' . self::TABLE_FTS . '` (`title`, `description`)');
        DB::statement('ANALYZE TABLE `' . self::TABLE_LIKE . '`, `' . self::TABLE_FTS . '`');
        $buildIndexS = round((hrtime(true) - $tIdx) / 1e9, 2);

        return [
            'load_like_s' => $loadLikeS,
            'clone_fts_s' => $cloneFtsS,
            'build_index_s' => $buildIndexS,
            'actual_rows_like' => (int) DB::table(self::TABLE_LIKE)->count(),
            'actual_rows_fts' => (int) DB::table(self::TABLE_FTS)->count(),
        ];
    }

    /**
     * Membuat pool 10.000 layanan dengan distribusi frekuensi realistis pasar jasa:
     * - Sebagian kategori 1 kata umum (muncul cukup sering), sebagian jarang
     * - Frasa 2 kata selektif dan frasa 3 kata sangat spesifik (sehingga mencerminkan katalog 2,3 juta nyata)
     *
     * @return list<array<string, mixed>>
     */
    private function buildRealisticSeedPool(int $poolSize): array
    {
        mt_srand(20261221);
        $now = now()->format('Y-m-d H:i:s');
        $rows = [];

        // 1. Sertakan seluruh data asli aktif dari tabel services FindServices
        $existing = DB::table('services')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->select('title', 'description', 'price_min')
            ->get();

        foreach ($existing as $row) {
            $rows[] = [
                'title' => mb_substr((string) $row->title, 0, 150),
                'description' => mb_substr((string) ($row->description ?? ''), 0, 300),
                'price_min' => (float) $row->price_min,
                'status' => 'active',
                'created_at' => $now,
                'deleted_at' => null,
            ];
        }

        // 2. Sisipkan layanan target untuk 10 rumpun kata kunci dengan selektivitas bertingkat
        // Format: [1-word-extra-count, 2-word-count, 3-word-count, specs]
        $domainProfiles = [
            // Beberapa kategori populer (1 kata sering muncul -> menguji early-stop LIMIT 1000 seperti Thoib dkk.)
            ['1w_cnt' => 110, '2w_cnt' => 5, '3w_cnt' => 2, 'w1' => 'Jasa Pendingin Kulkas Rumah Tangga', 'd1' => 'Pengecekan suhu lemari es, ganti karet pintu kulkas, dan isi gas pendingin rumah.', 'w2' => 'Jasa Servis Kulkas Profesional', 'd2' => 'Melayani servis kulkas dua pintu, ganti kompresor, dan pengecekan mesin pendingin.', 'w3' => 'Jasa Servis Kulkas Bandung Terpercaya', 'd3' => 'Teknisi servis kulkas bandung siap datang ke rumah untuk berbagai merek kulkas.'],
            ['1w_cnt' => 120, '2w_cnt' => 4, '3w_cnt' => 2, 'w1' => 'Instalasi Kabel Listrik Gedung', 'd1' => 'Pemasangan panel listrik, sakelar, lampu taman, dan pengecekan arus daya rumah.', 'w2' => 'Layanan Tukang Listrik Profesional', 'd2' => 'Tukang listrik berpengalaman menangani korsleting, instalasi baru, dan perbaikan MCB.', 'w3' => 'Layanan Tukang Listrik Panggilan Cepat', 'd3' => 'Tukang listrik panggilan 24 jam siap membantu perbaikan instalasi rumah dan kantor.'],
            ['1w_cnt' => 115, '2w_cnt' => 4, '3w_cnt' => 2, 'w1' => 'Upgrade RAM dan SSD Laptop Kantor', 'd1' => 'Pembersihan kipas laptop, ganti pasta termal, instalasi sistem operasi, dan aksesoris.', 'w2' => 'Jasa Servis Laptop Bergaransi', 'd2' => 'Penanganan servis laptop mati total, ganti layar LCD, keyboard, dan engsel rusak.', 'w3' => 'Jasa Servis Laptop Bandung Express', 'd3' => 'Teknisi servis laptop bandung melayani perbaikan cepat bergaransi resmi.'],
            ['1w_cnt' => 130, '2w_cnt' => 5, '3w_cnt' => 2, 'w1' => 'Maintenance dan Optimasi Website Bisnis', 'd1' => 'Perbaikan bug tampilan website, optimasi kecepatan halaman, dan manajemen konten.', 'w2' => 'Jasa Pembuatan Website Perusahaan', 'd2' => 'Layanan pembuatan website responsif, sistem katalog online, dan integrasi domain.', 'w3' => 'Jasa Pembuatan Website UMKM Terjangkau', 'd3' => 'Paket pembuatan website umkm lengkap dengan halaman produk dan formulir pemesanan.'],
            ['1w_cnt' => 125, '2w_cnt' => 4, '3w_cnt' => 2, 'w1' => 'Jasa Desain Kemasan dan Brosur', 'd1' => 'Pengerjaan desain grafis katalog promosi, poster acara, dan konten media sosial.', 'w2' => 'Jasa Desain Logo Profesional', 'd2' => 'Pembuatan desain logo unik untuk identitas merek perusahaan dan toko modern.', 'w3' => 'Jasa Desain Logo UMKM Kreatif', 'd3' => 'Layanan desain logo umkm lengkap dengan panduan warna dan revisi fleksibel.'],
            // Kategori lebih selektif (1 kata lebih jarang -> LIKE memindai jutaan baris)
            ['1w_cnt' => 6, '2w_cnt' => 3, '3w_cnt' => 2, 'w1' => 'Reparasi Busa dan Kain Sofa', 'd1' => 'Ganti kulit sintetis sofa ruang tamu, perbaiki rangka kayu, dan jahit ulang jok.', 'w2' => 'Layanan Cuci Sofa Rumah Tangga', 'd2' => 'Jasa cuci sofa antitungau menggunakan cairan pembersih aman dan pengering vakum.', 'w3' => 'Layanan Cuci Sofa Express Bergaransi', 'd3' => 'Jasa cuci sofa express cepat kering untuk apartemen, kantor, dan rumah tinggal.'],
            ['1w_cnt' => 5, '2w_cnt' => 3, '3w_cnt' => 2, 'w1' => 'Duplikat Anak Kunci Pintu Rumah', 'd1' => 'Penggandaan anak kunci gembok, brankas, dan penggantian silinder pintu kantor.', 'w2' => 'Layanan Ahli Kunci Profesional', 'd2' => 'Jasa ahli kunci berpengalaman membuka pintu terkunci tanpa merusak gagang.', 'w3' => 'Layanan Ahli Kunci Mobil Immobilizer', 'd3' => 'Teknisi ahli kunci mobil melayani duplikat remote, smartkey, dan program chip.'],
            ['1w_cnt' => 6, '2w_cnt' => 3, '3w_cnt' => 2, 'w1' => 'Pemasangan Rangka Atap Baja Ringan', 'd1' => 'Konstruksi rangka atap galvalum, pasang genteng metal, dan talang air hujan.', 'w2' => 'Jasa Perbaikan Atap Rumah', 'd2' => 'Layanan perbaikan atap rembes, ganti nok genteng, dan pelapisan antibocor.', 'w3' => 'Jasa Perbaikan Atap Bocor Bergaransi', 'd3' => 'Tukang perbaikan atap bocor menangani dak beton retak dan genteng bergeser.'],
            ['1w_cnt' => 5, '2w_cnt' => 3, '3w_cnt' => 2, 'w1' => 'Pemasangan Pompa Dorong Toren', 'd1' => 'Instalasi pipa paralon, pemasangan pompa booster, dan perawatan tangki air.', 'w2' => 'Teknisi Pompa Air Sumur Bor', 'd2' => 'Pengecekan mesin pompa air lemah, ganti kapasitor, dan gulung dinamo baru.', 'w3' => 'Jasa Service Pompa Air Bergaransi', 'd3' => 'Layanan service pompa air berbagai merek termasuk jet pump dan submersible.'],
            ['1w_cnt' => 6, '2w_cnt' => 3, '3w_cnt' => 2, 'w1' => 'Terapi Pijat Capek Tradisional', 'd1' => 'Relaksasi otot pegal dengan terapi pijat urut menggunakan minyak aromaterapi.', 'w2' => 'Layanan Pijat Refleksi Kaki', 'd2' => 'Terapis pijat refleksi titik saraf membantu melancarkan peredaran darah.', 'w3' => 'Layanan Pijat Refleksi Keluarga Panggilan', 'd3' => 'Jasa pijat refleksi keluarga sopan dan bersertifikat khusus datang ke rumah.'],
        ];

        $cities = ['Jakarta', 'Surabaya', 'Semarang', 'Yogyakarta', 'Medan', 'Makassar', 'Bekasi', 'Depok', 'Tangerang', 'Bogor', 'Malang', 'Denpasar', 'Palembang', 'Balikpapan'];
        $tiers = ['Hemat', 'Standar', 'Prioritas', 'Pro', 'Harian', 'Kilat', 'Terpercaya'];

        foreach ($domainProfiles as $dp) {
            for ($i = 0; $i < $dp['1w_cnt']; $i++) {
                $city = $cities[$i % count($cities)];
                $tier = $tiers[$i % count($tiers)];
                $rows[] = [
                    'title' => mb_substr("{$dp['w1']} {$tier} {$city}", 0, 150),
                    'description' => "{$dp['d1']} Area layanan {$city} paket {$tier}.",
                    'price_min' => 75000 + (($i % 10) * 25000),
                    'status' => 'active',
                    'created_at' => $now,
                    'deleted_at' => null,
                ];
            }
            for ($i = 0; $i < $dp['2w_cnt']; $i++) {
                $city = $cities[$i % count($cities)];
                $rows[] = [
                    'title' => mb_substr("{$dp['w2']} {$city}", 0, 150),
                    'description' => "{$dp['d2']} Tersedia untuk wilayah {$city}.",
                    'price_min' => 100000 + ($i * 20000),
                    'status' => 'active',
                    'created_at' => $now,
                    'deleted_at' => null,
                ];
            }
            for ($i = 0; $i < $dp['3w_cnt']; $i++) {
                $rows[] = [
                    'title' => mb_substr("{$dp['w3']} Paket " . ($i + 1), 0, 150),
                    'description' => "{$dp['d3']} Garansi pekerjaan 30 hari.",
                    'price_min' => 125000 + ($i * 25000),
                    'status' => 'active',
                    'created_at' => $now,
                    'deleted_at' => null,
                ];
            }
        }

        // 3. Isi sisa pool sampai 10.000 baris dengan katalog layanan beragam dari kategori lain
        // (sengaja tidak memuat kata kunci target agar selektivitas katalog realistis)
        $fillerSubjects = [
            ['Les Privat Matematika SMP', 'Bimbingan belajar langsung di rumah untuk persiapan ujian sekolah dan olimpiade siswa.'],
            ['Kursus Bahasa Inggris Percakapan', 'Kelas intensif percakapan aktif untuk mahasiswa, pekerja kantoran, dan persiapan IELTS.'],
            ['Jasa Katering Prasmanan Pernikahan', 'Penyediaan hidangan menu nusantara segar untuk resepsi, rapat kantor, dan syukuran.'],
            ['Fotografer Dokumentasi Wisuda', 'Pemotretan outdoor dan studio termasuk penyuntingan warna serta cetak album eksklusif.'],
            ['Jasa Jahit Kebaya dan Seragam', 'Penjahit berpengalaman menerima pesanan busana pesta, kemeja batik, dan permak celana.'],
            ['Bengkel Ganti Oli Motor Matic', 'Perawatan berkala mesin kendaraan roda dua, ganti kampas rem, dan penyetelan rantai.'],
            ['Salon Potong Rambut dan Creambath', 'Perawatan rambut modern, pewarnaan balayage, dan penataan untuk acara resmi.'],
            ['Jasa Rias Pengantin Adat Modern', 'Penata rias profesional untuk lamaran, akad nikah, wisuda, dan pemotretan majalah.'],
            ['Tukang Taman dan Potong Rumput', 'Penataan halaman rumah, pembuatan kolam koi minimalis, serta perawatan tanaman hias.'],
            ['Kurir Antar Dokumen Dalam Kota', 'Pengiriman paket ekspres hari yang sama dengan pelacakan status berkala.'],
            ['Sewa Mobil Pick Up Pindahan Kost', 'Angkutan barang rumah tangga dan perlengkapan pameran dalam maupun luar kota.'],
            ['Jasa Cetak Spanduk dan Kartu Nama', 'Percetakan digital resolusi tinggi bahan outdoor untuk kebutuhan promosi toko.'],
            ['Konsultan Arsitektur Rumah Minimalis', 'Pembuatan gambar kerja teknik, visualisasi tiga dimensi, serta rencana anggaran biaya.'],
            ['Pemasangan Kamera CCTV Keamanan', 'Instalasi kamera pengawas resolusi tinggi lengkap dengan pemantauan ponsel.'],
            ['Layanan Laundry Kiloan Antar Jemput', 'Cuci bersih setrika uap rapi wangi untuk pakaian harian, bedcover, dan gorden.'],
            ['Jasa Pembuatan Video Promosi Produk', 'Produksi klip pendek sinematik untuk kampanye pemasaran media sosial bisnis.'],
            ['Terapi Bekam Higienis Panggilan', 'Layanan kesehatan tradisional menggunakan peralatan steril sekali pakai.'],
            ['Jasa Pembersihan Kaca Gedung Tinggi', 'Tim profesional bersertifikat keselamatan kerja untuk perawatan fasad bangunan.'],
            ['Jasa Penerjemah Dokumen Resmi', 'Penerjemahan naskah akademik, akta perusahaan, dan panduan teknis dwibahasa.'],
            ['Layanan Dekorasi Balon Ulang Tahun', 'Penataan latar panggung acara keluarga, pertemuan komunitas, dan pembukaan gerai.'],
        ];

        $remaining = max(0, $poolSize - count($rows));
        $subCount = count($fillerSubjects);
        $cityCount = count($cities);
        $tierCount = count($tiers);

        for ($i = 0; $i < $remaining; $i++) {
            $sub = $fillerSubjects[$i % $subCount];
            $city = $cities[($i * 7) % $cityCount];
            $tier = $tiers[($i * 3) % $tierCount];
            $rows[] = [
                'title' => mb_substr("{$sub[0]} {$tier} {$city}", 0, 150),
                'description' => "{$sub[1]} Melayani area {$city} dengan jadwal fleksibel.",
                'price_min' => 50000 + (($i % 20) * 15000),
                'status' => 'active',
                'created_at' => $now,
                'deleted_at' => null,
            ];
        }

        // Acak urutan pool secara deterministik agar distribusi baris target tersebar merata di seluruh 2,3 juta baris
        $rows = array_slice($rows, 0, $poolSize);
        for ($i = count($rows) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$rows[$i], $rows[$j]] = [$rows[$j], $rows[$i]];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function collectExplainPlans(int $limit): array
    {
        $sampleKw = 'servis kulkas bandung';
        $likeSql = 'EXPLAIN SELECT id, title, price_min FROM `' . self::TABLE_LIKE . "` WHERE status = 'active' AND deleted_at IS NULL AND (title LIKE ? OR description LIKE ?) LIMIT {$limit}";
        $ftsSql = 'EXPLAIN SELECT id, title, price_min FROM `' . self::TABLE_FTS . "` WHERE status = 'active' AND deleted_at IS NULL AND MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE) LIMIT {$limit}";

        $expLike = DB::selectOne($likeSql, ["%{$sampleKw}%", "%{$sampleKw}%"]);
        $expFts = DB::selectOne($ftsSql, [$sampleKw]);

        return [
            'sample_keyword' => $sampleKw,
            'like' => [
                'type' => $expLike->type ?? null,
                'key' => $expLike->key ?? null,
                'rows' => $expLike->rows ?? null,
                'extra' => $expLike->Extra ?? null,
            ],
            'fts' => [
                'type' => $expFts->type ?? null,
                'key' => $expFts->key ?? null,
                'rows' => $expFts->rows ?? null,
                'extra' => $expFts->Extra ?? null,
            ],
        ];
    }

    /**
     * @return array{like_data_mb: float, like_index_mb: float, fts_data_mb: float, fts_index_mb: float, fts_aux_index_mb: float}
     */
    private function measureTableSizesMb(): array
    {
        $dbName = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT TABLE_NAME, DATA_LENGTH, INDEX_LENGTH FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN (?, ?)',
            [$dbName, self::TABLE_LIKE, self::TABLE_FTS]
        );

        $map = [];
        foreach ($rows as $r) {
            $map[$r->TABLE_NAME] = [
                'data' => round(((float) $r->DATA_LENGTH) / 1048576, 2),
                'index' => round(((float) $r->INDEX_LENGTH) / 1048576, 2),
            ];
        }

        // Hitung ukuran tabel auxiliary InnoDB FTS (FTS_<hex_table_id>_*) yang menyimpan inverted index fisik
        $ftsAuxMb = 0.0;
        try {
            $tblMeta = DB::selectOne(
                'SELECT TABLE_ID FROM information_schema.INNODB_TABLES WHERE NAME = ?',
                [$dbName . '/' . self::TABLE_FTS]
            );
            if ($tblMeta && isset($tblMeta->TABLE_ID)) {
                $hexId = strtolower(str_pad(dechex((int) $tblMeta->TABLE_ID), 16, '0', STR_PAD_LEFT));
                $aux = DB::selectOne(
                    'SELECT COALESCE(SUM(FILE_SIZE), 0) AS total_bytes FROM information_schema.INNODB_TABLESPACES WHERE NAME LIKE ?',
                    [$dbName . '/fts_' . $hexId . '_%']
                );
                $ftsAuxMb = round(((float) ($aux->total_bytes ?? 0)) / 1048576, 2);
            }
        } catch (\Throwable) {
            $ftsAuxMb = 0.0;
        }

        return [
            'like_data_mb' => $map[self::TABLE_LIKE]['data'] ?? 0.0,
            'like_index_mb' => $map[self::TABLE_LIKE]['index'] ?? 0.0,
            'fts_data_mb' => $map[self::TABLE_FTS]['data'] ?? 0.0,
            'fts_index_mb' => $map[self::TABLE_FTS]['index'] ?? 0.0,
            'fts_aux_index_mb' => $ftsAuxMb,
        ];
    }

    /**
     * @return array<int, list<array{keyword: string, words: int, like_ms: float, fts_ms: float, diff_ms: float, like_rows: int, fts_rows: int}>>
     */
    private function runKeywordBenchmarks(int $iterations, int $limit): array
    {
        $likeSql = 'SELECT id, title, price_min FROM `' . self::TABLE_LIKE . "` WHERE status = 'active' AND deleted_at IS NULL AND (title LIKE ? OR description LIKE ?) LIMIT {$limit}";
        $ftsSql = 'SELECT id, title, price_min FROM `' . self::TABLE_FTS . "` WHERE status = 'active' AND deleted_at IS NULL AND MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE) LIMIT {$limit}";

        $grouped = [];

        foreach ($this->keywordGroups() as $wordCount => $keywords) {
            $grouped[$wordCount] = [];
            $this->info("Menguji kelompok {$wordCount} kata (10 kata kunci, {$iterations}x pengulangan)...");

            foreach ($keywords as $keyword) {
                $likePattern = '%' . $keyword . '%';
                $likeTotal = 0.0;
                $ftsTotal = 0.0;
                $likeRowCount = 0;
                $ftsRowCount = 0;

                for ($iter = 0; $iter < $iterations; $iter++) {
                    $t0 = hrtime(true);
                    $likeRes = DB::select($likeSql, [$likePattern, $likePattern]);
                    $likeTotal += (hrtime(true) - $t0) / 1_000_000;
                    $likeRowCount = count($likeRes);

                    $t1 = hrtime(true);
                    $ftsRes = DB::select($ftsSql, [$keyword]);
                    $ftsTotal += (hrtime(true) - $t1) / 1_000_000;
                    $ftsRowCount = count($ftsRes);
                }

                $likeAvg = $likeTotal / $iterations;
                $ftsAvg = $ftsTotal / $iterations;

                $grouped[$wordCount][] = [
                    'keyword' => $keyword,
                    'words' => $wordCount,
                    'like_ms' => round($likeAvg, 2),
                    'fts_ms' => round($ftsAvg, 2),
                    'diff_ms' => round($likeAvg - $ftsAvg, 2),
                    'like_rows' => $likeRowCount,
                    'fts_rows' => $ftsRowCount,
                ];

                $this->line(sprintf(
                    '  [%d-kata] %-26s | LIKE: %8.2f ms (%4d rows) | FTS: %8.2f ms (%4d rows)',
                    $wordCount,
                    $keyword,
                    $likeAvg,
                    $likeRowCount,
                    $ftsAvg,
                    $ftsRowCount
                ));
            }
        }

        return $grouped;
    }

    /**
     * @param  array<int, list<array{keyword: string, words: int, like_ms: float, fts_ms: float, diff_ms: float, like_rows: int, fts_rows: int}>>  $grouped
     * @return array<int, array{words: int, mean_like_ms: float, mean_fts_ms: float, diff_ms: float, speedup_x: float, fts_wins: int, total: int}>
     */
    private function summarizeGroups(array $grouped): array
    {
        $summary = [];
        foreach ($grouped as $words => $items) {
            $n = count($items);
            $avgLike = array_sum(array_column($items, 'like_ms')) / $n;
            $avgFts = array_sum(array_column($items, 'fts_ms')) / $n;
            $wins = count(array_filter($items, fn ($r) => $r['fts_ms'] < $r['like_ms']));
            $summary[$words] = [
                'words' => $words,
                'mean_like_ms' => round($avgLike, 2),
                'mean_fts_ms' => round($avgFts, 2),
                'diff_ms' => round($avgLike - $avgFts, 2),
                'speedup_x' => $avgFts > 0 ? round($avgLike / $avgFts, 2) : 0.0,
                'fts_wins' => $wins,
                'total' => $n,
            ];
        }

        return $summary;
    }

    /**
     * Membandingkan urutan hasil top-5 pada data services eksisting: LIKE + latest() vs FTS + relevance_score DESC.
     *
     * @return array<string, array{like: list<string>, fts: list<string>}>
     */
    private function collectRelevanceSamples(): array
    {
        $samples = [];
        foreach (['servis kulkas', 'pembuatan website', 'service ac'] as $kw) {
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
     * Menghitung seluruh metrik Paired Two-Sample t-Test sesuai Tabel 5 Thoib dkk. (2024).
     *
     * @param  array<int, list<array{keyword: string, words: int, like_ms: float, fts_ms: float, diff_ms: float, like_rows: int, fts_rows: int}>>  $grouped
     * @return array<string, float|int>
     */
    private function computePairedTTest(array $grouped): array
    {
        $all = array_merge(...array_values($grouped));
        $n = count($all);
        $likes = array_column($all, 'like_ms');
        $ftss = array_column($all, 'fts_ms');
        $diffs = array_map(fn ($l, $f) => $l - $f, $likes, $ftss);

        $meanLike = array_sum($likes) / $n;
        $meanFts = array_sum($ftss) / $n;
        $meanDiff = array_sum($diffs) / $n;

        $varLike = array_sum(array_map(fn ($v) => ($v - $meanLike) ** 2, $likes)) / ($n - 1);
        $varFts = array_sum(array_map(fn ($v) => ($v - $meanFts) ** 2, $ftss)) / ($n - 1);
        $varDiff = array_sum(array_map(fn ($d) => ($d - $meanDiff) ** 2, $diffs)) / ($n - 1);

        $cov = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $cov += ($likes[$i] - $meanLike) * ($ftss[$i] - $meanFts);
        }
        $cov /= ($n - 1);
        $denomCorr = sqrt($varLike * $varFts);
        $pearsonR = $denomCorr > 0 ? $cov / $denomCorr : 0.0;

        $stdErr = sqrt($varDiff / $n);
        $tStat = $stdErr > 0 ? $meanDiff / $stdErr : 0.0;
        $df = $n - 1;
        $pTwoTail = $this->studentTTwoTailPValue($tStat, $df);
        $pOneTail = $pTwoTail / 2.0;
        $ftsWins = count(array_filter($all, fn ($r) => $r['fts_ms'] < $r['like_ms']));

        return [
            'observations' => $n,
            'mean_like' => round($meanLike, 2),
            'mean_fts' => round($meanFts, 2),
            'mean_diff' => round($meanDiff, 2),
            'variance_like' => round($varLike, 2),
            'variance_fts' => round($varFts, 2),
            'pearson_correlation' => round($pearsonR, 6),
            'hypothesized_mean_diff' => 0,
            'df' => $df,
            't_stat' => round($tStat, 6),
            'p_one_tail' => $pOneTail,
            't_critical_one_tail' => 1.699127,
            'p_two_tail' => $pTwoTail,
            't_critical_two_tail' => 2.045230,
            'speedup_x' => $meanFts > 0 ? round($meanLike / $meanFts, 2) : 0.0,
            'fts_wins' => $ftsWins,
        ];
    }

    private function studentTTwoTailPValue(float $t, int $df): float
    {
        $absT = abs($t);
        if ($absT === 0.0) {
            return 1.0;
        }

        // P(|T| >= |t|) = I_x(df/2, 1/2) dengan x = df / (df + t^2) — identik dengan Excel T.TEST
        $x = $df / ($df + ($absT * $absT));

        return max(0.0, min(1.0, $this->regularizedIncompleteBeta($df / 2.0, 0.5, $x)));
    }

    private function regularizedIncompleteBeta(float $a, float $b, float $x): float
    {
        if ($x <= 0.0) {
            return 0.0;
        }
        if ($x >= 1.0) {
            return 1.0;
        }

        $bt = exp(
            $this->logGamma($a + $b)
            - $this->logGamma($a)
            - $this->logGamma($b)
            + ($a * log($x))
            + ($b * log(1.0 - $x))
        );

        if ($x < ($a + 1.0) / ($a + $b + 2.0)) {
            return $bt * $this->betaContinuedFraction($a, $b, $x) / $a;
        }

        return 1.0 - ($bt * $this->betaContinuedFraction($b, $a, 1.0 - $x) / $b);
    }

    private function betaContinuedFraction(float $a, float $b, float $x): float
    {
        $fpmin = 1.0e-30;
        $eps = 3.0e-15;
        $qab = $a + $b;
        $qap = $a + 1.0;
        $qam = $a - 1.0;
        $c = 1.0;
        $d = 1.0 - ($qab * $x / $qap);
        if (abs($d) < $fpmin) {
            $d = $fpmin;
        }
        $d = 1.0 / $d;
        $h = $d;

        for ($m = 1; $m <= 200; $m++) {
            $m2 = 2 * $m;
            $aa = $m * ($b - $m) * $x / (($qam + $m2) * ($a + $m2));
            $d = 1.0 + ($aa * $d);
            if (abs($d) < $fpmin) {
                $d = $fpmin;
            }
            $c = 1.0 + ($aa / $c);
            if (abs($c) < $fpmin) {
                $c = $fpmin;
            }
            $d = 1.0 / $d;
            $h *= $d * $c;

            $aa = -($a + $m) * ($qab + $m) * $x / (($a + $m2) * ($qap + $m2));
            $d = 1.0 + ($aa * $d);
            if (abs($d) < $fpmin) {
                $d = $fpmin;
            }
            $c = 1.0 + ($aa / $c);
            if (abs($c) < $fpmin) {
                $c = $fpmin;
            }
            $d = 1.0 / $d;
            $del = $d * $c;
            $h *= $del;

            if (abs($del - 1.0) < $eps) {
                break;
            }
        }

        return $h;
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

    private function renderSummary(array $grouped, array $tTest, string $reportMdPath, string $reportJsonPath): void
    {
        $rows = [];
        foreach ($this->summarizeGroups($grouped) as $g) {
            $rows[] = [
                "{$g['words']} kata (10 uji)",
                "{$g['mean_like_ms']} ms",
                "{$g['mean_fts_ms']} ms",
                "{$g['diff_ms']} ms",
                "{$g['speedup_x']}x",
                "{$g['fts_wins']}/10",
            ];
        }
        $rows[] = [
            'Total (30 uji)',
            "{$tTest['mean_like']} ms",
            "{$tTest['mean_fts']} ms",
            "{$tTest['mean_diff']} ms",
            "{$tTest['speedup_x']}x",
            "{$tTest['fts_wins']}/30",
        ];

        $this->table(['Kelompok', 'Rata-rata LIKE', 'Rata-rata FTS', 'Selisih', 'Percepatan', 'FTS Unggul'], $rows);

        $pTwo = $tTest['p_two_tail'] < 1e-6 ? sprintf('%.6e', $tTest['p_two_tail']) : sprintf('%.10f', $tTest['p_two_tail']);
        $sig = $tTest['p_two_tail'] < 0.05 ? 'SIGNIFIKAN (p < 0,05)' : 'TIDAK SIGNIFIKAN (p >= 0,05)';
        $this->info("Paired t-test (df={$tTest['df']}): t Stat = {$tTest['t_stat']} | p two-tail = {$pTwo} -> {$sig}");
        $this->info("JSON: {$reportJsonPath}");
        $this->info("Markdown: {$reportMdPath}");
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function writeMarkdownReport(string $path, array $payload): void
    {
        $t = $payload['paired_t_test'];
        $cfg = $payload['config'];
        $env = $payload['environment'];
        $lines = [
            '# LAPORAN PENGUJIAN FULL-TEXT SEARCH (LIKE vs FTS — METODOLOGI THOIB DKK. 2024)',
            '',
            "- **Tanggal:** {$payload['generated_at']}",
            "- **Lingkungan:** MySQL {$env['mysql_version']} | PHP {$env['php_version']} | {$env['os']} | `innodb_ft_min_token_size = {$env['innodb_ft_min_token_size']}`",
            '- **Dataset:** ' . number_format($cfg['rows_per_table'], 0, ',', '.') . " baris identik per tabel | **Pengulangan:** {$cfg['iterations_per_keyword']}x/kata kunci | **LIMIT:** {$cfg['limit']}",
            "- **Ukuran Tabel:** `bench_services_like` = {$payload['table_sizes_mb']['like_data_mb']} MB data | `bench_services_fts` = {$payload['table_sizes_mb']['fts_data_mb']} MB data + {$payload['table_sizes_mb']['fts_index_mb']} MB index (InnoDB FTS Aux: {$payload['table_sizes_mb']['fts_aux_index_mb']} MB)",
            '',
            '## 1. Ringkasan Per Kelompok',
            '',
            '| Kelompok | Rata-rata LIKE (ms) | Rata-rata FTS (ms) | Selisih (ms) | Percepatan | FTS Unggul |',
            '| :--- | ---: | ---: | ---: | :---: | :---: |',
        ];

        foreach ($payload['groups'] as $g) {
            $lines[] = "| {$g['words']} kata | {$g['mean_like_ms']} | {$g['mean_fts_ms']} | {$g['diff_ms']} | {$g['speedup_x']}x | {$g['fts_wins']}/10 |";
        }
        $lines[] = "| **Total 30 Uji** | **{$t['mean_like']}** | **{$t['mean_fts']}** | **{$t['mean_diff']}** | **{$t['speedup_x']}x** | **{$t['fts_wins']}/30** |";

        $lines[] = '';
        $lines[] = '## 2. Hasil Uji Beda Paired t-Test (Format Tabel 5 Thoib dkk., 2024)';
        $lines[] = '';
        $lines[] = '| Metrik | LIKE (`bench_services_like`) | FTS (`bench_services_fts`) |';
        $lines[] = '| :--- | ---: | ---: |';
        $lines[] = "| Mean (ms) | {$t['mean_like']} | {$t['mean_fts']} |";
        $lines[] = "| Variance | {$t['variance_like']} | {$t['variance_fts']} |";
        $lines[] = "| Observations | {$t['observations']} | {$t['observations']} |";
        $lines[] = "| Pearson Correlation | {$t['pearson_correlation']} | |";
        $lines[] = "| Hypothesized Mean Difference | {$t['hypothesized_mean_diff']} | |";
        $lines[] = "| df | {$t['df']} | |";
        $lines[] = "| t Stat | {$t['t_stat']} | |";
        $lines[] = '| P(T<=t) one-tail | ' . ($t['p_one_tail'] < 1e-6 ? sprintf('%.6e', $t['p_one_tail']) : sprintf('%.12f', $t['p_one_tail'])) . ' | |';
        $lines[] = "| t Critical one-tail | {$t['t_critical_one_tail']} | |";
        $lines[] = '| P(T<=t) two-tail | ' . ($t['p_two_tail'] < 1e-6 ? sprintf('%.6e', $t['p_two_tail']) : sprintf('%.12f', $t['p_two_tail'])) . ' | |';
        $lines[] = "| t Critical two-tail | {$t['t_critical_two_tail']} | |";
        $lines[] = '';
        $lines[] = '## 3. Detail 30 Kata Kunci';
        $lines[] = '';
        $lines[] = '| Kelompok | Kata Kunci | LIKE (ms) | FTS (ms) | Selisih (ms) | Baris LIKE | Baris FTS |';
        $lines[] = '| :---: | :--- | ---: | ---: | ---: | ---: | ---: |';

        foreach ($payload['details'] as $words => $items) {
            foreach ($items as $r) {
                $lines[] = "| {$words} kata | {$r['keyword']} | {$r['like_ms']} | {$r['fts_ms']} | {$r['diff_ms']} | {$r['like_rows']} | {$r['fts_rows']} |";
            }
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, implode(PHP_EOL, $lines) . PHP_EOL);
    }
}
