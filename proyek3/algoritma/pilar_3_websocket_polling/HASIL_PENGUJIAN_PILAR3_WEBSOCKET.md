# Hasil Pengujian Pilar 3: Eliminasi HTTP Polling Menuju Full-Duplex WebSocket — FindServices

> **Tanggal Pengujian:** 21 Desember 2026  
> **Acuan Metodologi:** [METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md](../METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md) | [REFERENSI_JURNAL_SISTEM_REALTIME.md](../REFERENSI_JURNAL_SISTEM_REALTIME.md)  
> **Jurnal Rujukan:**  
> 1. Kurniawan, Mumpuni, & Al Haromainy (2025) — [3275+-+Kurniawan+(2482-2494).pdf](../jurnal/Full-Duplex%20WebSocket/3275+-+Kurniawan+(2482-2494).pdf)  
> 2. Agyemang et al. (2022) — [technologies-10-00021-v2.pdf](../jurnal/Full-Duplex%20WebSocket/technologies-10-00021-v2.pdf)

---

## 1. Metadata Lingkungan & Subjek Uji

| Komponen | Spesifikasi / Nilai |
| :--- | :--- |
| **CPU / RAM / OS** | Intel Core i9-11900H / 16 GB DDR4 / Windows |
| **PHP / Laravel** | PHP 8.3.37 / Laravel Framework 12.39.0 |
| **WebSocket Server** | Laravel Reverb (`ws://127.0.0.1:8080`, protokol Pusher v7) |
| **Redis Server & Client** | Redis Windows 5.0.14.1 (`127.0.0.1:6379`) + `predis/predis` v3.8.0 |
| **Baseline (`main`)** | `http://127.0.0.1:8000` — `AuthenticatedLayout.vue` memakai `setInterval(..., 10000)` `router.reload({ only: ['auth'] })`; `BookingStatusUpdatedNotification` hanya kanal `['database']` |
| **Optimized (`real-time_algoritm`)** | `http://findservices.test` (Apache) — Polling `setInterval` dihapus dari `AuthenticatedLayout.vue`, digantikan Echo listener `private-App.Models.User.{hash_id}` (`.notification(...)`); `BookingStatusUpdatedNotification` mengimplementasikan `ShouldQueue` (`['database', 'broadcast']` via Redis) |
| **Akun Uji** | Customer ID `2` (`user@user.com`, `hash_id`: `k5`), Provider ID `1` (`admin@admin.com`, `hash_id`: `jR`) |
| **Alat Ukur & Skrip** | Playwright Python (`pilar3_kurniawan_playwright.py`, `pilar3_idle_har_playwright.py`), Node.js v22 HTTP/WS client (`pilar3_agyemang_rtt_sweep.mjs`), Python `numpy` + `scipy.stats` |

---

## 2. Catatan Persiapan & Helper Eksperimen

1. **Sinkronisasi Timestamp Server Presisi Milidetik:** Tabel `notifications` bawaan Laravel hanya menyimpan kolom `created_at` berpresisi detik (*timestamp*). Untuk mengukur delay berpresisi milidetik persis Tabel 3 Kurniawan et al. (2025) tanpa *clock skew*, ditambahkan field sementara `'sent_at' => (int) round(microtime(true) * 1000)` pada `BookingStatusUpdatedNotification::toArray()` di kedua *worktree* (`main` dan `real-time_algoritm`), serta endpoint bantu sementara `GET /api/benchmark/echo-payload` dan dukungan `type=raw_bytes` pada `POST /api/test-latency` untuk variasi ukuran payload `0–1000 B`. Seluruh helper sementara dikembalikan bersih setelah pengujian selesai.
2. **Pemisahan Tiga Jalur Pengukuran pada Uji 30 Sampel (Kurniawan et al., 2025):**
   * **Baseline (HTTP Polling 10 detik):** Pemicu `PATCH /bookings/{hash}/status` dijalankan sebanyak 32 kali (2 sampel awal dibuang sebagai *warm-up*, tersisa 30 sampel valid) dengan pergeseran fase siklus polling agar kedatangan event merata di rentang $0\text{–}10.000\text{ ms}$.
   * **Optimized Queued (Redis $\to$ Reverb):** Jalur produksi aktual notifikasi `BookingStatusUpdatedNotification` (`ShouldQueue` melalui `queue:work redis` ke Reverb).
   * **Optimized Direct WebSocket (`ShouldBroadcastNow`):** Jalur *push* WebSocket langsung melalui `TestLatency` ke Reverb (tanpa *hop* antrean queue) untuk membandingkan latensi murni protokol WebSocket dengan temuan Kurniawan et al. (2025).

