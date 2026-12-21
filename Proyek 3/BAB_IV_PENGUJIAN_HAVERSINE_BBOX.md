# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (ditempatkan tepat setelah subbab pengujian *Full-Text Search*).
> - **Subbab:** `4.3 Pengujian dan Analisis Performa Haversine Formula dan Bounding Box` *(ubah ke `4.2` dan sesuaikan nomor `Tabel 4.x` apabila subbab FTS sebelumnya bernomor `4.1`)*.
> - **Sitasi:** Sudah mengikuti `DAFTAR PUSTAKA` di `Laporan_Proyek3_Faidil_Isa_R1.docx`: `[14]` Jovanović dkk. (2015) dan `[15]` Pandey dkk. (2021).
> - **Sumber data aktual:** `storage/app/haversine_benchmark_results.json` dan `storage/app/haversine_benchmark_report.md`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

## 4.3 Pengujian dan Analisis Performa Haversine Formula dan Bounding Box

### 4.3.1 Skenario dan Lingkungan Pengujian

Pengujian ini dilakukan untuk mengukur waktu eksekusi kueri pencarian lokasi berbasis koordinat sebelum dan sesudah penerapan penyaringan *Bounding Box* pada basis data MySQL. Mengacu pada perbandingan kueri Haversine tanpa dan dengan *Bounding Box* pada Jovanović dkk. [14], pengujian membandingkan tiga kondisi secara bertahap, yaitu kueri Haversine tanpa *Bounding Box* (kondisi awal), kueri Haversine dengan *Bounding Box* tanpa indeks koordinat, serta kueri Haversine dengan *Bounding Box* yang didukung indeks numerik standar `(status, latitude, longitude)` sebagaimana diterapkan pada FindServices. Pengujian tidak menggunakan *stored procedure* karena pada aplikasi FindServices kueri lokasi dijalankan langsung melalui Laravel agar dapat digabungkan secara dinamis dengan pencarian teks dan perankingan.

Pengujian dijalankan pada tabel sementara terisolasi (`bench_spatial_services`) melalui perintah `php artisan spatial:evaluate` tanpa mengubah data pada tabel `services` asli. Data uji disiapkan dalam tiga skala, yaitu 5.000 baris (menyamai kisaran skala data pada Jovanović dkk. [14]), 50.000 baris, dan 200.000 baris dengan sebaran koordinat layanan di sekitar Kota Bandung dan Pulau Jawa. Pada setiap skala, pengujian dilakukan pada empat variasi radius pencarian (`1 km`, `5 km`, `10 km`, dan `25 km`) dari titik pusat Kota Bandung (`-6,9175; 107,6191`), masing-masing dijalankan sebanyak 7 kali pengulangan setelah 1 kali *warm-up* untuk diambil rata-ratanya dalam satuan milidetik (ms). Rincian lingkungan dan parameter pengujian tercantum pada Tabel 4.4.

**Tabel 4.4 Spesifikasi Lingkungan dan Parameter Pengujian Haversine dan Bounding Box**

| Parameter | Keterangan |
| :--- | :--- |
| Prosesor (CPU) | Intel Core 5 210H (12 logical processors) |
| Memori (RAM) | 16 GB |
| Sistem Operasi | Windows 11 (64-bit) |
| DBMS | MySQL 8.4.3 (InnoDB) |
| Bahasa & Framework | PHP 8.3.33 / Laravel 12.70.0 |
| Skala Data Uji | 5.000, 50.000, dan 200.000 baris |
| Titik Pusat Uji | Kota Bandung (`-6,9175; 107,6191`) |
| Variasi Radius | 1 km, 5 km, 10 km, dan 25 km |
| Radius Bumi (R) | 6.371 km |
| Kondisi Pembanding | Tanpa BBox vs BBox Tanpa Indeks vs BBox + Indeks `(status, latitude, longitude)` |
| Pengulangan | 7 kali eksekusi per konfigurasi (setelah 1 kali *warm-up*) |

---

