# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (setelah `BAB III` dan sebelum `BAB V` / `DAFTAR PUSTAKA`).
> - **Subbab:** `4.2 Pengujian dan Analisis Performa MySQL Full-Text Search` *(ubah ke `4.1` dan sesuaikan nomor `Tabel 4.x` jika Bab IV langsung dimulai dari pengujian FTS tanpa subbab lain di `4.1`)*.
> - **Sitasi:** Sudah mengikuti `DAFTAR PUSTAKA` di `Laporan_Proyek3_Faidil_Isa_R1.docx`: `[6]` Thoib dkk. (2024) dan `[13]` Manning dkk. (2009).
> - **Sumber data aktual:** `proyek3/fts/fts_evaluation_results.json`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

# BAB IV
# HASIL DAN PEMBAHASAN

## 4.2 Pengujian dan Analisis Performa MySQL Full-Text Search

### 4.2.1 Skenario dan Lingkungan Pengujian

Pengujian ini dilakukan untuk mengukur perbedaan waktu eksekusi pencarian teks antara klausa `SQL LIKE '%keyword%'` dan `MySQL Full-Text Search` mode *Natural Language* pada data berukuran besar. Mengacu pada skenario pengujian Thoib dkk. [6], data uji disiapkan sebanyak **2.300.000 baris** pada dua tabel yang memiliki struktur dan isi data yang sama, yaitu tabel tanpa indeks teks (`bench_services_like`) dan tabel yang diberi `FULLTEXT INDEX` pada kolom `title` dan `description` (`bench_services_fts`). Pengujian dijalankan pada tabel sementara terisolasi melalui perintah `php artisan fts:benchmark` agar tidak mengubah data asli pada tabel `services`.

Pengukuran dilakukan menggunakan 30 kata kunci domain jasa FindServices yang dibagi ke dalam tiga kelompok, yaitu 10 kata kunci satu kata, 10 kata kunci dua kata, dan 10 kata kunci tiga kata. Setiap kueri dibatasi maksimal 1.000 baris hasil (`LIMIT 1000`) dan dijalankan sebanyak 3 kali pengulangan untuk diambil nilai rata-ratanya dalam satuan milidetik (ms). Rincian perangkat dan parameter pengujian ditampilkan pada Tabel 4.1.

**Tabel 4.1 Spesifikasi Lingkungan dan Parameter Pengujian**

| Parameter | Keterangan |
| :--- | :--- |
| Prosesor (CPU) | Intel Core 5 210H (12 logical processors) |
| Memori (RAM) | 16 GB |
| Sistem Operasi | Windows 11 (64-bit) |
| DBMS | MySQL 8.4.3 (InnoDB) |
| Bahasa & Framework | PHP 8.3.33 / Laravel 12.70.0 |
| Jumlah Data Uji | 2.300.000 baris per tabel |
| Kolom Pencarian | `title` dan `description` |
| Metode Pembanding | `SQL LIKE '%keyword%'` vs `MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE)` |
| Batas Hasil (`LIMIT`) | 1.000 baris |
| Jumlah Kata Kunci | 30 kata kunci (10 satu kata, 10 dua kata, 10 tiga kata) |
| Pengulangan | 3 kali eksekusi per kata kunci |

---

### 4.2.2 Hasil Pengujian Waktu Eksekusi

Ringkasan rata-rata waktu eksekusi dari ketiga kelompok kata kunci disajikan pada Tabel 4.2, sedangkan hasil lengkap untuk masing-masing dari 30 kata kunci yang diujikan tercantum pada Tabel 4.3.

**Tabel 4.2 Ringkasan Rata-Rata Waktu Eksekusi SQL LIKE dan MySQL Full-Text Search (2.300.000 Baris)**

| Kelompok Kata Kunci | Rata-Rata LIKE (ms) | Rata-Rata FTS (ms) | Selisih (ms) | Percepatan |
| :--- | :---: | :---: | :---: | :---: |
| 1 Kata (10 kata kunci) | 2.106,70 | 256,70 | 1.850,00 | 8,21× |
| 2 Kata (10 kata kunci) | 8.069,70 | 545,42 | 7.524,28 | 14,80× |
| 3 Kata (10 kata kunci) | 10.899,71 | 435,94 | 10.463,77 | 25,00× |
| **Rata-Rata Keseluruhan (30 uji)** | **7.025,37** | **412,69** | **6.612,68** | **17,02×** |

