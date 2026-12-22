# Hasil Pengujian Pilar 2: Asynchronous Message Queue & In-Memory Broker (Redis) — FindServices

> **Tanggal Pengujian:** 21 Desember 2026 *(Pembaruan Uji Ulang `k6`: 22 Desember 2026 dengan `APP_DEBUG=false` & `config:cache`)*  
> **Acuan Metodologi:** [METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md](../METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md) | [REFERENSI_JURNAL_SISTEM_REALTIME.md](../REFERENSI_JURNAL_SISTEM_REALTIME.md)  
> **Jurnal Rujukan:**  
> 1. Maharjan et al. (2023) — [telecom-04-00018-v2.pdf](../jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/telecom-04-00018-v2.pdf)  
> 2. Fu, Zhang, & Yu (2021) — [A_Fair_Comparison_of_Message_Queuing_Systems.pdf](../jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/A_Fair_Comparison_of_Message_Queuing_Systems.pdf)  
> 3. Zulfa et al. (2024) — [2143-6429-1-PB.pdf](../jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/2143-6429-1-PB.pdf)

---

## 1. Metadata Lingkungan & Subjek Uji

| Komponen | Spesifikasi / Nilai |
| :--- | :--- |
| **CPU / RAM / OS** | Intel Core i9-11900H / 16 GB DDR4 / Windows |
| **PHP / Laravel** | PHP 8.3.37 / Laravel Framework 12.39.0 |
| **Broker Queue & Cache** | Redis Windows 5.0.14.1 (`127.0.0.1:6379`) + `predis/predis` v3.8.0 *(tanpa ekstensi C `phpredis`)* |
| **Web Server & Runtime Config (`k6`)** | Apache `2.4.71` (`mod_php` Laragon) simetris: `http://findservices-baseline.test` & `http://findservices.test`, `APP_DEBUG=false`, `php artisan config:cache` aktif, `opcache=0` |
| **Database Pembanding** | MySQL Laragon (`127.0.0.1:3306`, InnoDB, tabel `jobs`) |
| **Baseline (`main`)** | `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `BookingStatusUpdated` (`ShouldBroadcastNow`) + `BookingStatusUpdatedNotification` sinkron |
| **Optimized (`real-time_algoritm`)** | `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `BookingStatusUpdated` (`ShouldBroadcast` async) + 7 notifikasi `ShouldQueue`, look-aside cache pada `channels.php` (60s) & `Chat::unreadCountForUser` (300s) |
| **Skrip & Alat Ukur** | `pilar2_maharjan_bench.php`, `pilar2_fu_bench.php`, `pilar2_zulfa_cache_bench.php`, `pilar2_k6_booking_load.js` (`k6`), `redis-benchmark.exe` |

---

## 2. Hasil Pengujian

### Sheet 1: Maharjan et al. (2023) — Kapasitas Throughput & Kurva Persentil Latensi

#### 1A. Sub-Uji Throughput vs Ukuran Pesan (`10 B – 100 KB`, 1 Producer / 1 Consumer, 15 detik/variasi)

Sumber data: [pilar2_maharjan_throughput_15s.json](./benchmarks/pilar2_maharjan_throughput_15s.json). Mode *unthrottled*: producer mendorong secepat mungkin selama 15 detik dan consumer menguras (*drain*) seluruh antrean sampai habis. *(Untuk referensi, `redis-benchmark.exe` C-native pada mesin ini juga diukur pada 6 ukuran yang sama).*

| Ukuran Pesan | Baseline (`database` / MySQL) `events/s` | Baseline `MB/s` | Optimized (`redis` / Predis) `events/s` | Optimized `MB/s` | Rasio Throughput (`Redis / DB`) | Referensi Raw `redis-benchmark -c 1` (`LPUSH` / `RPOP` req/s) | Referensi Jurnal Maharjan Redis (`events/s` / `MB/s`) |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **10 B** | 231,36 | 0,0022 | **2.527,75** | **0,0241** | **10,93×** | `26.702 / 25.189` | `34.347 / 0,33` |
| **100 B** | 229,00 | 0,0218 | **2.548,51** | **0,2430** | **11,13×** | `22.472 / 27.855` | `29.111 / 2,78` |
| **1 KB** (`1.024 B`) | 184,92 | 0,1806 | **2.488,95** | **2,4306** | **13,46×** | `23.283 / 26.631` | `27.734 / 27,08` |
| **10 KB** (`10.240 B`) | 101,81 | 0,9942 | **1.946,88** | **19,0125** | **19,12×** | `23.753 / 24.067` | `12.624 / 123,29` |
| **50 KB** (`51.200 B`) | 118,59 | 5,7903 | **1.173,61** | **57,3052** | **9,90×** | `9.328 / 8.410` | `3.298,67 / 161,07` |
| **100 KB** (`102.400 B`) | 87,20 | 8,5151 | **882,26** | **86,1582** | **10,12×** | `7.669 / 8.861` | `2.157,69 / 210,71` |

