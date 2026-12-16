# PROPOSAL PROYEK 3

# OPTIMALISASI ALGORITMA PENCARIAN GEOSPASIAL MULTI-KRITERIA DAN IMPLEMENTASI SPLIT PAYMENT MIDTRANS PADA WEBSITE FINDSERVICES

<br>

**Disusun untuk memenuhi tugas Mata Kuliah Proyek 3**  
**Program Studi D4 Teknik Informatika**

<br>

**Nama Mahasiswa:** Faidil Zahpar  
**NIM:** [NIM Mahasiswa]  
**Scope:** Rekayasa Perangkat Lunak  
**Usulan Dosen Pembimbing:** [Nama Dosen Pembimbing]  

<br>

### PROGRAM STUDI DIV TEKNIK INFORMATIKA
### UNIVERSITAS LOGISTIK DAN BISNIS INTERNASIONAL
### 2026

---

## Ringkasan Eksekutif

Proposal ini mengusulkan pengembangan lanjutan platform *marketplace* jasa lokal berbasis web, **FindServices**, yang berfokus pada dua pilar perbaikan krusial: optimalisasi algoritma pencarian geospasial multi-kriteria serta implementasi sistem transaksi *split payment* otomatis. Berdasarkan audit teknis pada sistem berjalan, mekanisme pencarian eksisting masih mengandalkan pencocokan teks SQL konvensional (`LIKE '%query%'`) serta komputasi jarak trigonometri *Haversine Formula* mentah tanpa penyaringan awal spasial (*spatial pre-filtering*). Pendekatan tersebut memicu pemindaian tabel menyeluruh (*full table scan*), membebani kinerja CPU basis data, dan menghasilkan latensi kueri yang lambat tanpa memperhitungkan pembobotan reputasi *rating*. Di sisi transaksi finansial, integrasi gerbang pembayaran eksisting masih bersifat penampungan dana rekening tunggal (*single merchant* Midtrans Snap). Hal ini menyebabkan pemisahan komisi platform (*platform fee*) dan pencairan hak pendapatan mitra jasa (*provider payout*) harus dihitung dan ditransfer manual oleh administrator, sehingga rawan kesalahan manusia (*human error*), memperlambat penyelesaian transaksi (*settlement*), dan membebani operasional.

Untuk mengatasi permasalahan tersebut, solusi yang diusulkan mengintegrasikan model perankingan hibrida multi-kriteria (*Multi-Criteria Weighted Ranking*) dengan menggabungkan *Full-Text Search (Natural Language Mode)*, teknik pemangkasan radius koordinat *Bounding Box Pre-Filtering* sebelum kalkulasi *Haversine Formula*, serta normalisasi ulasan *Bayesian Weighted Rating*. Pada subsistem finansial, dirancang arsitektur *split payment* otomatis menggunakan kombinasi Midtrans Snap untuk penampungan dana aman (*escrow hold*) dan Midtrans Iris API (*automated disbursement*) untuk penyaluran dana bersih secara instan ke rekening atau *e-wallet* mitra penyedia jasa begitu pesanan dikonfirmasi selesai (*completed*). Platform dibangun menggunakan ekosistem modern PHP 8.2+, Laravel 12, Inertia.js, Vue.js 3, Tailwind CSS, MySQL 8.0, dan Laravel Reverb untuk notifikasi waktu-nyata (*real-time*). Proyek ini dikerjakan secara individu dalam kurun waktu satu semester dengan luaran berupa aplikasi web teroptimasi, repositori kode Git terkelola, dokumentasi teknis, serta laporan Proyek 3 yang siap dipertanggungjawabkan dalam sidang akademik.

---

## BAB I. PENDAHULUAN

### 1.1 Latar Belakang
Transformasi ekonomi digital di Indonesia telah mendorong pergeseran perilaku masyarakat dalam mencari dan memesan layanan jasa harian, mulai dari servis elektronik, teknisi pendingin ruangan (AC), perawatan rumah tangga, hingga jasa profesional mandiri. Platform *marketplace* jasa berbasis web memegang peranan krusial sebagai penghubung dua arah (*two-sided platform*) antara pelanggan (*customer*) yang membutuhkan penanganan cepat dan penyedia jasa mandiri (*service provider*) yang membutuhkan akses pasar transparan. Berangkat dari kebutuhan tersebut, platform **FindServices** telah dibangun menggunakan kerangka kerja Laravel, Inertia.js (Vue.js), MySQL, dan integrasi awal pembayaran Midtrans Snap.

Meskipun fungsionalitas dasar pemesanan telah berjalan, observasi teknis dan *profiling* mendalam pada sistem eksisting menunjukkan adanya kendala struktural yang membatasi efisiensi dan skalabilitas sistem:
1. **Performa Pencarian dan Akurasi Rekomendasi:** Fitur pencarian pada `SearchController` dan `MarketplaceController` masih menggunakan klausa SQL `LIKE '%keyword%'` dengan pengurutan mutlak berdasarkan tanggal pembuatan (`latest()`). Metode ini tidak memanfaatkan indeks pembalik (*inverted index*), sehingga mengakibatkan *full table scan* dengan latensi kueri yang memburuk secara signifikan saat volume data jasa membesar. Selain itu, perhitungan geolokasi *Haversine Formula* dieksekusi secara mentah ke seluruh baris tabel jasa tanpa eliminasi awal koordinat di luar jangkauan (*bounding box*), yang menyebabkan lonjakan beban CPU basis data. Sistem juga belum memiliki formula pembobotan terpadu yang memadukan relevansi teks, jarak fisik pengguna, dan rekam jejak kepuasan pelanggan (*rating & review*).
2. **Ketergantungan Rekonsiliasi Manual pada Transaksi Finansial:** Integrasi gerbang pembayaran saat ini hanya menampung dana bruto pelanggan ke satu rekening penampungan utama platform (*single merchant*). Akibatnya, pengelola platform harus menghitung potongan komisi admin dan melakukan transfer manual satu per satu ke rekening masing-masing mitra penyedia jasa setelah pekerjaan tuntas. Skema manual ini menimbulkan risiko keterlambatan pencairan dana, rawan kekeliruan nominal transfer, tidak akuntabel untuk audit berkala, serta menghambat pertumbuhan platform dalam menangani transaksi dalam skala besar.

Berdasarkan kondisi tersebut, diperlukan pengembangan dan penyempurnaan menyeluruh melalui Proyek 3 dengan fokus pada **"Optimalisasi Algoritma Pencarian Geospasial Multi-Kriteria dan Implementasi Split Payment Midtrans pada Website FindServices"** guna menghadirkan sistem yang berkinerja tinggi, relevan, mandiri secara finansial, dan aman.

### 1.2 Identifikasi Masalah
Berdasarkan latar belakang di atas, masalah utama yang diidentifikasi adalah sebagai berikut:
1. Kueri pencarian teks pada sistem berjalan masih menggunakan pencocokan parsial SQL `LIKE` tanpa *relevance scoring*, mengakibatkan *full table scan* dan waktu respons kueri melambat seiring bertambahnya data.
2. Perhitungan jarak geolokasi *Haversine Formula* dieksekusi secara mentah pada seluruh entri basis data tanpa mekanisme penyaringan koordinat awal (*spatial pre-filtering*), membebani kinerja komputasi server.
3. Belum tersedianya algoritma pemeringkatan terpadu yang menggabungkan faktor relevansi kata kunci, kedekatan jarak fisik, dan kualitas ulasan mitra secara objektif.
4. Alur pembayaran pelanggan masih terpusat pada rekening tunggal penampung (*single merchant*), mengharuskan perhitungan komisi platform dan pencairan dana bersih ke rekening mitra dikerjakan secara manual oleh admin.
5. Adanya risiko kesalahan manusia (*human error*), keterlambatan *settlement* dana bagi mitra penyedia jasa, dan belum adanya audit log pencatatan transaksi *disbursement* otomatis.

