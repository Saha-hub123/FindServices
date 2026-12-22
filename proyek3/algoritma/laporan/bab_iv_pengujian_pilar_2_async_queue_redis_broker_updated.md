# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (ditempatkan tepat setelah subbab `4.5 Pengujian dan Analisis Optimasi Publish–Subscribe (Channel Multiplexing)`).
> - **Subbab:** `4.6 Pengujian dan Analisis Asynchronous Message Queue dan Redis In-Memory Broker` *(sesuaikan nomor subbab dan nomor `Tabel 4.x` jika urutan di laporan Word berbeda)*.
> - **Jurnal acuan utama:** Maharjan dkk. (2023), Fu, Zhang, & Yu (2021), dan Zulfa, Isnanto, & Martono (2024) — silakan sesuaikan nomor sitasi `[x]` dengan `DAFTAR PUSTAKA` Word.
> - **Sumber data aktual:** `HASIL_PENGUJIAN_PILAR2_QUEUE_REDIS.md` dan `ANALISIS_PERBANDINGAN_PILAR_2_QUEUE_REDIS_2.md`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

## 4.6 Pengujian dan Analisis Asynchronous Message Queue dan Redis In-Memory Broker

### 4.6.1 Skenario dan Lingkungan Pengujian

Pengujian ini bertujuan membandingkan kinerja antrean pesan (*message queue*), penyimpanan *cache*, dan sesi sebelum dan sesudah migrasi dari driver basis data MySQL (`database`) ke Redis (`redis` melalui klien `predis/predis`). Pada kondisi awal (*baseline*), setiap tugas antrean dicatat pada tabel `jobs` di disk MySQL sehingga rawan mengalami hambatan penguncian baris (*row locking*) saat beban meningkat. Pada versi optimasi, seluruh antrean, *cache* otorisasi kanal (TTL 60 detik), *cache* jumlah pesan belum dibaca pada fitur *chat* (TTL 300 detik dengan invalidasi otomatis), serta sesi pengguna dipindahkan ke memori RAM menggunakan Redis.

Pengujian disusun mengikuti tiga acuan literatur: (1) pengujian *throughput* ukuran pesan `10 B`–`100 KB` dan latensi pada payload `32 KB` (`1–15 MB/s` serta uji stabilitas *steady-state* 5 menit) mengacu pada Maharjan dkk. (2023); (2) pengujian *concurrency* multi *producer–consumer* (`1`, `3`, dan `5 P–C`) mengacu pada Fu dkk. (2021); serta (3) pengujian efisiensi *look-aside cache* dengan distribusi akses Zipf 80/20 (`N = 1.000`) mengacu pada konsep *hit rate* Zulfa dkk. (2024). Selain itu, dilakukan uji beban HTTP `k6` pada *endpoint* `PATCH /bookings/{id}/status` secara simetris di atas server Apache yang identik (`APP_DEBUG=false` dan `php artisan config:cache` aktif pada kedua sistem). Rincian lingkungan pengujian tercantum pada Tabel 4.16.

**Tabel 4.16 Spesifikasi Lingkungan dan Parameter Pengujian Pilar 2 (Queue & Redis)**

| Parameter | Keterangan |
| :--- | :--- |
| Prosesor & Memori | Intel Core i9-11900H, 16 GB RAM |
| Sistem Operasi | Windows 11 (64-bit) |
| Driver Pembanding | `database` (MySQL InnoDB) vs `redis` (`predis/predis ^3.8`, 127.0.0.1:6379) |
| Uji Payload & Rate Sweep | `10 B – 100 KB` (15 detik) & `32 KB` pada `1–15 MB/s` (30 detik + 5 menit *steady-state*) |
| Uji Concurrency & Cache | `1/3/5 P–C` (`4 KB`), Zipf 80/20 (`N = 1.000`) |
| Uji Beban HTTP (`k6`) | `10` & `50 VU` (30 detik) pada Apache identik (`APP_DEBUG=false`, `config:cache`) |

---

### 4.6.2 Hasil Pengujian

