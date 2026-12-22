# Analisis Perbandingan Pilar 1: Optimasi Arsitektur Publish–Subscribe (Channel Routing & Multiplexing)

**Lingkup Perbandingan:** Baseline (`main` di `C:/laragon/www/FindServices-baseline`) vs Implementasi Optimized (`real-time_algoritm` di `C:/laragon/www/FindServices`) vs Jurnal Acuan:
1. **Twabi, Ding, & Kondo (2025)** — *FrameMQ: A Platform-Agnostic Middleware for Real-Time Video Streaming Over Distributed Pub/Sub Messaging Systems*, *Future Internet* 17(9), 426 ([PDF](file:///c:/laragon/www/FindServices/proyek3/algoritma/jurnal/Publish%E2%80%93Subscribe/futureinternet-17-00426-v3.pdf))
2. **Motamedi & Villányi (2024)** — *SGP: A Topic-Categorized Publish/Subscribe Protocol for Smart Greenhouse Systems*, *Applied Sciences* 14(15), 6407 ([PDF](file:///c:/laragon/www/FindServices/proyek3/algoritma/jurnal/Publish%E2%80%93Subscribe/applsci-14-06407.pdf))

**Sumber Data Pengujian Internal:** [HASIL_PENGUJIAN_PILAR1_PUBSUB.md](file:///c:/laragon/www/FindServices/proyek3/algoritma/pilar_1_pubsub/HASIL_PENGUJIAN_PILAR1_PUBSUB.md), [IMPLEMENTASI_OPTIMALISASI_SISTEM_REALTIME.md](file:///c:/laragon/www/FindServices/proyek3/algoritma/IMPLEMENTASI_OPTIMALISASI_SISTEM_REALTIME.md), [ANALISIS_SISTEM_REALTIME.md](file:///c:/laragon/www/FindServices/proyek3/algoritma/ANALISIS_SISTEM_REALTIME.md).

---

## 1. Ringkasan Eksekutif & Skor Kesesuaian

| Aspek Penilaian | Skor | Bobot | Nilai Tertimbang | Ringkasan Bukti Empiris |
| :--- | :---: | :---: | :---: | :--- |
| **Kesesuaian Konsep & Mekanisme Algoritma** | **65,0%** | 40% | 26,00% | Berhasil mengadopsi konsolidasi topik $O(B) \to O(1)$ (`user.{hash}.bookings`, sejajar prinsip *SGP*), penyatuan identitas `Hashids`, dan pemisahan jalur realtime vs async, namun tidak mengadopsi *3-layer codec/segmentation* maupun *PSO dynamic controller* dari *FrameMQ*. |
| **Kesesuaian Metodologi & Parameter Uji** | **68,0%** | 35% | 23,80% | Mengadopsi persis formula metrik $L_{\text{trans}}$, $L_{\text{total}}$, $\text{Jitter}$, $L^*$, $T$, $P^* = L^*/T$, $N_{\text{sub}}$, $n=30$, Mann-Whitney U, & Cohen's $d$; berbeda pada jenis beban (booking JSON vs video 60 FPS / MQTT multi-broker) & ketiadaan `tc netem` + ketidaksinkronan `used_server_sent_at` di baseline. |
| **Kesesuaian Arah Tren & Pola Hasil** | **55,0%** | 25% | 13,75% | $N_{\text{sub}}$ turun 90%–99% & payload/init turun 96%–99% (melebihi *SGP* 5×), $L_{\text{total}}$ turun 15,54% & Jitter turun 40,53% (sejalan *FrameMQ*), **tetapi** $L_{\text{trans}}$ naik +88,82% dan $P^*$ Uji 1C turun -98,77% akibat antrean tunggal `ShouldBroadcast`. |
| **Total Persentase Kesesuaian Keseluruhan** | — | **100%** | **63,55%** | **Kesesuaian Sedang-Tinggi (~64%)**: sangat selaras dengan *SGP MQTT* (~78% parsial) pada pengurangan kompleksitas topik & handshake, namun menyimpang terhadap *FrameMQ* (~49% parsial) karena pergeseran ke `ShouldBroadcast` asinkron pada 1 worker PHP. |

---

## 2. Perbandingan Arsitektur & Desain Algoritma

| Dimensi Arsitektur | Baseline (`main`) | Implementasi Optimized (`real-time_algoritm`) | Jurnal 1: Twabi et al. (2025) — *FrameMQ* | Jurnal 2: Motamedi & Villányi (2024) — *SGP* |
| :--- | :--- | :--- | :--- | :--- |
| **Kompleksitas Subscription (`N_sub`)** | **$O(B)$ per pengguna**: loop `all.forEach` subscribe `booking.{hash_id}` di `Bookings/Index.vue` + `chat.{id}`. | **$O(1)$ per pengguna**: multiplexing ke `user.{customer_hash}.bookings` & `user.{provider_hash}.bookings` (+ `chat.{hash}` & `App.Models.User.{hash}`). | 1 topik video terfragmentasi + 1 kanal feedback kontrol (`frame_ack` / metadata) antara 1 publisher & 1–10 consumer. | Konsolidasi topik: dari 5 level topik redundant per paket (`Temp/Humidity/...`) menjadi **9 topik terstandar** di 1 broker. |
| **Skema Identifikasi & Otorisasi** | Tidak konsisten: `ReviewSubmitted` memakai integer `booking_id`, sedangkan `routes/channels.php` mengharapkan `hash_id` (mismatch). Query DB `findByHashId()` tanpa cache di tiap auth. | Seragam `Hashids` across `chat.*`, `user.*.bookings`, `App.Models.User.*`, `booking.*`. Zero-DB decode pada channel user & `Cache::remember` TTL 60s pada `booking.{bookingHash}`. | Skema pengalamatan topik broker (Kafka / MQTT) dengan kontrol feedback loop QoS. | Topik berbasis kategori node sensor terstruktur di atas MQTT (Mosquitto, Bevywise, ActiveMQ, EMQ X). |
| **Strategi Eksekusi Dispatch** | `BookingStatusUpdated` & `ReviewSubmitted` memakai `ShouldBroadcastNow` (sinkron saat HTTP request); `BookingStatusUpdatedNotification` hanya `['database']`. | `BookingStatusUpdated` & `ReviewSubmitted` diubah ke `ShouldBroadcast` (antrean Redis `queue:work`); `MessageSent/Read/Deleted` tetap `ShouldBroadcastNow`; notifikasi ditambah kanal `broadcast`. | Push *real-time* 60 FPS langsung melewati *3-layer middleware* (Transmission, Encoding/Decoding, Application) + segmentasi frame. | Broker-based push langsung dengan variasi QoS 0, QoS 1, dan QoS 2 berbasis model antrean $M/M/1$. |
| **Adaptasi Beban / Optimasi Dinamis** | Statis (tidak ada adaptasi atau cache). | Statis dengan TTL cache 60 detik; tanpa *auto-scaling worker* atau penyesuaian payload dinamis. | **Dinamis (PSO)**: menyesuaikan vektor $x = [Q, C, P, V]$ (kualitas JPEG, kompresi, partisi, interval frame) melalui kanal umpan balik konsumen. | Statis berbasis kategorisasi topik yang memangkas ukuran paket dari **100 B ke 20 B** (-80%). |
| **Protokol & Transport** | HTTP Auth + WebSocket (Laravel Reverb / Pusher JSON UTF-8 over TCP). | HTTP Auth + WebSocket (Laravel Reverb / Pusher JSON UTF-8 over TCP). | Kafka & MQTT di atas Linux TCP/IP (`tc netem` untuk simulasi WAN). | MQTT (QoS 0, 1, 2) di atas TCP pada jaringan lokal. |

---

## 3. Perbandingan Kuantitatif Hasil Pengujian vs Jurnal

### 3.1 Uji 1A: Jumlah Subscription (`N_sub`), Payload Handshake, dan Waktu Inisialisasi

| Pengujian / Kondisi | Baseline (`main`) | Implementasi (`real-time_algoritm`) | Delta / Penghematan | Pembanding Jurnal (*SGP* — Motamedi & Villányi, 2024) |
| :--- | :---: | :---: | :---: | :--- |
| **UI `/bookings` (Playwright, `B=12`)** | `13` auth req / `13` frame WS<br>`30,811 KB` (`31.550 B`)<br>`2.834,66 ms` | `4` auth req / `3` frame WS<br>`9,257 KB` (`9.479 B`)<br>`397,69 ms` | **-91,67%** sub booking<br>**-76,92%** total frame WS<br>**-69,96%** byte, **7,13×** lebih cepat | *SGP* memangkas ukuran paket MQTT dari `100 B` $\to$ `20 B` (**-80%**) dan total volume dari `200 B` $\to$ `60 B` (Fig. 4) lewat kategorisasi 9 topik. |
| **`k6` Skala `B = 10`** | `10` sub / `2,539 KB` / `671,60 ms` | `1` sub / `0,259 KB` / `226,60 ms` | **-90,00%** sub, **-89,81%** payload, **-66,26%** waktu | Sejalan: eliminasi duplikasi topik per item mengurangi overhead sesi seiring pertumbuhan entitas. |
| **`k6` Skala `B = 50`** | `50` sub / `12,695 KB` / `2.944,00 ms` | `1` sub / `0,259 KB` / `228,80 ms` | **-98,00%** sub, **-97,96%** payload, **-92,23%** waktu | Skalabilitas $O(1)$ terbukti: waktu init Optimized datar di ~217–229 ms meski `B` naik 10×. |
| **`k6` Skala `B = 100`** | `100` sub / `25,391 KB` / `5.979,00 ms` | `1` sub / `0,259 KB` / `217,20 ms` | **-99,00%** sub, **-98,98%** payload, **-96,37%** waktu (**27,5×**) | Lebih unggul dalam rasio pengurangan volume paket (98,98% vs 80% di *SGP*) karena skala `B` bertumbuh linear pada baseline. |

### 3.2 Uji 1B: Latensi Transmisi (`L_trans`), Latensi Total (`L_total`), dan Stabilitas (`Jitter`) ($n = 30$)

| Metrik | Baseline (`main`)<br>(Mean ± SD; CI95) | Optimized (`real-time_algoritm`)<br>(Mean ± SD; CI95) | Selisih & Uji Statistik | Referensi Jurnal (*FrameMQ* — Twabi et al., 2025) |
| :--- | :---: | :---: | :---: | :--- |
| **`L_trans` (ms)** | `280,80 ± 53,60 ms`<br>(`CI95 ±20,01`; min `241`, max `449`)<br>*(`used_server_sent_at: false`)* | `530,20 ± 30,06 ms`<br>(`CI95 ±11,22`; min `470`, max `586`)<br>*(`used_server_sent_at: true`)* | **-88,82%** (`+249,40 ms` lebih lambat)<br>$p = 3,01 \times 10^{-11}$<br>Cohen's $d = -5,739$ | *FrameMQ* memangkas $L_{\text{trans}}$ dari `2.266,46 ms` (Kafka tanpa arsitektur) ke `97,77 ms` (**-95,69%**). Di proyek kita tren **berlawanan** karena pindah dari sinkron (`ShouldBroadcastNow`) ke antrean Redis (`ShouldBroadcast`). |
| **`L_total` (ms)** | `935,27 ± 132,50 ms`<br>(`CI95 ±49,47`; min `510`, max `1.169`) | `789,90 ± 31,28 ms`<br>(`CI95 ±11,68`; min `726`, max `852`) | **+15,54% lebih cepat** (`-145,37 ms`)<br>$p = 8,42 \times 10^{-9}$<br>Cohen's $d = 1,510$ | *FrameMQ*: dari `2.329,93 ms` $\to$ `236,87 ms` (no-netem) dan `948,10 ms` $\to$ `521,10 ms` (Table 2; `591,10 ms`, $d=3,73$ pada Table 3 di kondisi `tc netem`). **Searah**, dengan effect size besar ($d=1,51$). |
| **`Jitter` (ms)** | `52,41 ± 63,36 ms`<br>(`CI95 ±23,06`) | `31,17 ± 19,81 ms`<br>(`CI95 ±7,21`) | **+40,53% lebih stabil** (`-21,24 ms`)<br>$p = 0,858$, $d = 0,453$ | *FrameMQ*: jitter turun menjadi `2,07 ms` (no-netem), namun saat PSO diaktifkan pada jaringan buruk jitter naik (`1,12 ms` $\to$ `14,79 ms`) sebagai trade-off kompresi. Di FindServices, jitter membaik secara rata-rata & SD menyusut dari `63,36` ke `19,81 ms`. |

### 3.3 Uji 1C: Saturation Load & Subscription Throughput ($P^* = L^* / T$, 30 VU, `B=50`, 45 detik)

| Metrik | Baseline (`main`) | Optimized (`real-time_algoritm`) | Perubahan | Pembanding Jurnal (*SGP* & *FrameMQ*) |
| :--- | :---: | :---: | :---: | :--- |
| **Handshake 30 VU (`N_sub` / Payload / Waktu)** | `1.500` sub / `380,859 KB` (`390.000 B`) / **`40.223,83 ms`** | `30` sub / `7,764 KB` (`7.950 B`) / **`487,13 ms`** | **-98,00%** req, **-97,96%** byte, **82,57× lebih cepat** | Mengonfirmasi hilangnya *thundering herd* pada fase `/broadcasting/auth` sesuai rasionalisasi topik *SGP*. |
| **Message Throughput ($L^*$)** | `30,6667 msgs/s` (`1.380 / 45s`) | `30,6667 msgs/s` (`1.380 / 45s`) | **0,00%** (100% delivery) | Setara karena laju pemicu uji dikunci tetap pada `30 VU` per `~1s` interval. |
| **Avg Load Latency ($T$)** | `18,00 ms` (`0,0180 s`) | **`1.464,79 ms`** (`1,4648 s`) | **+8.037,7%** (**81,38×** lebih lambat) | *SGP* QoS0: `1,13 ms` (Bevywise), `1,65 ms` (Mosquitto), `2,33 ms` (ActiveMQ), `1,34 ms` (EMQ X); QoS1 Mosquitto `0,74 ms`. |
| **Subscription Throughput ($P^* = L^*/T$)** | **`1.703,29`** | **`20,94`** | **-98,77%** | *SGP* mencatat kenaikan `MPT = λ*/E*` sebesar **5×** (mis. Bevywise `290,61` $\to$ `1.453,05`; Mosquitto `194,04` $\to$ `970,18`). **Divergensi tajam** akibat konfigurasi antrean tunggal worker PHP. |

---

## 4. Analisis Mendalam Penyebab Divergensi dengan Jurnal

1. **Mengapa `L_total` membaik 15,54% tetapi `L_trans` memburuk -88,82% (Uji 1B)?**
   - Pada Baseline, `BookingStatusUpdated` menggunakan `ShouldBroadcastNow`, sehingga HTTP `PATCH` menunggu Reverb selesai mengirim frame WebSocket (`L_total` membengkak ke `935,27 ms` karena pemrosesan DB auth channel berulang + broadcast sinkron + `router.reload`).
   - Pada Optimized, HTTP `PATCH` cepat selesai karena tugas di-offload ke antrean Redis (`ShouldBroadcast`), sehingga `L_total` turun ke `789,90 ms`. Namun `L_trans` (sejak event didispatch sampai diterima klien) kini harus melewati **antrean Redis $\to$ polling loop 1 proses `php artisan queue:work redis` $\to$ Predis HTTP/TCP ke Reverb**. Selain itu, pada Baseline, payload event tidak membawa stempel `server_sent_at` sehingga skrip Playwright jatuh ke fallback timestamp lokal klien (`used_server_sent_at: false`), yang membuat angka Baseline `280,80 ms` terukur dari titik lebih akhir dibanding timestamp server pada Optimized (`used_server_sent_at: true`).
2. **Mengapa $P^*$ Uji 1C anjlok dari `1.703,29` ke `20,94` sementara *SGP* naik 5×?**
   - Di *SGP* (Motamedi & Villányi, 2024), pengurangan paket `100 B -> 20 B` terjadi langsung di level broker C/Java/Erlang (Mosquitto, EMQ X, Bevywise, ActiveMQ) tanpa memindahkan mekanisme *push* ke antrean single-worker terpisah.
   - Di FindServices, satu kali `PATCH /bookings/{id}/status` kini memicu **dua job asinkron** (`BookingStatusUpdated` + `BookingStatusUpdatedNotification` karena kita menambahkan jalur broadcast notifikasi sesuai permintaan), dan semuanya dieksekusi **secara serial oleh 1 worker PHP** (`queue:work redis`) di Windows. Pada `30 VU`, 60 job/detik menumpuk di antrean tunggal, menyebabkan antrean tertinggal dan latensi rata-rata $T$ naik ke `1.464,79 ms`.
3. **Kesenjangan dengan *FrameMQ* (Twabi et al., 2025):**
   - *FrameMQ* menargetkan *high-bitrate continuous video streaming* (60 FPS) di mana bottleneck utama adalah ukuran frame gambar mentah dan latensi jaringan WAN yang fluktuatif—sehingga *FrameMQ* memakai segmentasi frame + PSO tuning kualitas. Sebaliknya, FindServices membawa *event JSON* booking berukuran kecil (~265 B) di jaringan lokal/web, di mana bottleneck utama di sisi klien justru **jumlah koneksi/otorisasi channel $O(B)$** (yang sukses diselesaikan dengan multiplexing $O(1)$).

---

## 5. Batasan (Limitations)

1. **Perbedaan Domain Beban dengan Jurnal *FrameMQ*:** *FrameMQ* menguji aliran frame kamera 60 FPS di Ubuntu 22.04 LTS dengan `tc netem` (`150 ms` delay, `1%` packet loss, `10 Mbps`), sedangkan pengujian FindServices berjalan di Windows 11 localhost tanpa simulasi gangguan WAN (`tc netem`) dan membawa event status teks JSON.
2. **Perbedaan Protokol & Skala Broker dengan Jurnal *SGP*:** *SGP* membandingkan 4 broker MQTT (Mosquitto, Bevywise, ActiveMQ, EMQ X) di tiga tingkat QoS (0, 1, 2) berdasarkan model analitis antrean $M/M/1$, sedangkan FindServices hanya menggunakan satu broker WebSocket **Laravel Reverb** (protokol Pusher JSON over TCP/WS).
3. **Batasan Lingkungan Single-Node Windows:** Pengujian dijalankan pada 1 laptop (Intel Core i9-11900H, 16 GB DDR4, Windows) dengan 1 instance `queue:work redis` dan Redis tunggal Laragon, sehingga tidak merepresentasikan *horizontal scaling* Redis Cluster atau multi-supervisor worker Linux di produksi.
4. **Keterbatasan Pengukuran `L_trans` pada Baseline:** Branch `main` tidak menyisipkan field timestamp server `server_sent_at` di payload broadcast, sehingga Uji 1B Baseline mencatat `used_server_sent_at: false` (mengukur durasi dari sesaat sebelum request di klien/fallback, bukan mutlak jam server PHP).

---

## 6. Kekurangan (Shortcomings)

### 6.1 Kekurangan pada Baseline (`main`)
1. **Ledakan Subscription $O(B)$:** Pada `B=100` booking, `k6` butuh `100` request `/broadcasting/auth` berurutan (`5.979 ms`) dan pada `30 VU` (`B=50`) melonjak menjadi `1.500` request (`40.223,83 ms`), berisiko melumpuhkan server PHP-FPM/Apache saat banyak pengguna membuka `/bookings` bersamaan.
2. **Bug Channel Mismatch pada `ReviewSubmitted`:** Menggunakan `booking.{booking_id}` (integer) sementara `channels.php` memeriksa `booking.{booking}` (`Hashids`), membuat event review gagal terkirim secara diam-diam.
3. **Query DB Berulang Tanpa Cache:** Setiap otorisasi channel selalu memanggil DB tanpa caching.

### 6.2 Kekurangan pada Implementasi Optimized (`real-time_algoritm`)
1. **Regresi Latensi & Throughput Beban Tinggi Akibat `ShouldBroadcast` + Single Worker:** Pemindahan `BookingStatusUpdated` ke `ShouldBroadcast` (antrean) menurunkan throughput $P^*$ pada Uji 1C dari `1.703,29` menjadi `20,94` (-98,77%) dan menaikkan `L_trans` Uji 1B sebesar +249,40 ms ketika dijalankan dengan hanya 1 proses `queue:work redis`.
2. **Duplikasi Event pada Jalur Broadcast:** Setiap pembaruan status booking memicu 2 event terpisah (`BookingStatusUpdated` di `user.{hash}.bookings` dan `BookingStatusUpdatedNotification` di `App.Models.User.{hash}`), menggandakan beban antrean dan koneksi broadcast dibanding *SGP* yang memangkas event redundant.
3. **Belum Ada Mekanisme Adaptasi Dinamis (PSO / Backpressure):** Berbeda dengan *FrameMQ* yang mengatur parameter secara adaptif saat antrean atau jaringan padat, implementasi belum memiliki *queue partitioning* (memisahkan queue `broadcasts` prioritas tinggi dari queue umum) atau penskalaan worker otomatis.

### 6.3 Kekurangan pada Metodologi Pengujian
1. **Hanya Menguji 1 Konfigurasi Worker pada Uji 1C:** Tidak dilakukan variasi jumlah worker (`queue:work` 1 vs 4 vs 8 proses) atau perbandingan langsung `ShouldBroadcastNow` vs `ShouldBroadcast` pada branch optimized di Uji 1C untuk mengisolasi efek *channel multiplexing* dari efek *queue serialization*.
2. **Pengukuran `B_booking = 12` vs `100` di Playwright UI:** Uji UI Playwright memakai `B=12` (mengikuti seeder standar), sedangkan uji skala hingga `B=100` bergantung pada simulasi `k6` di level protokol WebSocket.

---

## 7. Rincian Penilaian Persentase Kesesuaian dengan Jurnal

| Sub-Komponen Evaluasi | Bobot | Skor Kesesuaian | Justifikasi Berbasis Fakta |
| :--- | :---: | :---: | :--- |
| **1a. Konsolidasi Topik & Skema Channel (*SGP*)** | 20% | **90%** | Pengurangan $O(B) \to O(1)$ (12 $\to$ 1 booking channel; 100 $\to$ 1 di `k6`) sangat selaras dengan prinsip penyederhanaan 5-level ke 9 topik di *SGP*. Dikurangi 10% karena masih mengirim 2 event terpisah (event booking + notifikasi) per aksi. |
| **1b. Arsitektur 3-Layer & PSO Kontrol (*FrameMQ*)** | 20% | **40%** | Menerapkan pemisahan lapis transport/broker vs aplikasi dan event kontrol ACK/read, tetapi tanpa layer *encoding/decoding/chunking* maupun optimasi heuristik *Particle Swarm Optimization (PSO)*. |
| **2a. Adopsi Metrik & Uji Statistik (*Twabi* + *Motamedi*)** | 20% | **85%** | Rumus `L_trans`, `L_total`, `Jitter`, `L*`, `T`, `P* = L*/T`, `N_sub`, CI95, Mann-Whitney U ($n=30$), dan Cohen's $d$ identik dengan kedua jurnal. Dikurangi 15% karena ketidaksetaraan `used_server_sent_at: false` pada Baseline Uji 1B dan worker tunggal pada Uji 1C. |
| **2b. Kesetaraan Lingkungan & Beban Uji** | 15% | **45%** | Tidak memakai video 60 FPS, `tc netem` WAN emulator, atau 4 broker MQTT QoS 0/1/2; uji 1C dijalankan dengan 1 worker PHP di Windows. |
| **3a. Arah Tren `N_sub`, Handshake & `L_total`** | 15% | **92%** | Penurunan sub `90%–99%`, handshake `98%` lebih cepat pada `30 VU` (`40,22s -> 0,49s`), serta penurunan `L_total` `-15,54%` ($d=1,51$) dan `Jitter` `-40,53%` sepenuhnya konsisten dengan tujuan kedua jurnal. |
| **3b. Arah Tren `L_trans` & $P^*$ Saat Beban** | 10% | **0%** | Berlawanan dengan jurnal: `L_trans` meningkat `+88,82%` dan $P^*$ anjlok `-98,77%` (`1.703,29 -> 20,94`) akibat antrean serial `ShouldBroadcast` pada 1 worker, berlawanan dengan kenaikan $5\times$ di *SGP* dan penurunan $95,69\%$ $L_{\text{trans}}$ di *FrameMQ*. |
| **TOTAL TERTIMBANG** | **100%** | **63,55%** | — |

---

## 8. Rekomendasi Teknis Tindak Lanjut

1. **Kembalikan `BookingStatusUpdated` & `ReviewSubmitted` ke `ShouldBroadcastNow` (atau Gunakan Dedicated Fast Queue + Multi-Worker / Horizon di Linux):** Sesuai uji empiris, untuk aplikasi web Laravel Reverb dengan payload kecil (~265 B), mengirim broadcast event secara langsung (`ShouldBroadcastNow`) mencegah penalti antrean $+249,40\text{ ms}$ pada `L_trans` dan menaikkan kembali $P^*$ ke >1.700 sekaligus tetap menikmati penghematan handshake $82{,}57\times$ dari channel multiplexing $O(1)$, sementara `BookingStatusUpdatedNotification` (DB write + broadcast notifikasi) tetap berjalan di queue terpisah.
2. **Pisahkan Queue `broadcasts` vs `notifications`:** Jika tetap memakai `ShouldBroadcast` di produksi Linux, jalankan Laravel Horizon / minimal 4–8 worker khusus `--queue=broadcasts,default` agar tidak terjadi antrean serial 1 worker.
3. **Tambahkan `server_sent_at` pada Komparasi Baseline Terkontrol:** Untuk publikasi akademik, tambahkan injeksi timestamp server yang identik pada kedua cabang atau uji silang `ShouldBroadcastNow + Multiplexing` vs `ShouldBroadcast + Multiplexing` agar efek *channel multiplexing* terisolasi bersih dari efek *queueing*.
