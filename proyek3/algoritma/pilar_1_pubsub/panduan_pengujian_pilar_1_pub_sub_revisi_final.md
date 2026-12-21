# Panduan Pengujian Pilar 1 — Publish–Subscribe & Channel Multiplexing (Revisi Final)

Dokumen ini merupakan panduan operasional terbaru untuk pengujian **Pilar 1 (Baseline vs Optimized)** pada proyek **FindServices**. Seluruh langkah telah disesuaikan dengan temuan dan perbaikan teknis di lingkungan lokal Windows/Laragon (Apache, MySQL, Redis, Laravel Reverb, Playwright, dan k6).

---

## 1. Ringkasan File & Perbaikan Skrip

1. **Seeder Idempotent 100 Booking:** `RealtimeBenchmarkSeeder.php`
   - Membuat tepat 100 booking aktif (`confirmed` / `in_progress`, `final_price = 50000`, `payment_method = 'manual'`) antara Provider ID 1 dan Customer ID 2 dengan tag `[BENCHMARK_REALTIME]`, lalu menyimpan metadata ke `storage/app/realtime_benchmark_manifest.json`.
   - **Catatan Password:** Blok `Hash::make('password')` di dalam seeder hanyalah *fallback* jika User ID 1 atau ID 2 belum ada. Jika kedua akun sudah ada di database, password asli tidak tertimpa dan tetap digunakan saat login pengujian.

2. **Skrip Uji 1A & 1B (Browser Riil):** `pilar1_playwright.py`
   - **Perbaikan Login:** Menggunakan selector tombol `Masuk Akun` (`get_by_role("button", name="Masuk Akun")`) karena komponen `<PrimaryButton>` di `Login.vue` tidak memiliki atribut eksplisit `type="submit"`.
   - **Perbaikan Stabilitas Halaman:** Mengganti `networkidle` dengan `domcontentloaded` + loop tunggu aktivitas WebSocket agar tidak *timeout* akibat koneksi WebSocket/polling aktif.
   - **Pemisahan Channel (Uji 1A):** Menambahkan `booking_channel_count` untuk memisahkan channel booking dari channel global `AuthenticatedLayout` (`chat.*` & `App.Models.User.*`).
   - **Filter Event & Render (Uji 1B):** Menyaring frame WebSocket secara ketat dengan `event_name.endswith("BookingStatusUpdated")` agar tidak tertukar dengan `BookingStatusUpdatedNotification`, serta memfilter `t_render >= t_consume` agar tidak terjadi anomali $L_{\text{total}} < L_{\text{trans}}$.

3. **Skrip Uji 1A ($B = 10, 50, 100$) & Uji 1C (30 VU Load):** `pilar1_k6_pubsub.js`
   - **Perbaikan Target Channel:** Menggunakan `manifest.bookings.slice(-BOOKING_COUNT).reverse()` agar booking target (`#100`) selalu ikut ter-subscribe di awal.
   - **Perbaikan Timeout & Skenario:** Timeout Uji 1A dinaikkan ke 60 detik agar skenario $B = 100$ berhasil mencatat `init_subscribe_avg_ms`. Skenario Uji 1C diubah ke `per-vu-iterations` (1 iterasi/VU) agar tidak terjadi login ulang saat `gracefulStop`.
   - **Pengaman & Parameter Tambahan:** Mendukung `-e AUTH_BATCH_SIZE=1`, `-e PUBLISH_START_SEC`, pengaman `try/catch` saat parsing JSON auth, metrik per iterasi untuk Uji 1A (`*_per_iter`), serta `subscribed_completed` untuk memverifikasi 30/30 VU selesai handshake.

4. **Skrip Analisis Statistik:** `analyze_pilar1.py`
   - Khusus membaca output JSON dari **`pilar1_playwright.py`** (`uji_1b.samples`), lalu mencetak JSON hasil perhitungan Mean, SD, $\text{CI}_{95\%}$, *Shapiro-Wilk* / *Welch's t-test* / *Mann-Whitney U*, dan *Cohen's d* ke `stdout` (bisa disimpan dengan operator `>`).