---

## 3. Hasil Pengujian

### Sheet 1: Uji 30 Sampel Delivery Delay (Kurniawan et al., 2025 — Tabel 3)

Sumber data mentah: [pilar3_kurniawan_30samples.json](./benchmarks/pilar3_kurniawan_30samples.json)

#### 1A. Ringkasan Statistik & Uji Hipotesis ($n = 30$ sampel valid, $t_{0.025,29} = 2{,}045$)

| Mode Pengujian | Mean Delay (ms) | SD (ms) | Min (ms) | Max (ms) | $\text{CI}_{95\%}$ (ms) | P50 (ms) | P95 (ms) | Speedup vs Polling | Uji Statistik & *Effect Size* |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **Baseline: HTTP Polling 10s** | **4.884,50** | 2.475,79 | 918,00 | 8.888,00 | `4.884,50 ± 924,37` | 4.905,00 | 8.586,20 | 1,00× | *Shapiro-Wilk* $p = 0{,}2125$ |
| **Optimized: WebSocket Queued (Redis $\to$ Reverb)** | **36,70** | 16,81 | 14,00 | 63,00 | `36,70 ± 6,28` | 35,00 | 62,55 | **133,09×** (**-99,25%**) | *Mann-Whitney U*, $p = 2{,}99 \times 10^{-11}$, Cohen's $d = 2{,}769$ |
| **Optimized: WebSocket Direct (`ShouldBroadcastNow`)** | **14,23** | 9,08 | 5,00 | 31,00 | `14,23 ± 3,39` | 11,50 | 29,00 | **343,17×** (**-99,71%**) | *Mann-Whitney U*, $p = 2{,}70 \times 10^{-11}$, Cohen's $d = 2{,}782$ |
| **Pembanding Jurnal: Kurniawan et al. (2025)** | **44,03** | 4,38 | 36,00 | 55,00 | `44,03 ± 1,62` | — | — | **23×–68×** *(vs polling 1–3 dtk)* | Sistem monitoring berbasis WebSocket |

#### 1B. Data Mentah 30 Sampel Valid ($D_i = t_{\text{consume}} - t_{\text{produce}}$)

| Sampel ke-$i$ | Baseline Polling 10s Delay (ms) | Optimized WS Queued Delay (ms) | Optimized WS Direct Delay (ms) |
| :---: | :---: | :---: | :---: |
| 1 | 8.221 | 21 | 18 |
| 2 | 7.067 | 63 | 6 |
| 3 | 6.028 | 34 | 6 |
| 4 | 4.834 | 60 | 6 |
| 5 | 3.724 | 35 | 6 |
| 6 | 2.608 | 52 | 16 |
| 7 | 1.438 | 15 | 23 |
| 8 | 8.888 | 14 | 19 |
| 9 | 7.717 | 35 | 31 |
| 10 | 6.564 | 16 | 19 |
| 11 | 5.430 | 51 | 6 |
| 12 | 4.340 | 39 | 7 |
| 13 | 3.202 | 62 | 5 |
| 14 | 2.053 | 51 | 7 |
| 15 | 918 | 45 | 6 |
| 16 | 8.309 | 30 | 27 |
| 17 | 7.183 | 29 | 29 |
| 18 | 5.992 | 41 | 18 |
| 19 | 4.976 | 14 | 18 |
| 20 | 3.774 | 60 | 29 |
| 21 | 2.673 | 14 | 5 |
| 22 | 1.502 | 45 | 7 |
| 23 | 8.813 | 63 | 17 |
| 24 | 7.697 | 15 | 6 |
| 25 | 6.418 | 42 | 23 |
| 26 | 5.511 | 35 | 29 |
| 27 | 4.380 | 18 | 6 |
| 28 | 3.207 | 30 | 20 |
| 29 | 2.116 | 53 | 6 |
| 30 | 952 | 19 | 6 |
| **Mean $\pm$ SD** | **4.884,50 $\pm$ 2.475,79** | **36,70 $\pm$ 16,81** | **14,23 $\pm$ 9,08** |

---

### Sheet 2: Kurva Payload 0–1.000 Bytes Step 50 Bytes & Overhead PDU (Agyemang et al., 2022 — Section 4.4 & 5)

Sumber data mentah: [pilar3_agyemang_rtt_sweep.json](./benchmarks/pilar3_agyemang_rtt_sweep.json) ($n = 30$ iterasi per ukuran payload, total 630 sampel HTTP Polling + 630 sampel WebSocket Push).