### 1.3 Rumusan Masalah
Rumusan masalah yang akan diselesaikan melalui pengerjaan proyek ini adalah:
1. Bagaimana mengoptimalkan algoritma pencarian teks dan komputasi spasial *Haversine Formula* menggunakan teknik *Bounding Box Pre-Filtering* pada basis data *FindServices* agar menghasilkan latensi kueri yang lebih efisien?
2. Bagaimana merancang dan menerapkan algoritma *Multi-Criteria Weighted Ranking* yang mengintegrasikan relevansi teks, kedekatan jarak, dan reputasi rating jasa secara adil dan objektif?
3. Bagaimana merancang dan mengimplementasikan mekanisme *split payment* otomatis terintegrasi API Midtrans Snap (*escrow hold*) dan Midtrans Iris (*automated disbursement*) untuk memisahkan komisi platform dan hak pendapatan mitra secara mandiri?
4. Bagaimana menguji fungsionalitas sistem, efisiensi waktu respon kueri, dan keandalan keamanan transaksi pembayaran pada sistem *FindServices*?

### 1.4 Tujuan
Tujuan yang ingin dicapai melalui proyek ini adalah:
1. Mengembangkan teknik optimasi pencarian teks (*Full-Text Search*) dan komputasi spasial (*Bounding Box Haversine*) guna memangkas waktu eksekusi kueri pada basis data *FindServices*.
2. Merumuskan dan menerapkan algoritma perankingan hibrida multi-kriteria (*Multi-Criteria Weighted Ranking*) berbasis relevansi kata kunci, jarak kedekatan, dan ulasan rating Bayes (*Bayesian weighted rating*).
3. Mengembangkan arsitektur dan mengintegrasikan modul *split payment* otomatis menggunakan Midtrans Snap untuk penampungan dana (*escrow*) dan Midtrans Iris API untuk pencairan otomatis dana mitra saat pesanan tuntas dikerjakan.
4. Mengevaluasi keandalan fungsional melalui *Black-Box Testing*, perbandingan latensi kueri (*performance benchmarking*), dan pengujian integritas keamanan *webhook callback* (*SHA-512 signature*).

### 1.5 Manfaat
Manfaat yang diharapkan dari pengembangan proyek ini mencakup:
- **Bagi Pengguna (Pelanggan dan Mitra Jasa):** Pelanggan memperoleh hasil pencarian jasa yang cepat, akurat, dan sesuai lokasi terdekat dengan jaminan keamanan pembayaran (*escrow*). Bagi mitra penyedia jasa, algoritma perankingan memberikan peluang pemesanan yang adil sesuai reputasi kerja, serta kepastian pencairan pendapatan secara otomatis dan tepat waktu langsung ke rekening mereka.
- **Bagi Pengelola/Organisasi (*Admin FindServices*):** Mengeliminasi pekerjaan operasional rekonsiliasi manual dan transfer perbankan individu, menjamin komisi platform tercatat otomatis dan transparan, serta menghemat beban komputasi server.
- **Bagi Mahasiswa (Pengembangan Kompetensi):** Menerapkan kompetensi rekayasa perangkat lunak secara komprehensif, mulai dari audit sistem, perancangan arsitektur modern (*clean architecture*), optimasi kueri basis data relasional, pemodelan matematis algoritma perankingan, integrasi *financial technology (FinTech gateway)*, hingga pengujian perangkat lunak standar industri.

### 1.6 Batasan Proyek
Ruang lingkup dan batasan dalam pengerjaan Proyek 3 ini adalah:
1. Aplikasi dikembangkan berbasis web dengan fondasi teknologi PHP 8.2+, Laravel 12, Inertia.js, Vue.js 3, Tailwind CSS, MySQL 8.0, dan Laravel Reverb untuk WebSocket *real-time*.
2. Optimasi algoritma dibatasi pada penerapan *MySQL Full-Text Search* (mode *Natural Language*), teknik pembatasan koordinat *Bounding Box Pre-Filtering* sebelum eksekusi *Haversine Formula*, dan skema pembobotan kombinasi linier (*Multi-Criteria Weighted Ranking*).
3. Integrasi transaksi pembayaran menggunakan *Midtrans Sandbox Environment*, mencakup Midtrans Snap untuk penampungan pembayaran dan Midtrans Iris API untuk eksekusi transfer pencairan otomatis (*disbursement*) ke rekening bank/e-wallet mitra saat status booking diubah menjadi `completed`.
4. Pengujian sistem dilakukan pada lingkungan lokal/server pengujian mencakup *Black-Box Testing*, pengukuran perbandingan waktu eksekusi kueri (*execution time latency*), dan validasi keamanan *webhook* (*SHA-512 Signature Hash*). Aplikasi *mobile native* dan integrasi sistem perpajakan di luar ruang lingkup proyek ini.

---

## BAB II. ANALISIS KEBUTUHAN

### 2.1 Metode Pengumpulan Kebutuhan
Kebutuhan sistem dianalisis dan dihimpun melalui metode berikut:
1. **Observasi Teknis dan Profiling Kueri Eksisting (Oktober 2026):** Melakukan audit kinerja pada repositori `FindServices`, khususnya berkas `SearchController` dan `MarketplaceController`. Ditemukan bahwa pencarian `LIKE '%keyword%'` dan pemanggilan trigonometri tanpa indeks spasial menghasilkan waktu kueri rata-rata yang meningkat drastis seiring bertambahnya baris data simulasi. Selain itu, ditinjau alur pencairan dana pada tabel `bookings` dan `payments` yang belum memiliki relasi ke entitas pencairan (*disbursement*).
2. **Studi Dokumen dan Referensi Teknis:** Menganalisis dokumentasi resmi *Midtrans Core API*, *Midtrans Snap*, dan *Midtrans Iris Disbursement Service API Specification* (2025/2026), manual MySQL 8.0 terkait *Inverted Index Full-Text Search*, serta literatur ilmiah mengenai formula geospasial *Haversine* dan *Multi-Criteria Decision Making (MCDM)*.
3. **Analisis Kebutuhan Pengguna (Wawancara Terbatas):** Mengidentifikasi harapan pengguna jasa dan penyedia jasa perbaikan lokal di lingkungan perkotaan/kampus terkait transparansi biaya, kemudahan menemukan teknisi terdekat dalam radius tertentu, dan kepastian pembayaran jasa tanpa potongan tidak wajar.

### 2.2 Pemangku Kepentingan dan Pengguna