Perbandingan *throughput* berdasarkan ukuran pesan disajikan pada Tabel 4.17, sedangkan perbandingan latensi pada beban `32 KB` (`1–15 MB/s`) ditampilkan pada Tabel 4.18.

**Tabel 4.17 Perbandingan Throughput Payload Sweep (`10 B – 100 KB`, 1P/1C, 15 Detik)**

| Ukuran Pesan | Database (events/s \| MB/s) | Redis Predis (events/s \| MB/s) | Rasio Redis vs DB |
| :---: | :---: | :---: | :---: |
| 10 B | 231,36 \| 0,0022 | 2.527,75 \| 0,0241 | 10,93× |
| 100 B | 229,00 \| 0,0218 | 2.548,51 \| 0,2430 | 11,13× |
| 1 KB | 184,92 \| 0,1806 | 2.488,95 \| 2,4306 | 13,46× |
| 10 KB | 101,81 \| 0,9942 | 1.946,88 \| 19,0125 | 19,12× |
| 50 KB | 118,59 \| 5,7905 | 1.173,61 \| 57,3052 | 9,90× |
| 100 KB | 87,20 \| 8,5151 | 882,26 \| 86,1582 | 10,12× |

**Tabel 4.18 Perbandingan Latensi End-to-End pada Payload `32 KB` (`1–15 MB/s`)**

| Target Laju (`32 KB`) | Database: Terkirim \| P50 \| P99 | Redis Predis: Terkirim \| P50 \| P99 |
| :---: | :---: | :---: |
| 1 MB/s (32/s) | 31,82/s \| 11,51 ms \| 25,77 ms | 31,84/s \| 7,59 ms \| 17,52 ms |
| 3 MB/s (96/s) | 94,48/s \| 8,23 ms \| 31,69 ms | 94,95/s \| 7,56 ms \| 16,93 ms |
| 6 MB/s (192/s) | 152,12/s \| 4.741,92 ms \| 5.617,61 ms | 189,74/s \| 7,05 ms \| 16,30 ms |
| 10 MB/s (320/s) | 134,07/s \| 14.732,15 ms \| 22.120,91 ms | 316,31/s \| 6,50 ms \| 15,78 ms |
| 15 MB/s (480/s) | 31,40/s \| 16.674,63 ms \| 24.187,32 ms | 474,34/s \| 5,78 ms \| 15,27 ms |
| Steady-State 5 Menit (480/s) | *(Tidak dijalankan karena jenuh)* | 144.004/144.004 \| P50 = 5,08 ms \| P99 = 14,53 ms |

Selanjutnya, hasil pengujian *concurrency*, efisiensi *cache*, dan uji beban HTTP `k6` pada server Apache identik dirangkum pada Tabel 4.19.

**Tabel 4.19 Ringkasan Hasil Uji Concurrency, Look-Aside Cache, dan HTTP `k6` (Apache Identik)**

| Skenario Uji | Baseline (`database` / tanpa cache) | Optimized (`redis` + cache) | Perubahan / Peningkatan |
| :--- | :---: | :---: | :---: |
| Multi P–C (`1 / 3 / 5 P–C`, `4 KB`) | 212,93 → 287,41 → 508,02 msgs/s<br>*(Sisa 1.010 & 6.703 pesan)* | 2.561,48 → 4.683,49 → 5.517,27 msgs/s<br>*(100% terkonsumsi)* | 10,86× lebih cepat di 5 P–C,<br>tanpa penumpukan pesan |
| Cache Auth `channels.php` (`N = 1.000`) | 423,40–529,93 ms (1.000 SQL) | 69,85–154,26 ms (10–91 SQL) | *Hit Rate* 90,9%–99,0% (2,84×–6,22×) |
| Cache Unread Chat (`N = 1.000`) | 368,97 ms (1.000 SQL) | 57,96 ms (0% inv) \| 110,22 ms (10% inv) | *Hit Rate* 89,8%–99,8% (3,35×–6,37×) |
| `k6` `PATCH` Status (`10 VU`, 30s) | 10,33 req/s \| 0,00% fail<br>P50 = 1.050,64 ms \| P99 = 1.457,06 ms | 11,65 req/s \| 0,00% fail<br>P50 = 844,38 ms \| P99 = 1.123,82 ms | +12,78% throughput<br>-19,63% P50 \| -22,87% P99 |
| `k6` `PATCH` Status (`50 VU`, 30s) | 8,27 req/s \| 0,00% fail<br>P50 = 5.494,06 ms \| P99 = 10.790,44 ms | 12,11 req/s \| 0,00% fail<br>P50 = 4.129,12 ms \| P99 = 5.522,77 ms | +46,43% throughput<br>-24,84% P50 \| -48,82% P99 |

