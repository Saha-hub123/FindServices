# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (ditempatkan tepat setelah subbab pengujian *Haversine Formula dan Bounding Box*).
> - **Subbab:** `4.4 Pengujian dan Analisis Perankingan Multi-Kriteria dan Bayesian Rating` *(ubah ke `4.3` dan sesuaikan nomor `Tabel 4.x` apabila subbab FTS bernomor `4.1` dan Haversine bernomor `4.2`)*.
> - **Sitasi:** Sudah mengikuti `DAFTAR PUSTAKA` di `Laporan_Proyek3_Faidil_Isa_R1.docx`: `[16]` Narulita dkk. (2024), `[17]` Cong dkk. (2009), dan `[18]` Ma dkk. (2025).
> - **Sumber data aktual:** `storage/app/ranking_benchmark_results.json` dan `storage/app/ranking_benchmark_report.md`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

## 4.4 Pengujian dan Analisis Perankingan Multi-Kriteria dan Bayesian Rating

### 4.4.1 Skenario dan Parameter Pengujian

Berbeda dengan *Full-Text Search* dan *Bounding Box* yang berfokus pada kecepatan eksekusi kueri, pengujian perankingan multi-kriteria bertujuan melihat kualitas dan keadilan urutan rekomendasi layanan yang ditampilkan kepada pengguna. Pengujian dijalankan secara langsung (*read-only*) terhadap data layanan aktual pada basis data MySQL FindServices melalui perintah `php artisan ranking:evaluate`, mencakup 119 layanan aktif (111 layanan berulasan dan 8 layanan belum memiliki ulasan) dengan total 992 data ulasan. Dari seluruh layanan aktif yang berulasan tersebut, diperoleh nilai rata-rata rating global sebesar `C = 4,5243` dan digunakan ambang batas *prior* Bayesian sebesar `m = 5`.

Pengujian dibagi ke dalam dua bagian. Pertama, uji *cold-start* untuk membandingkan lima peringkat teratas (Top-5) antara pengurutan rating mentah (`rating_avg`) dan *Bayesian Weighted Rating*. Kedua, perbandingan Top-5 antara urutan sistem lama (`latest()` atau `distance ASC`) dan urutan sistem baru (*Multi-Criteria Weighted Ranking* berbasis SAW dan *Bayesian Rating*) pada empat skenario input yang tersedia di halaman Marketplace, yaitu pencarian teks beserta lokasi (`S1`), pencarian teks saja (`S2`), filter lokasi saja (`S3`), dan tampilan katalog umum tanpa filter (`S4`). Karena ketersediaan kriteria berbeda pada tiap kondisi input, bobot SAW disesuaikan secara proporsional dengan total bobot tetap 1,00 sebagaimana tercantum pada Tabel 4.7.

**Tabel 4.7 Konfigurasi Bobot Kriteria SAW per Skenario Input Marketplace**

| Kode | Skenario Input Pengguna | Bobot Teks | Bobot Jarak | Bobot Bayesian | Bobot Popularitas | Total |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| S1 | Teks + Lokasi (`"website"`, Jakarta 25 km) | 0,35 | 0,30 | 0,20 | 0,15 | 1,00 |
| S2 | Teks Saja (`"website"`) | 0,50 | — | 0,30 | 0,20 | 1,00 |
| S3 | Lokasi Saja (Bandung 15 km) | — | 0,45 | 0,35 | 0,20 | 1,00 |
| S4 | Katalog Umum (Tanpa Teks & Lokasi) | — | — | 0,60 | 0,40 | 1,00 |

---

### 4.4.2 Hasil Pengujian *Cold-Start* dan Perbandingan Urutan Top-5

Perbandingan lima layanan teratas antara pengurutan rating mentah (`rating_avg`) dan *Bayesian Weighted Rating* (`m = 5`, `C = 4,5243`) ditampilkan pada Tabel 4.8.

**Tabel 4.8 Perbandingan Top-5 Pengurutan Rating Mentah dan *Bayesian Weighted Rating***