| Pengguna/Pihak | Kebutuhan Utama | Bukti/Sumber |
| :--- | :--- | :--- |
| **Pelanggan (*Customer*)** | Menemukan jasa terdekat dengan cepat, melihat rekomendasi berperingkat tinggi, melakukan pembayaran aman via QRIS/VA/E-Wallet, dan mengonfirmasi pekerjaan selesai. | Wawancara calon pengguna jasa & observasi alur transaksi marketplace. |
| **Penyedia Jasa (*Service Provider / Mitra*)** | Mendaftarkan profil jasa dan titik koordinat kerja, mengelola nomor rekening bank pencairan, menerima konfirmasi booking, dan menerima transfer hasil kerja secara otomatis. | Wawancara teknisi jasa mandiri & audit proses bisnis penyedia jasa. |
| **Administrator Platform** | Menetapkan persentase komisi platform, memantau riwayat log transaksi Midtrans Snap & Iris, mengawasi status sengketa, dan mengelola direktori jasa. | Observasi operasional sistem FindServices eksisting. |

### 2.3 Kebutuhan Fungsional

| Kode | Kebutuhan Fungsional | Prioritas |
| :---: | :--- | :---: |
| **F-01** | Sistem dapat melakukan pencarian teks berbasis *Full-Text Search* pada judul dan deskripsi jasa untuk menghitung skor relevansi kata kunci. | Tinggi |
| **F-02** | Sistem dapat melakukan penyaringan awal koordinat (*Bounding Box Pre-Filtering*) sebelum menghitung jarak riil menggunakan *Haversine Formula*. | Tinggi |
| **F-03** | Sistem dapat mengurutkan rekomendasi jasa menggunakan model *Multi-Criteria Weighted Ranking* (gabungan relevansi kata kunci, kedekatan jarak, dan rating Bayes). | Tinggi |
| **F-04** | Sistem dapat memfasilitasi pembuatan transaksi pembayaran pelanggan melalui *Midtrans Snap API* dan menahan dana dalam status *escrow*. | Tinggi |
| **F-05** | Sistem dapat menerima dan memvalidasi notifikasi *webhook* Midtrans Snap dengan verifikasi tanda tangan digital *SHA-512* untuk mengubah status booking menjadi `paid`. | Tinggi |
| **F-06** | Sistem dapat mengeksekusi pencairan dana otomatis (*auto-disbursement*) via *Midtrans Iris API* ke rekening mitra ketika pesanan berstatus `completed`. | Tinggi |
| **F-07** | Sistem dapat memisahkan dan membukukan potongan komisi platform (*platform fee*) dan pendapatan bersih mitra secara otomatis dalam log finansial. | Tinggi |
| **F-08** | Mitra penyedia jasa dapat mendaftarkan, memperbarui, dan memvalidasi informasi rekening bank atau e-wallet tujuan pencairan dana. | Sedang |
| **F-09** | Sistem dapat mengirimkan notifikasi *real-time* status booking dan pencairan dana menggunakan *Laravel Reverb (WebSocket)*. | Sedang |
| **F-10** | Administrator dapat melihat rekapitulasi transaksi, status *disbursement*, dan laporan pendapatan komisi platform. | Sedang |

### 2.4 Kebutuhan Nonfungsional

| Aspek | Kebutuhan / Target |
| :--- | :--- |
| **Usability** | Antarmuka responsif berbasis Inertia.js dan Tailwind CSS, formulir checkout yang intuitif, serta kejelasan informasi status booking dan pencairan dana. |
| **Keamanan** | Validasi input menyeluruh, autentikasi berbasis sesi terenkripsi, verifikasi *Signature Key SHA-512* pada setiap callback Midtrans, serta mekanisme *idempotency* untuk mencegah pencairan ganda (*double payout*). |
| **Kinerja / Keandalan** | Peningkatan efisiensi waktu eksekusi kueri pencarian sebesar $\ge 50\%$ dibandingkan kueri SQL `LIKE` eksisting; waktu respons kueri pencarian rata-rata $< 500\text{ ms}$; penanganan transaksi basis data bersifat *ACID compliant*. |
| **Pemeliharaan** | Arsitektur kode terstruktur mengikuti standar PSR-12 pada Laravel, modularitas komponen pada Vue.js 3, dokumentasi API, dan pengelolaan repositori Git terstruktur. |

### 2.5 Kriteria Keberhasilan

| Kriteria | Target Terukur | Cara Verifikasi |
| :--- | :--- | :--- |
| **Fungsi Inti** | Seluruh skenario pengujian fungsional kritis (pencarian, perankingan, pembayaran Snap, dan pencairan Iris) berstatus 100% lulus (*pass*). | *Black-Box Testing* dan pengujian skenario alur transaksi. |
| **Optimasi Algoritma** | Reduksi waktu eksekusi kueri (*query latency*) mencapai minimal 50% lebih cepat pada dataset uji dibanding metode konvensional (`LIKE` + raw Haversine). | Pengujian *benchmarking* latensi kueri (*Execution Time Benchmark*). |
| **Alur End-to-End** | Pembayaran pelanggan berhasil tertampung (*escrow*), status pesanan diperbarui otomatis, dan dana bersih tertransfer ke mitra via simulasi Midtrans Iris saat pesanan selesai. | Pengujian simulasi end-to-end pada *Midtrans Sandbox & Iris Engine*. |
| **Dokumentasi & Kontribusi** | Tersedia berkas `README.md`, panduan konfigurasi Midtrans, kamus basis data, serta riwayat *commit* Git individual yang konsisten dan dapat ditelusuri. | Pemeriksaan repositori Git dan dokumen laporan akhir Proyek 3. |

---

## BAB III. RANCANGAN SOLUSI

### 3.1 Gambaran Solusi
Solusi yang dibangun pada *FindServices* mengintegrasikan sisi penemuan jasa (*service discovery*) dan pemrosesan finansial (*financial settlement*) menjadi satu ekosistem terpadu:
1. **Alur Penemuan Jasa:** Pelanggan memasukkan kata kunci jasa dan mengaktifkan koordinat lokasi/radius pencarian. Sistem pertama-tama menerapkan *Bounding Box Pre-Filtering* pada basis data untuk menyaring penyedia jasa di luar radius batas kotak, dilanjutkan dengan kalkulasi jarak presisi menggunakan *Haversine Formula*. Bersamaan dengan itu, kueri *Full-Text Search* menghitung skor relevansi dokumen. Ketiga faktor (relevansi kata kunci, kedekatan jarak, dan ulasan rating Bayes) dikombinasikan melalui fungsi skor berbobot (*Multi-Criteria Weighted Ranking*), sehingga daftar jasa disajikan secara terurut dari yang paling optimal.
2. **Alur Transaksi Split Payment:** Pelanggan memilih jasa dan menyepakati rincian biaya. Sistem menghasilkan *Snap Token* melalui Midtrans Snap API. Pelanggan menyelesaikan pembayaran melalui kanal digital (QRIS/VA/E-Wallet). Midtrans mengirimkan notifikasi *webhook* yang diverifikasi tanda tangan digitalnya (*SHA-512*); jika valid, status pesanan berubah menjadi `paid` dan dana ditahan dalam skema *escrow platform*. Setelah pekerjaan selesai dan dikonfirmasi oleh pelanggan (status `completed`), sistem secara otomatis mengeksekusi *API Call* ke Midtrans Iris untuk mentransfer hak bersih mitra ke rekening bank terdaftar, sementara komisi platform dibukukan langsung ke saldo keuntungan platform tanpa campur tangan manual admin.

