# TO-DO LIST IMPLEMENTASI & PENGUJIAN FULL-TEXT SEARCH (FTS)
**Branch:** `fts_algorithm`  
**Rujukan Metodologi Utama:** Thoib dkk. (2024) — *Perbandingan Performa Pencarian Data Berbasis Teks dengan dan Tanpa Full-Text Index pada Basis Data MySQL* (ditambah opsi uji skala/insert dari Hajar dkk., 2022).

> [!NOTE]
> File ini digunakan sebagai panduan kerja di lokal. Saat melakukan `git commit` ke branch `fts_algorithm`, pastikan **hanya file kode** (migrasi, controller, seeder/command benchmark, test) yang di-commit agar folder `Proyek 3/` tidak ikut masuk ke branch fitur.

---

## Fase 1: Persiapan Lingkungan & Data Uji Skala Besar
- [x] **1.1 Verifikasi koneksi MySQL & kondisi awal database**
  - Layanan MySQL aktif (`MySQL 8.4.3`, `DB_CONNECTION=mysql`, `DB_DATABASE=findservice`).
  - Jumlah data eksisting tabel `services` dari `findservice.sql`: **129 baris** total (**119 aktif**).
- [x] **1.2 Cek batas minimum karakter token InnoDB MySQL**
  - Nilai `innodb_ft_min_token_size` terverifikasi = **`3`** (token `< 3` huruf seperti `AC`, `TV`, `WC`, `SD` di data eksisting ditangani via fallback/hybrid di `Service::scopeFullTextSearch`).
- [x] **1.3 Siapkan generator data uji skala besar (50.000 – 100.000+ baris)**
  - Diimplementasikan pada command [BenchmarkFullTextSearch.php](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/app/Console/Commands/BenchmarkFullTextSearch.php) menggunakan tabel terisolasi `bench_services_like` & `bench_services_fts` (mengambil template dari `services` eksisting tanpa mengubah data asli `findservice.sql`).

---

## Fase 2: Implementasi Full-Text Search di Laravel + MySQL
- [x] **2.1 Buat migrasi `FULLTEXT INDEX` pada tabel `services`**
  - Dibuat migrasi [2026_12_07_000001_add_fulltext_index_to_services_table.php](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/database/migrations/2026_12_07_000001_add_fulltext_index_to_services_table.php) (`services_title_description_fulltext`) dengan guard `DB::getDriverName() === 'mysql'` agar test SQLite tetap aman, dan sudah dijalankan (`php artisan migrate`).
- [x] **2.2 Implementasi kueri FTS & *Relevance Score* di [SearchController.php](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/app/Http/Controllers/SearchController.php)**
  - Menggunakan `Service::scopeFullTextSearch` (`MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE)`), pengurutan `orderByDesc('relevance_score')->latest()`, serta fallback token `< 3` karakter dan driver non-MySQL.
- [x] **2.3 Implementasi kueri FTS di [MarketplaceController.php](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/app/Http/Controllers/MarketplaceController.php)**
  - Mengganti filter `search` ke `fullTextSearch`, memperbaiki `select('services.*')` agar `reviews_avg_rating`, `relevance_score`, dan `distance` tidak saling menimpa, serta mengurutkan berdasarkan `relevance_score` saat pencarian teks aktif tanpa filter lokasi.

---

## Fase 3: Desain & Eksekusi Pengujian Perbandingan (*Before vs After*)
- [x] **3.1 Susun 30 kata kunci uji domain FindServices (meniru Tabel 1 Thoib dkk., 2024)**
  - 30 kata kunci (10 satu kata, 10 dua kata, 10 tiga kata) tertanam di [BenchmarkFullTextSearch.php](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/app/Console/Commands/BenchmarkFullTextSearch.php).
- [x] **3.2 Buat Artisan Command benchmark otomatis (`LIKE` vs `FTS`)**
  - Command `php artisan fts:benchmark` sudah dibuat & lolos *smoke test* 1.000 baris (`LIKE` + `FTS` + uji batch `INSERT`).
- [ ] **3.3 Jalankan benchmark skala besar & uji beda *t-test* ($\alpha = 0{,}05$) oleh Anda**
  - Jalankan `php artisan fts:benchmark --rows=50000 --iterations=5` (atau `--rows=100000`) untuk mendapatkan hasil uji skala besar sebenarnya + `t Stat` & `p-value` yang tersimpan ke `storage/app/fts_benchmark_report.md`.
- [ ] **3.4 Tinjau perbandingan kualitas urutan relevansi hasil (*Before vs After*)**
  - Periksa bagian akhir `storage/app/fts_benchmark_report.md` untuk melihat urutan top-5 `LIKE + latest()` vs `FTS + relevance_score DESC`.

---

## Fase 4: Verifikasi Fungsional & Finalisasi Branch `fts_algorithm`
- [x] **4.1 Uji otomatis PHPUnit (`SearchControllerTest` & `MarketplaceControllerTest`)**
  - Ditambahkan test kata kunci pendek 2 huruf (`AC`), pengurutan relevansi judul, dan kombinasi filter kategori + pencarian.
- [ ] **4.2 Uji manual UI browser & `php artisan test` penuh**
  - Jalankan `php artisan serve` + `npm run dev`, lalu uji halaman `/search` dan `/marketplace` di browser (Load More, filter kombinasi, kata kunci pendek `AC`/`TV`).
- [ ] **4.3 Dokumentasikan bukti & commit rapi ke branch `fts_algorithm`**
  - Ambil hasil tabel & *t-test* dari `storage/app/fts_benchmark_report.md` untuk laporan Proyek 3, lalu `git add` hanya file kode implementasi (`app/`, `database/migrations/`, `tests/`) sebelum `git commit` dan `git push -u origin fts_algorithm`.