---

### 4.6.3 Pembahasan

Hasil pada Tabel 4.17 dan Tabel 4.18 menunjukkan perbedaan performa yang sangat tegas antara antrean berbasis disk MySQL dan antrean berbasis memori Redis. Pada seluruh ukuran pesan dari `10 B` hingga `100 KB`, Redis mampu memproses pesan sekitar **9,90 hingga 19,12 kali lebih cepat** dibandingkan driver `database`. Saat beban laju pesan ditingkatkan pada ukuran `32 KB`, antrean `database` mulai kewalahan sejak laju `6 MB/s`: latensi median (P50) melonjak dari 8,23 ms menjadi 4.741,92 ms, lalu kolaps di laju `15 MB/s` dengan latensi P99 mencapai 24,19 detik dan hanya 31,40 pesan/detik yang terselesaikan. Penyebab utamanya adalah transaksi penguncian baris MySQL pada setiap operasi pengambilan pesan. Sebaliknya, Redis tetap menjaga latensi sangat rendah dan stabil (P50 = 5,78–7,59 ms, P99 = 15,27–17,52 ms) bahkan saat diuji terus-menerus selama 5 menit penuh (144.004 pesan dengan P50 = 5,08 ms). Pola stabilitas latensi ini sesuai dengan temuan Maharjan dkk. (2023).

Pada pengujian multi *producer–consumer* (Tabel 4.19), peningkatan jumlah *worker* dari 1 ke 5 pada Redis menaikkan *throughput* secara bersih hingga 5.517,27 msgs/s dengan seluruh pesan terkonsumsi, sedangkan driver `database` menyisakan ribuan pesan tertinggal akibat perebutan kunci tabel. Tren ini selaras dengan hasil Fu dkk. (2021). Demikian pula pada sisi *cache*, pola akses yang sering berulang pada data otorisasi dan *unread chat* menghasilkan *hit rate* sangat tinggi (89,8%–99,8%) dan memangkas waktu eksekusi hingga 6,37 kali lebih cepat.

Pada uji beban HTTP `k6` yang dijalankan secara adil pada server Apache identik dengan `APP_DEBUG=false` dan `config:cache`, kedua sistem berhasil menjaga tingkat kegagalan di angka **0,00%**. Keunggulan antrean asinkron Redis tampak semakin jelas saat beban dinaikkan ke puncak `50 VU`: *throughput* meningkat sebesar **46,43%** (dari 8,27 menjadi 12,11 req/s) dan latensi ekor (P99) terpangkas hampir separuhnya sebesar **48,82%** (dari 10.790,44 ms menjadi 5.522,77 ms) karena beban penulisan notifikasi dan *broadcast* tidak lagi menahan *thread* HTTP Apache.

Secara keseluruhan, Pilar 2 memiliki tingkat kesesuaian **76,50%** (tinggi) terhadap ketiga jurnal acuan. Sebagai catatan pengembangan, angka *throughput* Redis lewat klien PHP murni `predis` (`~2.548 events/s`) masih di bawah pengujian *native* (`26.702 req/s` pada `redis-benchmark.exe`) maupun jurnal Maharjan (`29.111 events/s`), dan laju absolut HTTP pada Windows masih tertahan karena PHP OPcache belum aktif (`opcache=0`). Oleh karena itu, peralihan ke ekstensi C `phpredis` serta pengaktifan OPcache di server produksi Linux sangat disarankan.