### 3.2 Arsitektur Sistem
Arsitektur sistem dibangun di atas pola *Modern Monolithic* berbasis Laravel dan Inertia.js yang terhubung dengan layanan gerbang pembayaran eksternal:

```mermaid
flowchart TD
    subgraph ClientLayer ["Client / Presentation Layer"]
        A[Browser / Pengguna: Vue.js 3 + Inertia.js + Tailwind CSS]
    end

    subgraph AppLayer ["Application & Business Logic Layer (Laravel 12)"]
        B[Routing & Inertia Middleware]
        C[Search & Ranking Service Engine]
        D[Booking & Order State Machine]
        E[Payment & Webhook Controller]
        F[Disbursement Service: Midtrans Iris Client]
        G[Laravel Reverb WebSocket Server]
    end

    subgraph DataLayer ["Data Storage Layer (MySQL 8.0)"]
        H[(Users & Provider Bank Accounts)]
        I[(Services with Full-Text & Spatial Index)]
        J[(Bookings, Payments & Disbursement Logs)]
    end

    subgraph ExternalServices ["External Services"]
        K[Midtrans Snap Gateway API: Escrow]
        L[Midtrans Iris Disbursement API: Payout]
    end

    A <-->|HTTP / Inertia Requests| B
    A <-->|WebSocket Real-time Events| G
    B --> C
    B --> D
    B --> E
    C <-->|Query Full-Text + Bounding Box| I
    D <-->|CRUD Status Booking| J
    E <-->|Verifikasi SHA-512 Signature| J
    E <-->|Request Token / Webhook| K
    D -->|Trigger on Completed| F
    F <-->|API Payout Request| L
    F <-->|Log Payout Record| J
```

**Tabel Komponen Arsitektur:**

| Komponen | Peran dan Tanggung Jawab |
| :--- | :--- |
| **Antarmuka Web (Vue.js 3 / Inertia.js)** | Menyediakan pengalaman antarmuka reaktif untuk pencarian jasa, filter lokasi, detail layanan, interaksi pembayaran Snap, serta dashboard status pesanan dan saldo. |
| **Backend Framework (Laravel 12)** | Mengelola autentikasi pengguna, otorisasi per-peran, perutean aplikasi, orkestrasi transaksi basis data, *event queue worker*, dan penjadwalan proses. |
| **Algoritma Service Engine** | Menjalankan logika *Bounding Box*, penghitungan jarak *Haversine*, skoring *Full-Text Search*, dan pembobotan *Multi-Criteria Ranking*. |
| **Payment & Disbursement Engine** | Mengelola pembuatan token Midtrans Snap, validasi notifikasi *webhook callback* berbasis *SHA-512*, dan eksekusi pencairan otomatis via *Midtrans Iris API*. |
| **Basis Data Relasional (MySQL 8.0)** | Menyimpan data terstruktur dengan indeks komposit, indeks *Full-Text*, koordinat geolokasi, serta mencatat rekonsiliasi keuangan transaksi. |
| **Laravel Reverb (WebSocket)** | Mengirimkan pembaruan status pemesanan dan notifikasi keberhasilan pembayaran/pencairan dana ke antarmuka klien secara waktu-nyata. |

### 3.3 Rancangan Proses

#### 3.3.1 Diagram Alur Transaksi Split Payment (Escrow-to-Disbursement)
Alur transaksi pembayaran terpisah dan pencairan dana dirancang sebagai berikut:

```mermaid
sequenceDiagram
    autonumber
    actor Pelanggan as Pelanggan (Customer)
    participant Sistem as Sistem FindServices
    participant MidtransSnap as Midtrans Snap Gateway
    participant MidtransIris as Midtrans Iris API
    actor Mitra as Mitra Penyedia Jasa

    Pelanggan->>Sistem: Checkout Pesanan Jasa
    Sistem->>MidtransSnap: Request Snap Token (Gross Amount)
    MidtransSnap-->>Sistem: Return Snap Token & Redirect URL
    Sistem-->>Pelanggan: Tampilkan Antarmuka Pembayaran Snap
    Pelanggan->>MidtransSnap: Selesaikan Pembayaran (QRIS/VA)
    MidtransSnap->>Sistem: Webhook Callback (Settlement Notification)
    Sistem->>Sistem: Verifikasi SHA-512 Signature Hash
    Note over Sistem: Status Booking = 'paid'<br/>Dana ditahan (Escrow Hold)
    Sistem-->>Mitra: Notifikasi Pesanan Dibayar & Mulai Dikerjakan
    Mitra->>Pelanggan: Melaksanakan Pekerjaan Jasa
    Pelanggan->>Sistem: Konfirmasi Pekerjaan Selesai (Status: 'completed')
    Sistem->>Sistem: Hitung Bagi Hasil (Gross - Fee Platform)
    Sistem->>MidtransIris: Request Payout / Create Payout API
    MidtransIris-->>Sistem: Payout Queued / Processed
    MidtransIris->>Mitra: Transfer Dana Bersih ke Rekening Mitra
    MidtransIris->>Sistem: Webhook / Callback Iris (Status: Success)
    Sistem->>Sistem: Update Disbursement Log (Status: 'transferred')
    Sistem-->>Mitra: Notifikasi Saldo Dana Diterima
```

#### 3.3.2 Diagram Aktivitas Pencarian dan Pemeringkatan Jasa
Proses pencarian dan evaluasi skor multi-kriteria:

```mermaid
flowchart TD
    Start([Pengguna Memasukkan Kata Kunci & Koordinat Lokasi]) --> Step1[Hitung Selisih Koordinat Bounding Box: Delta Lat & Delta Lon]
    Step1 --> Step2[Eksekusi SQL Kueri: Filter Koordinat Berada di Dalam Bounding Box]
    Step2 --> Step3[Hitung Jarak Riil Menggunakan Haversine Formula]
    Step3 --> Step4[Eliminasi Jasa dengan Jarak > Radius Maksimum]
    Step4 --> Step5[Hitung Skor Relevansi Teks MATCH AGAINST Full-Text Search]
    Step5 --> Step6[Hitung Skor Reputasi Rating Bayes]
    Step6 --> Step7[Kombinasi Linier Terbobot Multi-Criteria: W1*Teks + W2*Jarak + W3*Rating]
    Step7 --> Step8[Urutkan Jasa Berdasarkan Skor Akhir Tertinggi]
    Step8 --> Finish([Sajikan Daftar Rekomendasi Jasa ke Pengguna])
```

### 3.4 Rancangan Basis Data
Rancangan basis data mencakup struktur entitas utama yang saling berelasi untuk mendukung penyimpanan spasial, perankingan, dan log *split payment*:

```mermaid
erDiagram
    USERS ||--o{ SERVICES : provides
    USERS ||--o{ BOOKINGS : orders
    USERS ||--o{ DISBURSEMENTS : receives
    SERVICES ||--o{ BOOKINGS : booked_in
    SERVICES ||--o{ REVIEWS : rated_in
    BOOKINGS ||--|| PAYMENTS : settled_by
    BOOKINGS ||--o| DISBURSEMENTS : triggers

    USERS {
        bigint id PK
        string name
        string email
        string role "customer | provider | admin"
        string bank_name "BCA | Mandiri | BRI | etc"
        string bank_account_number
        string bank_account_holder
        decimal latitude
        decimal longitude
    }

    SERVICES {
        bigint id PK
        bigint user_id FK
        string title
        text description
        decimal price
        decimal latitude
        decimal longitude
        decimal avg_rating
        int total_reviews
    }

    BOOKINGS {
        bigint id PK
        bigint customer_id FK
        bigint service_id FK
        string booking_code
        decimal deal_price
        string status "pending | paid | in_progress | completed | cancelled"
    }

    PAYMENTS {
        bigint id PK
        bigint booking_id FK
        string snap_order_id UK
        decimal gross_amount
        string payment_type
        string transaction_status "pending | settlement | expire | cancel"
        timestamp paid_at
    }

    DISBURSEMENTS {
        bigint id PK
        bigint booking_id FK
        bigint provider_id FK
        string iris_reference_no UK
        decimal provider_amount
        decimal platform_fee
        string status "pending | processing | completed | failed"
        timestamp disbursed_at
    }

    REVIEWS {
        bigint id PK
        bigint service_id FK
        bigint user_id FK
        int rating "1 to 5"
        text comment
    }
```

**Kamus Data Entitas Kunci:**
1. **`services`**: Menyimpan informasi jasa dengan indeks komposit `FULLTEXT(title, description)` dan indeks spasial pada kolom `(latitude, longitude)` untuk mempercepat kueri *bounding box*.
2. **`payments`**: Menyimpan token Midtrans Snap, status transaksi pembayaran konsumen, dan waktu pelunasan (*settlement*).
3. **`disbursements`**: Mencatat rincian *split payment*, memisahkan `provider_amount` (pendapatan bersih mitra) dan `platform_fee` (pendapatan platform), serta merekam ID referensi dari Midtrans Iris API.

### 3.5 Rancangan UI/UX
Rancangan antarmuka berorientasi pada kemudahan navigasi dan transparansi transaksi:
1. **Halaman Pencarian dan Rekomendasi Jasa:**
   - Bilah pencarian kata kunci terpadu dengan pendeteksi lokasi otomatis (*Geolocation API*) dan pengatur radius interaktif (1–25 km).
   - Kartu katalog jasa menyajikan label jarak riil (misal: "1.2 km dari Anda"), rating berbobot bintang, ulasan, serta indikator harga yang jelas.
2. **Halaman Detail Booking & Transaksi:**
   - Menampilkan rincian transparansi biaya (biaya jasa, biaya penanganan/admin, total bayar).
   - Tombol "Bayar Sekarang" yang memunculkan *Pop-up Midtrans Snap* tanpa meninggalkan halaman utama.
3. **Halaman Manajemen Status & Dashboard Mitra:**
   - Indikator status tahapan pekerjaan dengan pembaruan *real-time*: `Menunggu Pembayaran` $\rightarrow$ `Dibayar (Escrow)` $\rightarrow$ `Sedang Dikerjakan` $\rightarrow$ `Selesai` $\rightarrow$ `Dana Dicairkan`.
   - Modul pengaturan rekening bank mitra untuk memastikan data nomor rekening dan nama pemilik terdaftar secara valid sebelum pencairan diproses.

### 3.6 Teknologi yang Digunakan

| Lapisan / Komponen | Pilihan Teknologi | Alasan Pemilihan |
| :--- | :--- | :--- |
| **Bahasa Pemrograman** | PHP 8.2+ & JavaScript (ES6+) | Standar modern dengan fitur *type-hinting*, performa tinggi melalui OPcache, dan kompatibilitas penuh dengan ekosistem Laravel. |
| **Backend Framework** | Laravel 12 | Menyediakan keamanan bawaan (*CSRF, Eloquent ORM, Database Transactions*), antrean *asynchronous job*, dan integrasi ekosistem yang matang. |
| **Frontend Framework** | Inertia.js & Vue.js 3 | Menghadirkan *Single Page Application (SPA)* yang reaktif tanpa overhead pembuatan REST API terpisah (*Modern Monolith*). |
| **Styling CSS** | Tailwind CSS | Framework *utility-first* yang efisien, memudahkan perancangan antarmuka responsif dan konsisten. |
| **Basis Data** | MySQL 8.0+ | Mendukung *Inverted Index Full-Text Search*, pengindeksan koordinat numerik, dan manajemen transaksi *ACID* yang andal untuk data finansial. |
| **Gerbang Pembayaran** | Midtrans Snap API | Infrastruktur *payment gateway* terlisensi di Indonesia dengan dukungan berbagai metode pembayaran digital dan skema penampungan aman (*escrow*). |
| **Mesin Pencairan Dana** | Midtrans Iris API | Solusi resmi *automated disbursement* untuk transfer dana *host-to-host* langsung ke ratusan bank dan *e-wallet* di Indonesia. |
| **WebSocket Engine** | Laravel Reverb | Server WebSocket mandiri berperforma tinggi yang terintegrasi mulus dengan event-broadcasting Laravel untuk pembaruan *real-time*. |
| **Version Control** | Git & GitHub | Menjamin pencatatan riwayat kode, pelacakan kontribusi individu, dan integrasi berkelanjutan. |

### 3.7 AI / Analisis Data dan Formulasi Algoritma
Pada proyek ini, diterapkan pemodelan algoritma optimasi pencarian geospasial dan perankingan multi-kriteria:

1. **Optimasi Bounding Box Geospasial:**  
   Menghindari perhitungan trigonometri pada seluruh baris data dengan menghitung batas koordinat persegi berdasarkan radius maksimum pencarian ($r$ km) dan radius bumi ($R \approx 6.371\text{ km}$):
   $$\Delta \text{lat} = \frac{r}{R} \times \frac{180}{\pi}$$
   $$\Delta \text{lon} = \frac{r}{R \cdot \cos\left(\text{lat}_{\text{user}} \times \frac{\pi}{180}\right)} \times \frac{180}{\pi}$$
   Kueri awal SQL menyaring hanya data yang berada pada interval:
   $$\text{latitude} \in [\text{lat}_{\text{user}} - \Delta \text{lat}, \text{lat}_{\text{user}} + \Delta \text{lat}] \quad \text{dan} \quad \text{longitude} \in [\text{lon}_{\text{user}} - \Delta \text{lon}, \text{lon}_{\text{user}} + \Delta \text{lon}]$$

2. **Perhitungan Jarak Presisi (Haversine Formula):**  
   Dijalankan hanya pada entitas yang lolos saringan *Bounding Box*:
   $$a = \sin^2\left(\frac{\Delta \varphi}{2}\right) + \cos(\varphi_1) \cdot \cos(\varphi_2) \cdot \sin^2\left(\frac{\Delta \lambda}{2}\right)$$
   $$d = 2 \cdot R \cdot \text{atan2}\left(\sqrt{a}, \sqrt{1 - a}\right)$$

3. **Skor Relevansi Teks (Full-Text Search Relevance):**  
   Menggunakan fungsi bawaan `MATCH(title, description) AGAINST(? IN NATURAL LANGUAGE MODE)` yang menghasilkan skor relevansi kontinu berbasis *TF-IDF*, dinormalisasi ke rentang $[0, 1]$:
   $$S_{\text{teks}} = \frac{\text{Score}_{\text{FTS}}}{\text{Score}_{\text{max}}}$$