| Peringkat | Metode | Nama Layanan | Rating Mentah | Jumlah Ulasan | Pesanan Selesai | Skor Bayesian |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: |
| 1 | Rating Mentah (Lama) | Jasa Ahli Kunci Profesional & Bergaransi Resmi | 5,00 | 1 | 2 | 4,6036 |
| 2 | Rating Mentah (Lama) | Jasa Service Kulkas Profesional & Bergaransi Resmi | 5,00 | 1 | 2 | 4,6036 |
| 3 | Rating Mentah (Lama) | Ahli Kunci | 5,00 | 1 | 2 | 4,6036 |
| 4 | Rating Mentah (Lama) | Service Kulkas | 5,00 | 1 | 2 | 4,6036 |
| 5 | Rating Mentah (Lama) | Jasa Integrasi Payment Gateway QRIS, Virtual Account & E-Wallet ke Website | 5,00 | 1 | 2 | 4,6036 |
| 1 | Bayesian Rating (Baru) | Jasa Cuci Sofa Profesional & Bergaransi Resmi | 4,85 | 20 | 38 | 4,7849 |
| 2 | Bayesian Rating (Baru) | Jasa Service Mesin Cuci Profesional & Bergaransi Resmi | 4,85 | 20 | 38 | 4,7849 |
| 3 | Bayesian Rating (Baru) | Service Sofa | 4,85 | 20 | 38 | 4,7849 |
| 4 | Bayesian Rating (Baru) | Service Mesin Cuci | 4,85 | 20 | 38 | 4,7849 |
| 5 | Bayesian Rating (Baru) | Jasa Setup VPS, Deploy Aplikasi & Perbaikan Server Error | 4,85 | 20 | 38 | 4,7849 |

Selanjutnya, hasil perbandingan Top-5 untuk skenario gabungan teks dan lokasi (`S1`, 22 layanan cocok) disajikan pada Tabel 4.9, sedangkan hasil untuk skenario filter lokasi saja (`S3`, 43 layanan cocok) ditampilkan pada Tabel 4.10. Adapun ringkasan perubahan kualitas Top-5 pada keempat skenario (`S1` hingga `S4`) dirangkum pada Tabel 4.11.

**Tabel 4.9 Perbandingan Top-5 Skenario Gabungan Teks dan Lokasi (`S1`: `"website"`, Jakarta Radius 25 km)**

| # | Metode | Nama Layanan | Skor Teks | Jarak (km) | Rating (Ulasan) | Pesanan | Skor Bayesian | Skor Akhir (V) |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| 1 | Cara Lama (`latest()`) | Jasa Integrasi Payment Gateway QRIS, Virtual Account & E-Wallet ke Website | 1,6824 | 2,55 | 5,00 (1) | 2 | 4,6036 | — |
| 2 | Cara Lama (`latest()`) | MUTASI DANA | 0,5608 | 5,28 | 5,00 (0) | 0 | 4,5243 | — |
| 3 | Cara Lama (`latest()`) | Jasa Patching Bug CVE & Upgrade Source Code | 0,5608 | 3,44 | 4,80 (15) | 29 | 4,7311 | — |
| 4 | Cara Lama (`latest()`) | Jasa Cek Rekening | 0,5608 | 2,16 | 3,33 (6) | 9 | 3,8729 | — |
| 5 | Cara Lama (`latest()`) | Jasa Pembuatan Aplikasi PPOB / e-wallet / e-money | 0,5608 | 4,68 | 4,85 (20) | 38 | 4,7849 | — |
| 1 | Cara Baru (SAW + Bayesian) | Jasa Pembuatan Website Premium CMS (Wordpress) | 3,3648 | 1,84 | 4,80 (15) | 29 | 4,7311 | 0,9564 |
| 2 | Cara Baru (SAW + Bayesian) | Jasa Optimasi Website | 3,3648 | 3,04 | 4,80 (15) | 29 | 4,7311 | 0,9420 |
| 3 | Cara Baru (SAW + Bayesian) | Jasa SEO dan Maintenance Website | 2,2432 | 3,36 | 4,58 (12) | 22 | 4,5636 | 0,8039 |
| 4 | Cara Baru (SAW + Bayesian) | Pembuatan Website Landing Page | 2,8040 | 4,70 | 5,00 (1) | 2 | 4,6036 | 0,7644 |
| 5 | Cara Baru (SAW + Bayesian) | JASA PEMBUATAN API & WEB STREAMING | 1,6824 | 2,64 | 4,58 (12) | 22 | 4,5636 | 0,7543 |

**Tabel 4.10 Perbandingan Top-5 Skenario Filter Lokasi Saja (`S3`: Bandung Radius 15 km)**