5. **Dokumen Laporan Hasil:** `HASIL_PENGUJIAN_PILAR1_PUBSUB.md`
   - Memuat metadata lingkungan, temuan audit kode, dan tabel Sheet 1–3 yang siap diisi angka hasil eksekusi.

---

## 2. Temuan Penting & Persiapan Pra-Uji (Wajib)

1. **Gunakan Apache Laragon, Matikan `php artisan serve` untuk Uji 1C:**
   - `php artisan serve` di Windows bersifat *single-threaded* dan akan macet saat melayani 30 VU paralel (`Insufficient VUs`, 30 iterasi terputus).
   - Gunakan Virtual Host Laragon terpisah: `http://findservices-baseline.test` (folder `FindServices-baseline`) dan `http://findservices.test` (folder `FindServices`). **Matikan `php artisan serve`**, tetapi **tetap jalankan `php artisan reverb:start`**.

2. **Konfigurasi Thread Apache & Koneksi MySQL (Mencegah HTTP 500):**
   - **Apache (`httpd.conf`):** Tambahkan di bagian bawah file untuk mencegah error `AH00326: Server ran out of threads`:
     ```apache
     <IfModule mpm_winnt_module>
         ThreadsPerChild        250
         MaxConnectionsPerChild 0
     </IfModule>
     ```
   - **MySQL (`my.ini`):** Tambahkan `max_connections=300` di bawah `[mysqld]`.
   - **Restart** Apache dan MySQL di Laragon setelah menyimpan perubahan.

3. **Wajib `php artisan config:cache` & `route:cache` (Mencegah Bug `putenv` Windows):**
   - Pada Apache Windows (`mod_php`), membaca `.env` di setiap request tidak *thread-safe* sehingga memicu `make('encrypter')` error (`HTTP 500` ganda dan `HTTP 403`).
   - Wajib jalankan `php artisan config:cache` dan `php artisan route:cache` di **kedua folder** setiap kali selesai mengubah `.env`.

4. **Tambahkan `public int $sent_at` pada `BookingStatusUpdated.php` (Baseline & Optimized):**
   - Tanpa `sent_at`, metrik `T_avg_latency_ms` dan `P_star_throughput` pada Uji 1C k6 akan bernilai `0`. Tambahkan sementara di **kedua branch** (lalu hapus/revert setelah pengujian selesai):
     ```php
     public $booking;
     public int $sent_at;

     public function __construct(Booking $booking)
     {
         $this->booking = $booking;
         $this->sent_at = (int) round(microtime(true) * 1000);
     }
     ```

5. **Pemisahan Fase Handshake vs Publish pada Uji 1C:**
   - Pada mode Baseline ($B = 50$, 30 VU = 1.500 auth request), handshake memakan ~49 detik. Jika publisher mulai menembak di detik ke-15/20, pesan akan tertahan di buffer sinkron k6 dan membuat `T_avg_latency_ms` membengkak semu (~8,8 detik).
   - Gunakan `-e PUBLISH_START_SEC=65` untuk **Baseline** dan `-e PUBLISH_START_SEC=10` untuk **Optimized** agar pengujian mengukur latensi *steady-state* secara objektif.

6. **Temuan `paginate(6)` di `BookingController::index()`:**
   - Di UI `/bookings` (Playwright), Baseline hanya men-subscribe 6 channel booking per halaman ($B_{\text{UI}} = 6$). Kurva skala penuh $B = 10, 50, 100$ diuji melalui `pilar1_k6_pubsub.js`.

---

## 3. Langkah Eksekusi Pengujian

### Langkah 1: Aktifkan Layanan Dasar & Jalankan Seeder

