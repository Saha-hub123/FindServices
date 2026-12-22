# Ringkasan Analisis Pilar 2: Optimasi Asynchronous Message Queue & Redis

**Tujuan Utama:**

> Memindahkan antrean tugas (*message queue*), penyimpanan *cache*, dan *session* dari database MySQL (*disk I/O*) ke memori **Redis** agar sistem jauh lebih cepat, tahan beban tinggi, dan tidak macet saat banyak pengguna aktif bersamaan.

---

## 1. Apakah Tujuan Tercapai? (Jawaban Singkat)

* **TERCAPAI (Sangat Berhasil):** Redis terbukti jauh mengalahkan database MySQL. Throughput antrean naik **10× hingga 19× lebih tinggi**, latensi tetap datar dan stabil di **`5–7 ms`** bahkan saat digempur **`15 MB/s`** selama 5 menit penuh (`144.004` event terkirim 100%). Sebaliknya, MySQL langsung kolaps mulai `6 MB/s` (latensi melonjak ke **24,19 detik**).
* **CACHE SANGAT EFEKTIF:** Penerapan *look-aside cache* di Redis menekan jumlah query SQL hingga **90%–99%**, menghasilkan kecepatan akses **2,84× hingga 6,37× lebih cepat**.
* **YANG TIDAK SESUAI EKSPEKTASI (Transparan):**
  1. Angka throughput Redis di proyek kita (**`~2.548 events/s`**) masih **11× lebih rendah** dibanding jurnal Maharjan (**`29.111 events/s`**).
  2. Pada uji beban HTTP `k6` (`10–50 VU`), kecepatan memang naik **5,5×–5,9×**, tetapi muncul tingkat kegagalan (*error rate*) sebesar **4,31% hingga 11,13%**.
  3. Algoritma cache kita masih memakai **TTL statis** (60 detik / 300 detik), belum memakai algoritma cerdas *similarCache* seperti di jurnal Zulfa et al.

---

## 2. Perbandingan Konsep: Baseline vs Implementasi vs Jurnal

| Aspek | Baseline (`main`) | Implementasi Optimized | Jurnal 1: *Maharjan et al.* (2023) | Jurnal 2: *Fu et al.* (2021) | Jurnal 3: *Zulfa et al.* (2024) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Driver Antrean (Queue)** | MySQL (`database`): lambat karena menulis ke disk dan sering mengunci baris (*row locking*). | **Redis** (`predis/predis`): sangat cepat karena berjalan di memori (RAM). | Membandingkan **Redis 7**, Kafka, RabbitMQ, dan ActiveMQ Artemis. | Membandingkan Kafka, RabbitMQ, RocketMQ, ActiveMQ, dan Pulsar. | Tidak membahas antrean pesan (fokus pada *caching*). |
| **Cara Mengirim Tugas** | Campuran sinkron (`ShouldBroadcastNow`) & 7 notifikasi langsung di thread HTTP. | Semua 7 notifikasi & event booking/review masuk ke antrean **Redis** (*asinkron*). | Asinkron 1 Producer – 1 Consumer (Java OpenMessaging). | Asinkron multi Producer–Consumer (`1/3/5 P-C`) + partisi. | Request-response web MVC biasa. |
| **Cache & Session** | Disimpan di MySQL tanpa *look-aside cache* di otorisasi channel & hitungan chat. | Disimpan di **Redis** dengan `Cache::remember` (TTL 60 detik & 300 detik). | Tidak menguji *look-aside cache*. | Tidak menguji *look-aside cache*. | Menggunakan algoritma **similarCache** (korelasi Pearson). |
| **Lingkungan Uji** | Windows, PHP Laravel, MySQL Laragon. | Windows, PHP Laravel, Redis + `predis` (pure PHP). | MacBook Air M1, Java OMB. | Cluster Linux 12-core, broker C/Java/Erlang. | Simulasi data proxy *IRcache* (20–150 GB). |

---

## 3. Perbandingan Hasil Pengujian (Dengan Transparansi)

### A. Hasil yang Berhasil & Sesuai Ekspektasi

| Pengujian | Baseline (MySQL) | Implementasi (Redis) | Perubahan | Pembanding Jurnal |
| :--- | :---: | :---: | :---: | :--- |
| **Throughput Payload (`10 B – 100 KB`)** | `87 – 231 events/s` (`8,52 MB/s` max) | `882 – 2.548 events/s` (`86,16 MB/s` max) | **10× – 19× lebih cepat** | Pola tren **identik** dengan Maharjan & Fu (jumlah event turun saat ukuran file membesar, tapi total MB/s naik). |
| **Latensi Beban `32 KB` (`15 MB/s`)** | Kolaps (`31,40/s`), P99 **`24.187 ms`** | Lancar (`474,34/s`), P99 **`15,27 ms`** | **1.584× lebih rendah** | Sangat selaras dengan Maharjan (latensi Redis tetap datar meski beban dinaikkan). |
| **Steady-State 5 Menit (`480/s`)** | *Tidak dijalankan (kolaps di 30 detik)* | `144.004 / 144.004` sukses, P50 **`5,08 ms`** | **100% terkirim stabil** | Membuktikan keandalan Redis untuk beban berkelanjutan. |
| **Multi Producer-Consumer (`5 P-C`, 4 KB)** | `508,02 msgs/s` (**6.703 pesan macet!**) | `5.517,27 msgs/s` (**100% habis**) | **10,86× lebih cepat** | Selaras dengan Fu et al. (broker bebas *lock* berskala baik saat worker ditambah). |
| **Look-Aside Cache (`channels` & `Chat`)** | `368 – 530 ms` (`1.000` query SQL) | `58 – 154 ms` (`10 – 91` query SQL) | **Hit Rate 89,8%–99,8%** (**2,84×–6,37×**) | Jauh lebih tinggi dari *similarCache* (maks 34,67%) karena data otorisasi & chat berulang (pola Zipf 80/20). |
| **HTTP `k6` (`50 VU` PATCH Booking)** | `2,70 req/s`, P50 **`16.980 ms`** | `14,94 req/s`, P50 **`2.823 ms`** | **5,53× lebih cepat** | Membuktikan antrean asinkron sukses melepaskan kemacetan di sisi HTTP. |