> **Observasi Penting:** Di mode *unthrottled*, kecepatan `Queue::push()` jauh lebih cepat daripada `pop()+delete()` pada kedua driver, sehingga selama 15 detik menumpuk antrean (mis. Redis `100 B`: 104.071 event terkumpul; MySQL `10 KB`: 6.977 event). Karena itu, metrik perbandingan latensi yang sah secara antrean diambil pada **Sub-Uji 1B (paced rate)** di bawah.

#### 1B. Sub-Uji Latensi Terukur pada Payload Tetap `32 KB` (`1, 3, 6, 10, 15 MB/s` = `32–480 events/s`, 30 detik/laju)

Sumber data: [pilar2_maharjan_latency_30s.json](./benchmarks/pilar2_maharjan_latency_30s.json).

| Target Rate (`MB/s` / `events/s`) | Driver | Laju Aktual (`events/s`) | Mean (ms) | **P50 (ms)** | **P75 (ms)** | **P95 (ms)** | **P99 (ms)** | Status Antrean |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **1 MB/s** (`32/s`) | Baseline (`database`) | 31,66 | 12,28 | 11,51 | 15,49 | 21,11 | 25,77 | Di bawah kapasitas |
| **1 MB/s** (`32/s`) | Optimized (`redis`) | 31,65 | 8,00 | **7,59** | **11,43** | **15,61** | **17,52** | Stabil (-32% P99) |
| **3 MB/s** (`96/s`) | Baseline (`database`) | 95,32 | 9,67 | 8,23 | 11,63 | 18,23 | 31,69 | Mendekati batas |
| **3 MB/s** (`96/s`) | Optimized (`redis`) | 94,92 | 7,82 | **7,56** | **11,32** | **14,87** | **16,93** | Stabil (-47% P99) |
| **6 MB/s** (`192/s`) | Baseline (`database`) | 152,12 | 3.508,40 | **4.741,92** | 4.930,01 | 5.334,32 | **5.617,61** | **JENUH** *(backlog)* |
| **6 MB/s** (`192/s`) | Optimized (`redis`) | 189,74 | 7,26 | **7,05** | **10,31** | **14,02** | **16,30** | Stabil (**-99,71% P99**) |
| **10 MB/s** (`320/s`) | Baseline (`database`) | 134,07 | 12.985,85 | **14.732,15** | 20.372,53 | 21.823,16 | **22.120,91** | **SATURASI BERAT** |
| **10 MB/s** (`320/s`) | Optimized (`redis`) | 316,31 | 6,75 | **6,50** | **9,68** | **13,06** | **15,78** | Stabil (**-99,93% P99**) |
| **15 MB/s** (`480/s`) | Baseline (`database`) | 31,40 | 14.475,61 | **16.674,63** | 20.960,58 | 23.581,28 | **24.187,32** | **KOLAPS LOCK MYSQL** |
| **15 MB/s** (`480/s`) | Optimized (`redis`) | 474,34 | 6,16 | **5,78** | **8,89** | **12,57** | **15,27** | Stabil (**1.584× lebih rendah**) |

#### 1C. Verifikasi Durasi Penuh Jurnal 5 Menit (`300 detik`) pada Laju Puncak `15 MB/s` (`480 events/s` @ `32 KB`)

Sumber data: [pilar2_maharjan_redis_5min_480eps.json](./benchmarks/pilar2_maharjan_redis_5min_480eps.json).

| Parameter Uji Steady-State 5 Menit (Redis) | Nilai Terukur |
| :--- | :---: |
| **Durasi Uji** | `300 detik` (5 menit penuh, sesuai durasi Maharjan et al.) |
| **Total Event Terproduksi & Terproses** | **`144.004` / `144.004` event** (100% selesai tanpa *drop*) |
| **Throughput Aktual** | **`479,67 events/s`** (**`14,99 MB/s`**) |
| **Mean / Min / Max Latensi** | `5,68 ms` / `0,29 ms` / `64,25 ms` |
| **Persentil P50 / P75 / P95 / P99** | **`5,08 ms`** / **`8,12 ms`** / **`12,32 ms`** / **`14,53 ms`** |