| # | Metode | Nama Layanan | Jarak (km) | Rating (Ulasan) | Pesanan | Skor Bayesian | Skor Akhir (V) |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | Cara Lama (`distance ASC`) | Cuci steam motor dan mobil | 0,49 | 5,00 (2) | 2 | 4,6602 | — |
| 2 | Cara Lama (`distance ASC`) | Cuci Sofa & Springbed Express | 0,82 | 4,50 (2) | 4 | 4,5174 | — |
| 3 | Cara Lama (`distance ASC`) | Potong Rambut Pria Barbershop | 0,91 | 5,00 (1) | 2 | 4,6036 | — |
| 4 | Cara Lama (`distance ASC`) | Renovasi Rumah | 1,09 | 4,80 (15) | 29 | 4,7311 | — |
| 5 | Cara Lama (`distance ASC`) | Eyelash Extension Home Studio | 1,17 | 4,85 (20) | 38 | 4,7849 | — |
| 1 | Cara Baru (SAW + Bayesian) | Eyelash Extension Home Studio | 1,17 | 4,85 (20) | 38 | 4,7849 | 0,9499 |
| 2 | Cara Baru (SAW + Bayesian) | Renovasi Rumah | 1,09 | 4,80 (15) | 29 | 4,7311 | 0,9343 |
| 3 | Cara Baru (SAW + Bayesian) | Jasa Renovasi Rumah Profesional & Bergaransi Resmi | 1,83 | 4,80 (15) | 29 | 4,7311 | 0,9120 |
| 4 | Cara Baru (SAW + Bayesian) | Cetak Banner Spanduk Kilat | 2,55 | 4,85 (20) | 38 | 4,7849 | 0,9084 |
| 5 | Cara Baru (SAW + Bayesian) | Daily Cleaning Service Apartemen/Kost | 3,09 | 4,85 (20) | 38 | 4,7849 | 0,8922 |

**Tabel 4.11 Ringkasan Perubahan Rata-Rata Kualitas Top-5 pada Keempat Skenario**

| Skenario | Metode | Peringkat #1 | Rata-Rata Skor Teks | Rata-Rata Jarak (km) | Rata-Rata Ulasan | Rata-Rata Skor Bayesian |
| :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| S1: Teks + Lokasi (`22` layanan) | Cara Lama (`latest()`) | Jasa Integrasi Payment Gateway QRIS... | 0,7851 | 3,62 | 8,4 | 4,5034 |
| S1: Teks + Lokasi (`22` layanan) | Cara Baru (SAW + Bayesian) | Jasa Pembuatan Website Premium CMS | 2,6918 | 3,12 | 11,0 | 4,6386 |
| S2: Teks Saja (`23` layanan) | Cara Lama (`latest()`) | Jasa Integrasi Payment Gateway QRIS... | 0,7851 | — | 8,4 | 4,5034 |
| S2: Teks Saja (`23` layanan) | Cara Baru (SAW + Bayesian) | Jasa Optimasi Website | 2,6918 | — | 11,0 | 4,6386 |
| S3: Lokasi Saja (`43` layanan) | Cara Lama (`distance ASC`) | Cuci steam motor dan mobil | — | 0,90 | 8,0 | 4,6594 |
| S3: Lokasi Saja (`43` layanan) | Cara Baru (SAW + Bayesian) | Eyelash Extension Home Studio | — | 1,95 | 18,0 | 4,7634 |
| S4: Katalog Umum (`119` layanan) | Cara Lama (`latest()`) | Jasa Ahli Kunci Profesional... | — | — | 8,4 | 4,5034 |
| S4: Katalog Umum (`119` layanan) | Cara Baru (SAW + Bayesian) | Jasa Cuci Sofa Profesional... | — | — | 20,0 | 4,7849 |

---

### 4.4.3 Pembahasan

Hasil pada Tabel 4.8 memperlihatkan secara langsung keterbatasan penggunaan nilai rata-rata ulasan mentah (`rating_avg`) yang dibahas pada Bab II [18]. Ketika pengurutan hanya mengandalkan rating mentah, seluruh lima posisi teratas justru ditempati oleh layanan yang baru memiliki 1 ulasan bintang 5,00. Setelah rumus *Bayesian Weighted Rating* (`q = (v·R + m·C) / (v + m)` dengan `C = 4,5243` dan `m = 5`) diterapkan, skor layanan dengan 1 ulasan bintang 5,00 tertarik mendekati rata-rata platform menjadi 4,6036, sedangkan layanan dengan 20 ulasan dan rating 4,85 memperoleh skor lebih tinggi sebesar 4,7849. Akibatnya, lima posisi teratas ditempati oleh layanan yang reputasinya telah teruji oleh lebih banyak pelanggan. Hasil ini sejalan dengan pendekatan berbasis *prior* pada Ma dkk. [18] untuk menjaga estimasi kualitas tetap adil saat jumlah ulasan awal masih sedikit.