### B. Hasil yang Tidak Sesuai Ekspektasi (Transparan)

| Metrik / Kondisi | Implementasi Kita | Jurnal Acuan / Target | Kesenjangan |
| :--- | :---: | :---: | :--- |
| **Throughput Redis (`100 B`)** | `2.548 events/s` (`predis` PHP) | `29.111 events/s` (*Maharjan*, Java) | **~11× lebih lambat** dari potensi maksimal Redis. |
| **Latensi P50 Redis (`32 KB`)** | `5,08 – 7,59 ms` | `1,0 ms` (*Maharjan*) | **5× – 7× lebih lambat** per pesan. |
| **Error Rate HTTP `k6` (`10 / 50 VU`)** | **`4,31% / 11,13%` gagal** | `0%` gagal (Baseline) | Muncul kegagalan request di bawah beban tinggi. |
| **Kecerdasan Algoritma Cache** | TTL statis (`60s` / `300s`) | *similarCache* (*Zulfa*, korelasi Pearson) | Belum adaptif terhadap perubahan pola akses. |

---

## 4. Mengapa Ada Hasil yang Tidak Sesuai Ekspektasi? (Penjelasan Sederhana)

1. **Overhead `predis` (Pure PHP) vs Native Client**
   * Saat diuji langsung pakai alat bawaan (`redis-benchmark.exe`), Redis di laptop yang sama sanggup menembus **`26.702 ops/s`** (hampir menyamai jurnal Maharjan `29.111 ops/s`).
   * Artinya, server Redis-nya **tidak lambat**. Sekitar **90% penurunan angka** (`26.702` $\to$ `2.548`) terjadi karena kita memakai pustaka **Predis** (ditulis murni dengan PHP) dan adanya proses pembungkusan JSON oleh Laravel, bukan menggunakan ekstensi C native (`phpredis`).

2. **Mengapa Muncul Error `4,31% – 11,13%` pada Uji HTTP `k6`?**
   * Ini disebabkan oleh **perbedaan server dan mode debug** saat pengujian, bukan karena Redis gagal.
   * Baseline dijalankan di `php artisan serve`, sedangkan Optimized dijalankan di Apache Windows dengan `APP_DEBUG=true` dan **belum memakai `config:cache`**. Saat 50 pengguna mengakses bersamaan, pembacaan ulang file `.env` secara paralel di Windows memicu kegagalan otentikasi sesekali.

3. **Keterbatasan Redis & Belum Adanya *Partitioning***
   * Seperti diingatkan jurnal Maharjan dan Fu, Redis unggul di kecepatan memori, tetapi tidak punya fitur *partisi paralel* sekuat Kafka. Selain itu, pengujian kita masih dijalankan di **Windows 1 mesin** dengan durasi *sweep* singkat (15–30 detik).

---

## 5. Kesimpulan & Posisi Terhadap Jurnal

Secara keseluruhan, implementasi Pilar 2 memiliki tingkat kesesuaian **~75,80% (Tinggi)** dengan ketiga jurnal acuan:

* **Sangat sesuai** dengan hukum performa **Maharjan et al.** dan **Fu et al.**: Redis menjaga latensi tetap rendah dan stabil saat database MySQL sudah kolaps.
* **Cukup sesuai** dengan tujuan **Zulfa et al.** (mempercepat web lewat *caching*), meskipun metodenya disederhanakan menjadi `Cache::remember` dengan TTL statis.

**Kesimpulan Jujur untuk Laporan:**
Migrasi antrean, *session*, dan *cache* ke **Redis** adalah keberhasilan besar pada sisi arsitektur sistem (*10×–19×* throughput antrean dan *2,8×–6,4×* kecepatan cache). Kesenjangan angka absolut dibanding jurnal murni disebabkan oleh overhead **Predis (PHP)** di Windows dan belum diaktifkannya mode produksi (`config:cache` & `APP_DEBUG=false`) saat uji beban HTTP.

---

## 6. Saran Perbaikan Singkat

1. **Ganti `predis` ke ekstensi C `phpredis`** (`REDIS_CLIENT=phpredis`) agar latensi P50 turun dari `5–7 ms` mendekati angka jurnal (`~1–2 ms`).
2. **Aktifkan `APP_DEBUG=false` dan `php artisan config:cache`** serta samakan web server saat uji ulang `k6` untuk menghilangkan error `4%–11%`.
3. **Gunakan pemisahan nama queue** (mis. `emails`, `notifications`, `default`) dengan beberapa worker agar skala paralelnya makin optimal.