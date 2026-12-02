# Metodologi Pengukuran & Alat Ukur Perbandingan Sistem Realtime — FindServices

> **Acuan:** Jurnal ilmiah di folder `proyek3/algoritma/jurnal/`  
> **Dokumen Terkait:** [ANALISIS_SISTEM_REALTIME.md](./ANALISIS_SISTEM_REALTIME.md) | [REFERENSI_JURNAL_SISTEM_REALTIME.md](./REFERENSI_JURNAL_SISTEM_REALTIME.md)

Dokumen ini merangkum **rumus perhitungan metrik perbandingan** dan **alat ukur** untuk mengevaluasi performa sebelum (*baseline*) dan sesudah (*optimized*) pada tiga optimasi algoritma sistem realtime FindServices (Laravel + Laravel Reverb + Redis + Vue/Echo).

---

## 1. Optimasi Arsitektur Publish–Subscribe (Channel Routing & Multiplexing)

**Jurnal Acuan:**
* Twabi et al. (2025) — *A Platform-Agnostic Publish–Subscribe Architecture with Dynamic Optimization*, *Future Internet* 17(9), 426 ([DOI: 10.3390/fi17090426](https://doi.org/10.3390/fi17090426))
* Motamedi & Villányi (2024) — *A Reliable Publish–Subscribe Mechanism for Internet of Things-Enabled Smart Greenhouses*, *Applied Sciences* 14(15), 6407 ([DOI: 10.3390/app14156407](https://doi.org/10.3390/app14156407))

### A. Rumus & Metrik Perbandingan

1. **Jumlah Subscription & Handshake Auth per Klien ($N_{\text{sub}}$)**
   * **Sebelum (Per-Booking Channel):**
     $$N_{\text{sub, sebelum}} = B$$
     dengan $B$ adalah jumlah booking aktif yang tampil di `Bookings/Index.vue` (misal $B = 50$ booking $\rightarrow$ 50 WebSocket subscription + 50 HTTP request `POST /broadcasting/auth`).
   * **Sesudah (Channel Multiplexing `user.{hash_id}.bookings`):**
     $$N_{\text{sub, sesudah}} = 1 \quad \text{(kompleksitas } O(1)\text{)}$$
   * **Persentase Reduksi Subscription / Auth Request:**
     $$\text{Reduksi (\%)} = \frac{N_{\text{sebelum}} - N_{\text{sesudah}}}{N_{\text{sebelum}}} \times 100\%$$

2. **Transmission Latency ($L_{\text{trans}}$) & Total Latency ($L_{\text{total}}$)** *(Twabi et al., 2025)*
   * **Transmission Latency:** waktu tempuh event dari server (*publish*) hingga diterima subscriber Echo di klien:
     $$L_{\text{trans}} = t_{\text{consume}} - t_{\text{produce}}$$
   * **Total Latency:** waktu dari event di-publish hingga UI selesai memperbarui tampilan:
     $$L_{\text{total}} = t_{\text{render}} - t_{\text{produce}}$$
   * **Jitter ($J$):** variasi kestabilan latensi antar event berurutan:
     $$J_i = |L_i - L_{i-1}|, \qquad \bar{J} = \frac{1}{n-1}\sum_{i=2}^{n}|L_i - L_{i-1}|$$

3. **Subscription Throughput ($P^*$)** *(Motamedi & Villányi, 2024)*
   * Mengukur kapasitas broker mengirimkan pesan ke subscriber terhadap rata-rata latensi:
     $$P^* = \frac{L^*}{T}$$
     dengan $L^*$ = jumlah pesan/event terdeliver per detik ($\text{msgs/s}$), dan $T$ = rata-rata latensi pengiriman.

4. **Uji Statistik Signifikansi & Effect Size** *(Twabi et al., 2025)*
   * **Uji beda (*p-value*):** *Independent t-test* (jika distribusi normal) atau *Mann-Whitney U / Kruskal-Wallis* (jika non-parametrik) untuk memastikan $p < 0{,}05$.
   * **Cohen's $d$ (Effect Size):**
     $$d = \frac{\bar{X}_{\text{sebelum}} - \bar{X}_{\text{sesudah}}}{SD_{\text{pooled}}}, \qquad SD_{\text{pooled}} = \sqrt{\frac{(n_1 - 1)SD_1^2 + (n_2 - 1)SD_2^2}{n_1 + n_2 - 2}}$$
     *(Nilai $|d| \ge 0{,}8$ menunjukkan efek optimasi yang besar).*

### B. Alat Ukur
* **Browser DevTools (Network → tab `WS` & `Fetch/XHR`):** mencatat jumlah frame `pusher:subscribe`, jumlah request `POST /broadcasting/auth`, dan ukuran payload (bytes) per pesan.
* **Laravel Reverb Debug Mode** (`php artisan reverb:start --debug`): memantau jumlah koneksi, channel aktif, dan broadcast traffic secara langsung di terminal server.
* **k6 (`k6/ws`) atau skrip Node.js (`pusher-js` / `ws`):** mensimulasikan skenario multi-booking ($B = 10, 50, 100$) dan mencatat `sent_at` vs waktu terima di client (memanfaatkan endpoint `POST /api/test-latency` atau event booking).

---

## 2. Optimasi Asynchronous Message Queue & In-Memory Broker (Redis)

**Jurnal Acuan:**
* Maharjan et al. (2023) — *Benchmarking Message Queues*, *Telecom* 4(2), 298–312 ([DOI: 10.3390/telecom4020018](https://doi.org/10.3390/telecom4020018))
* Fu, Zhang, & Yu (2021) — *A Fair Comparison of Message Queuing Systems*, *IEEE Access* 9, 421–432 ([DOI: 10.1109/ACCESS.2020.3046503](https://doi.org/10.1109/ACCESS.2020.3046503))
* Zulfa et al. (2024) — *Application-Level Caching Approach Based on Enhanced Aging Factor and Pearson Correlation Coefficient*, *JOIV* 8(1), 31–37

### A. Rumus & Metrik Perbandingan

1. **Distribusi Latensi Persentil (P50, P75, P95, P99)** *(Maharjan et al., 2023)*
   * Mengukur waktu respons HTTP endpoint pemicu broadcast (mis. `PATCH /bookings/{booking}/status` atau `POST /bookings/{booking}/review`) antara mode **Synchronous (`ShouldBroadcastNow` / Queue Database)** vs **Asynchronous (`ShouldBroadcast` + Redis Queue)**.
   * Urutkan sampel waktu respons $t_{(1)} \le t_{(2)} \le \dots \le t_{(n)}$:
     * **P50 (Median):** nilai pada persentil ke-50 (mayoritas request).
     * **P75, P95, P99:** nilai pada persentil ke-75, 95, dan 99 (*tail latency* untuk mendeteksi antrean menumpuk saat trafik tinggi).

2. **Throughput Broker / Queue** *(Maharjan et al., 2023)*
   * **Event Throughput ($\text{events/s}$):**
     $$\text{Throughput}_{\text{event}} = \frac{\text{Total Job/Event Selesai}}{\text{Durasi Pengujian (detik)}}$$
   * **Data Throughput ($\text{MB/s}$):**
     $$\text{Throughput}_{\text{MB/s}} = \frac{\text{Throughput}_{\text{event}} \times \text{Rata-rata Ukuran Payload (bytes)}}{1024^2}$$

3. **Cache Hit Ratio (HR) & Reduksi Query Database** *(Zulfa et al., 2024)*
   * Untuk caching otorisasi channel di `routes/channels.php` dan `unread_global_count` di `HandleInertiaRequests.php`:
     $$\text{Hit Ratio (\%)} = \frac{N_{\text{cache\_hit}}}{N_{\text{cache\_hit}} + N_{\text{cache\_miss}}} \times 100\%$$
   * **Reduksi Query SQL per Request:**
     $$\text{Reduksi Query (\%)} = \frac{Q_{\text{sebelum}} - Q_{\text{sesudah}}}{Q_{\text{sebelum}}} \times 100\%$$

### B. Alat Ukur
* **`redis-benchmark.exe` & `redis-cli.exe info stats`:** tersedia di `C:\laragon\bin\redis\redis-x64-5.0.14.1\` untuk mengukur operasi/detik (RPS) Redis serta membaca `keyspace_hits` dan `keyspace_misses` secara akurat untuk menghitung *Cache Hit Ratio*.
* **k6** atau **ApacheBench (`ab`):** menghasilkan metrik P50, P75, P95, P99 dan request throughput ke endpoint Laravel sebelum vs sesudah migrasi ke `ShouldBroadcast` + Redis.
* **Laravel Debugbar / Laravel Telescope / `DB::enableQueryLog()`:** menghitung jumlah dan durasi query MySQL per request (mis. memverifikasi pengurangan query pada `HandleInertiaRequests` dan `channels.php`).
* **Queue Worker Timing Log:** membandingkan waktu eksekusi job di `php artisan queue:work redis` vs `php artisan queue:work database`. *(Catatan: Maharjan et al. menggunakan OpenMessaging Benchmark (OMB) untuk uji broker standalone; pada aplikasi Laravel, kombinasi `k6` + `redis-benchmark` + query/worker log adalah padanan praktisnya).*

---

## 3. Eliminasi HTTP Polling Menuju Full-Duplex WebSocket

**Jurnal Acuan:**
* Kurniawan, Mumpuni, & Al Haromainy (2025) — *Design and Development of a Real-Time Delivery Tracking App Using WebSocket and Haversine*, *bit-Tech* 8(2), 2482–2494 ([DOI: 10.32877/bt.v8i2.3275](https://doi.org/10.32877/bt.v8i2.3275))
* Agyemang et al. (2022) — *A Lightweight Messaging Protocol for Internet of Things Devices*, *Technologies* 10(1), 21 ([DOI: 10.3390/technologies10010021](https://doi.org/10.3390/technologies10010021))

### A. Rumus & Metrik Perbandingan

1. **End-to-End Delivery Delay & Uji 30 Sampel** *(Kurniawan et al., 2025)*
   * Catat $n \ge 30$ sampel pengiriman notifikasi/pesan dengan waktu server (`sent_at`) dan waktu terima di browser (`received_at`):
     $$D_i = t_{\text{received\_client}, i} - t_{\text{sent\_server}, i} \quad (\text{ms})$$
   * **Rata-rata Delay ($\bar{D}$), Standar Deviasi (SD), Min, Max:**
     $$\bar{D} = \frac{1}{n}\sum_{i=1}^{n} D_i, \qquad \text{SD} = \sqrt{\frac{1}{n-1}\sum_{i=1}^{n}(D_i - \bar{D})^2}$$
   * **95% Confidence Interval ($\text{CI}_{95\%}$):**
     $$\text{CI}_{95\%} = \bar{D} \pm t_{0.025,\, n-1} \cdot \frac{\text{SD}}{\sqrt{n}}$$
     *(Untuk $n = 30$, $df = 29 \rightarrow t_{0.025, 29} \approx 2{,}045$; atau pendekatan $z = 1{,}96$).*
   * **Faktor Percepatan (*Speedup*) vs HTTP Polling 10 Detik:**
     * Pada HTTP polling periodik dengan interval $I = 10.000\text{ ms}$, event yang muncul secara acak di antara siklus polling mengalami *expected detection delay*:
       $$\bar{D}_{\text{polling}} \approx \frac{I}{2} + \text{RTT}_{\text{HTTP}} \approx 5.000\text{ ms} \quad (\text{maks } \approx 10.000\text{ ms})$$
     * Percepatan transmisi:
       $$\text{Speedup} = \frac{\bar{D}_{\text{polling}}}{\bar{D}_{\text{websocket}}}$$

2. **Beban Request HTTP Idle & Efisiensi Overhead Jaringan (PDU / Bytes)** *(Agyemang et al., 2022)*
   * **Frekuensi HTTP Request per Menit untuk $U$ User Aktif:**
     $$R_{\text{polling}} = U \times \frac{60}{I_{\text{detik}}} \quad \text{(untuk } I = 10\text{ detik, } U = 100 \rightarrow 600\text{ req/menit)}$$
     $$R_{\text{websocket}} = 0\text{ HTTP polling req/menit (setelah handshake awal)}$$
   * **Efisiensi Overhead / Bandwidth (%):**
     $$\text{Efisiensi (\%)} = \frac{\text{Total Bytes}_{\text{polling}} - \text{Total Bytes}_{\text{ws}}}{\text{Total Bytes}_{\text{polling}}} \times 100\%$$
     *(HTTP polling terus mengirim header HTTP + cookie + respons Inertia `only: ['auth']` setiap 10 detik meski tidak ada notifikasi baru; WebSocket hanya mengirim frame ringan ketika event benar-benar terjadi).*

### B. Alat Ukur
* **Playwright** *(tersedia di `proyek3/data_scraping/venv/Scripts/playwright.exe`)* atau **Browser Console / Echo Listener:** membuka sesi browser ke `localhost` (agar clock server & client sama), memicu 30 event notifikasi/latency berturut-turut, dan mengekspor tabel *Sent Timestamp*, *Received Timestamp*, *Time Difference (ms)*, Mean, SD, dan $\text{CI}_{95\%}$ (format serupa Tabel 3 di Kurniawan et al., 2025).
* **Chrome DevTools (Network tab → Export HAR):** merekam trafik selama periode idle (mis. 5 menit) pada mode Polling 10 detik vs mode Full-Duplex WebSocket untuk menghitung total request HTTP dan total bytes yang ditransfer.
* **k6 (`POST /api/test-latency` + `k6/ws`):** mengukur latensi WebSocket pada skala banyak pengguna sekaligus secara otomatis.

---

## Ringkasan Matriks Alat Ukur

| Aspek Optimasi | Metrik Utama | Alat Ukur yang Digunakan |
|---|---|---|
| **1. Pub/Sub Channel Multiplexing** | $N_{\text{sub}}$, $L_{\text{trans}}$, $L_{\text{total}}$, Jitter, $P^*$, Cohen's $d$ | Chrome DevTools (`WS` & `Fetch`), Reverb `--debug`, k6 / Node.js WS client |
| **2. Async Queue & Redis Broker** | Latensi P50/P75/P95/P99, Throughput (`events/s`, `MB/s`), Hit Ratio, Jumlah Query DB | `redis-benchmark.exe`, `redis-cli.exe`, k6 / `ab`, Debugbar / `DB::getQueryLog()` |
| **3. WebSocket vs HTTP Polling** | Mean Delay, SD, Min/Max, $\text{CI}_{95\%}$ (30 sampel), Speedup, Req/menit, Total Bytes | Playwright / Browser Timestamp Logger, Chrome DevTools (HAR), k6 (`test-latency`) |

---

*Disusun berdasarkan jurnal referensi di `proyek3/algoritma/jurnal/` untuk Proyek 3 — FindServices.*