*(Profil kapasitas mentah `redis-benchmark.exe -n 50000 -c 50` pada Laragon Redis 5.0.14.1: `SET = 75.414,78 req/s`, `GET = 66.934,41 req/s`, `LPUSH = 69.252,08 req/s`, `RPOP = 69.060,77 req/s`.)*

---

### Sheet 2: Fu, Zhang, & Yu (2021) — Variasi Ukuran Pesan & Jumlah Producer/Consumer

Sumber data: [pilar2_fu_both_15s.json](./benchmarks/pilar2_fu_both_15s.json) (`duration = 15 detik/skenario`).

#### 2A. Faktor 1: Variasi Ukuran Pesan (`100 B`, `1 KB`, `4 KB` — 1 Producer, 1 Consumer)

| Ukuran Pesan | Driver | Pesan Diproses (15s) | Throughput (`msgs/s`) | Throughput (`MB/s`) | Avg Latency Backlog (ms) | Kenaikan Throughput vs DB |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| **100 B** | Baseline (`database`) | 7.171 | 228,17 | 0,0218 | 9.270,91 | — |
| **100 B** | Optimized (`redis`) | 76.102 | **2.815,06** | **0,2685** | 6.511,34 | **12,34×** |
| **1 KB** | Baseline (`database`) | 7.352 | 234,42 | 0,2289 | 9.430,20 | — |
| **1 KB** | Optimized (`redis`) | 82.340 | **2.882,06** | **2,8145** | 6.659,24 | **12,29×** |
| **4 KB** | Baseline (`database`) | 6.867 | 223,97 | 0,8749 | 8.958,89 | — |
| **4 KB** | Optimized (`redis`) | 68.373 | **2.499,69** | **9,7644** | 6.696,51 | **11,16×** |

#### 2B. Faktor 2: Variasi Jumlah Producer & Consumer Simetris (`1`, `3`, `5` — Payload Tetap `4 KB`)

| Konfigurasi P/C | Driver | Terproduksi / Terkonsumsi | Throughput Agregat (`msgs/s`) | Throughput (`MB/s`) | Rasio Redis vs DB |
| :---: | :--- | :---: | :---: | :---: | :---: |
| **1P / 1C** | Baseline (`database`) | `6.467 / 6.467` | 212,93 | 0,8318 | — |
| **1P / 1C** | Optimized (`redis`) | `71.208 / 71.208` | **2.561,48** | **10,0058** | **12,03×** |
| **3P / 3C** | Baseline (`database`) | `13.984 / 12.974` *(1.010 sisa lock/drain)* | 287,41 | 1,1227 | — |
| **3P / 3C** | Optimized (`redis`) | `132.612 / 132.612` | **4.683,49** | **18,2949** | **16,30×** |
| **5P / 5C** | Baseline (`database`) | `17.918 / 11.215` *(6.703 tertahan lock)* | 508,02 | 1,9845 | — |
| **5P / 5C** | Optimized (`redis`) | `166.172 / 166.172` | **5.517,27** | **21,5518** | **10,86×** |

> *(Sesuai Fu et al. 2021 hlm. 429–430, Faktor 3 variasi `1, 16, 100` partisi tidak berlaku untuk Redis/RabbitMQ/ActiveMQ sehingga tidak diuji.)*

---

### Sheet 3: Zulfa et al. (2024) — Look-Aside Redis Caching (`Cache Hit Ratio` & Reduksi SQL)

Sumber data: [pilar2_zulfa_cache_results.json](./benchmarks/pilar2_zulfa_cache_results.json) (beban 1.000 operasi Zipf-like `80/20` *hot-set*).

#### 3A. Otorisasi Channel Private Booking (`routes/channels.php`, `Cache::remember` TTL 60 detik)