**Tabel 4.3 Rincian Hasil Pengujian 30 Kata Kunci pada 2.300.000 Baris (`LIMIT 1000`)**

| No. | Kelompok | Kata Kunci | LIKE (ms) | FTS (ms) | Selisih (ms) | Baris LIKE | Baris FTS |
| :---: | :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | 1 Kata | kulkas | 252,29 | 86,42 | 165,87 | 1.000 | 1.000 |
| 2 | 1 Kata | listrik | 237,55 | 57,58 | 179,97 | 1.000 | 1.000 |
| 3 | 1 Kata | laptop | 366,05 | 75,78 | 290,27 | 1.000 | 1.000 |
| 4 | 1 Kata | website | 325,17 | 198,59 | 126,58 | 1.000 | 1.000 |
| 5 | 1 Kata | desain | 329,82 | 131,38 | 198,44 | 1.000 | 1.000 |
| 6 | 1 Kata | sofa | 3.432,97 | 371,04 | 3.061,93 | 1.000 | 1.000 |
| 7 | 1 Kata | kunci | 3.219,68 | 424,80 | 2.794,89 | 1.000 | 1.000 |
| 8 | 1 Kata | atap | 5.030,79 | 409,28 | 4.621,51 | 1.000 | 1.000 |
| 9 | 1 Kata | pompa | 4.121,12 | 396,39 | 3.724,73 | 1.000 | 1.000 |
| 10 | 1 Kata | pijat | 3.751,58 | 415,76 | 3.335,82 | 1.000 | 1.000 |
| 11 | 2 Kata | servis kulkas | 7.704,43 | 511,20 | 7.193,23 | 1.000 | 1.000 |
| 12 | 2 Kata | tukang listrik | 7.746,09 | 763,98 | 6.982,11 | 1.000 | 1.000 |
| 13 | 2 Kata | servis laptop | 9.032,66 | 371,57 | 8.661,09 | 1.000 | 1.000 |
| 14 | 2 Kata | pembuatan website | 4.760,27 | 1.407,78 | 3.352,49 | 1.000 | 1.000 |
| 15 | 2 Kata | desain logo | 7.763,51 | 482,05 | 7.281,46 | 1.000 | 1.000 |
| 16 | 2 Kata | cuci sofa | 7.678,16 | 598,44 | 7.079,72 | 1.000 | 1.000 |
| 17 | 2 Kata | ahli kunci | 9.255,68 | 335,79 | 8.919,89 | 1.000 | 1.000 |
| 18 | 2 Kata | perbaikan atap | 11.307,64 | 491,34 | 10.816,31 | 1.000 | 1.000 |
| 19 | 2 Kata | pompa air | 7.575,54 | 268,32 | 7.307,23 | 1.000 | 1.000 |
| 20 | 2 Kata | pijat refleksi | 7.873,02 | 223,71 | 7.649,31 | 1.000 | 1.000 |
| 21 | 3 Kata | servis kulkas bandung | 10.858,60 | 253,60 | 10.605,00 | 460 | 1.000 |
| 22 | 3 Kata | tukang listrik panggilan | 10.884,63 | 699,25 | 10.185,39 | 460 | 1.000 |
| 23 | 3 Kata | servis laptop bandung | 10.838,51 | 266,57 | 10.571,93 | 460 | 1.000 |
| 24 | 3 Kata | pembuatan website umkm | 10.881,41 | 1.095,38 | 9.786,03 | 460 | 1.000 |
| 25 | 3 Kata | desain logo umkm | 10.698,91 | 257,39 | 10.441,52 | 460 | 1.000 |
| 26 | 3 Kata | cuci sofa express | 10.170,40 | 386,73 | 9.783,68 | 460 | 1.000 |
| 27 | 3 Kata | ahli kunci mobil | 12.423,72 | 419,93 | 12.003,79 | 460 | 1.000 |
| 28 | 3 Kata | perbaikan atap bocor | 10.863,35 | 318,98 | 10.544,36 | 460 | 1.000 |
| 29 | 3 Kata | service pompa air | 10.928,67 | 278,34 | 10.650,32 | 920 | 1.000 |
| 30 | 3 Kata | pijat refleksi keluarga | 10.448,94 | 383,27 | 10.065,67 | 460 | 1.000 |

---

### 4.2.3 Pembahasan