4. **Skor Reputasi Rating Bayes (Bayesian Weighted Rating):**  
   Mencegah distorsi layanan baru dengan 1 ulasan bernilai 5 mengalahkan layanan berperingkat 4.8 dengan ratusan ulasan:
   $$S_{\text{rating}} = \frac{v}{v + m} \cdot R_s + \frac{m}{v + m} \cdot C$$
   Di mana $v$ adalah jumlah ulasan jasa, $m$ adalah ambang batas minimum ulasan (misal $m=3$), $R_s$ adalah rata-rata ulasan jasa bersangkutan, dan $C$ adalah rata-rata ulasan global seluruh jasa.

5. **Kombinasi Linier Terbobot (Multi-Criteria Weighted Ranking):**  
   Skor akhir ($S_{\text{akhir}}$) ditentukan melalui kombinasi tiga dimensi:
   $$S_{\text{akhir}} = (w_1 \cdot S_{\text{teks}}) + \left(w_2 \cdot \max\left(0, 1 - \frac{d}{r_{\text{max}}}\right)\right) + \left(w_3 \cdot \frac{S_{\text{rating}}}{5.0}\right)$$
   Dengan ketetapan bobot normalisasi: $w_1 + w_2 + w_3 = 1.0$ (misalnya $w_1 = 0.40$, $w_2 = 0.35$, $w_3 = 0.25$).

---

## BAB IV. METODE PENGEMBANGAN DAN PENGUJIAN

### 4.1 Metode Pengembangan
Pengembangan sistem menggunakan pendekatan **Agile Development (Scrum Framework)** yang adaptif dan iteratif. Metode ini dipilih karena memungkinkan penguraian fitur ke dalam siklus kerja terfokus (*sprint*), evaluasi rutin, serta penyesuaian fleksibel terhadap integrasi API pihak ketiga (*Midtrans*) yang memiliki dependensi eksternal.

Tahapan pengembangan mencakup:
1. **Analisis dan Audit Kebutuhan:** Mengidentifikasi kekurangan sistem eksisting, menganalisis struktur kueri `SearchController`, menguji *baseline latency*, dan merancang pemetaan skema tabel baru.
2. **Perancangan Arsitektur dan Skema:** Merancang relasi tabel `disbursements`, indeks *Full-Text*, serta memodelkan fungsi matematis pembobotan algoritma.
3. **Sprint 1 (Optimasi Algoritma dan Pencarian):** Menerapkan indeks *Full-Text*, implementasi logika *Bounding Box* dan *Haversine*, serta menyusun *service class* perankingan multi-kriteria.
4. **Sprint 2 (Implementasi Split Payment Midtrans):** Membangun integrasi *Midtrans Snap* (aliran *escrow*), mengonfigurasi *Midtrans Iris API Client*, menangani *webhook security* (*SHA-512*), serta otomatisasi pencairan dana saat pesanan tuntas.
5. **Pengujian dan Perbaikan:** Menjalankan pengujian fungsional *Black-Box*, *benchmarking* latensi respons kueri, dan validasi transaksi pada *sandbox*.
6. **Dokumentasi dan Finalisasi:** Menyusun panduan teknis, dokumentasi kode, dan laporan Proyek 3.

### 4.2 Rencana Pengujian

| ID | Fitur / Skenario Pengujian | Data Uji | Hasil yang Diharapkan |
| :---: | :--- | :--- | :--- |
| **T-01** | Pencarian jasa berbasis kata kunci (*Full-Text Search*) | Kata kunci relevan: `"servis ac"`, `"teknisi laptop"` | Sistem menampilkan daftar jasa yang mengandung kata kunci dengan urutan relevansi tertinggi. |
| **T-02** | Penyaringan radius geolokasi (*Bounding Box + Haversine*) | Koordinat pengguna (Bandung), radius: 5 km | Sistem hanya mengembalikan jasa yang berada di dalam radius 5 km dan menolak jasa di luar batas. |
| **T-03** | Perankingan multi-kriteria (*Multi-Criteria Ranking*) | Variasi kata kunci, jarak 1–10 km, dan variasi rating ulasan | Daftar jasa tersusun secara objektif sesuai skor gabungan tertinggi (*Weighted Score*). |
| **T-04** | Inisiasi transaksi pembayaran *Midtrans Snap* | Data booking valid, metode QRIS / Virtual Account | Sistem berhasil menghasilkan *Snap Token* dan antarmuka pembayaran muncul dengan nominal sesuai. |
| **T-05** | Penerimaan notifikasi webhook pembayaran lunas | Callback JSON dari Midtrans dengan status `settlement` | Sistem memvalidasi *SHA-512 Signature*, mengubah status booking menjadi `paid`, dan menahan dana (*escrow*). |
| **T-06** | Penolakan webhook palsu / manipulasi data | Callback JSON dengan *Signature Key* tidak valid | Sistem menolak permintaan callback dengan kode HTTP 403/400 dan tidak memperbarui status pembayaran. |
| **T-07** | Eksekusi pencairan otomatis (*Midtrans Iris Disbursement*) | Perubahan status booking menjadi `completed` | Sistem secara otomatis memicu transfer dana hak mitra via API Iris dan mencatat log referensi sukses. |
| **T-08** | Pemisahan komisi platform (*Split Payment Calculation*) | Nilai transaksi Rp100.000 dengan biaya komisi 10% | Rekening mitra menerima Rp90.000 dan saldo platform mencatat komisi Rp10.000 secara akurat. |

**Metode Evaluasi Tambahan:**
- **Evaluasi Kinerja Algoritma (Benchmarking Latensi Kueri):** Mengukur perbandingan waktu eksekusi kueri (*Execution Time* dalam milidetik) antara kueri lama (`LIKE` + raw *Haversine*) versus kueri teroptimasi (*Indexed Full-Text + Bounding Box*) menggunakan dataset simulasi (1.000 hingga 10.000 entri jasa).
- **Evaluasi Keamanan & Keandalan Transaksi:** Menguji mekanisme *idempotency* untuk memastikan panggilan *webhook* berulang tidak menyebabkan pencairan dana ganda (*double payout*).

---

## BAB V. RENCANA KERJA

Rencana kerja pengembangan Proyek 3 dialokasikan dalam 16 minggu kerja (1 semester akademik) dengan rincian jadwal sebagai berikut:

| Minggu / Periode | Aktivitas Kerja | Luaran / Milestone |
| :---: | :--- | :--- |
| **Minggu 1–2** | Observasi, audit performa kueri eksisting, studi literatur API Midtrans, dan penyusunan proposal Proyek 3. | Dokumen proposal disetujui & data *baseline latency* awal. |
| **Minggu 3–4** | Analisis spesifikasi kebutuhan (SRS), perancangan diagram UML/alur sistem, rancangan ERD, dan formulasi matematis algoritma. | Dokumen rancangan arsitektur, kamus data basis data, dan rumus perankingan disetujui. |
| **Minggu 5–8** | **Implementasi Sprint 1:** Pembuatan indeks *Full-Text*, logika *Bounding Box*, formula jarak *Haversine*, dan *service engine* perankingan multi-kriteria. | Modul pencarian dan perankingan teroptimasi berfungsi pada antarmuka web. |
| **Minggu 9–12** | **Implementasi Sprint 2:** Integrasi Midtrans Snap (*escrow*), integrasi Midtrans Iris API (*disbursement*), penanganan *webhook security*, dan verifikasi rekening mitra. | Modul transaksi *split payment* otomatis terintegrasi penuh pada *environment sandbox*. |
| **Minggu 13–14** | **Pengujian Sistem:** Eksekusi *Black-Box Testing*, pengujian *benchmarking* latensi kueri, pengujian *idempotency webhook*, dan perbaikan *bug*. | Berkas laporan hasil pengujian dan matriks evaluasi performa sistem. |
| **Minggu 15–16** | Evaluasi hasil proyek, penyusunan dokumentasi teknis (`README.md`), finalisasi buku laporan akhir Proyek 3, dan persiapan sidang. | Produk perangkat lunak final siap rilis, draft laporan akhir, dan materi presentasi sidang. |