| Working Set Booking | Mode | Total Waktu 1.000 Op (ms) | Jumlah Query SQL | Waktu SQL (ms) | Cache Hits / Misses | **Cache Hit Ratio ($\text{HR}\%$)** | Reduksi SQL / Speedup |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **10** | Baseline (`Direct MySQL`) | 434,34 | 1.000 | 285,73 | `0 / 1.000` | 0,00% | — |
| **10** | Redis Cache (0% inv) | **69,85** | **10** | 3,27 | `990 / 10` | **99,00%** | **-99,00% SQL** (`6,22×`) |
| **10** | Redis Cache (10% inv) | 168,51 | 110 | 45,10 | `890 / 110` | **89,00%** | -89,00% SQL (`2,58×`) |
| **25** | Baseline (`Direct MySQL`) | 529,93 | 1.000 | 355,00 | `0 / 1.000` | 0,00% | — |
| **25** | Redis Cache (0% inv) | **107,61** | **25** | 15,10 | `975 / 25` | **97,50%** | **-97,50% SQL** (`4,92×`) |
| **25** | Redis Cache (10% inv) | 213,37 | 123 | 67,98 | `877 / 123` | **87,70%** | -87,70% SQL (`2,48×`) |
| **50** | Baseline (`Direct MySQL`) | 423,40 | 1.000 | 279,27 | `0 / 1.000` | 0,00% | — |
| **50** | Redis Cache (0% inv) | **91,87** | **49** | 14,81 | `951 / 49` | **95,10%** | **-95,10% SQL** (`4,61×`) |
| **50** | Redis Cache (10% inv) | 160,31 | 145 | 43,32 | `855 / 145` | **85,50%** | -85,50% SQL (`2,64×`) |
| **100** | Baseline (`Direct MySQL`) | 437,41 | 1.000 | 289,61 | `0 / 1.000` | 0,00% | — |
| **100** | Redis Cache (0% inv) | **154,26** | **91** | 39,25 | `909 / 91` | **90,90%** | **-90,90% SQL** (`2,84×`) |
| **100** | Redis Cache (10% inv) | 260,13 | 179 | 87,18 | `821 / 179` | **82,10%** | -82,10% SQL (`1,68×`) |

#### 3B. `Chat::unreadCountForUser()` (`TTL 300 detik` + Invalidation, 1.000 Operasi)

| Skenario Invalidation | Total Waktu (ms) | Jumlah Query SQL | Waktu SQL (ms) | Cache Hits / Misses | **Cache Hit Ratio ($\text{HR}\%$)** | Speedup vs Direct MySQL |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Baseline (`Direct MySQL`)** | 368,97 | 1.000 | 259,19 | `0 / 1.000` | 0,00% | 1,00× |
| **Redis Cache (0% invalidasi)** | **57,96** | **2** | 0,42 | `998 / 2` | **99,80%** | **6,37×** (**-99,80% SQL**) |
| **Redis Cache (5% invalidasi)** | 86,85 | 52 | 14,13 | `948 / 52` | **94,80%** | **4,25×** (-94,80% SQL) |
| **Redis Cache (10% invalidasi)** | 110,22 | 102 | 24,93 | `898 / 102` | **89,80%** | **3,35×** (-89,80% SQL) |

---

### Sheet 4: Uji Beban HTTP Endpoint Bisnis `PATCH /bookings/{booking}/status` (`k6`, 30 detik)

Sumber data: [pilar2_k6_baseline_10vu.json](./benchmarks/pilar2_k6_baseline_10vu.json), [pilar2_k6_optimized_10vu.json](./benchmarks/pilar2_k6_optimized_10vu.json), [pilar2_k6_baseline_50vu.json](./benchmarks/pilar2_k6_baseline_50vu.json), [pilar2_k6_optimized_50vu.json](./benchmarks/pilar2_k6_optimized_50vu.json).

#### 4A. Hasil Uji Ulang Terkontrol (22 Desember 2026 — Web Server Apache Identik, `APP_DEBUG=false` + `php artisan config:cache`)

| Beban Konkuren | Versi | Total Request (`30s`) | Throughput (`req/s`) | Failed Rate | Avg (ms) | **P50 (ms)** | **P75 (ms)** | **P95 (ms)** | **P99 (ms)** |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **10 VU** *(Normal)* | Baseline (`findservices-baseline.test`) | 319 | 10,33 | **0,00%** | 955,09 | 1.050,64 | 1.109,47 | 1.296,63 | 1.457,06 |
| **10 VU** *(Normal)* | Optimized (`findservices.test`) | 360 | **11,65** *(+12,78%)* | **0,00%** | **853,86** | **844,38** *(-19,63%)* | **893,38** | **1.079,47** *(-16,75%)* | **1.123,82** *(-22,87%)* |
| **50 VU** *(Puncak)* | Baseline (`findservices-baseline.test`) | 265 | 8,27 | **0,00%** | 5.930,50 | 5.494,06 | 7.753,02 | 9.972,18 | 10.790,44 |
| **50 VU** *(Puncak)* | Optimized (`findservices.test`) | 384 | **12,11** *(+46,43%)* | **0,00%** | **4.044,03** | **4.129,12** *(-24,84%)* | **4.620,14** | **5.242,17** *(-47,43%)* | **5.522,77** *(-48,82%)* |