### 4.3.2 Hasil Pengujian Waktu Eksekusi dan Penyaringan Kandidat

Hasil pengukuran rata-rata waktu eksekusi dari ketiga kondisi kueri pada seluruh skala data dan radius disajikan pada Tabel 4.5, sedangkan rincian jumlah baris yang disaring pada tahap *Bounding Box* dan tahap perhitungan Haversine ditampilkan pada Tabel 4.6.

**Tabel 4.5 Perbandingan Waktu Eksekusi Haversine Tanpa Bounding Box, Bounding Box Tanpa Indeks, dan Bounding Box dengan Indeks**

| Skala Data | Radius | Tanpa BBox (ms) | BBox Tanpa Indeks (ms) | BBox + Indeks (ms) | Selisih vs Baseline (ms) | Percepatan |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 5.000 baris | 1 km | 10,92 | 3,19 | 0,79 | 10,13 | 13,82× |
| 5.000 baris | 5 km | 6,94 | 2,14 | 1,48 | 5,46 | 4,69× |
| 5.000 baris | 10 km | 7,36 | 3,28 | 2,65 | 4,71 | 2,78× |
| 5.000 baris | 25 km | 10,64 | 7,61 | 7,18 | 3,46 | 1,48× |
| 50.000 baris | 1 km | 73,97 | 25,37 | 1,43 | 72,54 | 51,73× |
| 50.000 baris | 5 km | 79,82 | 30,70 | 5,16 | 74,66 | 15,47× |
| 50.000 baris | 10 km | 91,42 | 44,67 | 12,59 | 78,83 | 7,26× |
| 50.000 baris | 25 km | 143,69 | 90,00 | 81,34 | 62,35 | 1,77× |
| 200.000 baris | 1 km | 332,88 | 153,29 | 2,86 | 330,02 | 116,39× |
| 200.000 baris | 5 km | 339,70 | 120,46 | 23,76 | 315,94 | 14,30× |
| 200.000 baris | 10 km | 369,96 | 151,02 | 63,33 | 306,63 | 5,84× |
| 200.000 baris | 25 km | 522,68 | 383,84 | 325,19 | 197,49 | 1,61× |

**Tabel 4.6 Jumlah Baris yang Disaring pada Tahap Bounding Box dan Haversine**

| Skala Data | Radius | Total Baris | Lolos Bounding Box | Masuk Radius (Hasil Akhir) | Gugur di Sudut Kotak | Tersaring oleh BBox |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| 5.000 baris | 1 km | 5.000 | 2 | 1 | 1 | 99,96% |
| 5.000 baris | 5 km | 5.000 | 54 | 46 | 8 | 98,92% |
| 5.000 baris | 10 km | 5.000 | 254 | 200 | 54 | 94,92% |
| 5.000 baris | 25 km | 5.000 | 1.538 | 1.237 | 301 | 69,24% |
| 50.000 baris | 1 km | 50.000 | 16 | 14 | 2 | 99,97% |
| 50.000 baris | 5 km | 50.000 | 690 | 543 | 147 | 98,62% |
| 50.000 baris | 10 km | 50.000 | 2.548 | 2.017 | 531 | 94,90% |
| 50.000 baris | 25 km | 50.000 | 15.404 | 12.540 | 2.864 | 69,19% |
| 200.000 baris | 1 km | 200.000 | 100 | 78 | 22 | 99,95% |
| 200.000 baris | 5 km | 200.000 | 2.669 | 2.104 | 565 | 98,67% |
| 200.000 baris | 10 km | 200.000 | 10.337 | 8.177 | 2.160 | 94,83% |
| 200.000 baris | 25 km | 200.000 | 61.675 | 50.308 | 11.367 | 69,16% |

---

### 4.3.3 Pembahasan