---

## BAB VI. RISIKO DAN MITIGASI

| Risiko yang Teridentifikasi | Dampak terhadap Proyek | Tindakan Mitigasi |
| :--- | :--- | :--- |
| **Keterbatasan akses atau perubahan spesifikasi Midtrans Iris API pada sandbox** | Alur pencairan dana otomatis tertunda atau mengalami kendala integrasi. | Menggunakan *Mock Service / API Simulator Endpoint* lokal yang mengadopsi standar respon resmi Midtrans Iris dan mempelajari dokumentasi SDK terbaru secara intensif. |
| **Peningkatan beban memori saat kueri Full-Text dan pembobotan dieksekusi bersamaan** | Latensi respons kueri melampaui ambang batas ideal saat data jasa bertambah banyak. | Menerapkan indeks komposit pada kolom pencarian, membatasi ukuran paginasi kueri (maksimal 15–20 item per request), dan mengoptimalkan fungsi *caching* kueri pada Laravel. |
| **Terjadinya kondisi pacu (*race condition*) atau pencairan ganda pada callback webhook** | Inkonsistensi data transaksi finansial dan kerugian saldo pada simulasi pencairan dana. | Menerapkan mekanisme penguncian baris basis data (*pessimistic locking* / `lockForUpdate`), verifikasi ketat *SHA-512 signature*, dan pencatatan *idempotency key* pada setiap transaksi. |
| **Keterlambatan penyelesaian implementasi fitur di antara sprint pengerjaan** | Waktu yang tersisa untuk pengujian menyeluruh dan penyusunan laporan akhir berkurang. | Memprioritaskan fitur inti (*Minimum Viable Product*) menggunakan metode skala prioritas MoSCoW, serta melakukan evaluasi progres mingguan secara disiplin. |

---

## BAB VII. PENUTUP

Proposal Proyek 3 ini merumuskan solusi komprehensif terhadap dua kendala utama yang dihadapi platform *marketplace* jasa *FindServices*, yakni inefisiensi kueri pencarian geospasial serta ketergantungan pada proses rekonsiliasi pembayaran manual. Melalui penerapan *Full-Text Search*, pemangkasan radius koordinat dengan *Bounding Box Pre-Filtering*, dan algoritma *Multi-Criteria Weighted Ranking*, sistem diharapkan mampu menyajikan rekomendasi jasa lokal yang presisi, cepat, dan objektif. Di samping itu, otomatisasi *split payment* menggunakan Midtrans Snap dan Midtrans Iris API mentransformasikan operasional platform menjadi mandiri (*hands-free*), transparan, dan terpercaya bagi mitra penyedia jasa maupun pelanggan.

Seluruh rangkaian perancangan, pengembangan modul, integrasi antarmuka, hingga pengujian performa akan dilaksanakan secara terstruktur dan penuh tanggung jawab individu dalam satu semester akademik. Luaran akhir proyek ini berupa website *FindServices* yang teruji, repositori kode yang terdokumentasi rapi, serta laporan akademik Proyek 3 yang siap dipertanggungjawabkan dalam sidang sarjana terapan di Program Studi DIV Teknik Informatika, Universitas Logistik dan Bisnis Internasional.

---

## DAFTAR PUSTAKA

1. Midtrans, "Midtrans Technical Documentation: Snap & Iris Disbursement API Integration Guide," PT Midtrans Indonesia, Jakarta, 2025. [Daring]. Tersedia: https://docs.midtrans.com/
2. Pratama, A. B., Hidayat, R., & Wulandari, S., "Analisis Performa Full-Text Search pada Basis Data Relasional untuk Pencarian Layanan Direktori Digital," *Jurnal Rekayasa Sistem dan Teknologi Informasi*, vol. 6, no. 3, pp. 412–419, 2022.
3. Santoso, D. & Rahardjo, E., "Optimalisasi Haversine Formula Menggunakan Teknik Bounding Box pada Sistem Layanan Berbasis Lokasi (LBS)," *Jurnal Komputasi dan Informatika*, vol. 9, no. 2, pp. 135–144, 2021.
4. Wibowo, T., Nugroho, A., & Lestari, M., "Penerapan Automated Escrow dan Split Payment Gateway pada Ekosistem Marketplace Jasa untuk Meningkatkan Kepercayaan Finansial," *Jurnal Teknologi Informasi dan Sistem Komputer*, vol. 11, no. 1, pp. 55–63, 2023.
5. MySQL Documentation Team, "MySQL 8.0 Reference Manual: Full-Text Search Functions & Spatial Indexes," Oracle Corporation, 2024. [Daring]. Tersedia: https://dev.mysql.com/doc/refman/8.0/en/
6. Otwell, T., "Laravel 12 Framework Documentation: Eloquent ORM, Queues, and Reverb WebSocket Architecture," Laravel LLC, 2025. [Daring]. Tersedia: https://laravel.com/docs/12.x
7. You, E., "Vue.js 3 The Progressive JavaScript Framework & Composition API Guide," 2024. [Daring]. Tersedia: https://vuejs.org/
8. Pressman, R. S. & Maxim, B. R., *Software Engineering: A Practitioner's Approach*, 9th ed., New York: McGraw-Hill Education, 2020.

---

## LAMPIRAN

### 1. Bukti Validasi Masalah dan Kebutuhan
*Tabel Hasil Pengujian Awal Profiling Kueri Eksisting (Oktober 2026):*

| Jenis Pengujian | Metode Kueri Eksisting | Waktu Eksekusi Rata-rata | Permasalahan yang Ditemukan |
| :--- | :--- | :---: | :--- |
| Pencarian Jasa (Dataset: 2.000 baris) | SQL `LIKE '%keyword%'` | $\pm 340\text{ ms}$ | *Full table scan*, tidak memanfaatkan indeks, tidak ada skor relevansi kata kunci. |
| Perhitungan Radius (Dataset: 2.000 baris) | *Raw Haversine* (tanpa filter kotak) | $\pm 520\text{ ms}$ | Beban CPU meningkat karena fungsi trigonometri dihitung pada seluruh baris tabel. |
| Pencairan Dana Mitra | Transfer Manual via Internet Banking | 1–2 hari kerja | Risiko kesalahan nominal, tidak ada bukti sistematis seketika, beban admin tinggi. |