> **Perbandingan dengan Run Awal (21 Desember 2026 — Baseline di `php artisan serve :8000`, Optimized di Apache `APP_DEBUG=true` tanpa `config:cache`):**
> * Sebelum `config:cache`: Optimized mencatat `failed_rate` **`4,31%`** (`10 VU`, `16,87 req/s`, `P50 = 579,11 ms`) dan **`11,13%`** (`50 VU`, `14,94 req/s`, `P50 = 2.823,64 ms`) akibat kegagalan `putenv`/env race saat request paralel; sementara Baseline di `php artisan serve` `:8000` hanya mampu **`2,84 req/s`** (`10 VU`, `P50 = 3.330,30 ms`) dan **`2,70 req/s`** (`50 VU`, `P50 = 16.980,67 ms`).
> * Setelah `APP_DEBUG=false` + `php artisan config:cache` + Apache simetris: **`failed_rate` turun menjadi `0,00%` di seluruh skenario**. Pada beban puncak `50 VU`, Optimized bertahan di `12,11 req/s` (`+46,43%` dibanding Baseline `8,27 req/s`) serta memangkas latensi ekor **`P95` -47,43%** dan **`P99` -48,82%** (`5.522,77 ms` vs `10.790,44 ms`).

---

## 3. Batasan & Ketidaksesuaian Implementasi/Pengujian vs Jurnal Acuan

Bagian ini menjelaskan secara transparan batas teknis lingkungan FindServices dibandingkan dengan paper acuan:

1. **Durasi Uji Maharjan et al. (2023) & Kapasitas Broker (11 Variasi × 5 Menit vs Skala + Steady-State 5 Menit):**
   * *Di Jurnal:* Maharjan et al. menjalankan seluruh 11 variasi (6 throughput + 5 latency) selama masing-masing 5 menit penuh (~55 menit per broker) pada cluster **OpenMessaging Linux Ubuntu multi-core (8-core CPU, 16 GB RAM, client Java/C++ native)**.
   * *Di FindServices:* Menjalankan seluruh 22 variasi (`database` + `redis`) masing-masing 5 menit memerlukan ~110 menit dan pada driver `database` MySQL di laju 480 events/s × 32 KB × 300s akan menulis **~4,6 GB data queue (144.000 baris `longtext`)** ke InnoDB yang menyebabkan *table lock collapse* bahkan di durasi 30 detik (`31,40 events/s`, `P99 = 24,19 detik`, `13.006` baris gagal diproduksi akibat *timeout/lock*). Karena itu, 11 titik variasi diuji pada durasi terukur (`15s` throughput & `30s` latency), lalu **durasi penuh 5 menit (300 detik) diverifikasi khusus pada titik terberat Redis (`32 KB @ 480 events/s`)** — terbukti 144.004/144.004 event terkirim stabil dengan `P50 = 5,08 ms` dan `P99 = 14,53 ms`.
   * *Kesenjangan Angka Absolut Latensi (`~5–15 ms` vs `1–2 ms` di Maharjan):* Penyebab utamanya adalah bahasa & driver: FindServices memakai **PHP 8.3 (single-threaded CLI) + library `predis/predis` (pure PHP TCP socket + JSON serialize/deserialize + Laravel Queue Lua script)** di OS **Windows Redis 5.0.14.1** *(bukan ekstensi C `phpredis` atau client Java Lettuce/Netty di Linux)*, serta penjadwalan OS timer Windows. Meski demikian, profil mentah Redis 5.0.14.1 (`67k–75k req/s`) dan pola *order-of-magnitude speedup* (`10×–19×` throughput, `~1.584×` P99 di 15 MB/s) konsisten dengan prinsip jurnal.