1. Buka Laragon → **Start All** (pastikan Apache & MySQL aktif dengan konfigurasi `ThreadsPerChild=250` dan `max_connections=300`).
2. Jalankan Redis di terminal terpisah:
   ```powershell
   C:\laragon\bin\redis\redis-x64-5.0.14.1\redis-server.exe
   ```
3. Dari `C:\laragon\www\FindServices`, jalankan seeder:
   ```powershell
   php artisan db:seed --class=RealtimeBenchmarkSeeder
   ```

### Langkah 2: Siapkan Workspace Baseline (`FindServices-baseline`)

1. Buat worktree terpisah (jika belum ada):
   ```powershell
   git worktree add ..\FindServices-baseline main
   ```
2. Di folder `C:\laragon\www\FindServices-baseline`:
   - Pastikan `.env` mengarah ke lokal: `APP_DEBUG=false`, `SESSION_DOMAIN=null`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `VITE_REVERB_HOST="localhost"`, `VITE_REVERB_PORT=8080`, `VITE_REVERB_SCHEME=http`.
   - Pastikan `public int $sent_at` sudah ditambahkan di `app/Events/BookingStatusUpdated.php`.
   - Build aset, cache config, dan jalankan Reverb + Queue Worker (tanpa `php artisan serve`):
     ```powershell
     npm run build
     php artisan optimize:clear
     php artisan config:cache
     php artisan route:cache
     ```
   - Di 2 terminal terpisah (di dalam `FindServices-baseline`):
     ```powershell
     php artisan reverb:start --port=8080
     php artisan queue:work database
     ```
   - Buka `http://findservices-baseline.test/login` di browser untuk memastikan Virtual Host Laragon aktif.

### Langkah 3: Jalankan Pengujian Baseline

Jalankan dari `C:\laragon\www\FindServices` (ganti email & password sesuai akun uji Anda):

```powershell
# 1. Uji 1A + 1B Browser Riil (Playwright)
proyek3\data_scraping\venv\Scripts\python.exe proyek3\algoritma\benchmarks\pilar1_playwright.py --mode baseline --base-url "http://findservices-baseline.test" --customer-password "user1234" --provider-password "admin123"

# 2. Uji 1A Skalabilitas (k6) B=10, 50, 100
k6 run -e BASE_URL=http://findservices-baseline.test -e MODE=baseline -e TEST_CASE=1A -e BOOKING_COUNT=10 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
k6 run -e BASE_URL=http://findservices-baseline.test -e MODE=baseline -e TEST_CASE=1A -e BOOKING_COUNT=50 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
k6 run -e BASE_URL=http://findservices-baseline.test -e MODE=baseline -e TEST_CASE=1A -e BOOKING_COUNT=100 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js

# 3. Uji 1C Beban 30 VU (k6) — PUBLISH_START_SEC=65 agar handshake tuntas sebelum publish
k6 run -e BASE_URL=http://findservices-baseline.test -e MODE=baseline -e TEST_CASE=1C -e BOOKING_COUNT=50 -e AUTH_BATCH_SIZE=1 -e PUBLISH_START_SEC=65 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" -e PROVIDER_EMAIL="admin@admin.com" -e PROVIDER_PASSWORD="admin123" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
```

### Langkah 4: Hentikan Proses Baseline, Jalankan Pengujian Optimized

