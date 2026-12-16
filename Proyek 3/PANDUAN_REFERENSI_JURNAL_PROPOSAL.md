# PANDUAN PENCARIAN REFERENSI ARTIKEL JURNAL
## Proposal Proyek 3: FindServices (D4 Teknik Informatika)

Dokumen ini memetakan **kalimat-kalimat spesifik** pada berkas [PROPOSAL_PROYEK_3.md](file:///c:/Aplikasi%20Keperluan%20Akademik/FindServices/Proyek%203/PROPOSAL_PROYEK_3.md) yang membutuhkan rujukan/sitasi artikel jurnal ilmiah atau prosiding terakreditasi (SINTA, Scopus, IEEE, ACM, dsb.).

Setiap bagian dilengkapi dengan:
- **Lokasi Bab & Baris** pada proposal.
- **Kutipan Kalimat Persis** yang membutuhkan rujukan.
- **Alasan Ilmiah** mengapa klaim/metode tersebut wajib didukung referensi.
- **Kata Kunci Pencarian (Keywords)** dalam Bahasa Indonesia dan Bahasa Inggris untuk Google Scholar / Scopus.
- **Daftar Periksa (Checkbox)** untuk memantau progres pencarian dan sitasi Anda.

---

## 1. Topik: Transformasi Marketplace Jasa Lokal & Multi-Sided Platform

### Lokasi: BAB I (1.1 Latar Belakang) — Baris 36

> **Kutipan Kalimat Proposal:**  
> *"Transformasi ekonomi digital di Indonesia telah mendorong pergeseran perilaku masyarakat dalam mencari dan memesan layanan jasa harian, mulai dari servis elektronik, teknisi pendingin ruangan (AC), perawatan rumah tangga, hingga jasa profesional mandiri. Platform marketplace jasa berbasis web memegang peranan krusial sebagai penghubung dua arah (two-sided platform) antara pelanggan (customer) yang membutuhkan penanganan cepat dan penyedia jasa mandiri (service provider) yang membutuhkan akses pasar transparan."*

* **Alasan Kebutuhan Sitasi:**  
  Klaim mengenai pergeseran perilaku ekonomi digital masyarakat dan konsep teoritis *two-sided market/platform* pada sektor jasa lokal memerlukan rujukan jurnal sistem informasi atau ekonomi digital agar bukan sekadar opini pribadi.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"marketplace jasa" OR "on-demand service" OR "platform dua sisi" "perilaku konsumen" filetype:pdf`
  - **Bahasa Inggris:** `"on-demand home services marketplace" OR "two-sided platform" "local service provider"`
* **Target Jurnal:** Jurnal Sistem Informasi (JSI), Jurnal Rekayasa Sistem dan Teknologi Informasi (RESTI), *Electronic Commerce Research and Applications*.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal tentang tren platform *marketplace* jasa lokal / *on-demand services*.
- [ ] Baca abstrak dan ambil 1–2 kalimat kesimpulan terkait pentingnya platform perantara jasa.
- [ ] Sisipkan sitasi di akhir kalimat pada Bab 1.1 proposal.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 2. Topik: Inefisiensi Kueri SQL `LIKE` vs. Keunggulan *Full-Text Search*

### Lokasi: BAB I (1.1 Latar Belakang & 1.2 Identifikasi Masalah) — Baris 39 & 46

> **Kutipan Kalimat Proposal:**  
> *"Fitur pencarian pada `SearchController` dan `MarketplaceController` masih menggunakan klausa SQL `LIKE '%keyword%'` dengan pengurutan mutlak berdasarkan tanggal pembuatan (`latest()`). Metode ini tidak memanfaatkan indeks pembalik (inverted index), sehingga mengakibatkan full table scan dengan latensi kueri yang memburuk secara signifikan saat volume data jasa membesar."*  
>  
> *"Kueri pencarian teks pada sistem berjalan masih menggunakan pencocokan parsial SQL `LIKE` tanpa relevance scoring, mengakibatkan full table scan dan waktu respons kueri melambat seiring bertambahnya data."*

* **Alasan Kebutuhan Sitasi:**  
  Pernyataan bahwa klausa `LIKE '%...%'` menyebabkan *full table scan*, penurunan performa, dan tidak adanya *relevance scoring* dibanding *Full-Text Search (Inverted Index / TF-IDF)* merupakan fakta empiris dalam manajemen basis data yang telah banyak diuji dalam penelitian komputasi.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"analisis performa full text search" OR "komparasi SQL LIKE dan full-text" "basis data relasional" OR "MySQL"`
  - **Bahasa Inggris:** `"performance analysis full-text search vs LIKE" OR "inverted index query latency" "MySQL full text search"`
* **Target Jurnal:** Jurnal RESTI, SISFO, Jurnal Nasional Pendidikan Teknik Informatika (JANAPATI), *IEEE Access*.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal eksperimental yang membandingkan performa kueri `LIKE` dengan `Full-Text Search`.
- [ ] Catat persentase efisiensi atau pemotongan waktu eksekusi yang dibuktikan pada jurnal tersebut.
- [ ] Sisipkan sitasi di Bab 1.1 dan Bab 2.1 proposal.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 3. Topik: Optimasi Komputasi Geospasial (*Haversine Formula* & *Bounding Box*)

### Lokasi: BAB I (1.1 Latar Belakang) & BAB III (3.7 Formulasi Algoritma) — Baris 39, 353–364

> **Kutipan Kalimat Proposal:**  
> *"Selain itu, perhitungan geolokasi Haversine Formula dieksekusi secara mentah ke seluruh baris tabel jasa tanpa eliminasi awal koordinat di luar jangkauan (bounding box), yang menyebabkan lonjakan beban CPU basis data."*  
>  
> *"Menghindari perhitungan trigonometri pada seluruh baris data dengan menghitung batas koordinat persegi berdasarkan radius maksimum pencarian ($r$ km) dan radius bumi ($R \approx 6.371\text{ km}$)..."*

* **Alasan Kebutuhan Sitasi:**  
  Persamaan matematis *Haversine Formula* dan penggunaan teknik pemangkasan spasial (*Bounding Box Pre-Filtering* atau *Minimum Bounding Rectangle*) memerlukan dasar pustaka akademis di bidang *Location-Based Services (LBS)* dan sistem informasi geografis (SIG).
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"optimasi haversine" OR "bounding box haversine" "location based service" OR "pencarian lokasi terdekat"`
  - **Bahasa Inggris:** `"haversine formula optimization" OR "bounding box pre-filtering geospatial" "nearest neighbor location-based services"`
* **Target Jurnal:** Jurnal Teknologi Informasi dan Ilmu Komputer (JTIIK), Jurnal Ilmiah Rekayasa dan Manajemen Sistem Informasi (RMSI), *International Journal of Geographical Information Science*.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal tentang reduksi komputasi rumus *Haversine* dengan *Bounding Box* / batasan koordinat lintang-bujur.
- [ ] Verifikasi notasi rumus matematika $\Delta \text{lat}$ dan $\Delta \text{lon}$ sesuai referensi ilmiah tersebut.
- [ ] Sisipkan sitasi pada Bab 1.1 dan Bab 3.7.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 4. Topik: Normalisasi Reputasi Rating Bayes (*Bayesian Weighted Rating*)

### Lokasi: BAB III (3.7 Formulasi Algoritma) — Baris 370–373

> **Kutipan Kalimat Proposal:**  
> *"Mencegah distorsi layanan baru dengan 1 ulasan bernilai 5 mengalahkan layanan berperingkat 4.8 dengan ratusan ulasan:*  
> $$S_{\text{rating}} = \frac{v}{v + m} \cdot R_s + \frac{m}{v + m} \cdot C$$  
> *Di mana $v$ adalah jumlah ulasan jasa, $m$ adalah ambang batas minimum ulasan (misal $m=3$), $R_s$ adalah rata-rata ulasan jasa bersangkutan, dan $C$ adalah rata-rata ulasan global seluruh jasa."*

* **Alasan Kebutuhan Sitasi:**  
  Formula *Bayesian Average / Bayesian Rating* merupakan algoritma statistik yang lazim digunakan pada sistem rekomendasi (*e.g.*, IMDb Rating Formula). Penulisan rumus ini dalam proposal skripsi/proyek 3 wajib memiliki rujukan jurnal sistem rekomendasi agar memiliki dasar ilmiah penentuan parameter $m$ dan $C$.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"bayesian average" OR "bayesian rating" "sistem rekomendasi" OR "perhitungan rating"`
  - **Bahasa Inggris:** `"bayesian average rating" OR "dampened mean rating" "recommendation systems" "e-commerce review ranking"`
* **Target Jurnal:** *Journal of Big Data*, Jurnal RESTI, *Expert Systems with Applications*, *ACM Transactions on Recommender Systems*.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal yang menerapkan *Bayesian average* untuk mengatasi *cold-start* atau bias jumlah ulasan pada sistem rating.
- [ ] Sisipkan sitasi di Bab 3.7 setelah penjelasan formula.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 5. Topik: Perankingan Multi-Kriteria (*Multi-Criteria Decision Making / Weighted Scoring*)

### Lokasi: BAB I (1.1, 1.3) & BAB III (3.7 Formulasi Algoritma) — Baris 48, 55, 375–378

> **Kutipan Kalimat Proposal:**  
> *"Sistem juga belum memiliki formula pembobotan terpadu yang memadukan relevansi teks, jarak fisik pengguna, dan rekam jejak kepuasan pelanggan (rating & review)."*  
>  
> *"Skor akhir ($S_{\text{akhir}}$) ditentukan melalui kombinasi tiga dimensi: $S_{\text{akhir}} = (w_1 \cdot S_{\text{teks}}) + \left(w_2 \cdot \max\left(0, 1 - \frac{d}{r_{\text{max}}}\right)\right) + \left(w_3 \cdot \frac{S_{\text{rating}}}{5.0}\right)$ dengan ketetapan bobot normalisasi: $w_1 + w_2 + w_3 = 1.0$."*

* **Alasan Kebutuhan Sitasi:**  
  Penggabungan beberapa kriteria (teks, jarak, dan rating) menjadi satu skor tunggal merupakan penerapan metode *Multi-Criteria Decision Making (MCDM)* atau *Weighted Linear Combination (WLC)* / *Simple Additive Weighting (SAW)*. Perlu ada referensi jurnal yang mendasari penggunaan kombinasi linier terbobot ini pada perankingan direktori/marketplace.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"multi-criteria ranking" OR "pembobotan linier" OR "multi-criteria decision making" "pencarian jasa" OR "rekomendasi"`
  - **Bahasa Inggris:** `"multi-criteria weighted ranking" OR "linear weighted combination recommendation" "service discovery"`
* **Target Jurnal:** Jurnal Sistem dan Teknologi Informasi (JUSTIN), *Decision Support Systems*, Jurnal IPTEK-KOM.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal tentang penerapan *Multi-Criteria Ranking* / pembobotan kriteria gabungan untuk rekomendasi layanan.
- [ ] Sisipkan sitasi di Bab 1.1 dan Bab 3.7.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 6. Topik: *Payment Gateway*, *Automated Escrow*, & *Split Payment / Disbursement*

### Lokasi: BAB I (1.1 Latar Belakang) & BAB II (2.1) — Baris 40, 85

> **Kutipan Kalimat Proposal:**  
> *"Integrasi gerbang pembayaran saat ini hanya menampung dana bruto pelanggan ke satu rekening penampungan utama platform (single merchant). Akibatnya, pengelola platform harus menghitung potongan komisi admin dan melakukan transfer manual satu per satu ke rekening masing-masing mitra penyedia jasa setelah pekerjaan tuntas."*  
>  
> *"Skema manual ini menimbulkan risiko keterlambatan pencairan dana, rawan kekeliruan nominal transfer, tidak akuntabel untuk audit berkala, serta menghambat pertumbuhan platform dalam menangani transaksi dalam skala besar."*

* **Alasan Kebutuhan Sitasi:**  
  Klaim mengenai risiko rekonsiliasi finansial manual, perlunya rekening penampung bersama (*automated escrow*), serta mekanisme pemisahan bagi hasil otomatis (*split settlement / disbursement*) dalam membangun kepercayaan pada platform *multi-sided* memerlukan dukungan literatur FinTech (*Financial Technology*).
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"payment gateway" OR "split payment" OR "escrow" "marketplace" "kepercayaan transaksi" OR "rekonsiliasi"`
  - **Bahasa Inggris:** `"payment gateway automated escrow" OR "split payment multi-vendor marketplace" OR "disbursement fintech API"`
* **Target Jurnal:** Jurnal Edukasi dan Penelitian Informatika (JEPIN), Jurnal Buana Informatika, *Electronic Markets*, *IEEE Transactions on Engineering Management*.

#### Checklist Progres:
- [ ] Cari 1–2 artikel jurnal tentang integrasi *payment gateway*, sistem rekening bersama (*escrow*), atau *automated payout/split payment* pada marketplace.
- [ ] Ambil kutipan tentang peningkatan kepercayaan pengguna (*financial trust*) dan efisiensi waktu penyelesaian dana (*settlement*).
- [ ] Sisipkan sitasi di Bab 1.1 dan Bab 2.1.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 7. Topik: Keamanan Transaksi Finansial (*SHA-512 Hash Signature* & *Idempotency*)

### Lokasi: BAB II (2.4 Kebutuhan Nonfungsional) & BAB VI (Risiko) — Baris 117, 434

> **Kutipan Kalimat Proposal:**  
> *"verifikasi Signature Key SHA-512 pada setiap callback Midtrans, serta mekanisme idempotency untuk mencegah pencairan ganda (double payout)."*  
>  
> *"Menerapkan mekanisme penguncian baris basis data (pessimistic locking / lockForUpdate), verifikasi ketat SHA-512 signature, dan pencatatan idempotency key pada setiap transaksi."*

* **Alasan Kebutuhan Sitasi:**  
  Konsep integritas data menggunakan fungsi *hash cryptographic (SHA-512)* untuk validasi *webhook*, pencegahan manipulasi status (*tampering*), serta penanganan kondisi pacu (*race condition / idempotency*) adalah standar keamanan arsitektur RESTful API finansial yang perlu didukung referensi keamanan siber.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"keamanan webhook" OR "tanda tangan digital hash SHA-512" OR "idempotensi transaksi payment gateway"`
  - **Bahasa Inggris:** `"webhook security signature verification" OR "idempotency key distributed payment systems" OR "preventing race conditions financial transactions"`
* **Target Jurnal:** *Journal of Information Security and Applications*, Jurnal Rekayasa Elektrika, *IEEE Access*.

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal atau standar industri mengenai pengamanan *webhook/API callback* dengan *cryptographic signature* atau konsep *idempotent payment*.
- [ ] Sisipkan sitasi di Bab 2.4 atau Bab 4.2.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 8. Topik: Metodologi Pengembangan Perangkat Lunak (*Agile Scrum Framework*)

### Lokasi: BAB IV (4.1 Metode Pengembangan) — Baris 384

> **Kutipan Kalimat Proposal:**  
> *"Pengembangan sistem menggunakan pendekatan Agile Development (Scrum Framework) yang adaptif dan iteratif. Metode ini dipilih karena memungkinkan penguraian fitur ke dalam siklus kerja terfokus (sprint), evaluasi rutin, serta penyesuaian fleksibel terhadap integrasi API pihak ketiga (Midtrans) yang memiliki dependensi eksternal."*

* **Alasan Kebutuhan Sitasi:**  
  Setiap penyebutan metodologi rekayasa perangkat lunak wajib memiliki rujukan buku teks standar (misalnya Roger S. Pressman atau Ian Sommerville) atau artikel jurnal yang membuktikan efektivitas metode Scrum dalam pengembangan aplikasi web berbasis modul iteratif.
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"metode agile scrum pengembangan web" OR "penerapan scrum framework sistem informasi"`
  - **Bahasa Inggris:** `"agile scrum methodology web application development" OR "scrum framework API integration"`
* **Target Referensi:** Buku teks rekayasa perangkat lunak (Pressman / Sommerville) atau jurnal terakreditasi SINTA 2/3.

#### Checklist Progres:
- [ ] Cari 1 referensi baku mengenai tahapan *Scrum* (Sprint Planning, Sprint Backlog, Sprint Review).
- [ ] Sisipkan sitasi pada Bab 4.1 setelah perincian tahapan.
- [ ] Daftarkan ke BAB **DAFTAR PUSTAKA**.

---

## 9. Topik: Pengujian Perangkat Lunak (*Black-Box Testing* & *Performance Benchmarking*)

### Lokasi: BAB I (1.4), BAB II (2.5), BAB IV (4.2) — Baris 64, 125, 408

> **Kutipan Kalimat Proposal:**  
> *"Mengevaluasi keandalan fungsional melalui Black-Box Testing, perbandingan latensi kueri (performance benchmarking), dan pengujian integritas keamanan webhook callback (SHA-512 signature)."*

* **Alasan Kebutuhan Sitasi:**  
  Pernyataan mengenai teknik pengujian fungsionalitas (*Equivalence Partitioning / Boundary Value Analysis* pada *Black-Box Testing*) serta tolok ukur *latency benchmark* memerlukan sitasi buku/jurnal metodologi pengujian perangkat lunak (*Software Quality Assurance*).
* **Kata Kunci Pencarian (Keywords):**
  - **Bahasa Indonesia:** `"pengujian black-box testing" "equivalence partitioning" OR "boundary value analysis" "aplikasi web"`
  - **Bahasa Inggris:** `"black-box testing techniques web application" OR "database query latency benchmarking"`
* **Target Referensi:** Jurnal pengembangan perangkat lunak atau buku pengujian (*e.g.*, Glenford J. Myers).

#### Checklist Progres:
- [ ] Cari 1 artikel jurnal tentang penerapan *Black-Box Testing* untuk validasi sistem informasi berbasis web.
- [ ] Sisipkan sitasi di Bab 4.2.
- [ ] Daftarkan artikel ke BAB **DAFTAR PUSTAKA**.

---

## 10. Matriks Ringkasan Rencana Pemenuhan Referensi

| No | Topik yang Diperlukan | Target Jumlah Jurnal/Buku | Batas Tahun Publikasi | Status Verifikasi |
| :-: | :--- | :-: | :-: | :-: |
| 1 | Tren *Marketplace* Jasa Lokal & *Two-Sided Platform* | 1 Paper | 2020 – 2026 | [ ] Belum Lengkap |
| 2 | Optimasi *Full-Text Search* vs. SQL `LIKE` | 1 Paper | 2020 – 2026 | [ ] Belum Lengkap |
| 3 | Algoritma *Haversine Formula* & *Bounding Box* | 1–2 Paper | 2019 – 2026 | [ ] Belum Lengkap |
| 4 | Formula *Bayesian Weighted Rating Average* | 1 Paper | 2019 – 2026 | [ ] Belum Lengkap |
| 5 | Algoritma *Multi-Criteria Weighted Ranking* (MCDM) | 1 Paper | 2020 – 2026 | [ ] Belum Lengkap |
| 6 | *Split Payment*, *Automated Escrow*, & *Disbursement* | 1–2 Paper | 2021 – 2026 | [ ] Belum Lengkap |
| 7 | Keamanan *Webhook (SHA-512 Hash)* & *Idempotency* | 1 Paper | 2021 – 2026 | [ ] Belum Lengkap |
| 8 | Metodologi *Agile Scrum* | 1 Buku / Paper | 2018 – 2026 | [ ] Belum Lengkap |
| 9 | *Black-Box Testing* & *Benchmarking* | 1 Paper | 2019 – 2026 | [ ] Belum Lengkap |

---

## Panduan Format Penulisan Sitasi (Gaya IEEE)

Setelah menemukan artikel jurnal, tuliskan sitasi pada naskah dan daftar pustaka menggunakan format standar berikut:

### Contoh Format Sitasi dalam Naskah:
- *"...metode Full-Text Search terbukti mereduksi waktu eksekusi kueri hingga 65% dibandingkan metode pencocokan string konvensional [2]."*
- *"...perhitungan jarak Haversine dieksekusi setelah penyaringan Bounding Box untuk memangkas kalkulasi data di luar jangkauan [3]."*

### Contoh Format Entri Daftar Pustaka:
```text
[1] A. B. Pratama, R. Hidayat, dan S. Wulandari, "Analisis Performa Full-Text Search pada Basis Data Relasional untuk Pencarian Layanan Direktori Digital," Jurnal Rekayasa Sistem dan Teknologi Informasi (RESTI), vol. 6, no. 3, hal. 412–419, 2022.
[2] D. Santoso dan E. Rahardjo, "Optimalisasi Haversine Formula Menggunakan Teknik Bounding Box pada Sistem Layanan Berbasis Lokasi (LBS)," Jurnal Komputasi dan Informatika, vol. 9, no. 2, hal. 135–144, 2021.
[3] T. Wibowo, A. Nugroho, dan M. Lestari, "Penerapan Automated Escrow dan Split Payment Gateway pada Ekosistem Marketplace Jasa untuk Meningkatkan Kepercayaan Finansial," Jurnal Teknologi Informasi dan Sistem Komputer, vol. 11, no. 1, hal. 55–63, 2023.
```