Pada data uji berjumlah 2.300.000 baris, `MySQL Full-Text Search` menghasilkan waktu eksekusi lebih cepat pada seluruh 30 kata kunci yang diuji. Secara keseluruhan, rata-rata waktu pencarian turun dari 7.025,37 ms pada `SQL LIKE` menjadi 412,69 ms pada `Full-Text Search`, atau sekitar 17,02 kali lebih cepat. Perbedaan ini terjadi karena cara kerja kedua metode dalam mencari teks di basis data berbeda. Sebagaimana dibahas pada Bab II, pencarian menggunakan pola `LIKE '%kata%'` dengan tanda *wildcard* di awal membuat indeks standar tidak dapat digunakan, sehingga MySQL harus membaca baris data satu per satu (*full table scan*) [6]. Sebaliknya, `Full-Text Search` memanfaatkan *inverted index* yang telah memetakan setiap kata ke baris yang memuatnya, sehingga kueri dapat langsung menuju data yang cocok tanpa memeriksa seluruh isi tabel [6].

Jika diperhatikan lebih lanjut pada Tabel 4.3, waktu eksekusi `SQL LIKE` meningkat cukup tajam seiring bertambahnya jumlah kata pada kata kunci, dari rata-rata 2.106,70 ms pada 1 kata, naik menjadi 8.069,70 ms pada 2 kata, hingga 10.899,71 ms pada 3 kata. Pada kelompok 1 kata, lima kata kunci yang sering muncul (`kulkas`, `listrik`, `laptop`, `website`, dan `desain`) dapat diselesaikan `SQL LIKE` dalam rentang 237,55 hingga 366,05 ms. Hal ini terjadi karena adanya batas `LIMIT 1000` yang memungkinkan MySQL berhenti memindai segera setelah menemukan 1.000 baris pertama yang cocok. Berbeda dengan lima kata kunci 1 kata lainnya yang lebih jarang (`sofa`, `kunci`, `atap`, `pompa`, dan `pijat`), waktu `SQL LIKE` melonjak ke rentang 3.219,68 hingga 5.030,79 ms karena jumlah kecocokannya lebih sedikit sehingga baris yang harus diperiksa jauh lebih banyak. Kondisi paling lambat terlihat pada kelompok 3 kata: seluruh kata kunci hanya menghasilkan 460 hingga 920 baris kecocokan eksak, di bawah batas 1.000 baris. Akibatnya, `SQL LIKE` tidak pernah berhenti lebih awal dan selalu memindai seluruh 2.300.000 baris, sehingga waktu eksekusinya melebihi 10 detik untuk setiap kueri.

Berbeda dari `SQL LIKE`, waktu eksekusi `Full-Text Search` relatif stabil dengan rata-rata di bawah 600 ms pada ketiga kelompok kata kunci. Meskipun begitu, beberapa frasa tetap memerlukan waktu lebih lama dibandingkan frasa lainnya, paling terlihat pada kata kunci `"pembuatan website"` (1.407,78 ms) dan `"pembuatan website umkm"` (1.095,38 ms). Dalam *Natural Language Mode*, MySQL mengumpulkan seluruh baris yang mengandung salah satu kata dalam kueri lalu menghitung akumulasi bobot relevansi TF-IDF untuk setiap kandidat [13]. Karena kata `"pembuatan"` muncul di banyak layanan dalam tabel, daftar baris yang harus diproses dan diberi skor ikut menjadi lebih besar. Secara umum, tren bahwa keunggulan `Full-Text Search` semakin besar ketika kata kunci semakin panjang dan spesifik ini sejalan dengan temuan pada penelitian Thoib dkk. [6] pada skala data yang sama.

Selain meningkatkan kecepatan eksekusi, penggunaan `Full-Text Search` juga memperbaiki relevansi urutan hasil pada data layanan aktual FindServices. Sebelumnya, pencarian dengan `SQL LIKE` hanya mencari kecocokan huruf secara persis lalu mengurutkannya berdasarkan tanggal terbaru (`latest()`). Pada pengujian langsung terhadap data layanan FindServices, pencarian kata kunci `"servis kulkas"` dengan `SQL LIKE` tidak mengembalikan hasil karena judul layanan di basis data ditulis sebagai `"Service Kulkas"` dan `"Reparasi Kulkas"`. Dengan `Full-Text Search`, ketiga layanan kulkas yang relevan tetap muncul di urutan teratas berdasarkan skor TF-IDF tertinggi (`5,3364`), begitu pula pada pencarian `"pembuatan website"` dan `"service ac"` yang langsung menempatkan layanan paling relevan di posisi awal [13].