Hasil pengujian pada Tabel 4.5 menunjukkan bahwa penggunaan penyaringan *Bounding Box* menurunkan waktu eksekusi kueri pencarian lokasi secara konsisten pada seluruh skala data dan radius yang diuji. Ketika rumus Haversine dijalankan tanpa *Bounding Box*, waktu eksekusi meningkat cepat seiring bertambahnya jumlah baris. Pada radius 10 km, misalnya, waktu eksekusi naik dari 7,36 ms pada 5.000 baris, menjadi 91,42 ms pada 50.000 baris, hingga 369,96 ms pada 200.000 baris. Kondisi ini sejalan dengan pembahasan pada Bab II bahwa perhitungan Haversine melibatkan operasi trigonometri (`sin`, `cos`, dan `arcsin`) yang membebani komputasi ketika harus dieksekusi langsung pada seluruh baris tabel [14], [15].

Penambahan klausa `WHERE latitude BETWEEN ... AND longitude BETWEEN ...` tanpa indeks saja sudah mampu mengurangi waktu eksekusi sekitar setengahnya, seperti pada 200.000 baris radius 10 km yang turun dari 369,96 ms menjadi 151,02 ms, karena baris di luar kotak batas tidak lagi masuk ke perhitungan trigonometri. Meski demikian, tanpa indeks koordinat, MySQL tetap harus memeriksa nilai `latitude` dan `longitude` baris demi baris. Ketika indeks numerik standar `(status, latitude, longitude)` diterapkan sebagaimana dirancang pada Bab II, waktu eksekusi kembali turun cukup tajam: pada 200.000 baris radius 10 km menjadi 63,33 ms (5,84 kali lebih cepat), sedangkan pada radius 1 km turun dari 332,88 ms menjadi 2,86 ms (116,39 kali lebih cepat). Dengan adanya indeks tersebut, basis data dapat langsung mengambil rentang koordinat yang berada di dalam kotak batas tanpa memindai seluruh isi tabel [14].

Jika dikaitkan dengan Tabel 4.6, terlihat jelas mengapa peningkatan kecepatan paling besar terjadi pada radius kecil dan perlahan mengecil saat radius diperlebar. Pada skala 200.000 baris, *Bounding Box* untuk radius 1 km langsung menyaring 99,95% data sehingga hanya menyisakan 100 baris kandidat untuk dihitung jarak Haversine-nya. Pada radius 5 km dan 10 km, proporsi data yang tersaring masih sangat besar (98,67% dan 94,83%), menghasilkan percepatan 14,30 kali dan 5,84 kali. Sebaliknya, pada radius 25 km, rentang `Δlat` dan `Δlon` menjadi jauh lebih lebar sehingga 61.675 baris tetap lolos penyaringan awal (hanya 69,16% data yang tersaring) dan percepatannya turun menjadi 1,61 kali (dari 522,68 ms menjadi 325,19 ms). Selain itu, jumlah baris yang lolos *Bounding Box* selalu sedikit lebih besar dibandingkan jumlah hasil akhir—misalnya 10.337 kandidat menjadi 8.177 hasil akhir pada 200.000 baris radius 10 km—karena titik-titik di area sudut kotak persegi memiliki jarak sebenarnya melebihi radius lingkaran dan baru disaring pada tahap akhir Haversine (`HAVING distance <= r`). Pola penyaringan dua tahap ini sesuai dengan pendekatan *filter-and-refine* yang dijelaskan pada Bab II [15].

Dari sisi ketepatan hasil, seluruh 12 skenario pengujian menghasilkan jumlah dan daftar layanan yang sama persis antara kueri Haversine tanpa *Bounding Box* dan kueri dengan *Bounding Box* (baik tanpa indeks maupun dengan indeks). Hal ini menunjukkan bahwa penyaringan kotak batas berhasil memangkas beban perhitungan tanpa menghilangkan layanan yang seharusnya masuk dalam radius pencarian. Secara keseluruhan, penurunan waktu eksekusi setelah penerapan penyaringan batas koordinat ini sejalan dengan hasil pada penelitian Jovanović dkk. [14], dengan penyesuaian berupa kueri langsung berindeks standar agar tetap fleksibel saat digabungkan dengan filter teks dan perankingan pada FindServices.