2. **Isolasi Uji `k6` Endpoint HTTP (`Baseline` vs `Optimized`):**
   * Pada run awal (21 Des 2026), terdapat asimetri server (`php artisan serve :8000` single-threaded vs Apache) dan belum aktifnya `config:cache` (`4,31%–11,13%` failed rate). Pada uji ulang (22 Des 2026), kedua cabang dijalankan di atas **Apache `mod_php` yang identik** (`http://findservices-baseline.test` vs `http://findservices.test`) dengan `APP_DEBUG=false` dan `php artisan config:cache`. Hasilnya error rate turun ke **`0,00%`** dan efek murni asinkronisasi Redis terlihat lebih jernih (`+46,43%` throughput dan `-48,82%` `P99` pada `50 VU`). Meski demikian, **PHP OPcache masih nonaktif (`opcache=0`)** dan klien Redis masih memakai pure-PHP `predis`, sehingga absolut throughput HTTP Apache Windows berada pada kisaran `~11–12 req/s`. Oleh karena itu, perbandingan performa murni mekanisme broker queue `database` vs `redis` tetap paling objektif merujuk pada **Sheet 1 & Sheet 2**.

3. **Adaptasi Uji Zulfa et al. (2024):**
   * *Di Jurnal:* Zulfa et al. mengevaluasi algoritma *similarCache* pada *trace* HTTP *web caching* berskala gigabyte (`20.000–150.000 MB` dari dataset IRcache `BO2, SV, UC, NY`).
   * *Di FindServices:* Redis tidak dipakai untuk *full-page web cache* skala GB melainkan **application look-aside caching** (`Cache::remember` di `channels.php` dan `Chat::unreadCountForUser`, ditambah `SESSION_DRIVER=redis`). Adaptasi terbaik yang setara adalah mengukur **Cache Hit Ratio ($\text{HR}\%$)** pada variasi *working set* (`10–100` booking) dengan distribusi akses *Zipf-like 80/20* dan variasi rasio *write invalidation* (`0%, 5%, 10%`), ditambah pengukuran langsung reduksi query SQL ke MySQL.

4. **Perilaku Latency Pada Uji Unthrottled Fu et al. (2021) & Throughput Maharjan:**
   * Dalam mode *unthrottled* (producer tidak dibatasi laju), *producer* PHP mendorong job 2×–3× lebih cepat dibanding kecepatan *pop+delete* 1 consumer, sehingga metrik `avgLatency` pada tabel *unthrottled* Fu et al. (`6.511–9.531 ms`) mencerminkan rata-rata waktu antre penumpukan selama 15 detik, bukan latensi transmisi *steady-state* (yang secara akurat ditunjukkan di **Sheet 1B** dengan nilai `P50 = 5,08–7,59 ms`).

---

## 4. Kesimpulan Evaluasi Pilar 2

1. **Throughput Meningkat 9,9×–19,1× (Maharjan et al., 2023 & Fu et al., 2021):** Pergantian driver queue dari tabel MySQL (`database`) ke Redis in-memory broker meningkatkan laju pemrosesan dari **87–231 events/s** menjadi **882–2.549 events/s** (1P/1C) dan hingga **5.517,27 msgs/s** (`21,55 MB/s`) pada konfigurasi konkuren **5P/5C**.
2. **Ketahanan Tail Latency P95/P99 Di Bawah Beban Puncak:** Queue MySQL mengalami saturasi mulai **6 MB/s (`192 events/s`)** (`P99 = 5,62 dtk`) hingga kolaps di **15 MB/s** (`P99 = 24,19 dtk`), sedangkan Redis mempertahankan **`P50 = 5,08 ms`** dan **`P99 = 14,53 ms`** sepanjang **5 menit penuh (144.004 event)** tanpa kehilangan satu pesan pun.
3. **Efisiensi Look-Aside Cache (Zulfa et al., 2024):** Redis Cache menekan query otorisasi channel dan penghitungan pesan belum terbaca hingga **90,9%–99,8%** dengan **Cache Hit Ratio 89,8%–99,8%** dan percepatan eksekusi **2,84×–6,37×**.
4. **Ketahanan Endpoint HTTP Di Bawah Konkurensi `50 VU` (`k6`):** Dengan web server Apache yang identik (`APP_DEBUG=false` + `config:cache`), Optimized mencatat **`0,00%` error**, mempertahankan throughput **`12,11 req/s` (+46,43% vs Baseline `8,27 req/s`)**, dan memangkas latensi ekor **`P99` hingga -48,82%** (`5.522,77 ms` vs `10.790,44 ms`).