| Payload (Bytes) | HTTP Polling RTT Mean (ms) | HTTP Polling P95 (ms) | HTTP Total Wire PDU (Bytes) | HTTP Overhead (Bytes) | WS Delivery Mean (ms) | WS Delivery P95 (ms) | WS E2E HTTP+Push (ms) | WS Total Wire PDU (Bytes) | WS Frame Header (Bytes) | Penghematan PDU Bytes (%) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **0** | 179,444 | 229,288 | 542,1 | 542,1 | 9,784 | 22,442 | 245,822 | 146,0 | 4 | **73,07%** |
| **50** | 165,121 | 173,441 | 593,0 | 543,0 | 10,649 | 30,281 | 166,887 | 196,0 | 4 | **66,95%** |
| **100** | 165,266 | 172,701 | 644,2 | 544,2 | 11,724 | 22,514 | 166,137 | 246,1 | 4 | **61,80%** |
| **150** | 182,481 | 250,298 | 694,1 | 544,1 | 10,880 | 26,346 | 178,031 | 296,0 | 4 | **57,35%** |
| **200** | 167,302 | 196,029 | 744,2 | 544,2 | 11,243 | 29,542 | 164,685 | 346,2 | 4 | **53,48%** |
| **250** | 168,989 | 192,097 | 794,2 | 544,2 | 14,896 | 29,801 | 168,328 | 396,2 | 4 | **50,11%** |
| **300** | 162,308 | 170,915 | 844,1 | 544,1 | 11,418 | 28,343 | 183,248 | 446,2 | 4 | **47,14%** |
| **350** | 176,321 | 213,574 | 894,2 | 544,2 | 10,492 | 31,675 | 164,077 | 496,1 | 4 | **44,52%** |
| **400** | 166,426 | 185,803 | 944,2 | 544,2 | 11,016 | 24,540 | 165,741 | 546,2 | 4 | **42,15%** |
| **450** | 162,692 | 172,727 | 994,3 | 544,3 | 11,668 | 29,342 | 164,021 | 596,2 | 4 | **40,04%** |
| **500** | 190,287 | 272,749 | 1.044,0 | 544,0 | 12,480 | 29,405 | 171,475 | 646,2 | 4 | **38,10%** |
| **550** | 172,637 | 207,435 | 1.094,1 | 544,1 | 13,740 | 30,146 | 183,439 | 696,0 | 4 | **36,39%** |
| **600** | 182,638 | 247,314 | 1.144,0 | 544,0 | 9,905 | 30,819 | 162,375 | 746,3 | 4 | **34,76%** |
| **650** | 163,067 | 170,720 | 1.194,1 | 544,1 | 7,671 | 18,706 | 162,861 | 796,4 | 4 | **33,31%** |
| **700** | 162,658 | 169,695 | 1.244,2 | 544,2 | 10,413 | 28,315 | 162,443 | 846,3 | 4 | **31,98%** |
| **750** | 161,045 | 168,664 | 1.294,1 | 544,1 | 6,963 | 18,232 | 159,889 | 896,2 | 4 | **30,75%** |
| **800** | 162,203 | 171,413 | 1.344,1 | 544,1 | 7,110 | 18,159 | 159,712 | 946,1 | 4 | **29,61%** |
| **850** | 162,588 | 171,127 | 1.394,1 | 544,1 | 8,172 | 26,013 | 160,587 | 996,3 | 4 | **28,53%** |
| **900** | 162,315 | 167,071 | 1.444,2 | 544,2 | 7,866 | 27,282 | 166,362 | 1.046,2 | 4 | **27,56%** |
| **950** | 173,609 | 209,347 | 1.494,1 | 544,1 | 10,420 | 25,749 | 167,772 | 1.096,3 | 4 | **26,62%** |
| **1.000** | 165,154 | 174,816 | 1.545,2 | 545,2 | 8,934 | 25,620 | 169,274 | 1.146,1 | 4 | **25,83%** |

> **Temuan Kunci Agyemang et al. (2022):**
> * Pada **HTTP Polling**, setiap siklus membawa *overhead* header request + response sebesar **542,1–545,2 bytes** (meski payload aplikasi `0 B`), belum termasuk *session cookie* riil Inertia yang menembus **6.571 bytes/request** pada kondisi browser terautentikasi (lihat Sheet 3).
> * Pada **WebSocket**, setelah *handshake* TCP+HTTP awal 1 kali, setiap event hanya dikenai **4 bytes header framing RFC 6455** (+ envelope JSON Pusher/Reverb ~142 B), menghasilkan penghematan PDU **73,07%** pada payload kecil (`0 B`) dan **25,83%** pada `1.000 B`, serta delivery latensi server-ke-klien sebesar **6,96–14,90 ms** dibanding **161,05–190,29 ms** siklus polling HTTP (pengurangan latensi **~91%–95%**).

