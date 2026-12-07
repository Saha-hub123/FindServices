# Panduan Pengujian Optimalisasi Sistem Realtime — FindServices

Dokumen ini merangkum penetapan alat ukur (*testing stack*), alur pengujian *end-to-end* (Baseline vs Optimized), catatan kritis eksperimen, serta panduan langkah demi langkah dan format pencatatan untuk **Pilar 1 (Publish–Subscribe & Channel Multiplexing)**.

---

## 1. Penetapan Alat Ukur (*Testing Stack*)

Pemilihan alat ukur difokuskan agar pengujian di lingkungan Windows/Laragon berjalan efisien, *reproducible*, dan memenuhi seluruh rumus metrik dari jurnal acuan tanpa tumpang tindih fungsi.

| Alat Ukur | Status | Peran Spesifik dalam Pengujian | Alasan Pemilihan / Eliminasi |
| :--- | :--- | :--- | :--- |
| **Playwright** *(Python via `venv` lokal)* | **Utama** | Pilar 1 ($N_{\text{sub}}$, $L_{\text{total}}$ hingga render DOM) & Pilar 3 (uji 30 sampel $D_i$, rekaman `.har` idle 5 menit). | Tersedia di lingkungan lokal; mampu mengukur hingga render UI Vue ($t_{\text{render}}$), merekam `.har` otomatis, dan menjalankan uji di `localhost` bebas *clock skew*. |
| **k6** (`k6/http` & `k6/ws`) | **Utama** | Pilar 1 (simulasi multi-klien WS & $P^*$), Pilar 2 (latensi P50/P75/P95/P99 & throughput HTTP), Pilar 3 (uji skala banyak user pada `/api/test-latency`). | Menggantikan ApacheBench (`ab`) dan skrip Node.js WS terpisah. Mendukung WebSocket dan menghasilkan persentil P50–P99 secara bawaan. |
| **`redis-cli.exe`** (`INFO stats`) & **`DB::enableQueryLog()`** | **Utama** | Pilar 2 (*Cache Hit Ratio*, reduksi jumlah & durasi query SQL, durasi eksekusi queue job). | Mengukur performa nyata tanpa overhead berat. **Hindari Debugbar/Telescope** saat pencatatan metrik waktu karena menambah latensi dan query ekstra. |
| **Python (`pandas`, `scipy.stats`)** | **Utama (Analisis)** | Menghitung Mean, SD, Jitter, $\text{CI}_{95\%}$, uji normalitas (*Shapiro-Wilk*), *t-test* / *Mann-Whitney U*, dan *Cohen's d*. | Memastikan perhitungan statistik akurat dan memudahkan pembuatan grafik laporan. |
| **Chrome DevTools** & **Reverb `--debug`** | **Pendukung (Verifikasi)** | Bukti visual (*screenshot*) frame `pusher:subscribe`, trafik channel, dan verifikasi koneksi sebelum tes. | **Wajib dimatikan** saat pengambilan angka benchmark agar logging `stdout` Reverb dan panel DevTools tidak memperlambat eksekusi. |
| **`redis-benchmark.exe`** | **Opsional** | Profil kapasitas mentah (*raw RPS*) server Redis Laragon (`redis-x64-5.0.14.1`). | Cukup dijalankan 1 kali untuk dokumentasi spesifikasi lingkungan broker. |

---

## 2. Ringkasan Alur Pengujian End-to-End (A/B Testing)

Seluruh pengujian dilakukan dua kali dengan lingkungan dan basis data identik: **Baseline** (sebelum optimasi) vs **Optimized** (sesudah optimasi).