1. Matikan `reverb:start` dan `queue:work` milik folder `FindServices-baseline`.
2. Di folder `C:\laragon\www\FindServices` (branch `real-time_algoritm`):
   - Pastikan `.env` memakai `APP_DEBUG=false`, `SESSION_DOMAIN=null`, `REDIS_CLIENT=predis`, `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, dan `VITE_REVERB_*` lokal.
   - Pastikan `public int $sent_at` sudah ditambahkan di `app/Events/BookingStatusUpdated.php`.
   - Build aset dan cache config:
     ```powershell
     npm run build
     php artisan optimize:clear
     php artisan config:cache
     php artisan route:cache
     ```
   - Jalankan di 2 terminal terpisah (di dalam `FindServices`):
     ```powershell
     php artisan reverb:start --port=8080
     php artisan queue:work redis
     ```
     *(Wajib menjalankan `queue:work` karena `BookingStatusUpdated` pada versi Optimized memakai `ShouldBroadcast`.)*
3. Jalankan rangkaian uji Optimized:
   ```powershell
   # 1. Uji 1A + 1B Browser Riil (Playwright)
   proyek3\data_scraping\venv\Scripts\python.exe proyek3\algoritma\benchmarks\pilar1_playwright.py --mode optimized --base-url "http://findservices.test" --customer-password "user1234" --provider-password "admin123"

   # 2. Uji 1A Skalabilitas (k6) B=10, 50, 100
   k6 run -e BASE_URL=http://findservices.test -e MODE=optimized -e TEST_CASE=1A -e BOOKING_COUNT=10 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
   k6 run -e BASE_URL=http://findservices.test -e MODE=optimized -e TEST_CASE=1A -e BOOKING_COUNT=50 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
   k6 run -e BASE_URL=http://findservices.test -e MODE=optimized -e TEST_CASE=1A -e BOOKING_COUNT=100 -e AUTH_BATCH_SIZE=1 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js

   # 3. Uji 1C Beban 30 VU (k6) — PUBLISH_START_SEC=10 karena hanya 30 auth request
   k6 run -e BASE_URL=http://findservices.test -e MODE=optimized -e TEST_CASE=1C -e BOOKING_COUNT=50 -e AUTH_BATCH_SIZE=1 -e PUBLISH_START_SEC=10 -e CUSTOMER_EMAIL="user@user.com" -e CUSTOMER_PASSWORD="user1234" -e PROVIDER_EMAIL="admin@admin.com" -e PROVIDER_PASSWORD="admin123" proyek3\algoritma\benchmarks\pilar1_k6_pubsub.js
   ```

### Langkah 5: Jalankan Analisis Statistik (Uji 1B)

```powershell
proyek3\data_scraping\venv\Scripts\python.exe proyek3\algoritma\benchmarks\analyze_pilar1.py --baseline proyek3\algoritma\benchmarks\pilar1_playwright_baseline.json --optimized proyek3\algoritma\benchmarks\pilar1_playwright_optimized.json > proyek3\algoritma\benchmarks\hasil_analisis_pilar1.json
```

---

## 4. Saran & Catatan Evaluasi untuk Laporan

- **Verifikasi Kebersihan Data Sebelum Dicatat:** Pada Uji 1C, pastikan `subscribed_completed` bernilai `30`, `auth_requests` tepat `1500` (Baseline `B=50`) atau `30` (Optimized), `messages_delivered` mendekati `1350`, dan tidak ada log `Auth failed` di terminal k6. Pada Uji 1B, pastikan `used_server_sent_at` bernilai `true` di kedua mode.
- **Penjelasan Trade-off `ShouldBroadcastNow` vs `ShouldBroadcast`:** Pada Uji 1B (beban 1 user), latensi $L_{\text{trans}}$ pada Optimized bisa setara atau sedikit lebih tinggi beberapa milidetik dibanding Baseline karena adanya hop antrean Redis (`Laravel -> Redis -> Queue Worker -> Reverb`). Jelaskan hal ini secara objektif di laporan bahwa keunggulan utama Pilar 1 berada pada reduksi subscription $O(N) \to O(1)$ (Uji 1A) dan kestabilan kapasitas broker saat banyak user (Uji 1C).
- **Bersihkan Perubahan Sementara:** Setelah seluruh data Pilar 1 terkumpul dan tervalidasi, hapus kembali baris sementara `public int $sent_at` dari `BookingStatusUpdated.php` (atau biarkan hanya di branch pengujian) agar kode produksi tetap bersih.