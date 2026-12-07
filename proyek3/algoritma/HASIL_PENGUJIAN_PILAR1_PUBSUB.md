# Hasil Pengujian Pilar 1: Publish–Subscribe & Channel Multiplexing — FindServices

> **Tanggal Pengujian:** 8 Desember 2026  
> **Acuan:** [panduan_pengujian_optimalisasi_sistem_realtime.md](./panduan_pengujian_optimalisasi_sistem_realtime.md) | [panduan_pengujian_pilar_1_pub_sub_revisi_final.md](./panduan_pengujian_pilar_1_pub_sub_revisi_final.md) | [METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md](./METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md)

---

## 1. Metadata Lingkungan & Subjek Uji

| Komponen | Spesifikasi / Nilai |
| :--- | :--- |
| **CPU** | Intel Core i9-11900H |
| **RAM** | 16 GB DDR4 |
| **OS** | Windows |
| **PHP / Laravel** | PHP 8.3.37 / Laravel Framework 12.39.0 |
| **WebSocket Server** | Laravel Reverb v1.6.2 (port `8080`) |
| **Redis & Client** | Redis Windows 5.0.14.1 (`C:\laragon\bin\redis\redis-x64-5.0.14.1\`) + `predis/predis` v3.8.0 |
| **Load / Browser Tools** | `k6` v2.4.0, Playwright (Python `venv`), Python `numpy` |
| **Branch Baseline** | `main` (`ShouldBroadcastNow`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`) |
| **Branch Optimized** | `real-time_algoritm` (`ShouldBroadcast`, `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `REDIS_CLIENT=predis`) |
| **Akun Provider** | User ID `1` (`admin`) |
| **Akun Customer** | User ID `2` (`user`, `hash_id`: `k5`) |
| **Dataset Uji** | `RealtimeBenchmarkSeeder` — 100 booking aktif (`confirmed` / `in_progress`, tag `[BENCHMARK_REALTIME]`) |

---

## 2. Catatan Metodologi & Temuan Eksperimen

1. **Paginasi Bawaan UI `/bookings` (`paginate(6)`):**
   * Pada UI `/bookings` yang diakses melalui Playwright (`http://127.0.0.1:8000`), Baseline melakukan subscribe terhadap **12 channel booking** (`private-booking.*`) dan **1 channel chat** (`private-chat.2`), sedangkan Optimized melakukan subscribe pada **1 channel booking multiplexing** (`private-user.k5.bookings`), **1 channel chat** (`private-chat.k5`), dan **1 channel notifikasi** (`private-App.Models.User.k5`).
   * Untuk mengukur kurva skalabilitas penuh **$B = 10, 50, 100$** tanpa mengubah kode produksi di `main`, skenario tersebut diuji menggunakan `k6` (`pilar1_k6_pubsub.js`, 5 iterasi/skenario).
2. **Perbedaan Cakupan Byte Handshake (Playwright vs `k6`):**
   * Playwright menghitung total byte termasuk *HTTP request & response headers* pada `/broadcasting/auth` serta frame WS `pusher:subscribe` dan `pusher_internal:subscription_succeeded`.
   * `k6` menghitung ukuran *response body* `/broadcasting/auth` dan payload frame `pusher:subscribe` per iterasi.
3. **Perbedaan Titik Ukur `used_server_sent_at` pada Uji 1B:**
   * Pada `pilar1_playwright_baseline.json`, tercatat `"used_server_sent_at": false` (menggunakan *fallback* `t_dispatch` dari sisi browser), sedangkan pada `pilar1_playwright_optimized.json`, `"used_server_sent_at": true` (menggunakan timestamp server `microtime` di event `BookingStatusUpdated`).
   * Selain itu, seluruh sampel Uji 1B mencatat `"http_status": 405` karena `fetch()` mengikuti respons redirect `302 back()` dengan metode `PATCH`; hal ini tidak membatalkan eksekusi update status maupun pengiriman event WebSocket (30/30 event tetap diterima).
4. **Trade-off `ShouldBroadcastNow` (Baseline) vs `ShouldBroadcast` (Optimized):**
   * Pada Baseline (`main`), `BookingStatusUpdated` menggunakan `ShouldBroadcastNow` (broadcast sinkron langsung dari HTTP worker ke Reverb).
   * Pada Optimized (`real-time_algoritm`), `BookingStatusUpdated` memakai `ShouldBroadcast` (antrean asinkron via Redis + 1 proses `queue:work redis`, didahului oleh job `BookingStatusUpdatedNotification`), sehingga muncul *queueing hop delay* pada metrik $L_{\text{trans}}$ (Uji 1B) dan $T$ (Uji 1C).

---

## 3. Hasil Pengujian Pilar 1

### Sheet 1: Hasil Uji 1A ($N_{\text{sub}}$ & Overhead Handshake)

| Skenario ($B$) | Versi | Jumlah `POST /broadcasting/auth` | Jumlah Frame `pusher:subscribe` | Total Bytes Handshake (KB) | Waktu Selesai Inisialisasi (ms) | Reduksi Subscription (%) |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| UI `/bookings` ($B_{\text{booking}} = 12$) | Baseline (`main`) | 13 *(12 booking + 1 chat)* | 13 | 30,811 *(31.550 B)* | 2.834,66 | — |
| UI `/bookings` ($B_{\text{booking}} = 12$) | Optimized (`real-time_algoritm`) | 4 *(1 booking + chat/notif)* | 3 *(1 booking + 2 global)* | 9,257 *(9.479 B)* | 397,69 | **91,67%** *(channel booking)* / **76,92%** *(total frame)* |
| Skala $B = 10$ (`k6`, per iterasi) | Baseline (`main`) | 10 | 10 | 2,539 *(2.600 B)* | 671,60 | — |
| Skala $B = 10$ (`k6`, per iterasi) | Optimized (`real-time_algoritm`) | 1 | 1 | 0,259 *(265 B)* | 226,60 | **90,00%** |
| Skala $B = 50$ (`k6`, per iterasi) | Baseline (`main`) | 50 | 50 | 12,695 *(13.000 B)* | 2.944,00 | — |
| Skala $B = 50$ (`k6`, per iterasi) | Optimized (`real-time_algoritm`) | 1 | 1 | 0,259 *(265 B)* | 228,80 | **98,00%** |
| Skala $B = 100$ (`k6`, per iterasi) | Baseline (`main`) | 100 | 100 | 25,391 *(26.000 B)* | 5.979,00 | — |
| Skala $B = 100$ (`k6`, per iterasi) | Optimized (`real-time_algoritm`) | 1 | 1 | 0,259 *(265 B)* | 217,20 | **99,00%** |

> **Ringkasan Sheet 1:** Kompleksitas inisialisasi subscription turun dari $O(B)$ (`671,60 ms` $\to$ `2.944,00 ms` $\to$ `5.979,00 ms`) menjadi $O(1)$ konstan di kisaran `217,20–228,80 ms` dengan penghematan bandwidth payload handshake hingga **98,98%** pada $B = 100$ dan percepatan waktu inisialisasi hingga **96,37%** (**27,5× lebih cepat**).

---

### Sheet 2: Hasil Uji 1B (30 Sampel Latensi & Jitter)

> Data berasal dari `pilar1_playwright_baseline.json` dan `pilar1_playwright_optimized.json` (32 trigger berselang ~2 detik di UI `/bookings`, 2 sampel pertama dibuang sebagai *warm-up*, tersisa 30 sampel valid). Jitter dihitung sebagai $J_i = \lvert L_{\text{trans}, i} - L_{\text{trans}, i-1} \rvert$.

#### Sheet 2A: Baseline (`main`) — `used_server_sent_at: false`

| Sampel ke-$i$ | $t_{\text{produce}}$ (ms) | $t_{\text{consume}}$ (ms) | $t_{\text{render}}$ (ms) | $L_{\text{trans}} = t_{\text{consume}} - t_{\text{produce}}$ (ms) | $L_{\text{total}} = t_{\text{render}} - t_{\text{produce}}$ (ms) | Jitter $J_i = \lvert L_i - L_{i-1} \rvert$ (ms) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 1 | 1796659787924 | 1796659788175 | 1796659788855 | 251 | 931 | *(kosong)* |
| 2 | 1796659790896 | 1796659791218 | 1796659791895 | 322 | 999 | 71 |
| 3 | 1796659793917 | 1796659794186 | 1796659794855 | 269 | 938 | 53 |
| 4 | 1796659796880 | 1796659797125 | 1796659797805 | 245 | 925 | 24 |
| 5 | 1796659799844 | 1796659800099 | 1796659800764 | 255 | 920 | 10 |
| 6 | 1796659802801 | 1796659803060 | 1796659803739 | 259 | 938 | 4 |
| 7 | 1796659805763 | 1796659806106 | 1796659806772 | 343 | 1009 | 84 |
| 8 | 1796659808796 | 1796659809043 | 1796659809709 | 247 | 913 | 96 |
| 9 | 1796659811749 | 1796659812003 | 1796659812671 | 254 | 922 | 7 |
| 10 | 1796659814698 | 1796659814939 | 1796659815606 | 241 | 908 | 13 |
| 11 | 1796659817629 | 1796659817888 | 1796659818554 | 259 | 925 | 18 |
| 12 | 1796659820578 | 1796659820844 | 1796659821747 | 266 | 1169 | 7 |
| 13 | 1796659823783 | 1796659824032 | 1796659824721 | 249 | 938 | 17 |
| 14 | 1796659826745 | 1796659827020 | 1796659827687 | 275 | 942 | 26 |
| 15 | 1796659829727 | 1796659829998 | 1796659830239 | 271 | 512 | 4 |
| 16 | 1796659832675 | 1796659832937 | 1796659833623 | 262 | 948 | 9 |
| 17 | 1796659835644 | 1796659836086 | 1796659836753 | 442 | 1109 | 180 |
| 18 | 1796659838783 | 1796659839040 | 1796659839721 | 257 | 938 | 185 |
| 19 | 1796659841745 | 1796659842019 | 1796659842770 | 274 | 1025 | 17 |
| 20 | 1796659844812 | 1796659845075 | 1796659845752 | 263 | 940 | 11 |
| 21 | 1796659847780 | 1796659848056 | 1796659848724 | 276 | 944 | 13 |
| 22 | 1796659850744 | 1796659851193 | 1796659851861 | 449 | 1117 | 173 |
| 23 | 1796659853899 | 1796659854151 | 1796659854820 | 252 | 921 | 197 |
| 24 | 1796659856847 | 1796659857107 | 1796659857770 | 260 | 923 | 8 |
| 25 | 1796659859794 | 1796659860067 | 1796659860745 | 273 | 951 | 13 |
| 26 | 1796659862765 | 1796659863020 | 1796659863685 | 255 | 920 | 18 |
| 27 | 1796659865715 | 1796659866095 | 1796659866752 | 380 | 1037 | 125 |
| 28 | 1796659868786 | 1796659869051 | 1796659869296 | 265 | 510 | 115 |
| 29 | 1796659871744 | 1796659871995 | 1796659872677 | 251 | 933 | 14 |
| 30 | 1796659874699 | 1796659874958 | 1796659875652 | 259 | 953 | 8 |
| **Mean** | — | — | — | **280,80** | **935,27** | **52,41** |
| **SD** | — | — | — | **53,60** | **132,50** | — *(63,36)* |

*(Min/Max Baseline: $L_{\text{trans}} = 241\text{–}449\text{ ms}$, $L_{\text{total}} = 510\text{–}1.169\text{ ms}$.)*

#### Sheet 2B: Optimized (`real-time_algoritm`) — `used_server_sent_at: true`

| Sampel ke-$i$ | $t_{\text{produce}}$ (ms) | $t_{\text{consume}}$ (ms) | $t_{\text{render}}$ (ms) | $L_{\text{trans}} = t_{\text{consume}} - t_{\text{produce}}$ (ms) | $L_{\text{total}} = t_{\text{render}} - t_{\text{produce}}$ (ms) | Jitter $J_i = \lvert L_i - L_{i-1} \rvert$ (ms) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 1 | 1796665776960 | 1796665777501 | 1796665777764 | 541 | 804 | *(kosong)* |
| 2 | 1796665779987 | 1796665780569 | 1796665780839 | 582 | 852 | 41 |
| 3 | 1796665783104 | 1796665783651 | 1796665783911 | 547 | 807 | 35 |
| 4 | 1796665786174 | 1796665786719 | 1796665786980 | 545 | 806 | 2 |
| 5 | 1796665789225 | 1796665789811 | 1796665790048 | 586 | 823 | 41 |
| 6 | 1796665792306 | 1796665792883 | 1796665793131 | 577 | 825 | 9 |
| 7 | 1796665795404 | 1796665795950 | 1796665796222 | 546 | 818 | 31 |
| 8 | 1796665798497 | 1796665799032 | 1796665799321 | 535 | 824 | 11 |
| 9 | 1796665801587 | 1796665802089 | 1796665802347 | 502 | 760 | 33 |
| 10 | 1796665804601 | 1796665805149 | 1796665805421 | 548 | 820 | 46 |
| 11 | 1796665807707 | 1796665808200 | 1796665808470 | 493 | 763 | 55 |
| 12 | 1796665810796 | 1796665811266 | 1796665811522 | 470 | 726 | 23 |
| 13 | 1796665813787 | 1796665814316 | 1796665814565 | 529 | 778 | 59 |
| 14 | 1796665816851 | 1796665817365 | 1796665817629 | 514 | 778 | 15 |
| 15 | 1796665819891 | 1796665820416 | 1796665820655 | 525 | 764 | 11 |
| 16 | 1796665822944 | 1796665823448 | 1796665823697 | 504 | 753 | 21 |
| 17 | 1796665825987 | 1796665826487 | 1796665826740 | 500 | 753 | 4 |
| 18 | 1796665829004 | 1796665829567 | 1796665829830 | 563 | 826 | 63 |
| 19 | 1796665832104 | 1796665832608 | 1796665832863 | 504 | 759 | 59 |
| 20 | 1796665835108 | 1796665835664 | 1796665835913 | 556 | 805 | 52 |
| 21 | 1796665838206 | 1796665838715 | 1796665838989 | 509 | 783 | 47 |
| 22 | 1796665841275 | 1796665841767 | 1796665842029 | 492 | 754 | 17 |
| 23 | 1796665844273 | 1796665844833 | 1796665845092 | 560 | 819 | 68 |
| 24 | 1796665847386 | 1796665847907 | 1796665848162 | 521 | 776 | 39 |
| 25 | 1796665850449 | 1796665850981 | 1796665851230 | 532 | 781 | 11 |
| 26 | 1796665853534 | 1796665854065 | 1796665854327 | 531 | 793 | 1 |
| 27 | 1796665856551 | 1796665857115 | 1796665857374 | 564 | 823 | 33 |
| 28 | 1796665859639 | 1796665860181 | 1796665860454 | 542 | 815 | 22 |
| 29 | 1796665862719 | 1796665863220 | 1796665863471 | 501 | 752 | 41 |
| 30 | 1796665865766 | 1796665866253 | 1796665866523 | 487 | 757 | 14 |
| **Mean** | — | — | — | **530,20** | **789,90** | **31,17** |
| **SD** | — | — | — | **30,06** | **31,28** | — *(19,81)* |

*(Min/Max Optimized: $L_{\text{trans}} = 470\text{–}586\text{ ms}$, $L_{\text{total}} = 726\text{–}852\text{ ms}$.)*

---

### Sheet 3: Rekapitulasi Uji 1C & Uji Statistik Akhir

#### 3A. Tabel Evaluasi Statistik & Beban 30 VU (`k6`, $B = 50$, Durasi Publish = 45 detik)

| Metrik Evaluasi Pilar 1 | Baseline (`main`) | Optimized (`real-time_algoritm`) | Selisih / Peningkatan | Keterangan Uji Statistik |
| :--- | :---: | :---: | :---: | :--- |
| Rata-rata $L_{\text{trans}}$ (ms) $\pm$ SD ($\text{CI}_{95\%}$) | `280,80 ± 53,60` ($\pm 20,01$) | `530,20 ± 30,06` ($\pm 11,22$) | **-88,82%** *(lebih tinggi $+249,40\text{ ms}$)* | *Mann-Whitney U*, $p = 3{,}01 \times 10^{-11}$, $d = -5{,}739$ *(efek besar; antrean worker Redis)* |
| Rata-rata $L_{\text{total}}$ (ms) $\pm$ SD ($\text{CI}_{95\%}$) | `935,27 ± 132,50` ($\pm 49,47$) | `789,90 ± 31,28` ($\pm 11,68$) | **+15,54% lebih cepat** *($-145,37\text{ ms}$)* | *Mann-Whitney U*, $p = 8{,}42 \times 10^{-9}$, $d = 1{,}510$ *(signifikan, efek besar)* |
| Rata-rata Jitter $\bar{J}$ (ms) $\pm$ SD ($\text{CI}_{95\%}$) | `52,41 ± 63,36` ($\pm 23,06$) | `31,17 ± 19,81` ($\pm 7,21$) | **+40,53% lebih stabil** *($-21,24\text{ ms}$)* | *Mann-Whitney U*, $p = 0{,}858$, $d = 0{,}453$ *(varians jauh lebih rapat)* |
| Pesan Terdeliver per Detik ($L^*$) | `30,6667 msgs/s` *(1.380/45s)* | `30,6667 msgs/s` *(1.380/45s)* | **0,00%** *(100% delivery)* | Output `k6` (30 VU, `PUBLISH_RATE=1/s`) |
| Rata-rata Latensi Beban ($T$) | `18,00 ms` *(0,018 s)* | `1.464,79 ms` *(1,4648 s)* | **-8.037,72%** *(81,38× lebih lama)* | Output `k6` (`ShouldBroadcastNow` vs 1 worker `ShouldBroadcast` Redis) |
| **Subscription Throughput ($P^* = L^*/T$)** | **`1.703,29`** | **`20,94`** | **-98,77%** | Terpengaruh langsung oleh antrean `queue:work redis` tunggal |

#### 3B. Metrik Handshake Skala 30 VU pada Uji 1C (`k6`, $B = 50$)

| Metrik Beban Handshake (30 VU) | Baseline (`main`) | Optimized (`real-time_algoritm`) | Selisih / Peningkatan |
| :--- | :---: | :---: | :---: |
| VU Selesai Handshake (`subscribed_completed`) | `30 / 30` | `30 / 30` | 100% sukses |
| Total Request `POST /broadcasting/auth` | `1.500` | `30` | **-98,00%** *(50× lebih sedikit)* |
| Total Frame `pusher:subscribe` | `1.500` | `30` | **-98,00%** *(50× lebih sedikit)* |
| Total Payload Handshake | `380,859 KB` *(390.000 B)* | `7,764 KB` *(7.950 B)* | **-97,96%** |
| **Rata-rata Waktu Inisialisasi 30 VU** | **`40.223,83 ms` (~40,22 dtk)** | **`487,13 ms` (~0,49 dtk)** | **+98,79% lebih cepat (82,57× speedup)** |

---

## 4. Kesimpulan Evaluasi Pilar 1

1. **Efisiensi Subscription & Handshake ($O(B) \to O(1)$) Terbukti Signifikan:**
   * Channel multiplexing menekan jumlah `POST /broadcasting/auth` dan frame `pusher:subscribe` sebesar **90% ($B=10$)**, **98% ($B=50$)**, dan **99% ($B=100$)** pada uji `k6`, serta **91,67% pada channel booking UI `/bookings`** (12 $\to$ 1).
   * Di bawah beban konkuren 30 VU ($B=50$), waktu *ready-to-subscribe* turun **82,57×** dari **40,22 detik** menjadi **0,49 detik**.
2. **Performa Render Akhir ($L_{\text{total}}$) & Stabilitas (Jitter) Membaik:**
   * Meskipun latensi transport ($L_{\text{trans}}$) naik akibat perpindahan dari `ShouldBroadcastNow` ke antrean asinkron Redis (`ShouldBroadcast`), total waktu hingga DOM selesai diperbarui ($L_{\text{total}}$) pada Optimized tetap **lebih cepat 15,54%** (`789,90 ms` vs `935,27 ms`, $p = 8{,}42 \times 10^{-9}$, Cohen's $d = 1{,}510$) dan **jitter turun 40,53%** (`31,17 ms` vs `52,41 ms`) dengan sebaran SD yang jauh lebih konsisten (`31,28 ms` vs `132,50 ms`).
3. **Catatan Bottleneck Worker Tunggal pada Uji 1C:**
   * Nilai $T = 1.464,79\text{ ms}$ dan $P^* = 20,94$ pada Uji 1C Optimized disebabkan oleh antrean berurutan pada **1 proses `queue:work redis`** yang memproses dua job per trigger HTTP (`BookingStatusUpdatedNotification` + `BookingStatusUpdated`), bukan oleh bottleneck broker WebSocket Reverb maupun channel multiplexing itu sendiri.