1. **Tahap 0 — Persiapan & Kontrol Eksperimen:**
   * Siapkan dua *commit*/*branch* Git (Baseline vs Optimized) dan *snapshot* database yang sama (minimal 1 Customer, 1 Provider, dan 100 Booking aktif).
   * Set `APP_DEBUG=false`, jalankan `php artisan optimize`, tutup aplikasi berat, dan jalankan `php artisan reverb:start` **tanpa** `--debug`.
   * Lakukan *warm-up* sebelum mulai merekam data agar OPcache PHP dan koneksi Redis sudah terbentuk.
2. **Tahap 1 — Pilar 1 (Pub/Sub & Channel Multiplexing):**
   * Uji perubahan kompleksitas subscription $O(N) \to O(1)$ pada `Bookings/Index.vue`, ukur $L_{\text{trans}}$, $L_{\text{total}}$, Jitter ($\bar{J}$), dan *Subscription Throughput* ($P^*$).
3. **Tahap 2 — Pilar 2 (Async Queue, Redis Broker & Caching):**
   * Uji endpoint pemicu broadcast (`PATCH /bookings/{booking}/status`) dengan `k6` (10 VU normal & 50 VU beban puncak) untuk metrik P50/P75/P95/P99 dan throughput.
   * Ukur kecepatan pemrosesan 100 job pada `queue:work database` vs `queue:work redis`, *Cache Hit Ratio* Redis, dan reduksi query SQL (`DB::enableQueryLog()`).
4. **Tahap 3 — Pilar 3 (Full-Duplex WebSocket vs HTTP Polling 10 Detik):**
   * Uji 30 sampel *End-to-End Delivery Delay* ($\bar{D}$, SD, $\text{CI}_{95\%}$, *Speedup*) dan uji idle 5 menit (rekaman `.har`) untuk menghitung beban HTTP request dan efisiensi bandwidth (bytes).
5. **Tahap 4 — Pengolahan Data & Uji Statistik:**
   * Uji normalitas (*Shapiro-Wilk*) $\to$ *Independent t-test* (normal) atau *Mann-Whitney U* (non-normal), hitung *Cohen's d* ($|d| \ge 0.8$ = efek besar), dan $\text{CI}_{95\%}$ ($t_{0.025,\,29} = 2.045$).

---

## 3. Catatan Kritis & Saran Eksperimen

* **Trade-off `ShouldBroadcast` (Async):** Pada beban 1 user, $L_{\text{trans}}$ bisa sedikit lebih tinggi beberapa milidetik dibanding `ShouldBroadcastNow` karena ada hop antrean (`Laravel -> Redis -> Queue Worker -> Reverb -> Browser`). Keunggulan utamanya terlihat pada waktu respons HTTP yang lebih cepat dan *tail latency* (P95/P99) saat konkurensi tinggi (30–50 VU).
* **Peran `POST /api/test-latency`:** Gunakan untuk benchmark transportasi Reverb skala banyak user di `k6`, namun tetap gunakan endpoint bisnis asli untuk Pilar 1 (`Bookings/Index.vue`) dan Pilar 2 (`PATCH /bookings/{booking}/status`).
* **Spesifikasi Lokal (`predis/predis` & Redis Windows 5.0.14):** Cantumkan versi PHP, Laravel, Reverb, Predis, Redis Windows, serta spesifikasi CPU/RAM di laporan agar konteks angka absolut jelas.
* **Channel Mismatch Baseline pada `ReviewSubmitted`:** Jangan gunakan `ReviewSubmitted` untuk komparasi latensi Baseline vs Optimized karena di Baseline event ini tidak diterima klien; dokumentasikan sebagai temuan pengujian fungsional.
* **Isolasi *Cache Hit Ratio* Redis:** Karena Cache, Queue, dan Session sama-sama memakai Redis, pisahkan DB Redis (`REDIS_CACHE_DB=1`, `REDIS_QUEUE_DB=2`, `REDIS_SESSION_DB=3`) atau gunakan *event listener* Laravel (`CacheHit` & `CacheMissed`) agar perhitungan *Hit Ratio* tidak tercampur.
* **Konsistensi Chat (`ShouldBroadcastNow`):** Bedakan secara jelas di laporan antara event *real-time sync* (chat) dan *async queued* (booking & notifikasi).

---

## 4. Panduan Detail Pengujian Pilar 1 (Publish–Subscribe & Channel Multiplexing)

Lakukan seluruh langkah berikut pada versi **Baseline**, lalu ulangi persis sama pada versi **Optimized**. Jangan lupa menjalankan `npm run build` setiap kali berpindah *commit* atau mengubah kode Vue.

### Persiapan Khusus Pilar 1
* Siapkan 1 akun Customer dan 1 akun Provider dengan data booking aktif untuk skenario **$B = 10$**, **$B = 50$**, dan **$B = 100$** booking.
* Jalankan layanan sesuai versi:
  * **Baseline:** Laravel + `php artisan reverb:start` + `php artisan queue:work database`.
  * **Optimized:** Redis Server + Laravel + `php artisan reverb:start` + `php artisan queue:work redis`.
* Gunakan browser Chrome mode **Incognito** dengan `APP_DEBUG=false`.

### Uji 1A: Jumlah Subscription & Auth Handshake ($N_{\text{sub}}$)
*Alat: Chrome DevTools (Network). Skenario: $B = 10, 50, 100$.*

1. Login sebagai **Customer** di Chrome Incognito.
2. Buka **DevTools (`F12`)** $\to$ tab **Network** $\to$ centang **Preserve log** $\to$ klik **Clear**.
3. Akses halaman `/bookings` (`Bookings/Index.vue`) dan tunggu hingga selesai termuat.
4. **Catat HTTP Auth Request:** filter **`Fetch/XHR`** lalu cari `broadcasting/auth`. Catat jumlah request `POST /broadcasting/auth`, waktu selesai (*Finish time*), dan total *Transferred bytes*.
5. **Catat WS Subscription:** filter **`WS`** $\to$ klik koneksi Reverb $\to$ tab **Messages**. Hitung jumlah pesan keluar (panah hijau ke atas) bertipe **`pusher:subscribe`** dan ukuran payload-nya.
6. *(Opsional screenshot)*: jalankan sementara `php artisan reverb:start --debug` untuk bukti daftar channel di terminal, lalu matikan lagi sebelum Uji 1B.

### Uji 1B: Latensi ($L_{\text{trans}}$, $L_{\text{total}}$) & Jitter ($\bar{J}$)
*Alat: Logging timestamp sementara di Laravel & Vue. Skenario: $B = 50$, ambil **30 sampel** (buang 2 sampel pertama sebagai warm-up).*

1. Tambahkan timestamp server di `app/Events/BookingStatusUpdated.php` pada method `broadcastWith()`:
   ```php
   'sent_at' => (int) round(microtime(true) * 1000),
   ```
2. Tambahkan pencatat waktu di `resources/js/Pages/Bookings/Index.vue` (import `nextTick` dari `'vue'`) di dalam listener `BookingStatusUpdated`:
   ```js
   const tConsume = Date.now();
   // ... kode update state booking yang sudah ada ...
   nextTick(() => {
       const tRender = Date.now();
       window.__pilar1Logs = window.__pilar1Logs || [];
       window.__pilar1Logs.push({
           sample: window.__pilar1Logs.length + 1,
           t_produce: e.sent_at,
           t_consume: tConsume,
           t_render: tRender,
           L_trans_ms: tConsume - e.sent_at,
           L_total_ms: tRender - e.sent_at,
       });
       console.table(window.__pilar1Logs.slice(-1));
   });
   ```
3. Buka 2 jendela browser di PC/`localhost` yang sama: **Jendela 1 (Customer)** di `/bookings`, **Jendela 2 (Provider)** untuk memicu perubahan status booking sebanyak **32 kali** (jeda 2 detik per trigger).
4. Ekspor 30 sampel valid dari Console Jendela 1 ke clipboard:
   ```js
   copy(window.__pilar1Logs.slice(2))
   ```

### Uji 1C: *Subscription Throughput* ($P^*$)
*Alat: `k6` (`k6/ws` + `k6/http`).*

1. Jalankan skrip `k6` selama **60 detik** dengan **30 Virtual Users (VU)** yang membuka koneksi WebSocket ke Reverb:
   * **Baseline:** tiap VU subscribe ke banyak channel (`booking.1` s.d. `booking.50`).
   * **Optimized:** tiap VU subscribe ke 1 channel (`user.{hash}.bookings`).
2. Picu pengiriman event secara berkala selama 60 detik tersebut.
3. Catat rata-rata pesan diterima per detik ($L^*$, dalam $\text{msgs/s}$) dan rata-rata latensi pengiriman ($T$), lalu hitung:
   $$P^* = \frac{L^*}{T}$$

---

## 5. Format Tabel Pencatatan Pilar 1

### Sheet 1: Hasil Uji 1A ($N_{\text{sub}}$ & Overhead Handshake)

| Skenario ($B$) | Versi | Jumlah `POST /broadcasting/auth` | Jumlah Frame `pusher:subscribe` | Total Bytes Handshake (KB) | Waktu Selesai Inisialisasi (ms) | Reduksi Subscription (%) |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| $B = 10$ | Baseline | ... | ... | ... | ... | — |
| $B = 10$ | Optimized | ... | ... | ... | ... | $\frac{10-1}{10} \times 100\%$ |
| $B = 50$ | Baseline | ... | ... | ... | ... | — |
| $B = 50$ | Optimized | ... | ... | ... | ... | $\frac{50-1}{50} \times 100\%$ |
| $B = 100$ | Baseline | ... | ... | ... | ... | — |
| $B = 100$ | Optimized | ... | ... | ... | ... | $\frac{100-1}{100} \times 100\%$ |

### Sheet 2: Hasil Uji 1B (30 Sampel Latensi & Jitter — Pisahkan Baseline & Optimized)

| Sampel ke-$i$ | $t_{\text{produce}}$ (ms) | $t_{\text{consume}}$ (ms) | $t_{\text{render}}$ (ms) | $L_{\text{trans}} = t_{\text{consume}} - t_{\text{produce}}$ (ms) | $L_{\text{total}} = t_{\text{render}} - t_{\text{produce}}$ (ms) | Jitter $J_i = \lvert L_i - L_{i-1} \rvert$ (ms) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 1 | ... | ... | ... | ... | ... | *(kosong)* |
| 2 | ... | ... | ... | ... | ... | $\lvert L_2 - L_1 \rvert$ |
| ... | ... | ... | ... | ... | ... | ... |
| 30 | ... | ... | ... | ... | ... | $\lvert L_{30} - L_{29} \rvert$ |
| **Mean** | — | — | — | **Mean $L_{\text{trans}}$** | **Mean $L_{\text{total}}$** | **Mean Jitter ($\bar{J}$)** |
| **SD** | — | — | — | **SD $L_{\text{trans}}$** | **SD $L_{\text{total}}$** | — |

### Sheet 3: Rekapitulasi Uji 1C & Uji Statistik Akhir

| Metrik Evaluasi Pilar 1 | Baseline | Optimized | Selisih / Peningkatan | Keterangan Uji Statistik |
| :--- | :---: | :---: | :---: | :--- |
| Rata-rata $L_{\text{trans}}$ (ms) $\pm$ SD | ... | ... | ... % | *p-value* ($<0.05$?) & *Cohen's d* |
| Rata-rata $L_{\text{total}}$ (ms) $\pm$ SD | ... | ... | ... % | *p-value* ($<0.05$?) & *Cohen's d* |
| Rata-rata Jitter $\bar{J}$ (ms) | ... | ... | ... % | Semakin kecil semakin stabil |
| Pesan Terdeliver per Detik ($L^*$) | ... | ... | ... % | Output `k6` |
| Rata-rata Latensi Beban ($T$) | ... | ... | ... % | Output `k6` |
| **Subscription Throughput ($P^* = L^*/T$)** | ... | ... | ... % | Kapasitas efektif broker |

### Metadata Lingkungan (Catat 1 Kali)
* Spesifikasi perangkat (CPU, RAM, OS Windows)
* Versi PHP, Laravel, Laravel Reverb, Redis (`5.0.14.1`), dan browser Chrome
* Bukti *screenshot* DevTools tab `Fetch/XHR` dan `WS` pada skenario $B = 50$ (Baseline & Optimized)