---

### Sheet 3: Uji Beban Idle 5 Menit (`300 detik`, Rekaman `.har` + WebSocket Frames)

Sumber data: [pilar3_idle_5min.json](./benchmarks/pilar3_idle_5min.json), [pilar3_idle_baseline.har](./benchmarks/pilar3_idle_baseline.har), [pilar3_idle_optimized.har](./benchmarks/pilar3_idle_optimized.har).

| Metrik Idle `/dashboard` (300 detik) | Baseline (Polling 10 detik) | Optimized (Full-Duplex WebSocket) | Selisih / Penghematan |
| :--- | :---: | :---: | :---: |
| **Jumlah Request Polling HTTP (`GET /dashboard`)** | **30 request** *(6,00 req/menit)* | **0 request** *(0,00 req/menit)* | **-100,00%** |
| **Rata-rata PDU per Request Polling HTTP** | `6.571,00 B` *(`1.821 B` req + `4.750 B` res)* | `0 B` | Tereliminasi penuh |
| **Jumlah Frame WebSocket Keep-Alive** | `0 frame` | `20 frame` *(10 `pusher:ping` + 10 `pusher:pong`, tiap 30 dtk)* | Keep-alive ringan |
| **Total Payload Lalu Lintas Idle (5 menit)** | **197.130 Bytes** *(192,51 KB)* | **560 Bytes** *(0,55 KB)* | **-99,72%** |
| **Laju Bandwidth Idle per Menit** | `39.426,00 B/menit` *(`~2,26 MB/jam/user`)* | `112,00 B/menit` *(`~6,56 KB/jam/user`)* | **352× lebih hemat bandwidth** |

---

## 4. Batasan Eksperimen vs Jurnal Acuan

1. **Perbandingan dengan Kurniawan et al. (2025):** Jurnal memakai sensor IoT/layanan eksternal dengan pemisah jaringan Wi-Fi/internet, sedangkan uji FindServices dilakukan pada topologi *localhost* Windows (Playwright + Apache/Laragon + Reverb). Karena itu, angka latensi WebSocket Direct (`14,23 ms`) lebih rendah daripada jurnal (`44,03 ms`), sementara jalur produksi **WebSocket Queued via Redis (`36,70 ms`)** sangat sejalan dengan rentang latensi real-time yang dilaporkan Kurniawan et al. (2025) dan jauh melampaui polling 10 detik (`4.884,50 ms`).
2. **Perbandingan dengan Agyemang et al. (2022):** Agyemang et al. membandingkan LiMP vs CoAP/MQTT pada level paket TCP/UDP murni dengan ukuran frame 44–81 bytes. Pada aplikasi web Laravel + Reverb + Pusher Protocol v7, setiap pesan WebSocket membungkus payload ke dalam JSON envelope Pusher (`event`, `channel`, `data`) sehingga *base envelope* minimum bernilai `~146 bytes` (bukan 44 bytes *binary frame* mentah), sedangkan pada HTTP Polling, endpoint `/api/benchmark/echo-payload` bebas cookie sesi memberikan *lower bound* HTTP overhead (`542 B`) — dan pada browser terautentikasi riil (Sheet 3 `.har`) overhead HTTP mencapai `6.571 B/request`.

---

## 5. Kesimpulan Evaluasi Pilar 3

Eliminasi HTTP polling `setInterval` 10 detik menuju arsitektur *full-duplex* WebSocket (Laravel Reverb) pada FindServices terbukti memberikan peningkatan performa yang sangat signifikan di seluruh metrik jurnal rujukan:
1. **Kecepatan Pengiriman Notifikasi (Kurniawan et al., 2025):** Rata-rata delay turun **99,25%** pada jalur produksi antrean Redis (`4.884,50 ms` $\to$ `36,70 ms`, **133,09× lebih cepat**, $p = 2{,}99 \times 10^{-11}$, $d = 2{,}769$) dan **99,71%** pada WebSocket langsung (`14,23 ms`, **343,17× lebih cepat**).
2. **Efisiensi Bandwidth & Beban Server Saat Idle:** Pada pemantauan 5 menit penuh (`.har`), jumlah *polling request* turun **100%** (`30` $\to$ `0` request) dan total konsumsi bandwidth idle berkurang **99,72%** (`197.130 B` $\to$ `560 B`).
3. **Skalabilitas Payload `0–1.000 B` (Agyemang et al., 2022):** WebSocket secara konsisten memangkas overhead PDU sebesar **25,83%–73,07%** serta memangkas latensi pengiriman dari **161–190 ms** menjadi **6,96–14,90 ms**.