Pada skenario gabungan teks dan lokasi (`S1`, Tabel 4.9), perbedaan antara urutan lama dan urutan baru juga terlihat jelas. Pengurutan berdasarkan tanggal terbaru (`latest()`) menampilkan layanan yang kurang sesuai dengan pencarian `"website"` di posisi atas—seperti *MUTASI DANA* (0 ulasan, skor teks 0,5608) di peringkat #2 dan *Jasa Cek Rekening* (rating 3,33) di peringkat #4—semata karena iklan tersebut lebih baru. Setelah menerapkan pembobotan SAW dan *Bayesian Rating*, seluruh lima peringkat teratas diisi layanan terkait website dengan rata-rata skor relevansi teks meningkat dari 0,7851 menjadi 2,6918. Peran penggabungan skor teks dan jarak [17] tampak langsung pada peringkat #1 dan #2: *Jasa Pembuatan Website Premium CMS (Wordpress)* dan *Jasa Optimasi Website* memiliki skor teks (3,3648), rating (4,80 dari 15 ulasan), dan pesanan selesai (29) yang sama persis. Pada skenario teks saja (`S2`), keduanya memperoleh skor akhir yang imbang (0,9695), tetapi saat filter lokasi Jakarta diaktifkan (`S1`), layanan yang berjarak lebih dekat (1,84 km dibanding 3,04 km) naik ke peringkat #1 dengan skor akhir 0,9564 melawan 0,9420. Sementara itu, *Pembuatan Website Landing Page* yang skor teksnya (2,8040) lebih tinggi dibandingkan *Jasa SEO dan Maintenance Website* (2,2432) menempati posisi #4 (0,7644 vs 0,8039) karena jaraknya lebih jauh (4,70 km) dan baru memiliki 1 ulasan. Hal ini menunjukkan bahwa setiap kriteria saling menyeimbangkan sesuai prinsip normalisasi dan penjumlahan terbobot SAW pada Narulita dkk. [16].

Keseimbangan antar-kriteria tersebut juga tampak pada skenario filter lokasi saja (`S3`, Tabel 4.10) dan katalog umum (`S4`, Tabel 4.11). Pada pencarian lokasi di Bandung radius 15 km (`S3`), pengurutan lama berdasarkan jarak terdekat saja (`distance ASC`) menempatkan tiga layanan yang baru memiliki 1 hingga 2 ulasan di posisi #1 sampai #3 hanya karena selisih jarak beberapa ratus meter (0,49–0,91 km). Dengan pembobotan SAW dan *Bayesian Rating*, layanan yang tetap berada di jarak dekat (1,09–1,17 km) sekaligus memiliki reputasi ulasan dan pesanan yang jauh lebih mapan—yakni *Eyelash Extension Home Studio* (20 ulasan, 38 pesanan) dan *Renovasi Rumah* (15 ulasan, 29 pesanan)—naik ke posisi #1 dan #2, sehingga rata-rata jumlah ulasan pada Top-5 meningkat dari 8,0 menjadi 18,0 ulasan. Hal serupa terjadi pada katalog umum (`S4`), di mana layanan tanpa ulasan (*Jasa Bengkel Las*) dan layanan berating rendah 3,33 (*Jasa Service Pompa Air*) yang sebelumnya muncul di lima besar `latest()` tergantikan seluruhnya oleh layanan dengan 20 ulasan, rating 4,85, dan skor akhir 0,9742.

Secara keseluruhan, hasil pengujian pada keempat skenario menunjukkan bahwa penerapan normalisasi dan pembobotan SAW [16], penggabungan linier teks dan kedekatan jarak [17], serta *Bayesian Weighted Rating* [18] mampu menyusun urutan rekomendasi yang lebih relevan, dekat secara lokasi, dan adil terhadap reputasi ulasan dibandingkan metode pengurutan tunggal sebelumnya.
