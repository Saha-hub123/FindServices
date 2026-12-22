# Analisis Perbandingan Pilar 2: Optimasi Asynchronous Message Queue & In-Memory Broker (Redis)

**Lingkup Perbandingan:** Baseline (`main` / `database` driver) vs Implementasi Optimized (`real-time_algoritm` / `redis` + `predis`) vs Jurnal Acuan:
1. **Maharjan, Chy, Arju, & Cerny (2023)** — *Benchmarking Message Queues*, *Telecom* 4(2), 298–312 ([PDF](file:///c:/laragon/www/FindServices/proyek3/algoritma/jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/telecom-04-00018-v2.pdf))
2. **Fu, Zhang, & Yu (2021)** — *A Fair Comparison of Message Queuing Systems*, *IEEE Access* 9, 421–432 ([PDF](file:///c:/laragon/www/FindServices/proyek3/algoritma/jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/A_Fair_Comparison_of_Message_Queuing_Systems.pdf))
3. **Zulfa, Isnanto, & Martono (2024)** — *Development of an Application-Level Cache Simulation with SimilarCache Algorithm to Improve Web Performance*, *MATRIK* / *IJCCS* (`2143-6429-1-PB.pdf`, [PDF](file:///c:/laragon/www/FindServices/proyek3/algoritma/jurnal/Asynchronous%20Message%20Queue%20%26%20In-Memory%20Broker/2143-6429-1-PB.pdf))

**Sumber Data Pengujian Internal:** [HASIL_PENGUJIAN_PILAR2_QUEUE_REDIS.md](file:///c:/laragon/www/FindServices/proyek3/algoritma/pilar_2_async_queue_redis/HASIL_PENGUJIAN_PILAR2_QUEUE_REDIS.md), [IMPLEMENTASI_OPTIMALISASI_SISTEM_REALTIME.md](file:///c:/laragon/www/FindServices/proyek3/algoritma/IMPLEMENTASI_OPTIMALISASI_SISTEM_REALTIME.md).

---

## 1. Ringkasan Eksekutif & Skor Kesesuaian

| Aspek Penilaian | Skor | Bobot | Nilai Tertimbang | Ringkasan Bukti Empiris |
| :--- | :---: | :---: | :---: | :--- |
| **Kesesuaian Konsep & Mekanisme Algoritma** | **68,0%** | 40% | 27,20% | Migrasi penuh `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER` ke Redis (`predis/predis ^3.8`), 7 notifikasi `ShouldQueue`, serta look-aside cache (`channels.php` 60s, `Chat` 300s). Namun hanya 1 tipe broker (tanpa Kafka/RabbitMQ/Pulsar/RocketMQ) dan cache memakai TTL statis, bukan korelasi Pearson *similarCache*. |
| **Kesesuaian Metodologi & Parameter Uji** | **78,0%** | 35% | 27,30% | Mereplikasi **100% ukuran pesan** (`10B–100KB`, `100B/1KB/4KB`), **rate sweep 32KB** (`1–15 MB/s` = `32–480/s`), **steady-state 5 menit** (`144.004` events), **3-factor Fu** (`1/3/5` P/C), **Zipf 80/20**, dan **uji `k6` simetris pada Apache (`APP_DEBUG=false` + `config:cache`) dengan `0,00%` error**; berbeda pada durasi sweep (15s/30s vs 5m/1m), runtime Windows PHP bukan Linux OpenMessaging Java, serta tanpa trace IRcache & OPcache. |
| **Kesesuaian Arah Tren & Pola Hasil** | **88,0%** | 25% | 22,00% | Pola **identik dengan seluruh jurnal**: Redis mempertahankan latensi datar `P50=5,08–7,59 ms, P99=14,53–17,52 ms` hingga `15 MB/s` saat DB kolaps (`P99=24,19 s`), throughput MB/s naik seiring payload sementara events/s turun (Maharjan & Fu), multi-P/C Redis naik linear tanpa lock contention, cache menaikkan HR ke `89,8%–99,8%` (`2,84×–6,37×`), dan `k6` `50 VU` unggul +46,43% rps / -48,82% `P99`. |
| **Total Persentase Kesesuaian Keseluruhan** | — | **100%** | **76,50%** | **Kesesuaian Tinggi (~77%)**: implementasi Redis sebagai *low-latency in-memory broker* dan cache look-aside menghasilkan profil performa yang sangat konsisten dengan hukum empiris ketiga jurnal acuan, dan uji HTTP `k6` ulang di Apache simetris menghilangkan 100% kegagalan sebelumnya. |

---

## 2. Perbandingan Arsitektur: Baseline vs Optimized vs Jurnal

| Komponen | Baseline (`main`) | Implementasi (`real-time_algoritm`) | Jurnal 1: Maharjan et al. (2023) | Jurnal 2: Fu et al. (2021) | Jurnal 3: Zulfa et al. (2024) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Message Queue Driver** | `QUEUE_CONNECTION=database` (tabel `jobs` MySQL disk I/O + row locking `SELECT ... FOR UPDATE`). | `QUEUE_CONNECTION=redis` via `predis/predis ^3.8` (`LPUSH` / `RPOP` in-memory di Redis 127.0.0.1:6379). | Redis 7.0.9 (Pub/Sub via OpenMessaging), Kafka 3.4.0, RabbitMQ 3.11.10, ActiveMQ Artemis 2.28.0. | Kafka 2.2.1, RabbitMQ 3.8.1, RocketMQ 4.5.1, ActiveMQ 5.15.0, Pulsar 2.6.0. | Tidak membahas message queue (fokus caching MVC). |
| **Broadcast & Notifikasi** | `BookingStatusUpdated` & `ReviewSubmitted` `ShouldBroadcastNow`; 7 class Notification sinkron (`['database']`). | Kedua event booking/review `ShouldBroadcast`; seluruh 7 Notification `ShouldQueue` (`database` + `broadcast`). | Asinkron 1 Producer – 1 Consumer di atas OpenMessaging Benchmark (OMB) Java. | Asinkron 1/3/5 Producer–Consumer + 1/16/100 partisi. | Request-response MVC controller ke data layer. |
| **Cache & Session Store** | `CACHE_STORE=database`, `SESSION_DRIVER=database`; auth channel & unread count query DB langsung. | `CACHE_STORE=redis`, `SESSION_DRIVER=redis`; `Cache::remember` TTL 60s (`channels.php`) & 300s (`Chat::unreadCountForUser`, invalidated saat kirim/baca). | Tidak menguji cache look-aside atau session store. | Tidak menguji cache look-aside. | Simulasi cache berbasis algoritma **similarCache** (korelasi Pearson pada vektor ukuran, timestamp, *aging*, & akses controller). |
| **Platform & Hardware** | Laravel PHP / MySQL (Laragon Windows, Intel i9-11900H 16 GB RAM). | Laravel PHP + Predis / Redis Windows (Intel i9-11900H 16 GB RAM). | MacBook Air Apple M1, 16 GB RAM, 512 GB SSD (1P/1C lokal). | Cluster Linux: 12-core 3.6 GHz, 16 GB RAM, SSD. | Simulasi trace proxy IRcache (`BO2, SV, UC, NY`), ukuran cache `20.000–150.000 MB`. |

---

## 3. Perbandingan Kuantitatif Hasil Pengujian vs Jurnal

### 3.1 Benchmark Throughput & Latency Sweep (Mengacu Maharjan et al., 2023)

#### A. Throughput Payload Sweep (`10 B – 100 KB`, 1P/1C)
| Ukuran Pesan | FindServices `database` (15s)<br>(events/s \| MB/s) | FindServices `redis` Predis (15s)<br>(events/s \| MB/s) | Rasio Redis vs DB | Jurnal: Maharjan `Redis 7.0.9` (OMB, 5m)<br>(events/s \| MB/s) | Jurnal: Maharjan `Kafka 3.4.0` (5m) |
| :---: | :---: | :---: | :---: | :---: | :---: |
| **10 B** | `231,36` \| `0,0022` | `2.527,75` \| `0,0241` | **10,93×** | `34.347` \| `0,33` | `666.517` \| `6,36` |
| **100 B** | `229,00` \| `0,0218` | `2.548,51` \| `0,2430` | **11,13×** | `29.111` \| `2,78` | `599.794` \| `57,2` |
| **1 KB** | `184,92` \| `0,1806` | `2.488,95` \| `2,4306` | **13,46×** | `27.734` \| `27,08` | `427.361` \| `417,34` |
| **10 KB** | `101,81` \| `0,9942` | `1.946,88` \| `19,0125` | **19,12×** | `12.624` \| `123,29` | `333.145` \| `3.253,37` |
| **50 KB** | `118,59` \| `5,7905` | `1.173,61` \| `57,3052` | **9,90×** | `3.298,67` \| `161,07` | `298.590` \| `14.579` |
| **100 KB** | `87,20` \| `8,5151` | `882,26` \| `86,1582` | **10,12×** | `2.157,69` \| `210,71` | `255.285` \| `24.930` |
| *Native `redis-benchmark.exe -c 1`* | — | `LPUSH 26.702 -> 7.669 req/s` (`10B -> 100KB`) | — | (Client C native single-thread) | — |

#### B. End-to-End Latency pada Payload `32 KB` (`1 MB/s – 15 MB/s`) + Steady-State 5 Menit
| Target Rate (`32 KB`) | `database` (30s)<br>Delivered/s \| P50 \| P99 (ms) | `redis` Predis (30s)<br>Delivered/s \| P50 \| P99 (ms) | Jurnal Maharjan `Redis` (5m)<br>P50 \| P75 \| P95 \| P99 (ms) | Jurnal `Kafka` \| `RabbitMQ` \| `Artemis` (P99, ms) |
| :---: | :---: | :---: | :---: | :---: |
| **1 MB/s (32/s)** | `31,82/s` \| `11,51` \| `25,77` | `31,84/s` \| `7,59` \| `17,52` | `1,0` \| `1,0` \| `2,0` \| `2,0` | `5,0` \| `984,0` \| `44,0` |
| **3 MB/s (96/s)** | `94,48/s` \| `8,23` \| `31,69` | `94,95/s` \| `7,56` \| `16,93` | `1,0` \| `1,0` \| `2,0` \| `2,0` | `5,0` \| `990,0` \| `87,0` |
| **6 MB/s (192/s)** | `152,12/s` (**Saturasi**) \| `4.741,92` \| `5.617,61` | `189,74/s` \| `7,05` \| `16,30` | `1,0` \| `1,0` \| `2,0` \| `2,0` | `6,0` \| `990,0` \| `111,0` |
| **10 MB/s (320/s)** | `134,07/s` \| `14.732,15` \| `22.120,91` | `316,31/s` \| `6,50` \| `15,78` | `1,0` \| `1,0` \| `1,0` \| `2,0` | `6,0` \| `990,0` \| `225,0` |
| **15 MB/s (480/s)** | `31,40/s` (**Kolaps**) \| `16.674,63` \| `24.187,32` | `474,34/s` \| `5,78` \| `15,27` | `1,0` \| `1,0` \| `2,0` \| `2,0` | `6,0` \| `990,0` \| `3.894,01` |
| **Steady-State 5 Menit (`480/s`)** | *(Tidak dijalankan 5m karena kolaps di 30s)* | **`144.004/144.004` events** (`479,67/s` = `14,99 MB/s`)<br>`Mean=5,68` \| **`P50=5,08`** \| `P75=8,12` \| `P95=12,32` \| **`P99=14,53 ms`** | Konstan `P50=1,0 ms`, `P99=2,0 ms` selama 5 menit | — |

### 3.2 Benchmark 3-Faktor Queue (Mengacu Fu, Zhang, & Yu, 2021)

| Skenario Uji | FindServices `database` (15s) | FindServices `redis` Predis (15s) | Temuan Jurnal Fu et al. (2021) |
| :--- | :--- | :--- | :--- |
| **Faktor 1: Payload (`100B / 1KB / 4KB`, 1P/1C)** | `228,17` / `234,42` / `223,97 msgs/s` | `2.815,06` / `2.882,06` / `2.499,69 msgs/s` (**11,16×–12,34×**) | Semua broker turun `msgs/s` namun naik `MB/s` seiring naiknya payload; Kafka >400 MB/s via *zero-copy* & batching, RocketMQ terendah latensi (<10 ms). |
| **Faktor 2: Skalabilitas Concurrency (`1 / 3 / 5 P-C`, `4 KB`)** | `212,93` $\to$ `287,41` $\to$ `508,02 msgs/s` (**Sisa 1.010 & 6.703 pesan tak terkonsumsi!**) | `2.561,48` $\to$ `4.683,49` $\to$ `5.517,27 msgs/s` (`10,01` $\to$ `21,55 MB/s`, **100% drained**) | Penambahan P/C meningkatkan throughput agregat pada broker yang bebas bottleneck lock, sedangkan broker dengan sinkronisasi disk/lock berat tersaturasi lebih cepat. |
| **Faktor 3: Partisi Paralel (`1 / 16 / 100`)** | *Tidak berlaku (1 tabel MySQL `jobs`)* | *Tidak berlaku (1 key list Redis per nama queue)* | Kafka & Pulsar berskala dengan partisi paralel lintas disk/thread; Redis single-threaded hanya butuh pemisahan queue key jika memakai multiple worker. |

### 3.3 Benchmark Look-Aside Cache (Adaptasi Zulfa et al., 2024) vs Uji Beban HTTP `k6`

| Skenario Uji | Baseline (`database` / no-cache) | Optimized (`redis` + Look-Aside Cache) | Peningkatan | Pembanding Jurnal / Catatan Teknis |
| :--- | :---: | :---: | :---: | :--- |
| **`channels.php` Auth Zipf 80/20 (`N=1000`, 0% / 5% / 10% inv)** | `423,40–529,93 ms` \| `1.000` SQL | `69,85–154,26 ms` \| `10–91` SQL | **HR 90,90%–99,00%**<br>**2,84×–6,22× lebih cepat** | Zulfa et al. (*similarCache* di trace IRcache `BO2/SV/UC/NY`) mencatat HR max **34,67%** (BO2) dan terendah **6,33%–14,33%** (SV) karena heterogenitas objek web besar & ukuran cache terbatas; domain otorisasi/chat Zipf FindServices jauh lebih *cache-friendly*. |
| **`Chat::unreadCountForUser` (`N=1000`, 0% vs 10% inv)** | `368,97 ms` \| `1.000` SQL | `57,96 ms` (0% inv) \| `110,22 ms` (10% inv) | **HR 99,80% / 89,80%**<br>**6,37× / 3,35× lebih cepat** | Invalidasi eksplisit saat kirim/baca pesan menjaga akurasi tanpa menunggu TTL 300s habis. |
| **`k6` `PATCH /bookings/{id}/status` (10 VU, 30s — Apache Identik)** | `10,33 req/s`, `0,00%` fail<br>`P50=1.050,64`, `P95=1.296,63`, `P99=1.457,06 ms` | `11,65 req/s`, **`0,00%` fail**<br>`P50=844,38`, `P95=1.079,47`, `P99=1.123,82 ms` | **+12,78% throughput**<br>**-19,63% `P50`**, **-22,87% `P99`** | Uji ulang pasca `APP_DEBUG=false` & `config:cache` pada `findservices-baseline.test` vs `findservices.test`: `failed_rate` 4,31% hilang total; run awal sebelumnya (`serve` `:8000` vs Apache tanpa `config:cache`) bias oleh server berbeda (`2,84` vs `16,87 req/s`). |
| **`k6` `PATCH /bookings/{id}/status` (50 VU, 30s — Apache Identik)** | `8,27 req/s`, `0,00%` fail<br>`P50=5.494,06`, `P95=9.972,18`, `P99=10.790,44 ms` | `12,11 req/s`, **`0,00%` fail**<br>`P50=4.129,12`, `P95=5.242,17`, `P99=5.522,77 ms` | **+46,43% throughput**<br>**-24,84% `P50`**, **-48,82% `P99`** | Di bawah beban puncak `50 VU`, Optimized stabil tanpa drop error (dari sebelumnya `11,13%` fail) dan memotong latensi ekor `P95/P99` hampir separuhnya karena antrean Redis melepaskan beban tulis/broadcast dari thread HTTP Apache. |

---

## 4. Analisis Mendalam Divergensi & Trade-off

1. **Mengapa Throughput Predis (`~2.548 events/s` @ 100B) 11× Lebih Rendah daripada Jurnal Maharjan (`29.111 events/s`)?**
   - Maharjan menggunakan klien **Java OpenMessaging Benchmark (OMB)** berbasis Redis **Pub/Sub** non-persisten dengan pipelining asinkron di macOS Apple M1, sementara FindServices menguji **Laravel Queue (`RPUSH`/`LPOP` + JSON payload wrapping Laravel)** lewat ekstensi PHP **Predis** (`pure PHP TCP socket`) di Windows tanpa `phpredis` C-extension.
   - Bukti langsungnya terlihat dari `redis-benchmark.exe -c 1` di mesin yang sama: Redis native C-client mencapai `26.702 LPUSH/s` (hampir menyamai Maharjan `29.111–34.347`), membuktikan **~90% selisih throughput berasal dari overhead PHP/Predis + serialisasi job Laravel**, bukan dari server Redis.
2. **Validasi Fenomena "Inverted Latency Curve" vs Skenario DB Kolaps:**
   - Pada `1 MB/s -> 15 MB/s` (32 KB), latensi Redis justru stabil turun tipis (`P50: 7,59 ms -> 5,78 ms`) sebagaimana dilaporkan Maharjan (`1,0 ms` konstan). Sebaliknya, MySQL `database` driver langsung jenuh mulai `6 MB/s` (`P50=4.741 ms`, `P99=5.617 ms`) karena setiap *pop* mengeksekusi transaksi `BEGIN -> SELECT ... FOR UPDATE SKIP LOCKED -> UPDATE reserved_at -> DELETE`.
3. **Keterbatasan Redis sebagai Message Broker (Sesuai Peringatan Maharjan Sec. 7.2):**
   - Jurnal menegaskan bahwa meski Redis unggul mutlak di latensi, Redis adalah *in-memory data store* dengan fitur persistensi/partisi terbatas dibanding Kafka (`24.930 MB/s`) atau RabbitMQ (`1.779 MB/s`). Untuk skala jutaan event per detik atau *durable replay* lintas node, Redis perlu dibatasi pada antrean kerja pendek / realtime ephemereal seperti FindServices.

---

## 5. Batasan (Limitations)

1. **OS, Bahasa & Driver:** Seluruh benchmark FindServices berjalan di **Windows 11 + PHP 8.x + Predis (pure PHP TCP)** pada 1 mesin, sedangkan Maharjan memakai **macOS Apple M1 + Java OMB** dan Fu et al. memakai **cluster Linux 12-core + broker C/Java/Erlang (Kafka, RocketMQ, RabbitMQ, Pulsar, ActiveMQ)**.
2. **Durasi Sweep & Ketiadaan Faktor 3 (Partisi):** Pengujian sweep Maharjan/Fu di FindServices dipersingkat menjadi `15 detik` (throughput) dan `30 detik` (latency sweep) — kecuali uji **steady-state 5 menit penuh (`144.004 events`) pada `480 events/s` Redis** yang berhasil dijalankan penuh — sementara Faktor 3 (1/16/100 partisi) dari Fu et al. tidak relevan karena arsitektur Laravel Redis Queue tidak mendukung partisi topik ala Kafka.
3. **Adaptasi Cache Zulfa et al. (2024):** Pengujian cache FindServices tidak menggunakan trace HTTP proxy *IRcache* (`BO2, SV, UC, NY`) dengan kapasitas 20–150 GB dan tidak mengimplementasikan *similarCache* Pearson correlation, melainkan menguji distribusi **Zipf 80/20** ($N=1000$) terhadap implementasi aktual `Cache::remember` TTL statis (`60s`/`300s`).
4. **Kapasitas Apache Windows (`opcache=0`) pada Uji `k6`:** Setelah web server disetarakan di Apache `mod_php` (`findservices-baseline.test` vs `findservices.test`) dengan `APP_DEBUG=false` & `config:cache`, asimetri server (`php artisan serve` vs Apache) telah terselesaikan. Batasan tersisa pada sisi HTTP adalah `opcache=0` pada PHP Laragon dan penggunaan klien pure-PHP `predis` (bukan `phpredis`).

---

## 6. Kekurangan (Shortcomings)

### 6.1 Kekurangan pada Baseline (`main`)
1. **Kolaps Total pada Beban Queue >= 6 MB/s:** Driver `database` mengalami *row-lock contention* MySQL sehingga throughput jatuh ke `31,40 events/s` pada target `480/s` (latensi P99 menembus `24,19 detik`), dan pada skenario 3–5 producer Fu menyisakan **1.010 hingga 6.703 job tertinggal/terkunci** di DB.
2. **Overhead HTTP Request Sinkron:** Pada `k6` 50 VU, `PATCH /bookings/{id}/status` mencatat `P50=16,98 detik` dan `2,70 req/s` karena eksekusi notifikasi & broadcast memblokir thread HTTP.

### 6.2 Kekurangan pada Implementasi Optimized (`real-time_algoritm`)
1. **Ketergantungan pada `predis/predis` (Pure PHP) alih-alih Ekstensi `phpredis` C:** Memangkas throughput per-worker dari kapasitas Redis native (~26.700 ops/s) menjadi ~2.500–2.880 ops/s dan membuat latensi P50 berada di `5,08–7,59 ms` (vs `1,0 ms` di jurnal Maharjan).
2. **Kapasitas Absolut Server HTTP Apache Windows (`~11–12 req/s` dengan `opcache=0`):** Meski `failed_rate` `4,31%` (`10 VU`) dan `11,13%` (`50 VU`) telah berhasil diturunkan ke **`0,00%`** setelah mengaktifkan `APP_DEBUG=false` dan `php artisan config:cache`, laju absolut HTTP `PATCH` masih tertahan di `11,65–12,11 req/s` karena `opcache=0` pada PHP Laragon dan overhead TCP pure-PHP `predis` saat mem-push job per request.
3. **Algoritma Eviction Cache Masih TTL Statis (`LRU/TTL`), Belum Adaptif (*similarCache*):** Cache `channels.php` (60s) dan `Chat::unreadCountForUser` (300s) belum menghitung *hit-prediction / aging factor* ala Zulfa et al.; meskipun sangat efektif pada akses Zipf (HR 89,8%–99,8%), pada pola akses seragam dengan churn tinggi, hit rate akan turun lebih cepat.

### 6.3 Kekurangan pada Metodologi Pengujian
1. **Tidak Ada Pengujian `database` Driver selama 5 Menit Penuh:** Hanya skenario steady-state Redis yang dijalankan 5 menit penuh (`300s`), sementara driver `database` berhenti di sweep `30s` karena antrean sudah menumpuk >24 detik.
2. **Uji `k6` Terisolasi Sebelumnya Terdistorsi `php artisan serve` (Terselesaikan 22 Des 2026):** Run awal (`21 Des`) membandingkan `php artisan serve` dengan Apache tanpa `config:cache`; pada uji ulang (`22 Des`) kedua layanan sudah disamakan di Apache dengan `APP_DEBUG=false` + `config:cache`, namun **PHP OPcache** belum diaktifkan sehingga pengukuran masih belum merepresentasikan performa produksi Linux PHP-FPM + OPcache.

---

## 7. Rincian Penilaian Persentase Kesesuaian dengan Jurnal

| Sub-Komponen Evaluasi | Bobot | Skor Kesesuaian | Justifikasi Berbasis Fakta |
| :--- | :---: | :---: | :--- |
| **1a. Implementasi In-Memory Message Broker (*Maharjan* & *Fu*)** | 25% | **80%** | Pemindahan queue/session/cache ke Redis + asinkronisasi event/notifikasi sesuai persis dengan rekomendasi arsitektur *low-latency* Redis di Maharjan (Sec. 7.2). Dikurangi 20% karena tanpa multi-broker/partitioning dan masih memakai `predis` PHP. |
| **1b. Implementasi Look-Aside Cache (*Zulfa et al.*)** | 15% | **48%** | Mengimplementasikan caching level aplikasi (`Cache::remember` + invalidasi eksplisit) pada path kritis DB, tetapi tidak menerapkan algoritma *similarCache* (Pearson correlation 4 parameter). |
| **2a. Kesesuaian Matriks Beban (*Maharjan* & *Fu*) + `k6`** | 25% | **88%** | Ukuran `10B–100KB`, `32KB @ 1–15 MB/s`, steady-state 5 menit (`480/s` = `144.004 events`), `100B/1KB/4KB`, dan concurrency `1/3/5 P-C` identik dengan protokol jurnal, ditambah uji ulang `k6` yang adil di web server Apache identik (`0,00%` error). Dikurangi 12% karena durasi sweep non-steady-state dipersingkat (`15s/30s`) dan run di Windows PHP. |
| **2b. Kesesuaian Uji Cache (*Zulfa et al.*)** | 10% | **53%** | Menggunakan metric *Hit Rate (HR)* dan waktu eksekusi, namun menggunakan workload sintetis Zipf 80/20 ($N=1000$) dan 0%–10% invalidasi sebagai adaptasi karena tidak tersedianya trace proxy IRcache (`BO2/SV/UC/NY`). |
| **3. Keselarasan Tren Empiris & Hukum Skala** | 25% | **88%** | Seluruh tren kunci terkonfirmasi: (i) Redis `P50=5,08–7,59 ms` stabil `1–15 MB/s` & 5 menit, (ii) DB kolaps `>6 MB/s`, (iii) events/s turun & MB/s naik dengan ukuran pesan, (iv) Redis P/C scale `1 -> 5` bersih, (v) cache speedup `2,84×–6,37×`. |
| **TOTAL TERTIMBANG** | **100%** | **76,50%** | — |

---

## 8. Rekomendasi Teknis Tindak Lanjut

1. **Migrasi Klien PHP ke Ekstensi C `phpredis` (`REDIS_CLIENT=phpredis`):** Akan menghilangkan overhead parsing protokol RESP di PHP dari `predis`, mendekatkan throughput dan latensi P50 dari `5–7 ms` menuju angka C-native (`~1–2 ms` seperti Maharjan).
2. ~~**Aktifkan `APP_DEBUG=false` & `php artisan config:cache` + Uji Ulang `k6` di Web Server yang Sama:**~~ **[SELESAI — 22 Des 2026]** Telah diterapkan pada kedua repo (`FindServices-baseline` & `FindServices`) di atas Apache `mod_php` Laragon. Hasil terverifikasi: **`failed_rate` turun dari `4,31% / 11,13%` menjadi `0,00%`** dan keunggulan murni antrean asinkron Redis terisolasi bersih (`+46,43%` throughput dan `-48,82%` `P99` di `50 VU`). *(Untuk fase berikutnya jika diperlukan, aktifkan PHP OPcache agar angka absolut semakin mendekati produksi Linux).*
3. **Pertimbangkan Redis Streams / Multi-Worker Queue Partitioning untuk Pertumbuhan Skala:** Jika beban melebihi satu worker PHP, aktifkan beberapa worker per queue (`emails`, `notifications`, `default`) atau Redis Streams consumer groups untuk mendekati paralelisme multi-partisi pada studi Fu et al. (2021).