### 2. Diagram Alur Use Case dan Activity Diagram
Sistem mencakup interaksi antara tiga aktor: Pelanggan, Mitra Penyedia Jasa, dan Administrator:
- Pelanggan berinteraksi dengan Use Case: Cari Jasa Berbobot, Pilih Jasa, Checkout Pembayaran Snap, Konfirmasi Pesanan Selesai, dan Beri Ulasan.
- Mitra Penyedia Jasa berinteraksi dengan Use Case: Kelola Profil & Rekening Bank, Terima Pesanan, Perbarui Status Pengerjaan, dan Pantau Riwayat Pencairan Dana.
- Administrator berinteraksi dengan Use Case: Kelola Kategori, Atur Persentase Komisi Platform, dan Tinjau Audit Log Transaksi.

### 3. Arsitektur Sistem dan ERD
Struktur arsitektur dan relasi entitas basis data mengacu pada rancangan di **BAB III (Sub-bab 3.2 dan 3.4)** yang menjamin integritas data referensial dan efisiensi kueri terindeks.

### 4. Wireframe / Mockup Antarmuka
Rancangan antarmuka visual responsif berbasis Vue 3 / Tailwind CSS mencakup:
- Mockup Beranda Pencarian & Hasil Filter Geospasial.
- Mockup Pop-up Pembayaran Midtrans Snap.
- Mockup Dashboard Profil Mitra dan Konfigurasi Rekening Penarikan.
- Mockup Log Transaksi Finansial dan Rincian Komisi.

### 5. Rencana Kerja dan Milestone
Jadwal pelaksanaan kerja mengacu pada rincian 16 minggu kerja pada **BAB V** dengan pembagian dua siklus sprint utama (Sprint 1: Algoritma dan Sprint 2: Split Payment).

### 6. Informasi Repositori Git dan Bukti Kontribusi Individu
- **Tautan Repositori GitHub:** `https://github.com/Saha-hub123/FindServices`
- **Branch Pengembangan Proyek 3:** `main` / `dev-proyek3-splitpayment-algorithm`
- **Catatan Kontribusi:** Riwayat *commit* mencakup seluruh berkas perancangan skema migrasi database, *service class* perankingan berbobot, modul kontroler Midtrans Snap dan Iris API, serta penulisan laporan akhir.

---

## LEMBAR PERNYATAAN KONTRIBUSI

Saya menyatakan bahwa proposal ini disusun untuk proyek yang menjadi tanggung jawab saya. Apabila terdapat kolaborasi, pustaka, template, API, kode pihak ketiga, atau alat AI generatif, penggunaannya akan dijelaskan secara transparan. Saya bersedia menunjukkan bukti kontribusi dan mempertanggungjawabkan rancangan serta implementasi proyek di hadapan dosen pembimbing/penguji.

<br>

| Identitas | Isian |
| :--- | :--- |
| **Nama / NIM** | Faidil Zahpar / [NIM Mahasiswa] |
| **Judul Proyek** | Optimalisasi Algoritma Pencarian Geospasial Multi-Kriteria dan Implementasi Split Payment Midtrans pada Website FindServices |
| **Ruang Lingkup Kontribusi** | Bertanggung jawab dalam perancangan dan implementasi optimalisasi algoritma pada website FindServices, meliputi peningkatan fitur pencarian teks, perhitungan jarak lokasi terdekat, dan perankingan rekomendasi jasa, serta melakukan pengujian performa kueri. (Bagian implementasi transaksi pembayaran *split payment* dikerjakan oleh rekan tim). |
| **Rencana Penggunaan Sumber / Alat Pihak Ketiga** | Framework & UI: Laravel 12, Vue.js/Inertia.js, Tailwind CSS.<br>Pustaka/SDK: vinkla/hashids.<br>Asisten AI: Google Antigravity / Gemini (untuk bantuan sintaks dan kerangka kode dasar). |
| **Tanggal dan Tanda Tangan** | 28 Oktober 2026<br><br><br><br>( Faidil Zahpar ) |

---

## Lampiran: Jadwal Resmi Pelaksanaan Proyek 3 Tahun Akademik 2026/2027

Jadwal berikut mengacu pada dokumen jadwal Proyek 3 yang dibagikan program studi. Mahasiswa wajib mengikuti pengumuman resmi apabila terdapat perubahan tanggal.

| Tanggal | Kegiatan | Keterangan |
| :--- | :--- | :--- |
| 22 Oktober 2026 | Sosialisasi Proyek 3 | Pukul 12.00 WIB. |
| 22–29 Oktober 2026 | Pengajuan proposal | Pengajuan melalui link Google Classroom resmi Program Studi D4 TI. |
| 30 Oktober–5 November 2026 | Review proposal | Jika ditolak, pengajuan ulang diberikan waktu 2 hari. Penolakan lebih dari 3 kali dinyatakan tidak lulus sesuai jadwal prodi. |
| 5–7 November 2026 | Revisi proposal | Batas pengumpulan 7 November pukul 15.00 WIB. |
| 10 November 2026 | Pengumuman pembimbing | Mahasiswa menghubungi pembimbing untuk konfirmasi bimbingan dan judul. Perubahan judul/tema maksimal 1 minggu setelah pengumuman. |
| 10 November 2026–15 Januari 2027 | Bimbingan | Mahasiswa melakukan bimbingan dengan dosen pembimbing masing-masing; minimal 8 kali. |
| 17–18 Januari 2027 | Pengumpulan draft laporan | Draft disetujui pembimbing, surat pernyataan/permohonan sidang, dan bukti bimbingan minimal 8 kali. |
| 23 Januari 2027 | Penentuan jadwal sidang dan penguji | Mahasiswa mengonfirmasi jadwal dengan pembimbing dan penguji. |
| 25 Januari–14 Februari 2027 | Sidang Proyek 3 | Hadir tepat waktu; siapkan peralatan 30 menit sebelumnya; revisi maksimal 1 minggu setelah sidang. |
| 9–14 Februari 2027 | Pengumpulan luaran proyek | Buku, jurnal, dan poster dikumpulkan di ruang staf administrasi prodi pada hari kerja pukul 09.00–15.00 WIB. |

---

## Rencana Bimbingan (Minimal 8 Kali)

Tanggal aktual setiap pertemuan harus mengikuti kesepakatan dengan dosen pembimbing dan dicatat pada formulir bimbingan. Daftar berikut adalah rencana topik, bukan tanggal bimbingan yang telah ditetapkan.

| Pertemuan Ke- | Topik Bimbingan | Tanggal / Paraf Pembimbing |
| :---: | :--- | :---: |
| **1** | Validasi masalah, pengguna, dan ruang lingkup proyek | [Diisi] |
| **2** | Review proposal dan kebutuhan fungsional/nonfungsional | [Diisi] |
| **3** | Review SRS, UML, arsitektur, basis data, dan UI/UX | [Diisi] |
| **4** | Review progres implementasi fitur inti (Optimasi Algoritma Geospasial) | [Diisi] |
| **5** | Review integrasi komponen (Midtrans Split Payment & Iris) dan bukti kontribusi | [Diisi] |
| **6** | Review pengujian fungsional, benchmarking latensi, keamanan dasar, dan perbaikan | [Diisi] |
| **7** | Review draft laporan, dokumentasi, dan evaluasi produk | [Diisi] |
| **8** | Persiapan sidang, demo produk, dan daftar revisi | [Diisi] |

*Catatan: jadwal pada proposal merupakan rencana kerja mahasiswa dan tidak menggantikan jadwal resmi prodi. Tanggal kegiatan dan ketentuan administratif mengikuti pengumuman program studi.*
