# LAPORAN TUGAS BESAR
## MATA KULIAH KEAMANAN SISTEM INFORMASI

# ANALISIS ANCAMAN DAN RISIKO KEAMANAN INFORMASI PADA FINDSERVICES
### STRIDE • DREAD • CVSS v4.0 • PASTA • OCTAVE

> *[Sisipkan Logo Perguruan Tinggi saat menyalin ke Microsoft Word]*

**Disusun secara Mandiri | Kelas 3A**

| No | Nama Mahasiswa | NIM / NPM |
|:---:|:---|:---|
| 1 | Mohammad Isa | 714240013 |

**Dosen Pengampu:** Muhamad Yusril Helmi Setyawan, S.Kom., M.Kom. (NIDN: 0407117405)

**PROGRAM STUDI D4 TEKNIK INFORMATIKA**  
**FAKULTAS SCHOOL OF INFORMATION TECHNOLOGY**  
**[NAMA PERGURUAN TINGGI]** *(lengkapi saat menyalin ke Word)*  
**SEMESTER 5 — TAHUN AKADEMIK 2026/2027**

---

## Lembar Pengesahan

Laporan tugas besar mata kuliah Keamanan Sistem Informasi dengan judul:

**ANALISIS ANCAMAN DAN RISIKO KEAMANAN INFORMASI PADA FINDSERVICES**

disusun secara mandiri oleh **Mohammad Isa (NIM. 714240013)**, Kelas **3A**, Semester **5**, Tahun Akademik **2026/2027**, telah diperiksa dan disetujui sebagai salah satu syarat penyelesaian mata kuliah tersebut.

| Penyusun / Mahasiswa | Dosen Pengampu |
| :---: | :---: |
| *(Tanda tangan)* | *(Tanda tangan)* |
| **Mohammad Isa**<br>NIM. 714240013 | **Muhamad Yusril Helmi Setyawan, S.Kom., M.Kom.**<br>NIDN. 0407117405 |

Bandung, 17 Desember 2026

---

## Pernyataan Orisinalitas dan Etika Pengujian

Saya yang bertanda tangan di bawah ini menyatakan bahwa:
1. Laporan ini merupakan hasil kerja mandiri saya dan seluruh sumber yang digunakan telah dicantumkan.
2. Analisis dan pengujian hanya dilakukan terhadap sistem milik sendiri, lingkungan laboratorium, atau sistem yang izin tertulisnya telah saya peroleh dari pemilik.
3. Saya tidak melakukan tindakan yang merusak data, mengganggu layanan, atau mengakses data di luar ruang lingkup yang diizinkan.
4. Data pribadi, password, token, dan rahasia lain yang ditemukan telah disamarkan dalam laporan dan tidak disebarluaskan.
5. **Penggunaan alat bantu AI dalam penyusunan laporan:** Menggunakan asisten AI untuk membantu verifikasi sintaks, penelusuran referensi CWE/CVE publik, penyelarasan lintas kertas kerja, serta penyusunan draf redaksi laporan; seluruh pembacaan kode sumber FindServices, penentuan skor, keputusan analitis, dan verifikasi akhir dilakukan serta diverifikasi oleh penyusun.

**Tabel 1. Informasi izin pengujian**

| Keterangan | Isian |
|:---|:---|
| Pemilik sistem | Mohammad Isa (sistem milik pribadi — Proyek FindServices) |
| Bentuk izin | Sistem milik sendiri (repositori aplikasi lokal & arsitektur terlampir di Lampiran B) |
| Periode pengujian | 1 Desember 2026 s.d. 17 Desember 2026 *(estimasi rentang pengerjaan kertas kerja — sesuaikan bila ada tanggal spesifik)* |
| Lingkungan uji | Lingkungan lokal: Laragon, Laravel 12 (PHP 8.3), Vue 3 + Inertia.js, Node.js, MySQL, dan Laravel Reverb WebSocket |

**Tabel 2. Tanda tangan penyusun**

| Nama | NIM / NPM | Tanda tangan |
|:---|:---|:---|
| Mohammad Isa | 714240013 | *(Tanda tangan)* |

---

## Kata Pengantar

Puji syukur penulis panjatkan ke hadirat Tuhan Yang Maha Esa sehingga laporan tugas besar mata kuliah Keamanan Sistem Informasi dengan judul **“Analisis Ancaman dan Risiko Keamanan Informasi pada FindServices”** ini dapat diselesaikan.

Laporan ini membahas pemodelan ancaman dan evaluasi risiko keamanan informasi secara berjenjang pada aplikasi marketplace layanan jasa lokal **FindServices** menggunakan metode STRIDE, DREAD, CVSS v4.0, PASTA, dan OCTAVE. Penulis mengucapkan terima kasih kepada **Bapak Muhamad Yusril Helmi Setyawan, S.Kom., M.Kom.** selaku dosen pengampu mata kuliah Keamanan Sistem Informasi atas materi, template praktikum, serta bimbingan metodologi selama penyusunan tugas besar ini.

Penulis menyadari laporan ini masih memiliki keterbatasan karena analisis baru dilakukan secara statis pada lingkungan lokal. Kritik dan saran yang membangun sangat diharapkan untuk penyempurnaan sistem maupun laporan ini di masa mendatang.

Bandung, 17 Desember 2026  
**Mohammad Isa**

---

## Daftar Isi *(Panduan Struktur untuk Update Field Word)*

1. Ringkasan Eksekutif
   - 1.1 Rekomendasi Utama & Keputusan yang Dibutuhkan
2. Pendahuluan
   - 2.1 Latar Belakang
   - 2.2 Rumusan Masalah
   - 2.3 Tujuan
   - 2.4 Ruang Lingkup dan Sumber Data
   - 2.5 Standar dan Acuan
3. Metodologi
   - 3.1 Skala Penilaian
4. Profil Sistem dan Aset
   - 4.1 Arsitektur dan Aliran Data
   - 4.2 Trust Boundary
   - 4.3 Aset Informasi Kritis
   - 4.4 Analisis Permukaan Serangan
5. Identifikasi dan Penilaian Ancaman
   - 5.1 Klasifikasi STRIDE
   - 5.2 Penilaian DREAD
   - 5.3 Penilaian CVSS v4.0 dan Padanan CVE
   - 5.4 Perbandingan DREAD dan CVSS
   - 5.5 Analisis Akar Masalah
6. Pemodelan Serangan (PASTA)
   - 6.1 Tujuh Tahap PASTA
   - 6.2 Pohon Serangan dan Risiko Bisnis
   - 6.3 Narasi Skenario
7. Evaluasi Risiko Organisasi (OCTAVE)
   - 7.1 Register Risiko
   - 7.2 Peta Risiko
   - 7.3 Target Risiko Residual
   - 7.4 Reviu dan Penyesuaian terhadap Kertas Kerja
8. Rencana Penanganan Risiko
   - 8.1 Strategi
   - 8.2 Peta Jalan Perbaikan
   - 8.3 Kontrol per Risiko
   - 8.4 Pemantauan dan Uji Ulang
9. Kesimpulan dan Saran
   - 9.1 Kesimpulan
   - 9.2 Keterbatasan
   - 9.3 Saran
- Daftar Pustaka
- Lampiran A. Rincian Temuan (`T-01` s.d. `T-09`)
- Lampiran B. Bukti Izin, Diagram DFD, dan Cuplikan Kode Sumber
- Lampiran C. Contoh Teknis Remediasi & Kontribusi Penyusun
- Lampiran D. Checklist Sebelum Pengumpulan & Daftar Istilah

---

## 1. Ringkasan Eksekutif

Laporan ini menyajikan hasil analisis ancaman dan risiko keamanan informasi terhadap **FindServices**, sebuah platform marketplace web berbasis **Laravel 12, Inertia.js/Vue 3, MySQL, Laravel Reverb (WebSocket), dan Midtrans Payment Gateway** yang menghubungkan pelanggan (*Customer*) dengan penyedia jasa lokal (*Service Provider*) melalui pencarian geolokasi radius, negosiasi pemesanan (*booking*), percakapan *real-time*, pembayaran digital, dan ulasan layanan.

**Kesimpulan utama: postur risiko FindServices saat ini berada pada level KRITIS.** Akar masalah paling menentukan adalah lemahnya kontrol otorisasi pada lapisan inti aplikasi serta proteksi konfigurasi yang belum ketat. Celah paling fatal terdapat pada model `User` yang mencantumkan atribut `'role'` di dalam array `$fillable` (`T-06`, CVSS `9,3 CRITICAL`, skor risiko `20 KRITIS`), sehingga penyerang publik dapat menyisipkan parameter `role=admin` untuk mengambil alih kendali penuh administrator platform. Kondisi ini diperburuk oleh pengecekan kepemilikan akun yang sempat dikomentari pada `BookingController::updateStatus` (`T-01`, skor risiko `16 KRITIS`), endpoint pengujian beban WebSocket `/api/test-latency` yang terbuka tanpa autentikasi maupun pembatasan laju (*rate limit*) (`T-02`, skor risiko `16 KRITIS`), serta ketiadaan penjagaan apabila kunci rahasia callback webhook Midtrans (`MIDTRANS_SERVER_KEY`) kosong (`T-03`, skor risiko `15 TINGGI`).

Secara teknis, sebagian besar temuan tidak memerlukan teknik eksploitasi yang rumit atau kerentanan *zero-day*. Manipulasi payload HTTP pada formulir registrasi/profil, pemanggilan endpoint API yang dikecualikan dari CSRF, atau penembakan berulang ke route pengujian publik sudah cukup untuk menimbulkan dampak kritis. Dari perspektif bisnis, dampak terburuk mencakup **kerugian finansial langsung** (pesanan berubah status lunas tanpa pembayaran nyata), **kebocoran dan pelanggaran UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)** (identitas pengguna, koordinat lokasi, dan isi percakapan pribadi), serta **kelumpuhan operasional layanan real-time dan basis data**.

Kabar baiknya, seluruh celah teknis prioritas dapat dikendalikan dengan cepat melalui perbaikan kode yang terarah—sebagian besar berupa *hotfix* dalam `0–7 hari` (*Fase P0*), seperti menghapus `'role'` dari `$fillable`, mengaktifkan kembali cek `auth()->id()` beserta `BookingPolicy`, menutup `/api/test-latency`, dan memvalidasi kunci webhook Midtrans. Jika seluruh kontrol pada rencana penanganan diterapkan dan terverifikasi lewat uji ulang, **9 risiko aktif yang telah dinilai diproyeksikan dapat ditekan ke level RENDAH** dengan catatan sebagian kontrol (*rate limiting* dan enkripsi sesi) tetap membutuhkan pemantauan berkelanjutan.

**Tabel 3. Indikator utama hasil analisis FindServices**

| Indikator | Hasil |
|:---|:---|
| Ancaman teridentifikasi (STRIDE) | **9 ancaman aktif** (`T-01` s.d. `T-09`) *(catatan: `T-10` sudah termitigasi `APP_DEBUG=false` sehingga dikeluarkan dari daftar aktif)* |
| Tingkat risiko ancaman (DREAD) | **2 Critical, 7 High, 0 Medium, 0 Low**; rata-rata **36,89 dari 50**; tertinggi **40** (`T-01`, `T-02`) |
| Keparahan kerentanan (CVSS v4.0) | **1 Critical, 4 High, 4 Medium, 0 Low**; rata-rata **6,83**; tertinggi **9,3** (`T-06`) |
| Skenario serangan (PASTA) | **6 jalur serangan** (`Jalur 1` s.d. `Jalur 6`): **3 Kritis, 1 Tinggi, 2 Sedang**; rata-rata skor **13,5** (seluruhnya *Belum diuji*) |
| Risiko organisasi (OCTAVE) | **12 risiko** (`R-01` s.d. `R-12`): **3 Kritis, 1 Tinggi, 5 Sedang, 0 Rendah, 3 Belum dinilai** (`R-10`–`R-12` hipotesis) |
| Target setelah mitigasi | Dari **9 risiko** yang telah dinilai (`R-01`–`R-09`): seluruhnya ditargetkan turun ke **Rendah** (skor `3–5`, estimasi sebelum uji ulang) |

### 1.1 Rekomendasi Utama & Keputusan yang Dibutuhkan

**Tabel 4. Risiko prioritas dan tindakan utama**

| ID | Risiko | Skor | Level | Tindakan utama | Target |
|:---:|:---|:---:|:---:|:---|:---|
| **R-01** | Pengambilalihan hak akses Admin via mass assignment `role=admin` (`T-06`) | `20` | **KRITIS** | Hapus `'role'` dari `$fillable` `User.php`; terapkan `$request->validated()` dan penetapan role khusus admin | Segera (`< 48 jam` / P0) |
| **R-03** | Perubahan status pesanan milik pengguna lain secara sepihak (`T-01`) | `16` | **KRITIS** | Aktifkan kembali cek `auth()->id()` pada semua cabang `BookingController::updateStatus` dan terapkan `BookingPolicy` | Segera (`< 48 jam` / P0) |
| **R-04** | Lumpuhnya WebSocket Reverb & degradasi CPU/disk server (`T-02`, `T-04`) | `16` | **KRITIS** | Hapus/nonaktifkan `/api/test-latency` di produksi (atau lindungi `auth:sanctum` + `throttle`); optimasi geolokasi & upload max 2MB | Segera (`< 1 minggu` / P0–P1) |
| **R-02** | Pemalsuan callback webhook Midtrans menjadi lunas tanpa bayar (`T-03`, `T-01`) | `15` | **TINGGI** | Tolak callback jika `MIDTRANS_SERVER_KEY` kosong (`abort(500)`), pakai `hash_equals()`, DB `lockForUpdate()`, & cek API Status Midtrans | Segera (`< 1 minggu` / P0–P1) |

**Keputusan yang dibutuhkan sebelum sistem dibuka ke publik/produksi:**
1. Menyetujui pelaksanaan paket tindakan darurat **P0 (0–7 hari)** sebelum perilisan ke lingkungan publik (`app.cornel.my.id`).
2. Menjadwalkan verifikasi dinamis di lingkungan *staging* lokal terhadap seluruh 6 jalur serangan PASTA dan memperbarui status bukti dari *Belum divalidasi* menjadi *Terverifikasi*.
3. Melakukan evaluasi operasional terhadap 3 risiko hipotesis (`R-10`, `R-11`, `R-12`), khususnya SOP *backup/restore* MySQL, audit `.env` pra-rilis, dan rencana kontinuitas apabila Midtrans atau Cloudflare mengalami gangguan.

---

## 2. Pendahuluan

### 2.1 Latar Belakang

Platform marketplace layanan jasa lokal **FindServices** dirancang untuk mempertemukan pelanggan (*Customer*) dan penyedia jasa/teknisi (*Service Provider*) dalam satu ekosistem digital yang mencakup pencarian jasa berbasis jarak geografis (Haversine), negosiasi kesepakatan harga dan pemesanan (*booking*), percakapan *real-time* via WebSocket, pembayaran digital melalui Midtrans Snap Gateway, serta sistem ulasan dan pelaporan pengguna. Untuk mendukung alur transaksi tersebut, aplikasi mengelola aset data yang sensitif seperti kredensial akun, peran otorisasi (`admin`, `provider`, `customer`), sesi aktif pengguna, koordinat lokasi `latitude`/`longitude`, riwayat percakapan privat, hingga catatan pembayaran finansial.

Kegagalan menjaga **kerahasiaan**, **integritas**, dan **ketersediaan** pada FindServices berimplikasi langsung terhadap kelangsungan bisnis dan kepatuhan hukum. Jika integritas otorisasi jebol—misalnya lewat celah *Broken Object Level Authorization* (BOLA/IDOR) atau *Mass Assignment*—pihak yang tidak berhak dapat mengubah status pesanan, memanipulasi pembayaran sehingga transaksi tercatat lunas tanpa dana masuk, atau mengambil alih peran Administrator platform. Laporan *OWASP API Security Top 10 (2023)* menempatkan **Broken Object Level Authorization (`API1:2023`)** dan **Broken Object Property Level Authorization (`API3:2023` — termasuk Mass Assignment)** secara berurutan pada peringkat #1 dan #3 risiko API paling kritis di industri web modern, sejalan dengan laporan *Verizon Data Breach Investigations Report (DBIR)* yang menunjukkan bahwa penyalahgunaan kredensial, kerentanan aplikasi web, dan kesalahan konfigurasi kontrol akses merupakan vektor utama insiden kebocoran data aplikasi web.

Di sisi hukum, FindServices mengelola data pribadi spesifik dan umum (nama, email, nomor telepon, alamat, titik koordinat geolokasi, dan isi percakapan) yang termasuk objek pelindungan dalam **Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**. Kebocoran data percakapan atau pembajakan sesi pengguna tidak hanya menurunkan kepercayaan pelanggan dan mitra penyedia jasa (*dampak reputasi*), tetapi juga menimbulkan konsekuensi hukum dan kepatuhan. Oleh karena itu, diperlukan analisis ancaman dan risiko keamanan informasi secara terstruktur sebelum aplikasi dioperasikan pada skala publik.

### 2.2 Rumusan Masalah

1. Ancaman keamanan dan titik kelemahan apa saja yang terdapat pada arsitektur serta kode sumber aplikasi **FindServices**?
2. Seberapa besar tingkat risiko ancaman (DREAD), keparahan teknis kerentanan (CVSS v4.0), jalur serangan bisnis (PASTA), dan risiko organisasinya (OCTAVE)?
3. Kontrol keamanan apa saja yang perlu diterapkan pada **FindServices**, dan bagaimana urutan prioritas penanganannya?

### 2.3 Tujuan

- Mengidentifikasi, memodelkan aliran data dan batas kepercayaan (*trust boundary*), serta mengklasifikasikan ancaman keamanan pada FindServices menggunakan kerangka **STRIDE**.
- Mengukur tingkat risiko ancaman dengan **DREAD**, keparahan teknis kerentanan dengan **CVSS v4.0** beserta penelusuran padanan CVE/CWE publik, memodelkan skenario serangan dengan **PASTA**, dan mengevaluasi risiko organisasi menggunakan **OCTAVE**.
- Menyusun register risiko yang terintegrasi beserta peta jalan remediasi yang terprioritas, terukur, dan dapat diuji ulang.

### 2.4 Ruang Lingkup dan Sumber Data

Analisis dilakukan secara terstruktur terhadap repositori aplikasi FindServices pada lingkungan pengembangan lokal tanpa melakukan serangan destruktif terhadap sistem produksi berjalan.

**Tabel 5. Ruang lingkup dan batasan analisis**

| Termasuk (In-Scope) | Tidak termasuk (Out-of-Scope) |
|:---|:---|
| Arsitektur aplikasi FindServices: Laravel 12 (PHP 8.3), Inertia.js + Vue 3, MySQL, Laravel Reverb (port 8080), dan integrasi Midtrans Snap/Webhook. | Pengujian penetrasi aktif (*active exploitation*) atau DDoS terhadap server produksi yang sedang berjalan. |
| *Static code review* & inspeksi konfigurasi pada controller (`BookingController`, `PaymentCallbackController`, `MarketplaceController`, `ServiceController`, `ChatController`, `UserReportController`), model (`User.php`), routing (`routes/api.php`, `bootstrap/app.php`), serta konfigurasi (`config/session.php`, template `.env`). | Audit infrastruktur sistem operasi host, router/ISP fisik, serta keamanan internal pihak ketiga (Cloudflare dan infrastruktur Midtrans). |
| Pemodelan DFD beserta 5 batas kepercayaan (`TB-1` s.d. `TB-5`), 6 aset informasi kritis (`A-01` s.d. `A-06`), 9 ancaman aktif (`T-01` s.d. `T-09`), 6 jalur serangan PASTA, dan 12 risiko OCTAVE (`R-01` s.d. `R-12`). | Pelaksanaan wawancara langsung dengan manajemen, staf operasional, dan tim dukungan lapangan (saat ini masih menggunakan asumsi praktikum). |
| Verifikasi referensi kelemahan CWE dan penelusuran padanan pola CVE publik pada NVD/CVE.org. | Uji beban produksi skala penuh maupun verifikasi forensik log historis server produksi. |

Seluruh angka, bukti kode, dan pemetaan risiko dalam laporan ini bersumber dari lima kertas kerja praktikum yang telah disusun sebelumnya:

**Tabel 6. Kertas kerja yang menjadi sumber data laporan**

| Kode | Nama Berkas Sumber | Ringkasan Isi |
|:---:|:---|:---|
| **KK-01** | `stride-dread/1. template_baru_Praktikum_STRIDE-DREAD.xlsx` | Profil aplikasi, 10 komponen (`K1`–`K10`), 10 aliran data (`F1`–`F10`), klasifikasi STRIDE, dan skor DREAD (`T-01`–`T-10`) |
| **KK-02** | `cvss/cvss_v.2/714240013_mohammadisaw_TemplateLatihan_CVSS_1_v2.0.xlsx` | Vektor dan skor Base CVSS v4.0, perbandingan DREAD vs CVSS, serta padanan CVE terverifikasi untuk `T-01`–`T-09` |
| **KK-03** | `cvss/cvss_v.2/Hasil_Padanan_CVE_CVSS_v2.md` | Alur penelusuran CWE→NVD/CVE.org serta catatan verifikasi kode aktual (auto-escape Vue, `.webp` conversion, `ChatController::destroy`) |
| **KK-04** | `pasta/714240013_mohammadisaw_TemplateLatihan_PASTA_1.xlsx` & `pasta/dfd_diagram.png` | Tujuh tahap PASTA: tujuan bisnis, 9 aset teknis, DFD (`22` elemen & `TB-1`–`TB-5`), 6 pohon serangan, dan skor risiko bisnis |
| **KK-05** | `octave/714240013_mohammadisaw_ksi_Praktikum_OCTAVE_Integrasi_PASTA.xlsx` & `Hasil_Pemetaan_OCTAVE_dan_Kuis_FindServices.md` | 6 aset informasi kritis (`A-01`–`A-06`), profil ancaman berbasis aset (termasuk `X-01`–`X-03`), evaluasi infrastruktur, 12 register risiko (`R-01`–`R-12`), dan rencana mitigasi residual |

### 2.5 Standar dan Acuan

- **ISO/IEC 27001:2022**, *Information security, cybersecurity and privacy protection — Information security management systems — Requirements*.
- **ISO/IEC 27005:2022**, *Information security, cybersecurity and privacy protection — Guidance on managing information security risks*.
- **NIST SP 800-30 Rev. 1**, *Guide for Conducting Risk Assessments*.
- **FIRST**, *Common Vulnerability Scoring System version 4.0: Specification Document* (https://www.first.org/cvss/v4.0/specification-document).
- **OWASP Top 10:2021 & OWASP API Security Top 10:2023**, serta **MITRE Common Weakness Enumeration (CWE)** & **MITRE ATT&CK**.
- **CMU SEI**, *OCTAVE Method Implementation Guide v2.0* (2001) & *OCTAVE Criteria v2.0*.
- **UcedaVélez, T. & Morana, M. M. (2015)**, *Risk Centric Threat Modeling: Process for Attack Simulation and Threat Analysis (PASTA)*, Wiley.
- **Undang-Undang Republik Indonesia Nomor 27 Tahun 2022** tentang Pelindungan Data Pribadi (UU PDP).

*(Catatan: Standar di atas digunakan sebagai acuan kerangka kerja analisis dan penilaian; laporan ini bukan merupakan sertifikasi kepatuhan formal terhadap standar tersebut.)*

---

## 3. Metodologi

Analisis ancaman dan risiko dilakukan secara berjenjang menggunakan lima metode yang saling terhubung (*pipeline traceability*). Keluaran dari satu tahapan menjadi masukan bagi tahapan berikutnya, dengan mempertahankan konsistensi ID ancaman (`T-01` s.d. `T-09`), ID aset (`A-01` s.d. `A-06`), dan ID risiko (`R-01` s.d. `R-12`) agar setiap rekomendasi pengendalian dapat ditelusuri hingga ke baris kode sumber buktinya.

**Tabel 7. Tahapan metodologi berjenjang**

| Tahap | Metode | Pertanyaan Kunci yang Dijawab | Keluaran Utama |
|:---:|:---|:---|:---|
| 1 | **STRIDE** | Ancaman apa saja yang mungkin terjadi pada arsitektur & komponen FindServices? | 9 ancaman aktif terklasifikasi (`S, T, R, I, D, E`) |
| 2 | **DREAD** | Seberapa besar risiko relatif tiap ancaman berdasarkan penilaian lima dimensi? | Skor `0–50`, level risiko, dan urutan prioritas DREAD |
| 3 | **CVSS v4.0** | Seberapa parah kerentanan secara teknis menggunakan metrik standar industri? | Vector string `CVSS:4.0/...`, skor `0–10`, severity, & padanan CWE/CVE |
| 4 | **PASTA** | Bagaimana penyerang merangkai kerentanan untuk mencapai tujuan bisnis yang merugikan? | Konteks bisnis, DFD `TB-1`–`TB-5`, 6 jalur serangan (*Attack Tree*), dan risiko bisnis |
| 5 | **OCTAVE** | Apa dampaknya terhadap aset informasi organisasi dan bagaimana rencana penanganannya? | 6 aset kritis, evaluasi bukti infrastruktur, register 12 risiko (`R-01`–`R-12`), & peta mitigasi residual |

### 3.1 Skala Penilaian

Sesuai ketentuan praktikum, ketiga skala kuantitatif—DREAD (`0–50`), CVSS v4.0 (`0–10`), dan Matriks Risiko `D × L` (`1–25`)—digunakan sesuai perannya masing-masing. Skor CVSS **tidak** dikonversi secara matematis menjadi nilai Dampak (`D`) maupun Likelihood (`L`), melainkan dijadikan rujukan keparahan teknis saat menyusun skenario PASTA/OCTAVE.

**Tabel 8. Skala tingkat risiko dan keparahan**

| Level | DREAD (`0–50`) | CVSS v4.0 (`0–10`) | Risiko `D × L` (`1–25`) |
|:---:|:---:|:---:|:---:|
| **CRITICAL / KRITIS** | `40–50` | `9,0–10,0` | `16–25` (*Kritis*) |
| **HIGH / TINGGI** | `30–39` | `7,0–8,9` | `11–15` (*Tinggi*) |
| **MEDIUM / SEDANG** | `20–29` | `4,0–6,9` | `6–10` (*Sedang*) |
| **LOW / RENDAH** | `0–19` | `0,1–3,9` | `1–5` (*Rendah*) |

**Tabel 9. Kriteria Dampak (`D`) dan Kemungkinan / Likelihood (`L`) pada PASTA & OCTAVE**

| Nilai | Dampak (`D`) | Kemungkinan / Likelihood (`L`) |
|:---:|:---|:---|
| `1` | Sangat kecil / dapat diabaikan | Sangat jarang terjadi |
| `2` | Kecil; mudah dipulihkan | Jarang terjadi |
| `3` | Sedang; butuh usaha pemulihan berarti | Mungkin terjadi |
| `4` | Besar; mengganggu operasional secara signifikan | Sering atau mudah dieksploitasi |
| `5` | Sangat besar atau katastrofik | Hampir pasti terjadi atau sudah ada eksploit aktif |

**Lingkungan & Alat Bantu Analisis:** Pembacaan kode dan verifikasi dilakukan pada lingkungan lokal **Laragon** (*Laravel v12.69.2*, *PHP 8.3*, *Vue 3 + Inertia.js*, *Node.js*, *MySQL*, dan *Laravel Reverb v1.11.1*). Perhitungan vektor dan skor Base CVSS v4.0 diverifikasi menggunakan **FIRST CVSS v4.0 Official Calculator** (`https://www.first.org/cvss/calculator/4.0`), sedangkan penelusuran referensi kerentanan dilakukan melalui database resmi **MITRE CWE**, **CVE.org**, dan **NIST NVD**.

---

## 4. Profil Sistem dan Aset

### 4.1 Arsitektur dan Aliran Data

FindServices dibangun dengan arsitektur monolitik modern berbasis **Laravel 12 (PHP 8.3)** di sisi backend dan **Inertia.js + Vue 3 + Tailwind CSS** di sisi frontend, didukung oleh basis data relasional **MySQL** (`findservices`), penyimpanan berkas lokal (`storage/app/public/`), layanan komunikasi *real-time* **Laravel Reverb** (*WebSocket Daemon* port `8080`), serta **Midtrans Snap API** sebagai gateway pembayaran. Trafik pengguna dari internet masuk melalui **Cloudflare Tunnel** (`app.cornel.my.id` / `ws.cornel.my.id`) sebelum diteruskan ke router web/API Laravel.

Dalam alur operasional utamanya: (1) **Customer (`E1`)** dan **Service Provider (`E2`)** melakukan autentikasi/profil (`P1.0`), lalu pelanggan mencari katalog layanan berdasarkan kategori dan radius jarak Haversine (`P2.0` -> `F2`); (2) Pelanggan membuat pesanan (`P4.0` -> `F3`) dan bernegosiasi melalui fitur chat *real-time* (`P6.0` -> `P10.0` Reverb `F8`) sebelum penyedia jasa menyepakati harga final (`agreed_price`) serta mengonfirmasi booking (`F4`); (3) Pembayaran dilakukan secara digital melalui permintaan token ke **Midtrans (`E4`)** (`P5.0` -> `F5`) yang selanjutnya mengirim callback webhook ke `/api/midtrans/callback` (`F6`) untuk memperbarui status lunas di MySQL (`D1` -> `F9`); dan (4) Pengguna memberikan ulasan beserta unggahan foto yang dikonversi menjadi `.webp` ke disk (`D2` -> `F10`), sementara **Admin Platform (`E3`)** mengelola moderasi laporan dan kategori master (`P8.0–P9.0`).

> **[Sisipkan Gambar: `keamanan_sistem_informasi/pasta/dfd_diagram.png` saat menyalin ke Microsoft Word]**  
> *Gambar 1. Data Flow Diagram (DFD) FindServices beserta Trust Boundary `TB-1` s.d. `TB-5`, aliran data `F1` s.d. `F10`, dan titik lokasi ancaman `T-01` s.d. `T-09` (sumber: `dfd_threat_modeling.html` / `dfd_diagram.png`).*

```mermaid
flowchart LR
    subgraph TB1["TB-1 • Zona Eksternal (Untrusted Public)"]
        E1["E1 Customer"]
        E2["E2 Service Provider"]
        E3["E3 Admin Platform"]
        E4["E4 Midtrans Gateway"]
    end

    subgraph TB2["TB-2 • Perimeter & Ingress"]
        P0["P0 Cloudflare Tunnel, Web & API Router\n(CSRF, Session, Sanctum, AdminMiddleware)"]
    end

    subgraph TB3["TB-3 • Core Application (Laravel 12)"]
        P1["P1.0 Auth & Profile [T-06]"]
        P2["P2.0 Marketplace & Search [T-04]"]
        P3["P3.0 Service & Media [T-04, T-07]"]
        P4["P4.0 Booking Workflow [T-01]"]
        P5["P5.0 Payment Handler [T-03]"]
        P6["P6.0 Chat & Hashids [T-09]"]
        P7["P7.0 Review & Rating [T-05]"]
        P8["P8.0–P9.0 Admin & Notif [T-06]"]
    end

    subgraph TB4["TB-4 • Real-time WebSocket"]
        P10["P10.0 Laravel Reverb (:8080) [T-02]"]
    end

    subgraph TB5["TB-5 • Persistent Storage Layer"]
        D1[("D1 MySQL Database\n(users, bookings, chats, sessions [T-08])")]
        D2[("D2 File Storage\n(storage/app/public .webp [T-04, T-07])")]
        D3[("D3 Log File Storage\n(laravel.log)")]
    end

    E1 -->|"F1–F3, F7 HTTPS"| P0
    E2 -->|"F4, F7 HTTPS"| P0
    E3 -->|"Admin HTTPS"| P0
    P5 -->|"F5 Request Snap"| E4
    E4 -->|"F6 Webhook /api/midtrans/callback"| P0
    P0 --> TB3
    P0 -->|"POST /api/test-latency [T-02]"| P10
    P4 & P6 -->|"F8 WS Event"| P10
    TB3 -->|"F9 TCP 3306"| D1
    P3 & P7 -->|"F10 File I/O"| D2
    TB3 --> D3
```

### 4.2 Trust Boundary

Berdasarkan DFD dan dekomposisi pada PASTA/OCTAVE (`KK-04`, `KK-05`), sistem dibagi ke dalam lima batas kepercayaan (*Trust Boundary*) sebagai berikut:

**Tabel 10. Batas kepercayaan sistem FindServices**

| ID | Zona / Batas | Elemen Cakupan | Signifikansi Keamanan |
|:---:|:---|:---|:---|
| **TB-1** | **Zona Eksternal (*Untrusted Public*)** | `E1` Customer, `E2` Service Provider, `E3` Admin Platform, `E4` Midtrans Gateway | Seluruh trafik berasal dari jaringan internet publik atau pihak ketiga di luar kendali server; setiap payload input, parameter URL, maupun webhook wajib diautentikasi dan divalidasi. |
| **TB-2** | **Perimeter & Ingress** | `P0` Cloudflare Tunnel (`app`/`ws.cornel.my.id`), Laravel Web & API Router | Lapisan gerbang pertama untuk terminasi TLS, validasi CSRF token (`bootstrap/app.php`), pembacaan sesi, middleware `auth:sanctum`/`AdminMiddleware`, serta pengecualian webhook & rute API publik (`/api/test-latency`). |
| **TB-3** | **Core Application (Laravel 12 / PHP 8.3)** | `P1.0` s.d. `P9.0` (Controllers, Model Eloquent, Policies) | Pusat eksekusi logika bisnis, aturan otorisasi antarperan, validasi input, dan tanda tangan kriptografi pembayaran. Kegagalan di batas ini memicu `T-01`, `T-03`, `T-04`, `T-05`, `T-06`, `T-07`, dan `T-09`. |
| **TB-4** | **Real-time WebSocket (Laravel Reverb)** | `P10.0` Laravel Reverb Daemon (port `8080`) | Proses daemon terpisah yang menerima broadcast event `F8` (`TestLatency`, `MessageSent`, `BookingStatusUpdated`). Rentan terhadap kelelahan memori/koneksi bila dipicu tanpa rate limit (`T-02`). |
| **TB-5** | **Persistent Storage Layer** | `D1` MySQL Database, `D2` Local File Storage, `D3` Log Storage | Batas akhir penyimpanan aset kritis (kredensial, `sessions`, transaksi finansial, berkas gambar). Menuntut enkripsi data sensitif (`SESSION_ENCRYPT=true`, `T-08`), pembatasan ukuran berkas, dan isolasi direktori publik. |

### 4.3 Aset Informasi Kritis

Pada tahap OCTAVE Fase 1 (`F1_Aset`), komponen teknis dipetakan menjadi enam aset informasi organisasi beserta prioritas aspek **CIA** (*Confidentiality, Integrity, Availability*) dan tingkat kritikalitasnya:

**Tabel 11. Inventaris aset informasi kritis (OCTAVE Fase 1)**

| ID | Aset Informasi | Pemilik (Usulan) | CIA Prioritas | Kritikalitas | Komponen Pendukung |
|:---:|:---|:---|:---:|:---:|:---|
| **A-01** | Data akun, peran (`role`), & sesi pengguna (`users`, `sessions` / `D1`) | Product Owner / Lead Backend Developer | `C, I, A` | **KRITIS** | `P1.0` (`User.php`), `P0` WebRouter, `D1` MySQL, `TB-1/2/3/5` |
| **A-02** | Data transaksi booking & status pembayaran (`bookings`, callback Midtrans / `D1`) | Finance / Operasional Marketplace | `I, C, A` | **KRITIS** | `P4.0` (`BookingController`), `P5.0` (`PaymentCallbackController`), `E4` Midtrans, `D1`, `TB-1/2/3/5` |
| **A-03** | Layanan *real-time* WebSocket & API pencarian jasa (`P10.0` Reverb, `P2.0` Geolokasi) | DevOps / Backend Lead | `A` | **KRITIS** | `P0` (`routes/api.php`), `P10.0` Reverb, `P2.0` (`MarketplaceController`), `D1`, `TB-2/3/4` |
| **A-04** | Data percakapan chat pribadi antar pengguna (`chats` / `D1`) | Product Owner / Data Protection Officer | `C, I` | **Penting** | `P6.0` (`ChatController`, `vinkla/hashids`), `P10.0` Reverb, `D1`, `TB-3/4/5` |
| **A-05** | Konten ulasan & media publik platform (`reviews`, `service_galleries`, `D2` Storage) | Admin Platform / Tim Moderasi | `I, C, A` | **Penting** | `P3.0` (`ServiceController`), `P7.0` (`storeReview`), `P8.0` (`UserReportController`), `D2`, `TB-2/3/5` |
| **A-06** | Rekam jejak audit, log keamanan, & cadangan data (`D3` Logs & backup DB) | SysAdmin / DevOps | `I, A, C` | **Penting** | `D3` (`storage/logs/laravel.log`), `P4.0`, `P5.0`, `P8.0`, backup DB (usulan), `TB-3/5` |

*Keterangan: `C` = Confidentiality (kerahasiaan), `I` = Integrity (integritas), `A` = Availability (ketersediaan).*

### 4.4 Analisis Permukaan Serangan

Jika arsitektur FindServices ditelaah dari sudut pandang penyerang (*attacker's perspective*), permukaan serangan utama (*primary attack surface*) terbagi menjadi dua pintu masuk: **permukaan tanpa autentikasi (*unauthenticated*)** pada `TB-1 -> TB-2` dan **permukaan pengguna berakun (*authenticated*)** pada `TB-1 -> TB-3`.

Pada pintu masuk **tanpa autentikasi**, penyerang dari internet tidak harus memiliki akun untuk menghantam sistem. Endpoint registrasi akun pada `P1.0` terhubung langsung ke model `User` yang membolehkan mass assignment kolom `'role'` (`T-06`), sehingga siapa pun dapat mendaftarkan akun berstatus `admin` dalam satu kali request HTTP. Selain itu, terdapat route `POST /api/test-latency` (`routes/api.php:15-52`) yang tidak dilindungi middleware autentikasi maupun `throttle`, dan langsung memicu broadcast ke daemon Reverb (`TB-4`, `T-02`). Sementara itu, endpoint `/api/midtrans/callback` yang wajar dikecualikan dari CSRF (`bootstrap/app.php:22`) membuka celah spoofing (`T-03`) apabila variabel konfigurasi `MIDTRANS_SERVER_KEY` di lingkungan target dibiarkan kosong.

Pada pintu masuk **pengguna terautentikasi**, celah terjadi akibat inkonsistensi penegakan otorisasi (*defense in depth*) di dalam `TB-3`. Meskipun pengguna sudah melewati login pada `TB-2`, lapisan bisnis di `BookingController::updateStatus` justru mengomentari validasi `auth()->id()` sehingga cabang `else` dapat mengubah status pesanan milik pengguna lain (`T-01`). Demikian pula, pencarian geolokasi Haversine yang berat di `MarketplaceController` dan batas unggah 10MB (`T-04`), ketiadaan Laravel `Policy` terpusat pada konteks pembacaan `ChatController::index` (`T-09`), serta penyimpanan sesi database secara plaintext (`SESSION_ENCRYPT=false`, `T-08`) memperlebar dampak serangan dari level pengguna biasa menjadi gangguan ketersediaan maupun pembajakan akun.

---

## 5. Identifikasi dan Penilaian Ancaman

### 5.1 Klasifikasi STRIDE

Sembilan ancaman aktif (`T-01` s.d. `T-09`) diidentifikasi dari komponen dan aliran data pada DFD, kemudian diklasifikasikan menggunakan enam kategori STRIDE (*Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege*).

**Tabel 12. Kategori STRIDE dan properti yang dilanggar**

| Huruf | Kategori | Properti yang Dilanggar | Pertanyaan Bantu |
|:---:|:---|:---|:---|
| **S** | *Spoofing* | Autentikasi | Bisakah seseorang menyamar sebagai pengguna atau sistem lain? |
| **T** | *Tampering* | Integritas | Bisakah data, status, atau konfigurasi diubah tanpa izin? |
| **R** | *Repudiation* | Non-repudiasi | Bisakah pelaku menyangkal tindakannya karena ketiadaan bukti/log? |
| **I** | *Information Disclosure* | Kerahasiaan | Bisakah informasi sensitif dibaca oleh pihak yang tidak berhak? |
| **D** | *Denial of Service* | Ketersediaan | Bisakah layanan dibuat lambat atau lumpuh bagi pengguna sah? |
| **E** | *Elevation of Privilege* | Otorisasi | Bisakah seseorang memperoleh hak akses lebih tinggi dari semestinya? |

**Tabel 13. Daftar ancaman aktif dan klasifikasi STRIDE FindServices**

| ID | Ancaman | Komponen / Lokasi | Aset Terkait | STRIDE (KK-01) | STRIDE Utama (PASTA) |
|:---:|:---|:---|:---:|:---:|:---:|
| **T-01** | Penyerang terautentikasi memanipulasi parameter ID pada `BookingController::updateStatus` tanpa cek kepemilikan, mengubah status pesanan pihak lain | `P4.0` (`BookingController.php:230, 299–300`) | `A-02` | `T, E` | `T` |
| **T-02** | Penyerang anonim membanjiri endpoint publik `/api/test-latency` tanpa auth/rate limit sehingga WebSocket Reverb kehabisan memori & lumpuh | `P0 / P10.0` (`routes/api.php:15–52`) | `A-03` | `D` | `D` |
| **T-03** | Penyerang memalsukan webhook callback Midtrans dengan memanfaatkan potensi `MIDTRANS_SERVER_KEY` kosong agar booking berstatus lunas | `P5.0` (`PaymentCallbackController.php:18–27`, `bootstrap/app.php:22`) | `A-02` | `S, T` | `S` |
| **T-04** | Pengguna/bot memicu query radius Haversine berulang dan mengunggah banyak berkas 10MB hingga CPU database & kapasitas disk terbebani | `P2.0`, `P3.0` (`MarketplaceController.php:57–64`, `ServiceController.php:63`) | `A-03; A-05` | `D` | `D` |
| **T-05** | Pengguna menyisipkan payload JavaScript ke kolom komentar ulasan atau catatan booking tanpa sanitasi backend (risiko Stored XSS) | `P7.0` (`BookingController.php:472, 500`) | `A-05; A-01` | `T, I` | `T` |
| **T-06** | Penyerang menambahkan parameter `role=admin` saat registrasi/update profil sehingga naik menjadi Administrator via mass assignment | `P1.0` (`app/Models/User.php:26`) | `A-01; A-02; A-05` | `E, T` | `E` |
| **T-07** | Pengguna mengunggah berkas gambar manipulatif (polyglot/SVG) pada fitur foto jasa, avatar, atau laporan ke direktori publik | `P3.0`, `P8.0` (`ServiceController.php:63`, `UserReportController.php:36`) | `A-05` | `T, I` | `T` |
| **T-08** | Penyerang di jaringan lokal atau dengan akses tabel DB mencuri session ID karena `SESSION_ENCRYPT=false` untuk membajak akun | `P1.0`, `D1` (`config/session.php:21, 50`) | `A-01` | `S, I` | `I` |
| **T-09** | Pengguna terautentikasi memanipulasi parameter Hashids pada `ChatController::index` tanpa Laravel Policy terpusat untuk mengintip konteks chat | `P6.0` (`ChatController.php:59–96`) | `A-04` | `T, I` | `I` |

Berdasarkan `KK-01` untuk 9 ancaman aktif, kategori yang paling dominan adalah **Tampering (`6` ancaman)** dan **Information Disclosure (`4` ancaman)**, diikuti **Spoofing (`2`)**, **Denial of Service (`2`)**, dan **Elevation of Privilege (`2`)**, sedangkan **Repudiation (`0`)** belum dipetakan sebagai temuan tersendiri pada kertas kerja awal namun kebutuhan audit log tetap ditangani pada aset `A-06` dan rencana mitigasi `R-02`.

### 5.2 Penilaian DREAD

Setiap ancaman dinilai pada lima dimensi DREAD (`0–10`) sesuai `KK-01`: **Damage (`Dm`)**, **Reproducibility (`Re`)**, **Exploitability (`Ex`)**, **Affected Users (`Af`)**, dan **Discoverability (`Di`)**. Penjelasan alasan per dimensi untuk tiap ancaman tercantum rinci di **Lampiran A**.

**Tabel 14. Skor DREAD sembilan ancaman aktif (`KK-01`)**

| ID | Ancaman (Ringkas) | Dm | Re | Ex | Af | Di | Total (0–50) | Level | Prioritas DREAD |
|:---:|:---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **T-01** | Manipulasi status booking tanpa cek kepemilikan (`updateStatus`) | `8` | `9` | `8` | `8` | `7` | **40** | **CRITICAL** | `1` |
| **T-02** | Flooding endpoint `/api/test-latency` melumpuhkan WebSocket Reverb | `7` | `9` | `9` | `8` | `7` | **40** | **CRITICAL** | `1` |
| **T-03** | Pemalsuan callback webhook Midtrans (potensi secret kosong) | `9` | `8` | `7` | `8` | `7` | **39** | **HIGH** | `3` |
| **T-04** | Degradasi CPU/disk via query Haversine berulang & upload 10MB | `7` | `8` | `8` | `8` | `7` | **38** | **HIGH** | `4` |
| **T-05** | Potensi Stored XSS pada kolom ulasan review & catatan booking | `7` | `8` | `7` | `8` | `7` | **37** | **HIGH** | `5` |
| **T-06** | Privilege escalation `role=admin` via `$fillable` model `User` | `9` | `8` | `7` | `7` | `6` | **37** | **HIGH** | `5` |
| **T-07** | Unggah berkas gambar manipulatif pada fitur jasa/profil/laporan | `8` | `7` | `6` | `7` | `6` | **34** | **HIGH** | `7` |
| **T-08** | Pencurian sesi database tidak terenkripsi (`SESSION_ENCRYPT=false`) | `8` | `7` | `6` | `7` | `6` | **34** | **HIGH** | `7` |
| **T-09** | IDOR manipulasi Hashids percakapan/konteks chat tanpa Policy | `6` | `8` | `7` | `6` | `6` | **33** | **HIGH** | `9` |

### 5.3 Penilaian CVSS v4.0 dan Padanan CVE

Kesembilan kerentanan aktif dinilai secara objektif menggunakan **CVSS v4.0 Base Metrics** (dihitung melalui kalkulator resmi FIRST) serta dipetakan ke **CWE utama** dan **padanan pola CVE dunia nyata** yang telah diverifikasi ke **CVE.org / NVD** pada `KK-02` dan `KK-03`.

**Tabel 15. Vektor, skor CVSS v4.0 Base, dan padanan CVE terverifikasi (`KK-02`, `KK-03`)**

| ID | CWE | Vector String CVSS v4.0 | Skor | Severity | Prio | Padanan CVE (Pola Dunia Nyata) | Kecocokan |
|:---:|:---|:---|---:|:---:|:---:|:---|:---|
| **T-01** | `CWE-639` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:H/VA:N/SC:N/SI:N/SA:N` | **7,1** | **HIGH** | `5` | `CVE-2026-21447` *(Bagisto Laravel IDOR order)* | Sebagian |
| **T-02** | `CWE-770` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:N/VI:N/VA:H/SC:N/SI:N/SA:N` | **8,7** | **HIGH** | `2` | `CVE-2026-23538` *(Feast WS `/ws/chat` DoS)* | Sebagian |
| **T-03** | `CWE-345` | `CVSS:4.0/AV:N/AC:L/AT:P/PR:N/UI:N/VC:N/VI:H/VA:N/SC:N/SI:N/SA:N` | **8,2** | **HIGH** | `3` | `CVE-2026-9832` *(WooCommerce Stripe secret kosong)* | Sebagian |
| **T-04** | `CWE-770` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:N/VI:N/VA:L/SC:N/SI:N/SA:N` | **5,3** | **MEDIUM** | `6` | `Tidak ditemukan` *(rujukan `CWE-770`)* | Tidak ditemukan |
| **T-05** | `CWE-79`  | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5,1** | **MEDIUM** | `8` | `CVE-2026-105124` *(PHP WCMS Stored XSS komentar)* | Sebagian |
| **T-06** | `CWE-915` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:H/VI:H/VA:H/SC:N/SI:N/SA:N` | **9,3** | **CRITICAL** | `1` | `CVE-2026-54175` *(Laravel `backpack/crud` User Mass Assignment)* | Sebagian |
| **T-07** | `CWE-434` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5,1** | **MEDIUM** | `8` | `CVE-2021-37330` *(Laravel Booking SVG upload XSS)* | Sebagian |
| **T-08** | `CWE-312` | `CVSS:4.0/AV:A/AC:L/AT:P/PR:N/UI:P/VC:H/VI:H/VA:N/SC:N/SI:N/SA:N` | **7,4** | **HIGH** | `4` | `CVE-2026-116896` *(REDAXO session DB plaintext)* | Sebagian |
| **T-09** | `CWE-639` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5,3** | **MEDIUM** | `6` | `CVE-2021-48022` *(Rocket.Chat IDOR chat history)* | Sebagian |

> **Catatan Penting Padanan CVE:** Nomor CVE hanya diterbitkan untuk perangkat lunak publik oleh CNA. Kesembilan temuan FindServices merupakan kesalahan logika/konfigurasi pada kode kustom internal, sehingga seluruh padanan di atas berstatus **analogi pola serupa (*Sebagian* / *Tidak ditemukan*)** untuk referensi industri—bukan pernyataan bahwa FindServices terdampak langsung CVE paket pihak ketiga tersebut. Hasil pengecekan dependensi juga memastikan `laravel/framework v12.69.2` sudah aman dari `CVE-2025-27515` dan `laravel/reverb v1.11.1` tidak terdampak `CVE-2024-50347`.

### 5.4 Perbandingan DREAD dan CVSS

Dari 9 kerentanan aktif yang dinilai oleh kedua metode, **2 menghasilkan level yang sama** (`T-03` dan `T-08`, keduanya `HIGH`) dan **7 menghasilkan level yang berbeda** (`T-01`, `T-02`, `T-04`, `T-05`, `T-06`, `T-07`, `T-09`).

```
Perbandingan Skor DREAD (0–50) vs CVSS v4.0 (0–10)
==========================================================================
ID   | DREAD (0–50)                      | CVSS v4.0 (0–10)       | Status
-----+-----------------------------------+------------------------+--------
T-01 | ████████████████████ 40 CRITICAL  | ██████████████ 7.1 HIGH| Berbeda
T-02 | ████████████████████ 40 CRITICAL  | █████████████████ 8.7 H| Berbeda
T-03 | ███████████████████▌ 39 HIGH      | ████████████████ 8.2 H | Sama
T-04 | ███████████████████  38 HIGH      | ██████████▌ 5.3 MEDIUM | Berbeda
T-05 | ██████████████████▌  37 HIGH      | ██████████ 5.1 MEDIUM  | Berbeda
T-06 | ██████████████████▌  37 HIGH      | ██████████████████▌9.3C| Berbeda
T-07 | █████████████████    34 HIGH      | ██████████ 5.1 MEDIUM  | Berbeda
T-08 | █████████████████    34 HIGH      | ███████████████ 7.4 H  | Sama
T-09 | █████████████████    33 HIGH      | ██████████▌ 5.3 MEDIUM | Berbeda
```

**Tabel 16. Perbandingan hasil DREAD dan CVSS v4.0 pada temuan paling kontras**

| ID | Level DREAD | Level CVSS | Sama / Beda | Penjelasan Perbedaan Metodologis |
|:---:|:---:|:---:|:---:|:---|
| **T-06** *(Mass Assignment Admin)* | **HIGH** (`37`) | **CRITICAL** (`9,3`) | **Berbeda** | **Pembalikan prioritas utama:** di DREAD, skor `Discoverability = 6` dan `Affected = 7` menahan totalnya di `37` (`HIGH`, peringkat 5), padahal secara teknis di CVSS v4.0 celah ini tidak butuh autentikasi (`PR:N`), tanpa interaksi user (`UI:N`), dan menghancurkan seluruh pilar CIA (`VC:H/VI:H/VA:H`) sehingga berplafon **9,3 CRITICAL (peringkat #1)**. |
| **T-01** *(IDOR Status Booking)* | **CRITICAL** (`40`) | **HIGH** (`7,1`) | **Berbeda** | Pada DREAD, `T-01` menempati peringkat #1 (`40`), sedangkan di CVSS v4.0 nilainya `7,1 HIGH` karena mensyaratkan akun login (`PR:L`) dan hanya berdampak parsial pada kerahasiaan (`VC:L`), bukan kompromi total sistem seperti `T-06`. |
| **T-02** *(DoS WebSocket Reverb)* | **CRITICAL** (`40`) | **HIGH** (`8,7`) | **Berbeda** | DREAD memberi nilai `40 CRITICAL` karena kemudahan serangan (`Re=9, Ex=9`), sementara pada CVSS v4.0 dampak ketersediaan murni (`VA:H` dengan `VC:N/VI:N`) secara matematis memiliki plafon di `8,7 HIGH`. |
| **T-05 & T-07** *(XSS & Upload)* | **HIGH** (`37` / `34`) | **MEDIUM** (`5,1`) | **Berbeda** | DREAD menilai kedua ancaman tinggi (`HIGH`) akibat potensi dampak luas, sedangkan CVSS v4.0 menurunkan tingkat keparahannya ke `5,1 MEDIUM` karena keduanya mensyaratkan akun terdaftar (`PR:L`), interaksi pasif korban (`UI:P`), dan dampak terbatas pada konteks browser/aplikasi (`VC:L/VI:L`). |
| **T-04 & T-09** *(Haversine & Chat)* | **HIGH** (`38` / `33`) | **MEDIUM** (`5,3`) | **Berbeda** | DREAD menaikkan skor karena mudah diotomatisasi (`Re=8`), sementara CVSS v4.0 memperhitungkan syarat login (`PR:L`) serta dampak terbatas (`VA:L` atau `VC:L/VI:L`) sehingga keduanya berlevel `MEDIUM`. |

**Implikasi Prioritas:** Jika tim hanya mengacu pada DREAD, `T-06` (pengambilalihan akun Admin) bisa tertinggal di belakang `T-01` dan `T-02`. Sebaliknya, CVSS v4.0 langsung menonjolkan `T-06` sebagai prioritas teknis #1 (`9,3`). Oleh karena itu, penentuan prioritas akhir dalam laporan ini menggabungkan keparahan teknis CVSS, posisi pada jalur serangan PASTA, dan dampak bisnis organisasi OCTAVE.

### 5.5 Analisis Akar Masalah

Kesembilan ancaman aktif bukan sembilan masalah terpisah, melainkan berakar pada **empat penyebab sistemik utama**:

**Tabel 17. Akar masalah dan ancaman turunannya**

| Akar Masalah | Ancaman Terkait | Perbaikan Sistemik (Daya Ungkit Tinggi) |
|:---|:---|:---|
| **1. Otorisasi dan pemisahan privilese tidak ditegakkan konsisten di Controller & Model** | `T-06`, `T-01`, `T-09` | Hapus `'role'` dari `$fillable` `User.php`, wajibkan `$request->validated()`, aktifkan kembali pengecekan kepemilikan `auth()->id()`, serta terapkan **Laravel Authorization Policy** terpusat (`BookingPolicy`, `ChatPolicy`). |
| **2. Endpoint publik/API tidak dilindungi autentikasi, rate limit, maupun guard konfigurasi** | `T-02`, `T-03`, `T-04` | Hapus/lindunginya route pengujian `/api/test-latency` (`auth:sanctum` + `throttle`), validasi ketat keberadaan `MIDTRANS_SERVER_KEY` (`abort(500)` jika kosong) + `hash_equals()` + `lockForUpdate()`, serta optimasi query Haversine & batas upload `2MB`. |
| **3. Konfigurasi keamanan *environment* dan transportasi sesi belum diperkeras (*hardening*)** | `T-08`, *(berkaitan `T-03`)* | Aktifkan `SESSION_ENCRYPT=true` di `.env`/`config/session.php`, paksa flag cookie `HttpOnly`, `Secure`, `SameSite=Lax`, serta buat skrip validasi `.env` otomatis sebelum rilis produksi. |
| **4. Sanitasi input/validasi konten belum seragam di backend sebagai *defense-in-depth*** | `T-05`, `T-07` | Terapkan `strip_tags()` pada komentar/catatan backend melengkapi auto-escape Vue `{{ }}`, pertahankan konversi gambar `.webp` via `Intervention\Image`, dan batasi eksekusi skrip pada folder `storage/`. |

---

## 6. Pemodelan Serangan (PASTA)

### 6.1 Tujuh Tahap PASTA

**Tabel 18. Ringkasan keluaran tujuh tahap PASTA (`KK-04`)**

| Tahap | Kegiatan | Hasil Analisis pada FindServices |
|:---:|:---|:---|
| **1** | *Define Objectives* | Menetapkan tujuan marketplace jasa lokal *real-time* beserta dampak bisnis (finansial, reputasi, operasional, kepatuhan **UU PDP**, dan verifikasi SHA-512 Midtrans). |
| **2** | *Define Technical Scope* | Mendata **9 komponen aset teknis** melintasi 5 batas kepercayaan (`TB-1` s.d. `TB-5`): browser klien, Admin, Midtrans, Cloudflare/Router, Laravel Core, Reverb, MySQL, File Storage, dan Log. |
| **3** | *Application Decomposition* | Mendekomposisi DFD (`dfd_diagram.png`) menjadi **22 elemen** (`4` entitas luar `E1–E4`, `10` proses `P0–P10.0`, `3` penyimpanan `D1–D3`, `5` trust boundary `TB-1–TB-5`). |
| **4** | *Threat Analysis* | Memetakan **9 ancaman aktif (`T-01`–`T-09`)** dari `KK-01` lengkap dengan pelaku, motif, dan teknik serangan (`OWASP API1/API3`, `MITRE ATT&CK T1499`, `CWE`). |
| **5** | *Vulnerability & Weakness Analysis* | Menghubungkan temuan kode aktual dengan skor Base CVSS v4.0 (`6,83` rata-rata, maks. `9,3`), padanan CVE terverifikasi, dan sinyal eksploitabilitas (`KK-02`, `KK-03`). |
| **6** | *Attack Modeling* | Menyusun **6 jalur serangan (*Attack Tree*)** dengan relasi logika **OR** (`Jalur 1` s.d. `Jalur 6`); seluruh jalur saat ini berstatus **`Belum diuji`** di lingkungan dinamis. |
| **7** | *Risk & Impact Analysis* | Menilai dampak bisnis (`1–5`) × likelihood (`1–5`) untuk 6 jalur: **3 KRITIS** (`Jalur 1`=20, `Jalur 3`=16, `Jalur 4`=16), **1 TINGGI** (`Jalur 2`=15), dan **2 SEDANG** (`Jalur 5`=8, `Jalur 6`=6). |

### 6.2 Pohon Serangan dan Risiko Bisnis

Keenam jalur serangan berikut berdiri sendiri (relasi **OR**): keberhasilan penyerang mengeksekusi salah satu jalur saja sudah cukup untuk menimbulkan kerugian bisnis bagi FindServices.

```mermaid
flowchart TD
    ROOT["TUJUAN PENYERANG\nKompromi Aset Kritis, Fraud Finansial, atau Kelumpuhan FindServices"]
    OR(("OR"))
    ROOT --- OR

    J1["Jalur 1 • Skor 20 KRITIS\nEskalasi Admin (T-06, CVSS 9.3)"]
    J1S1["Amati endpoint register / profil\nlalu kirim role=admin"]
    J1S2["User::$fillable menerima role\n-> lolos AdminMiddleware"]
    J1 --- J1S1 --> J1S2

    J2["Jalur 2 • Skor 15 TINGGI\nFraud Midtrans (T-03, T-01, CVSS 8.2)"]
    J2S1["Buat booking & amati order_id\nBOOK-hash-ts"]
    J2S2["Kirim POST /api/midtrans/callback\nsettlement (secret kosong / T-03)"]
    J2S3["Booking lunas tanpa bayar\n(+ opsi ubah status T-01)"]
    J2 --- J2S1 --> J2S2 --> J2S3

    J3["Jalur 3 • Skor 16 KRITIS\nSabotase Booking (T-01, CVSS 7.1)"]
    J3S1["Login akun biasa & enumerasi\nbooking_id pihak lain"]
    J3S2["PATCH status != confirmed\n(cek auth dikomentari) -> ubah sepihak"]
    J3 --- J3S1 --> J3S2

    J4["Jalur 4 • Skor 16 KRITIS\nDoS Reverb & CPU (T-02, T-04, CVSS 8.7)"]
    J4S1["Banjiri POST /api/test-latency\ntanpa auth & rate limit (T-02)"]
    J4S2["Kombinasi Haversine + upload 10MB\n-> Reverb & DB lumpuh (T-04)"]
    J4 --- J4S1 --> J4S2

    J5["Jalur 5 • Skor 8 SEDANG\nHijack Sesi / Injeksi (T-08, T-05, T-07, CVSS 7.4)"]
    J5S1["Sniffing LAN / akses DB sessions\nplaintext (SESSION_ENCRYPT=false)"]
    J5S2["(Atau) Payload review/media\n(teredam Vue {{ }} & .webp)"]
    J5 --- J5S1 --> J5S2

    J6["Jalur 6 • Skor 6 SEDANG\nKebocoran Chat (T-09, CVSS 5.3)"]
    J6S1["Login & enumerasi user_id\nHashids pada ChatController::index"]
    J6S2["Muat konteks chat tanpa\nChatPolicy terpusat"]
    J6 --- J6S1 --> J6S2

    OR --> J1 & J2 & J3 & J4 & J5 & J6
```
*Gambar 2. Pohon serangan (*Attack Tree*) terhadap aplikasi FindServices (`KK-04`).*

**Tabel 19. Penilaian jalur serangan dan risiko bisnis (PASTA Tahap 6–7)**

| Jalur | Ancaman | Skenario Risiko | Kategori Dampak | CVSS Maks. | D | L | Skor | Level | Uji Jalur |
|:---:|:---:|:---|:---|:---:|:---:|:---:|:---:|:---:|:---|
| **Jalur 1** | `T-06` | Pengambilalihan hak akses Admin via mass assignment `role=admin` pada model `User` | Legal/Kepatuhan | `9,3` | `5` | `4` | **20** | **KRITIS** | Belum diuji |
| **Jalur 2** | `T-03, T-01` | Pemalsuan callback webhook Midtrans yang melunaskan booking tanpa transfer uang nyata | Finansial | `8,2` | `5` | `3` | **15** | **TINGGI** | Belum diuji |
| **Jalur 3** | `T-01` | Perubahan status pesanan milik pengguna lain sepihak (`updateStatus` dikomentari) | Operasional | `7,1` | `4` | `4` | **16** | **KRITIS** | Belum diuji |
| **Jalur 4** | `T-02, T-04` | Kelumpuhan WebSocket Reverb & degradasi CPU/disk server via flooding dan Haversine | Operasional | `8,7` | `4` | `4` | **16** | **KRITIS** | Belum diuji |
| **Jalur 5** | `T-08, T-05, T-07` | Pembajakan akun via sesi plaintext DB (`SESSION_ENCRYPT=false`) atau injeksi konten | Reputasi | `7,4` | `4` | `2` | **8** | **SEDANG** | Belum diuji |
| **Jalur 6** | `T-09` | Kebocoran privasi percakapan/konteks booking akibat ketiadaan Policy di `ChatController` | Legal/Kepatuhan | `5,3` | `3` | `2` | **6** | **SEDANG** | Belum diuji |

### 6.3 Narasi Skenario

**Jalur 1: Pengambilalihan kendali penuh platform sebagai Administrator (`T-06`)**  
Pelaku publik maupun pengguna biasa masuk melalui endpoint registrasi atau pembaruan profil dari `TB-1` dengan menambahkan field JSON `role=admin` pada payload HTTP. Karena properti `protected $fillable` di `app/Models/User.php` baris 26 masih mencantumkan `'role'`, Eloquent dapat menerima kolom tersebut apabila data masukan tidak disaring ketat sebelum `create`/`update`, sehingga penyerang lolos `AdminMiddleware` dan mengendalikan modul moderasi laporan, kategori jasa, serta data pengguna (dampak fatal bagi reputasi & UU PDP). **Titik pemutus paling efektif** adalah menghapus `'role'` dari `$fillable` `User.php` dan memaksakan `$request->validated()`, karena hal ini memutus jalur eskalasi sejak lapisan model sekalipun ada controller baru yang lalai memfilter input.

**Jalur 2: Fraud finansial melalui pemalsuan callback webhook Midtrans (`T-03`, `T-01`)**  
Pelaku yang memiliki akun Customer membuat pesanan jasa resmi untuk mengamati format `order_id` (`BOOK-{hash}-{timestamp}`), lalu memanfaatkan pengecualian CSRF pada `/api/midtrans/callback` (`bootstrap/app.php:22`) dari `TB-1` untuk mengirim payload JSON `settlement` palsu apabila `MIDTRANS_SERVER_KEY` di `.env` target dalam keadaan kosong/default. Dampaknya adalah kerugian finansial langsung karena pesanan berubah status menjadi lunas tanpa uang nyata, yang juga dapat dikombinasikan dengan manipulasi status `T-01`. **Titik pemutus paling efektif** adalah menambahkan *guard* penolakan instan (`abort(500)`) di `PaymentCallbackController::handle` apabila `$serverKey` kosong, menggunakan `hash_equals()`, serta memverifikasi ulang status ke API resmi Midtrans sebelum mengubah status bayar di DB.

**Jalur 3: Sabotase status pesanan milik pengguna lain secara sepihak (`T-01`)**  
Penyerang cukup mendaftar sebagai pengguna biasa (`Customer` atau `Service Provider`) dari `TB-1`, melakukan enumerasi atau menebak `booking_id` pengguna lain, lalu mengirim request `PATCH` ke `BookingController::updateStatus` dengan status selain `'confirmed'`. Karena baris 230 yang mengecek `auth()->id()` dikomentari dan cabang `else` (baris 299–300) tidak memiliki pengecekan pemilik, status pesanan korban langsung berubah sepihak (misalnya dibatalkan atau diselesaikan paksa), sehingga melumpuhkan keandalan transaksi operasional. **Titik pemutus paling efektif** adalah mengaktifkan kembali guard kepemilikan pada baris 230 di `BookingController::updateStatus` serta menerapkan `BookingPolicy` terpusat untuk memvalidasi peran dan transisi state yang sah.

**Jalur 4: Pelumpuhan layanan real-time dan degradasi server (`T-02`, `T-04`)**  
Penyerang anonim atau bot eksternal dari `TB-1` menembak endpoint pengujian `POST /api/test-latency` (`routes/api.php:15–52`) dengan ribuan request paralel tanpa perlu login, sehingga memicu antrean event `TestLatency` massal ke daemon Laravel Reverb (`TB-4`) hingga memori habis dan fitur chat/notifikasi mati. Serangan ini dapat diperparah oleh pengguna berakun yang memanggil pencarian radius Haversine (`MarketplaceController.php:57–64`) berulang kali dan mengunggah banyak berkas berukuran 10MB (`T-04`) sehingga membebani CPU MySQL serta kapasitas disk (`TB-5`). **Titik pemutus paling efektif** adalah menghapus atau membatasi route `/api/test-latency` dari lingkungan produksi (`404` / `auth:sanctum` + `throttle`) untuk langsung menghentikan vektor banjir tanpa autentikasi.

**Jalur 5: Pembajakan sesi plaintext dan injeksi konten media/ulasan (`T-08`, `T-05`, `T-07`)**  
Penyerang yang berada di segmen jaringan lokal yang sama (mis. WiFi publik tanpa isolasi) atau memperoleh akses baca ke tabel database `sessions` (`TB-5`) memanfaatkan konfigurasi `SESSION_ENCRYPT=false` (`config/session.php:50`) untuk membaca dan mengambil alih ID sesi aktif korban tanpa password (`T-08`). Secara paralel di jalur yang sama, penyerang berakun mencoba menyisipkan skrip pada komentar ulasan (`T-05`) atau berkas gambar manipulatif (`T-07`), meskipun di kode aktual dampak `T-05` dan `T-07` telah teredam oleh auto-escape `{{ }}` Vue 3 serta re-encoding `.webp` oleh `Intervention\Image`. **Titik pemutus paling efektif** adalah mengaktifkan `SESSION_ENCRYPT=true` disertai flag cookie `Secure/HttpOnly` serta memastikan HTTPS end-to-end selalu aktif.

**Jalur 6: Kebocoran privasi percakapan atau konteks transaksi (`T-09`)**  
Pengguna terdaftar masuk melalui modul chat (`TB-1 -> TB-3`) lalu memanipulasi parameter `user_id` atau `booking_id` berbasis Hashids pada URL `ChatController::index` (`ChatController.php:59–96`). Karena `index()` hanya melakukan *decode* Hashids dan menyusun query `where(...)->orWhere(...)` tanpa pengelompokan closure luar maupun Laravel `ChatPolicy` terpusat, konteks layanan atau metadata partner berisiko terbaca di luar relasi transaksi yang sah (meskipun `ChatController::destroy` di baris 243 sudah terlindungi oleh cek `sender_id !== Auth::id()`). **Titik pemutus paling efektif** adalah membungkus kondisi query ke dalam closure serta mewajibkan otorisasi `ChatPolicy` berbasis keterlibatan transaksi.

---

## 7. Evaluasi Risiko Organisasi (OCTAVE)

Hasil pemodelan PASTA diperluas menjadi register risiko organisasi pada kerangka **OCTAVE** (`KK-05`). Pada `F3_Risiko`, **6 skenario jalur serangan PASTA (`R-01` s.d. `R-06`)** menggunakan nilai baseline skor PASTA, **3 ancaman yang tergabung dalam jalur multi-ancaman (`T-04`, `T-05`, `T-07`)** dipisahkan menjadi risiko tersendiri (**`R-07` s.d. `R-09`**, asal `Tambahan`) agar memiliki kontrol teknis dan kriteria penerimaan yang spesifik, serta **3 risiko non-siber/operasional (`R-10` s.d. `R-12`)** ditambahkan dari hipotesis `X-01`–`X-03` (`BELUM DINILAI` karena belum dilakukan wawancara operasional dan audit konfigurasi server target).

### 7.1 Register Risiko

**Tabel 20. Register risiko organisasi FindServices (`KK-05` / `F3_Risiko`)**

| ID | Aset | Ancaman | Asal | Skenario Risiko Organisasi | Kategori Dampak | D | L | Skor | Level | Keputusan | Status Validasi |
|:---:|:---|:---:|:---|:---|:---|:---:|:---:|:---:|:---:|:---|:---|
| **R-01** | `A-01; A-02; A-05` | `T-06` | `Jalur PASTA` | Pengambilalihan hak akses Administrator melalui mass assignment `role=admin` pada model `User` | Legal/Kepatuhan | `5` | `4` | **20** | **KRITIS** | `Mitigasi` | Dalam verifikasi |
| **R-02** | `A-02` | `T-03; T-01` | `Jalur PASTA` | Pemalsuan callback webhook Midtrans yang melunaskan transaksi booking tanpa pembayaran uang nyata | Finansial | `5` | `3` | **15** | **TINGGI** | `Mitigasi` | Belum divalidasi |
| **R-03** | `A-02` | `T-01` | `Jalur PASTA` | Perubahan status pesanan milik pengguna lain secara sepihak akibat cek kepemilikan `BookingController::updateStatus` dikomentari | Operasional | `4` | `4` | **16** | **KRITIS** | `Mitigasi` | Dalam verifikasi |
| **R-04** | `A-03` | `T-02; T-04` | `Jalur PASTA` | Kelumpuhan layanan WebSocket Reverb dan degradasi CPU/disk server akibat banjir request `/api/test-latency`, query Haversine, & upload 10MB | Operasional | `4` | `4` | **16** | **KRITIS** | `Mitigasi` | Dalam verifikasi |
| **R-05** | `A-01; A-05` | `T-08; T-05; T-07` | `Jalur PASTA` | Pembajakan akun pengguna melalui sesi database tidak terenkripsi (`SESSION_ENCRYPT=false`), atau injeksi konten pada ulasan/media | Reputasi | `4` | `2` | **8** | **SEDANG** | `Mitigasi` | Belum divalidasi |
| **R-06** | `A-04` | `T-09` | `Jalur PASTA` | Kebocoran privasi percakapan atau konteks booking antar pengguna akibat ketiadaan Policy terpusat di `ChatController` | Legal/Kepatuhan | `3` | `2` | **6** | **SEDANG** | `Mitigasi` | Dalam verifikasi |
| **R-07** | `A-03; A-05` | `T-04` | `Tambahan` | Degradasi CPU database & penuhnya disk server akibat query radius Haversine berulang tanpa cache dan batas upload 10MB | Operasional | `3` | `3` | **9** | **SEDANG** | `Mitigasi` | Dalam verifikasi |
| **R-08** | `A-05; A-01` | `T-05` | `Tambahan` | Penyisipan payload skrip pada kolom ulasan/catatan booking yang berisiko Stored XSS bila dirender tanpa escaping | Reputasi | `3` | `2` | **6** | **SEDANG** | `Mitigasi` | Dalam verifikasi |
| **R-09** | `A-05` | `T-07` | `Tambahan` | Pengunggahan berkas gambar manipulatif pada fitur foto jasa, profil, atau laporan ke direktori publik | Operasional | `3` | `2` | **6** | **SEDANG** | `Mitigasi` | Dalam verifikasi |
| **R-10** | `A-01; A-02; A-06` | `X-01` | `Hipotesis` | Kesalahan manusia saat deployment menyebabkan `APP_DEBUG=true` atau kunci rahasia `.env` kosong di produksi | Legal/Kepatuhan | `–` | `–` | `–` | **BELUM DINILAI** | `–` | Hipotesis |
| **R-11** | `A-03; A-06` | `X-02` | `Hipotesis` | Kegagalan daemon Reverb, crash MySQL, atau disk penuh menghentikan layanan tanpa pemulihan cepat | Operasional | `–` | `–` | `–` | **BELUM DINILAI** | `–` | Hipotesis |
| **R-12** | `A-02; A-03` | `X-03` | `Hipotesis` | Gangguan layanan pihak ketiga (Midtrans API atau Cloudflare Tunnel) memutus pembayaran digital & akses publik | Operasional | `–` | `–` | `–` | **BELUM DINILAI** | `–` | Hipotesis |

### 7.2 Peta Risiko

Berikut pemetaan 9 risiko yang telah dinilai (`R-01` s.d. `R-09`) pada matriks **Dampak (`D`) × Kemungkinan (`L`)** skala `5 × 5` untuk kondisi awal (*inherent*) dibanding target residual setelah kontrol diterapkan:

**Gambar 3. Peta risiko awal dan target risiko residual (`R-01` s.d. `R-09`)**

**A. Peta Risiko Awal (*Inherent Risk*)**

| Dampak \ L | `L = 1` *(Sangat Jarang)* | `L = 2` *(Jarang)* | `L = 3` *(Mungkin)* | `L = 4` *(Sering/Mudah)* | `L = 5` *(Hampir Pasti)* |
|:---:|:---:|:---:|:---:|:---:|:---:|
| **Dampak 5** | `5` *(Rendah)* | `10` *(Sedang)* | **`R-02`** (`15` **TINGGI**) | **`R-01`** (`20` **KRITIS**) | `25` *(Kritis)* |
| **Dampak 4** | `4` *(Rendah)* | **`R-05`** (`8` **SEDANG**) | `12` *(Tinggi)* | **`R-03`, `R-04`** (`16` **KRITIS**) | `20` *(Kritis)* |
| **Dampak 3** | `3` *(Rendah)* | **`R-06`, `R-08`, `R-09`** (`6` **SEDANG**) | **`R-07`** (`9` **SEDANG**) | `12` *(Tinggi)* | `15` *(Tinggi)* |
| **Dampak 2** | `2` *(Rendah)* | `4` *(Rendah)* | `6` *(Sedang)* | `8` *(Sedang)* | `10` *(Sedang)* |
| **Dampak 1** | `1` *(Rendah)* | `2` *(Rendah)* | `3` *(Rendah)* | `4` *(Rendah)* | `5` *(Rendah)* |

**B. Peta Target Risiko Residual (*Estimasi Pasca-Kontrol, Belum Diuji*)**

| Dampak \ L | `L = 1` *(Sangat Jarang)* | `L = 2` | `L = 3` | `L = 4` | `L = 5` |
|:---:|:---:|:---:|:---:|:---:|:---:|
| **Dampak 5** | **`R-01`, `R-02`** (`5` **RENDAH**) | `10` | `15` | `20` | `25` |
| **Dampak 4** | **`R-03`, `R-04`, `R-05`** (`4` **RENDAH**) | `8` | `12` | `16` | `20` |
| **Dampak 3** | **`R-06`, `R-07`, `R-08`, `R-09`** (`3` **RENDAH**) | `6` | `9` | `12` | `15` |
| **Dampak 2** | `2` *(Rendah)* | `4` | `6` | `8` | `10` |
| **Dampak 1** | `1` *(Rendah)* | `2` | `3` | `4` | `5` |

*(Catatan: `R-10`, `R-11`, dan `R-12` tidak dipetakan ke matriks karena masih berstatus `BELUM DINILAI`.)*

**Interpretasi Peta Risiko:** Pada kondisi awal, risiko terberat terkumpul di kuadran kanan atas (`L = 3–4`, `D = 4–5`), yakni **`R-01` (`20`)**, **`R-03` (`16`)**, **`R-04` (`16`)**, dan **`R-02` (`15`)**. Kesemuanya memiliki karakteristik serupa: celah logika atau konfigurasi di lapisan aplikasi yang dapat dieksploitasi tanpa prasyarat sulit (`L >= 3`). Sebaliknya, `R-05` s.d. `R-09` berada di area `SEDANG` karena membutuhkan posisi jaringan (`T-08`), teredam kontrol bawaan framework (`T-05` Vue auto-escape, `T-07` konversi `.webp`), atau berdampak terbatas (`T-09`, `T-04`). Kontrol preventif pada kode sumber secara langsung menekan nilai `Likelihood` ke `1`, memindahkan seluruh risiko dinilai ke kolom kiri (`L = 1`).

### 7.3 Target Risiko Residual

**Tabel 21. Skor awal dan target risiko residual per risiko (`KK-05` / `F3_Mitigasi`)**

| ID | Awal (`D × L`) | Level Awal | Target (`D × L`) | Level Target | Pertimbangan Teknis Penurunan Risiko |
|:---:|:---:|:---:|:---:|:---:|:---|
| **R-01** | `5 × 4 = 20` | **KRITIS** | `5 × 1 = 5` | **RENDAH** | Menghapus `'role'` dari `$fillable` memutus vektor mass assignment (`L -> 1`), sedangkan potensi dampak akun admin tetap katastrofik (`D = 5`). |
| **R-02** | `5 × 3 = 15` | **TINGGI** | `5 × 1 = 5` | **RENDAH** | Guard `MIDTRANS_SERVER_KEY` kosong + `hash_equals()` + `lockForUpdate()` + cek API Midtrans memblokir pemalsuan callback (`L -> 1`); nilai transaksi tetap kritikal (`D = 5`). |
| **R-03** | `4 × 4 = 16` | **KRITIS** | `4 × 1 = 4` | **RENDAH** | Cek `auth()->id()` dan `BookingPolicy` menutup perubahan status lintas pengguna (`L -> 1`), sementara dampak operasional jika mekanisme otorisasi gagal tetap `4`. |
| **R-04** | `4 × 4 = 16` | **KRITIS** | `4 × 1 = 4` | **RENDAH** | Penutupan route `/api/test-latency` menghilangkan pemicu DoS tanpa autentikasi (`L -> 1`); *catatan reviu:* apabila serangan banjir diarahkan ke endpoint publik lain tanpa WAF Cloudflare, `L` praktis masih dapat tersisa di `2` (`SEDANG`). |
| **R-05** | `4 × 2 = 8` | **SEDANG** | `4 × 1 = 4` | **RENDAH** | `SESSION_ENCRYPT=true` serta flag cookie `HttpOnly/Secure` mencegah pembacaan payload sesi plaintext (`L -> 1`). |
| **R-06** | `3 × 2 = 6` | **SEDANG** | `3 × 1 = 3` | **RENDAH** | `ChatPolicy` dan pengelompokan closure query `ChatController::index` menutup kebocoran konteks antar pengguna (`L -> 1`). |
| **R-07** | `3 × 3 = 9` | **SEDANG** | `3 × 1 = 3` | **RENDAH** | Caching Haversine dan batas upload `2MB` + throttle menurunkan peluang saturasi CPU/disk (`L -> 1`). |
| **R-08** | `3 × 2 = 6` | **SEDANG** | `3 × 1 = 3` | **RENDAH** | Sanitasi `strip_tags()` di backend melengkapi auto-escape Vue `{{ }}` (`L -> 1`). |
| **R-09** | `3 × 2 = 6` | **SEDANG** | `3 × 1 = 3` | **RENDAH** | Re-encoding `.webp` + pembatasan MIME + non-executable storage menutup vektor media berbahaya (`L -> 1`). |
| **R-10..R-12** | `–` | **BELUM DINILAI** | `–` | **BELUM DINILAI** | Menunggu audit `.env` target produksi, uji restore backup, dan wawancara operasional. |

### 7.4 Reviu dan Penyesuaian terhadap Kertas Kerja

Sebelum laporan difinalkan, seluruh kertas kerja (`KK-01` s.d. `KK-05`) direviu ulang terhadap kode sumber aktual FindServices agar konsisten dan dapat ditelusuri. Penyesuaian yang dicatat pada laporan ini dirangkum pada tabel berikut:

**Tabel 22. Log reviu dan penyesuaian terhadap kertas kerja**

| No | Objek | Kondisi di Kertas Kerja Awal | Penyesuaian / Catatan di Laporan Ini | Alasan Penyesuaian |
|:---:|:---|:---|:---|:---|
| **1** | Jumlah ancaman aktif (`T-10`) | `KK-01` (STRIDE-DREAD) mencantumkan `10` ancaman (`T-01`–`T-10`), sedangkan `KK-02`, `KK-04`, dan `KK-05` memakai `9` ancaman (`T-01`–`T-09`) | Laporan diseragamkan menjadi **9 ancaman aktif (`T-01`–`T-09`)** pada seluruh bab & lampiran | `T-10` (`APP_DEBUG=false`) sudah termitigasi secara konfigurasi; pengecualiannya membuat statistik DREAD (`9` ancaman, rata-rata `36,89`, `I=4`) konsisten 100% dengan CVSS, PASTA, dan OCTAVE. |
| **2** | Nomor CVE pada `KK-01` | Kolom ID di `KK-01` masih memuat CVE lama (`CVE-2023-28438`, `CVE-2023-34449`, dll.) | Hanya memakai **CVE terverifikasi dari `KK-02` & `KK-03`** (`CVE-2026-21447`, `CVE-2026-23538`, dst.) | CVE lama pada `KK-01` terbukti tidak cocok saat dicek ke NVD/CVE.org (mis. merujuk ke Pimcore, Rust `ink!`, `sudoedit`). |
| **3** | Definisi `TB-1`–`TB-5` | Batas `TB-1`–`TB-5` di `KK-01` (`Profil_Aplikasi`) agak berbeda penamaannya dengan `KK-04`/`KK-05` | Mengacu pada zona **`dfd_diagram.png` / PASTA (`KK-04`)** | Menjamin keselarasan 100% antara diagram DFD, narasi serangan, dan inventaris komponen. |
| **4** | Konteks kode `T-05`, `T-07`, `T-09`, & `T-01 (E)` | `KK-01` belum mencatat mitigasi bawaan Vue/WebP/`destroy`, dan `T-01` mencentang `E` | Skor Excel **dipertahankan persis**, catatan mitigasi bawaan & definisi `E` didokumentasikan | Menjaga integritas angka kertas kerja sekaligus menampilkan kejujuran analisis kode sumber aktual (`KK-03`). |
| **5** | Target residual `R-04` (`L=1`) | `KK-05` (`F3_Mitigasi`) menargetkan seluruh `R-01`–`R-09` turun ke `L=1` (`RENDAH`) | Skor target Excel tetap dicatat (`4 × 1 = 4`), dengan catatan kehati-hatian pada `R-04` | Rate limiting menurunkan risiko DoS secara drastis, tetapi risiko banjir trafik di endpoint publik baru benar-benar mendekati `L=1` bila disertai proteksi WAF/CDN di luar aplikasi. |

---

## 8. Rencana Penanganan Risiko

### 8.1 Strategi

Opsi penanganan yang dipilih untuk seluruh risiko terukur (`R-01` s.d. `R-09`) adalah **Mitigasi (*risk reduction*)**, sedangkan `R-10` s.d. `R-12` berstatus **evaluasi/penilaian lanjutan** sampai hasil audit konfigurasi server dan wawancara operasional tersedia. Belum ada risiko Kritis maupun Tinggi yang diusulkan untuk *diterima* maupun *dihindari*.

Urutan eksekusi disusun berdasarkan tiga prinsip praktis: (1) **tutup celah otorisasi dan pintu masuk tanpa autentikasi terlebih dahulu** (*`R-01`, `R-03`, `R-04`/`T-02`*) karena tidak memerlukan perubahan skema database besar dan langsung memutus 3 jalur serangan `KRITIS`; (2) **perketat verifikasi transaksi finansial dan konfigurasi `.env`** (*`R-02`, `R-05`*) sebelum menerima transaksi riil; dan (3) **terapkan optimasi query, pembatasan unggahan, sanitasi *defense-in-depth*, serta rencana kontinuitas (`R-06` s.d. `R-12`)** dalam siklus pemeliharaan jangka pendek–menengah.

### 8.2 Peta Jalan Perbaikan

**Tabel 23. Peta jalan remediasi terprioritas**

| Fase | Tindakan Utama | Ancaman / Risiko | PIC (Usulan) |
|:---|:---|:---|:---|
| **P0 — Darurat**<br>*(0–7 hari / Sebelum Go-Live)* | 1. Hapus `'role'` dari `$fillable` `app/Models/User.php` dan terapkan `$request->validated()`<br>2. Aktifkan kembali cek `auth()->id()` pada `BookingController::updateStatus` + `BookingPolicy`<br>3. Hapus atau tutup route `POST /api/test-latency` di produksi (`routes/api.php`)<br>4. Tambah guard `abort(500)` bila `MIDTRANS_SERVER_KEY` kosong, pakai `hash_equals()`, & DB `lockForUpdate()` di `PaymentCallbackController` | `T-06` (`R-01`), `T-01` (`R-03`), `T-02` (`R-04`), `T-03` (`R-02`) | Backend Developer, DevOps |
| **P1 — Jangka Pendek**<br>*(8–30 hari)* | 1. Aktifkan `SESSION_ENCRYPT=true`, HTTPS paksa, dan cookie `HttpOnly; Secure; SameSite=Lax`<br>2. Bungkus `where/orWhere` di `ChatController::index` dengan closure + terapkan `ChatPolicy`<br>3. Optimasi query geolokasi Haversine (bounding box/cache) & turunkan upload max ke `2048` KB (2MB) + `throttle`<br>4. Tambah `strip_tags()` di `BookingController::storeReview`, pertahankan `.webp`, & harden izin direktori `storage/` | `T-08` (`R-05`), `T-09` (`R-06`), `T-04` (`R-07`), `T-05` (`R-08`), `T-07` (`R-09`) | Backend / Frontend Dev, SysAdmin |
| **P2 — Jangka Menengah**<br>*(31–90 hari)* | 1. Otomasi validasi `.env` pada pipeline deploy (`APP_DEBUG=false`, secret non-empty)<br>2. Terapkan backup otomatis harian MySQL + storage dengan uji *restore* berkala & supervisor Reverb<br>3. Implementasi *timeout/circuit breaker* API Midtrans dan SOP fallback pembayaran tunai<br>4. Lakukan pengujian dinamis (pentest terkendali di staging) & nilai ulang `R-10`–`R-12` | `X-01` (`R-10`), `X-02` (`R-11`), `X-03` (`R-12`), seluruh `Jalur 1–6` | DevOps, SysAdmin, Operasional |

### 8.3 Kontrol per Risiko

**Tabel 24. Matriks kontrol teknis, kontrol organisasi, PIC, target waktu, dan kriteria keberhasilan (`KK-05`)**

| ID | Kontrol Teknis Usulan | Kontrol Organisasi Usulan | PIC | Target Waktu | Bukti / Kriteria Keberhasilan |
|:---:|:---|:---|:---|:---|:---|
| **R-01** | Hapus `'role'` dari `$fillable` `User.php`; gunakan `$request->validated()` & endpoint penetapan role khusus admin | Kebijakan review kode sebelum merge & prinsip *least privilege* | Backend Developer | `< 48 jam` | Uji HTTP POST `role=admin` saat daftar/profil ditolak/diabaikan; diff `User.php`; unit test lulus |
| **R-02** | Tolak callback jika `MIDTRANS_SERVER_KEY` kosong (`abort(500)`), pakai `hash_equals()`, tambah DB `lockForUpdate()` & cek API Midtrans | SOP verifikasi `.env` & rotasi kunci Midtrans pra-rilis; audit log transaksi | Backend Developer | `< 1 minggu` | Callback signature invalid/secret kosong hasilkan `403/500`; callback duplikat terblokir lock; log tercatat |
| **R-03** | Aktifkan cek `auth()->id()` pada semua cabang `BookingController::updateStatus` dan terapkan `BookingPolicy` | Checklist otorisasi endpoint *state-changing* & review kode wajib | Backend Developer | `< 48 jam` | Akun non-pemilik mengubah status booking mendapat `403 Forbidden`; feature test lulus |
| **R-04** | Hapus/nonaktifkan `/api/test-latency` di produksi (atau pasang `auth:sanctum` + `throttle`); tambah caching | SOP pembersihan route uji sebelum deploy & pantau kapasitas Reverb | Backend / DevOps | `< 1 minggu` | Route `/api/test-latency` mengembalikan `404` di produksi atau terbatasi `429 Too Many Requests` |
| **R-05** | Aktifkan `SESSION_ENCRYPT=true`, paksa HTTPS/TLS, flag cookie `HttpOnly`, `Secure`, `SameSite=Lax` | Standar konfigurasi `.env` produksi & audit berkala sesi | Backend / SysAdmin | `< 2 minggu` | Kolom `payload` tabel `sessions` terenkripsi (*ciphertext*) & header `Set-Cookie` memuat `HttpOnly; Secure` |
| **R-06** | Bungkus kondisi `where/orWhere` di `ChatController::index` dalam closure & terapkan `ChatPolicy` | Review kontrol akses modul privat & kebijakan privasi UU PDP | Backend Developer | `< 2 minggu` | Akun non-partisipan mengakses konteks/percakapan ditolak (`403/404`); feature test lulus |
| **R-07** | Bounding box / spatial index & cache hasil query Haversine; batas upload `max:2048` (2MB) + throttle | Kebijakan batas kuota penyimpanan pengguna & monitoring CPU/disk | Backend / DevOps | `< 2 minggu` | Latensi pencarian geolokasi stabil di uji beban terbatas; unggahan > 2MB ditolak (`422`) |
| **R-08** | Tambah sanitasi `strip_tags()` di `BookingController::storeReview` & pertahankan `{{ }}` tanpa `v-html` | Standar *secure coding* pencegahan XSS di template Vue/Blade | Backend / Frontend | `< 2 minggu` | Payload uji `<script>` tersimpan bersih atau tampil sebagai teks inert tanpa eksekusi DOM |
| **R-09** | Pertahankan `.webp` via `Intervention\Image`, batasi `mimes:jpeg,png,jpg,webp`, blokir eksekusi skrip di `storage` | Kebijakan hardening web server untuk direktori unggahan publik | Backend / SysAdmin | `< 2 minggu` | Berkas SVG/PHP disamarkan ditolak (`422`); direktori `storage` non-executable |
| **R-10** | Skrip validasi `.env` otomatis saat deploy (`APP_DEBUG=false`, `SESSION_ENCRYPT=true`, secret terisi) | SOP checklist pra-rilis produksi & pemisahan hak akses `.env` | DevOps / Lead Dev | Belum ditetapkan | Checklist rilis terisi & hasil audit `.env` terdokumentasi sebelum go-live |
| **R-11** | Backup otomatis harian MySQL + storage, supervisor daemon Reverb, alert disk/RAM | SOP backup, retensi, & jadwal uji *restore* berkala | SysAdmin / DevOps | Belum ditetapkan | Log backup otomatis & berita acara uji *restore* sukses di lingkungan staging |
| **R-12** | Timeout & *circuit breaker* pemanggilan API Midtrans serta fallback pembayaran tunai yang aman | Rencana kontinuitas layanan (BCP) & pemantauan status gateway | Backend / Operasional | Belum ditetapkan | Simulasi gangguan Midtrans ditangani anggun tanpa error 500 terbuka atau data rusak |

### 8.4 Pemantauan dan Uji Ulang

Karena perbaikan belum dieksekusi maupun diuji secara dinamis (`Status = Belum diuji / Usulan`), seluruh item risiko Kritis dan Tinggi wajib melalui siklus verifikasi terkendali di lingkungan *staging* lokal sebelum dinyatakan selesai.

**Tabel 25. Rencana uji ulang (*retest*) kontrol prioritas**

| ID | Skenario Uji | Hasil yang Diharapkan | Hasil Aktual Saat Ini | Status |
|:---:|:---|:---|:---|:---|
| **R-01** | Kirim `POST /register` & `PATCH /profile` menyertakan payload `role=admin` dari akun publik/biasa | Role tetap `customer`/`provider` (atau ditolak validasi), akses ke route admin mendapat `403` | Belum diterapkan perbaikan | **Belum diuji** |
| **R-02** | Simulasi `POST /api/midtrans/callback` dengan `MIDTRANS_SERVER_KEY` kosong & signature palsu serta request paralel | Mengembalikan `500` saat secret kosong, `403` saat signature salah, dan lock mencegah double update | Belum diuji di sandbox/staging | **Belum diuji** |
| **R-03** | Login sebagai Customer A/Provider B lalu kirim `PATCH` status (mis. `completed`/`cancelled`) pada booking milik user lain | Request ditolak dengan HTTP `403 Forbidden` dan status booking di DB tidak berubah | Cek baris 230 masih dikomentari | **Belum diuji** |
| **R-04** | Akses `POST /api/test-latency` tanpa token pada profil produksi & jalankan burst request terbatas di staging | Route tidak tersedia (`404`) atau terblokir `401`/`429 Too Many Requests`; daemon Reverb tetap stabil | Route masih terbuka tanpa auth/throttle | **Belum diuji** |
| **R-05** | Inspeksi langsung tabel `sessions` di MySQL dan header `Set-Cookie` setelah login dengan `SESSION_ENCRYPT=true` | Kolom `payload` berisi ciphertext terenkripsi; cookie memiliki flag `HttpOnly; Secure; SameSite=Lax` | Saat ini `SESSION_ENCRYPT=false` | **Belum diuji** |

**Aturan Tata Kelola Pemantauan:** (1) Tindakan fase `P0` dipantau hingga tuntas sebelum perilisan publik; (2) Risiko `KRITIS` dan `TINGGI` hanya dapat ditutup setelah dilampirkan bukti hasil *automated test* (`php artisan test`) atau log verifikasi staging; (3) Register risiko direviu setiap ada perubahan modul autentikasi, pembayaran, atau integrasi API baru; dan (4) Sisa risiko residual (khususnya `R-04` dan `R-10`–`R-12`) wajib disetujui oleh pemilik sistem.

---

## 9. Kesimpulan dan Saran

### 9.1 Kesimpulan

Menjawab rumusan masalah pada Bab 2.2 secara berurutan:

1. **Ancaman dan Kelemahan Utama pada FindServices:** Hasil analisis statis arsitektur dan kode sumber mengidentifikasi **9 ancaman aktif (`T-01` s.d. `T-09`)** yang tersebar di 5 batas kepercayaan (`TB-1`–`TB-5`), dengan dominasi kategori **Tampering (`6`)** dan **Information Disclosure (`4`)**. Kelemahan tersebut berpusat pada empat akar masalah: inkonsistensi otorisasi pada model/controller (`User::$fillable` memuat `'role'`, pengecekan kepemilikan `BookingController::updateStatus` dikomentari, tidak adanya `ChatPolicy`), endpoint pengujian dan parameter konfigurasi yang terbuka (`/api/test-latency` tanpa auth/throttle, tiadanya guard `MIDTRANS_SERVER_KEY` kosong), sesi database plaintext (`SESSION_ENCRYPT=false`), serta belum seragamnya sanitasi backend/optimasi query (`MarketplaceController` Haversine dan upload 10MB).
2. **Tingkat Risiko, Keparahan Teknis, Jalur Serangan, dan Risiko Organisasi:** Penilaian berjenjang menunjukkan postur risiko **KRITIS**:
   - Pada **DREAD**, ditemukan `2 CRITICAL` (`T-01`, `T-02` = `40`) dan `7 HIGH` (rata-rata `36,89/50`).
   - Pada **CVSS v4.0**, terdapat `1 CRITICAL` (`T-06` = `9,3`), `4 HIGH` (`T-02` `8,7`, `T-03` `8,2`, `T-08` `7,4`, `T-01` `7,1`), dan `4 MEDIUM` (rata-rata `6,83`), dengan `7` perbedaan level dibanding DREAD terutama pembalikan `T-06` menjadi prioritas teknis #1.
   - Pada **PASTA**, terpetakan `6` jalur serangan dengan `3 KRITIS` (`Jalur 1`=20, `Jalur 3`=16, `Jalur 4`=16), `1 TINGGI` (`Jalur 2`=15), dan `2 SEDANG` (rata-rata `13,5`).
   - Pada **OCTAVE**, terhadap `6` aset kritis (`A-01`–`A-06`) terregister `12` risiko (`3 KRITIS`, `1 TINGGI`, `5 SEDANG`, `3 BELUM DINILAI` hipotesis operasional).
3. **Kontrol dan Urutan Prioritas Penanganan:** Penanganan dilakukan melalui strategi **Mitigasi (*risk reduction*)** dalam tiga tahap: **Fase P0 (`0–7 hari`)** untuk memutus jalur Kritis/Tinggi utama (`R-01`, `R-03`, `R-04`, `R-02`), **Fase P1 (`8–30 hari`)** untuk enkripsi sesi, `ChatPolicy`, optimasi Haversine, pembatasan unggahan 2MB, serta sanitasi ulasan (`R-05`–`R-09`), dan **Fase P2 (`31–90 hari`)** untuk validasi `.env` otomatis, uji backup/restore, *circuit breaker* Midtrans, serta uji ulang dinamis (`R-10`–`R-12`). Jika seluruh kontrol diterapkan dan terverifikasi efektif, kesembilan risiko terukur diproyeksikan turun ke level **RENDAH** (`3–5`).

### 9.2 Keterbatasan

- Analisis dilakukan secara **statis (*static code review*)** terhadap repositori lokal; seluruh 6 jalur serangan PASTA dan rencana mitigasi OCTAVE masih berstatus **belum diuji secara dinamis**.
- Penilaian dampak bisnis organisasi dan risiko operasional (`R-10`–`R-12`) masih menggunakan **asumsi praktikum** karena wawancara langsung dengan narasumber operasional serta pemeriksaan server produksi belum dilaksanakan.
- Padanan CVE yang tercantum pada laporan merupakan **analogi pola kelemahan serupa** dari aplikasi/ekosistem lain (`Sebagian` atau `Tidak ditemukan`), bukan bukti kerentanan pada paket vendor pihak ketiga di FindServices.

### 9.3 Saran

- **Untuk Pemilik / Pengembang FindServices:** Segera eksekusi perbaikan **Fase P0** sebelum sistem dibuka ke publik, lengkapi *automated feature tests* (PHPUnit/Pest) khusus untuk uji otorisasi `BookingPolicy`, `ChatPolicy`, dan mass assignment `User`, serta tambahkan *pre-deployment checklist* untuk `.env` (`APP_DEBUG=false`, `SESSION_ENCRYPT=true`, dan `MIDTRANS_SERVER_KEY` terisi).
- **Untuk Analisis / Pengujian Lanjutan:** Lakukan pengujian penetrasi terkendali (*grey-box testing*) di lingkungan *staging* terisolasi untuk membuktikan seluruh skenario PASTA (`Jalur 1`–`6`), jalankan *load test* terbatas pada query Haversine dan Laravel Reverb, serta lakukan penilaian formal terhadap tiga risiko hipotesis (`R-10`–`R-12`).

---

## Daftar Pustaka

1. **CMU Software Engineering Institute (SEI).** (2001). *OCTAVE Method Implementation Guide Version 2.0*. Carnegie Mellon University.
2. **CMU Software Engineering Institute (SEI).** (2001). *OCTAVE Criteria Version 2.0 & Catalog of Practices Version 2.0*. Carnegie Mellon University.
3. **FIRST (Forum of Incident Response and Security Teams).** (2023). *Common Vulnerability Scoring System version 4.0: Specification Document*. Diakses dari https://www.first.org/cvss/v4.0/specification-document
4. **ISO/IEC.** (2022). *ISO/IEC 27001:2022 — Information security, cybersecurity and privacy protection — Information security management systems — Requirements*.
5. **ISO/IEC.** (2022). *ISO/IEC 27005:2022 — Information security, cybersecurity and privacy protection — Guidance on managing information security risks*.
6. **MITRE Corporation.** (2026). *Common Weakness Enumeration (CWE) Definitions (CWE-79, CWE-312, CWE-345, CWE-434, CWE-639, CWE-770, CWE-915)* & *MITRE ATT&CK (T1499)*. Diakses dari https://cwe.mitre.org/
7. **MITRE / CVE Program & NIST NVD.** (2021–2026). *CVE Records & National Vulnerability Database: CVE-2026-21447, CVE-2026-23538, CVE-2026-9832, CVE-2026-105124, CVE-2026-54175, CVE-2021-37330, CVE-2026-116896, CVE-2021-48022*. Diakses dari https://www.cve.org/ dan https://nvd.nist.gov/
8. **NIST.** (2012). *NIST Special Publication 800-30 Revision 1: Guide for Conducting Risk Assessments*. National Institute of Standards and Technology.
9. **OWASP Foundation.** (2021/2023). *OWASP Top 10:2021* & *OWASP API Security Top 10:2023 (API1 Broken Object Level Authorization, API3 Broken Object Property Level Authorization)*. Diakses dari https://owasp.org/
10. **Pemerintah Republik Indonesia.** (2022). *Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)*. Lembaran Negara Republik Indonesia Tahun 2022 Nomor 196.
11. **UcedaVélez, T., & Morana, M. M.** (2015). *Risk Centric Threat Modeling: Process for Attack Simulation and Threat Analysis (PASTA)*. John Wiley & Sons.
12. **Verizon.** (2025/2026). *Data Breach Investigations Report (DBIR)*. Verizon Enterprise Solutions.

---

## Lampiran A. Rincian Temuan (`T-01` s.d. `T-09`)

Seluruh sembilan temuan aktif disajikan berurutan sesuai ID pada kertas kerja `KK-01`, `KK-02`, `KK-03`, `KK-04`, dan `KK-05`. Nilai rahasia dan kredensial aktual disamarkan.

### Tabel 26. T-01 Manipulasi status pesanan (IDOR / BOLA) di `BookingController::updateStatus`

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `T, E` *(KK-01)*; Utama PASTA: `T` *(Tampering)* |
| **DREAD** | `40 / 50 (CRITICAL)` — `Dm=8, Re=9, Ex=8, Af=8, Di=7` |
| **CVSS v4.0** | `7,1 (HIGH)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:H/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-639` \| Aset: `A-02` \| CIA: `I, C` \| Risiko: `R-03` (dan bagian dari `R-02`) |
| **Deskripsi** | Penyerang yang terautentikasi memanipulasi parameter ID booking pada endpoint status booking di `BookingController::updateStatus` tanpa verifikasi kepemilikan akun, sehingga dapat mengubah status pesanan milik pengguna lain secara sepihak. |
| **Analisis** | Pada method `updateStatus`, cek kepemilikan `auth()->id()` dikomentari (`//`). Otorisasi hanya dicek pada cabang `if ($status === 'confirmed')`, sedangkan cabang `else` (baris 299–300) langsung memanggil `$booking->update(['status' => $status])`, sehingga siapa pun yang login dapat mengubah status menjadi `cancelled`, `in_progress`, atau `completed` atas booking pihak lain. |
| **Bukti** | `app/Http/Controllers/BookingController.php` baris 227–241 (baris 230 dikomentari) dan baris 299–301 (cabang `else`). |
| **Dasar Penilaian** | **DREAD:** Damage `8` (transaksi korban batal/manipulasi sepihak), Reproducibility `9` (ubah ID pada URL), Exploitability `8` (cukup request HTTP PATCH), Affected `8` (seluruh pengguna aktif), Discoverability `7` (inspeksi endpoint API). **CVSS:** `PR:L` karena wajib login; `VI:H/VC:L`. |
| **Rekomendasi** | Aktifkan kembali guard `if (auth()->id() !== $booking->provider_id && auth()->id() !== $booking->customer_id) abort(403);` dan terapkan `BookingPolicy` untuk mengatur otorisasi tiap transisi status. |
| **Cara Verifikasi** | Uji request `PATCH` oleh Customer A / Provider B terhadap booking milik user lain di staging; pastikan respons `403 Forbidden` dan status DB tidak berubah. |

### Tabel 27. T-02 Denial of Service / Flooding Endpoint `/api/test-latency` (WebSocket Reverb)

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `D` *(Denial of Service)* |
| **DREAD** | `40 / 50 (CRITICAL)` — `Dm=7, Re=9, Ex=9, Af=8, Di=7` |
| **CVSS v4.0** | `8,7 (HIGH)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:N/VI:N/VA:H/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-770`, `CWE-306` \| Aset: `A-03` \| CIA: `A` \| Risiko: `R-04` |
| **Deskripsi** | Penyerang tanpa autentikasi mengirimkan ribuan request ke endpoint uji latensi WebSocket Reverb (`/api/test-latency`) secara masif, membanjiri channel Reverb hingga server socket kehabisan memori dan lumpuh. |
| **Analisis** | Route pengujian beban `k6` tertinggal aktif di `routes/api.php` tanpa middleware `auth:sanctum` maupun `throttle`. Setiap panggilan langsung memicu `TestLatency::dispatch(...)` ke daemon Reverb (`P10.0`, port 8080). Versi terpasang `laravel/reverb v1.11.1` aman dari `CVE-2024-50347`, tetapi endpoint kustom ini menjadi pintu masuk DoS tanpa autentikasi. |
| **Bukti** | `routes/api.php` baris 15–52: `Route::post('/test-latency', ...)` tanpa middleware `auth:sanctum` maupun `throttle`. |
| **Dasar Penilaian** | **DREAD:** Damage `7` (chat & notifikasi real-time lumpuh), Reproducibility `9` (mudah diulang skrip load test), Exploitability `9` (publik tanpa login), Affected `8` (seluruh pengguna fitur real-time), Discoverability `7` (terbaca di `routes/api.php`). **CVSS:** `AV:N/PR:N/VA:H` (plafon DoS murni `8,7 HIGH`). |
| **Rekomendasi** | Hapus route `/api/test-latency` di lingkungan produksi atau lindungi ketat di balik flag environment lokal serta middleware `auth:sanctum` + `throttle:5,1`. |
| **Cara Verifikasi** | Jalankan `php artisan route:list` dan uji akses `POST /api/test-latency` di staging produksi (harus `404` atau `401`/`429`). |

### Tabel 28. T-03 Pemalsuan Callback Webhook Midtrans (Risiko `MIDTRANS_SERVER_KEY` Kosong)

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `S, T` *(KK-01)*; Utama PASTA: `S` *(Spoofing)* |
| **DREAD** | `39 / 50 (HIGH)` — `Dm=9, Re=8, Ex=7, Af=8, Di=7` |
| **CVSS v4.0** | `8,2 (HIGH)` — `CVSS:4.0/AV:N/AC:L/AT:P/PR:N/UI:N/VC:N/VI:H/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-345`, `CWE-347` \| Aset: `A-02` \| CIA: `I` \| Risiko: `R-02` |
| **Deskripsi** | Penyerang memalsukan notifikasi callback webhook Midtrans dengan memanfaatkan kemungkinan `MIDTRANS_SERVER_KEY` kosong pada konfigurasi `.env`, sehingga status pembayaran booking berubah menjadi lunas tanpa transfer uang nyata. |
| **Analisis** | Endpoint `/api/midtrans/callback` dikecualikan dari CSRF (`bootstrap/app.php:22`). `PaymentCallbackController::handle` sudah menghitung `hash("sha512", ... . $serverKey)`, tetapi belum menolak request bila `$serverKey` bernilai `null`/kosong, menggunakan pembanding `!==` alih-alih `hash_equals()`, serta belum memakai DB `lockForUpdate()` atau verifikasi balik ke API Status Midtrans. |
| **Bukti** | `app/Http/Controllers/PaymentCallbackController.php` baris 18–27 dan `bootstrap/app.php` baris 21–23. |
| **Dasar Penilaian** | **DREAD:** Damage `9` (kerugian finansial langsung), Reproducibility `8` (replay POST JSON), Exploitability `7` (perlu tahu struktur payload Midtrans & format `order_id`), Affected `8` (platform & mitra jasa), Discoverability `7` (route webhook standar). **CVSS:** `AT:P` karena bergantung pada prasyarat secret kosong; `PR:N/VI:H`. |
| **Rekomendasi** | Tambahkan `if (empty($serverKey)) abort(500);`, gunakan `hash_equals()`, kunci transaksi dengan `DB::transaction()` + `lockForUpdate()`, dan verifikasi ulang status pembayaran ke API Midtrans. |
| **Cara Verifikasi** | Uji pengiriman webhook dengan secret kosong dan signature tidak valid di sandbox/staging; verifikasi respons `500`/`403` dan duplikasi callback tidak memicu proses ganda. |

### Tabel 29. T-04 Resource Exhaustion via Query Geolokasi Haversine & Upload 10MB

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `D` *(Denial of Service)* |
| **DREAD** | `38 / 50 (HIGH)` — `Dm=7, Re=8, Ex=8, Af=8, Di=7` |
| **CVSS v4.0** | `5,3 (MEDIUM)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:N/VI:N/VA:L/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-770` \| Aset: `A-03; A-05` \| CIA: `A` \| Risiko: `R-07` (dan bagian dari `R-04`) |
| **Deskripsi** | Pengguna jahat memicu pencarian katalog dengan koordinat radius geolokasi berulang dan mengunggah banyak berkas berukuran hingga 10MB, sehingga membebani CPU database dan menghabiskan kapasitas disk server. |
| **Analisis** | `MarketplaceController` menjalankan perhitungan trigonometri Haversine (`acos`, `cos`, `sin`, `radians`) menggunakan `selectRaw` + `having` di atas seluruh baris aktif `services` tanpa bounding box index maupun caching, sementara fitur unggah foto jasa dan review masih mematok batas tinggi `max:10240` (10MB per berkas). |
| **Bukti** | `app/Http/Controllers/MarketplaceController.php` baris 52–64; `ServiceController.php` baris 63 & `BookingController.php` baris 473 (`max:10240`). |
| **Dasar Penilaian** | **DREAD:** Damage `7` (degradasi performa & potensi penuh disk), Reproducibility `8` (otomatis skrip loop), Exploitability `8` (akses endpoint pencarian/upload), Affected `8` (semua pengguna), Discoverability `7` (terlihat di UI filter & form upload). **CVSS:** `PR:L/VA:L` (degradasi parsial sumber daya). |
| **Rekomendasi** | Tambahkan filter *bounding box* koordinat + caching query Haversine, turunkan batas upload ke `max:2048` (2MB), dan terapkan `throttle` pada pencarian serta upload. |
| **Cara Verifikasi** | Lakukan *profiling* `EXPLAIN` query geolokasi, uji beban terbatas terhadap waktu respons pencarian, dan uji unggahan berkas > 2MB (harus `422`). |

### Tabel 30. T-05 Potensi Stored Cross-Site Scripting (XSS) pada Kolom Ulasan Review

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `T, I` *(KK-01)*; Utama PASTA: `T` *(Tampering)* |
| **DREAD** | `37 / 50 (HIGH)` — `Dm=7, Re=8, Ex=7, Af=8, Di=7` |
| **CVSS v4.0** | `5,1 (MEDIUM)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-79` \| Aset: `A-05; A-01` \| CIA: `I, C` \| Risiko: `R-08` (dan bagian dari `R-05`) |
| **Deskripsi** | Pengguna menyisipkan payload JavaScript ke kolom komentar ulasan (`comment`) pada `BookingController::storeReview` tanpa sanitasi tag HTML di backend, sehingga berisiko dieksekusi di browser bila dirender tanpa escaping. |
| **Analisis** | Validasi backend hanya memeriksa `'comment' => 'required|string|max:500'` dan menyimpan nilai mentah ke DB. Pada audit lanjutan codebase frontend (`KK-03`), komponen Vue saat ini merender komentar ulasan memakai interpolasi `{{ }}` yang otomatis di-escape (`v-html` hanya dipakai pada pagination link), sehingga celah ini bersifat *defense-in-depth* guna mencegah XSS apabila data dirender dengan `{!! !!}` atau `v-html` di kemudian hari. |
| **Bukti** | `app/Http/Controllers/BookingController.php` baris 470–475 & 500 (`'review' => $request->comment`). |
| **Dasar Penilaian** | **DREAD:** Damage `7` (risiko DOM/sesi bila tereksekusi), Reproducibility `8` (tersimpan di DB), Exploitability `7`, Affected `8`, Discoverability `7` (input review terbuka). **CVSS:** `PR:L` (butuh booking), `UI:P` (korban membuka halaman ulasan), `VC:L/VI:L`. |
| **Rekomendasi** | Tambahkan `strip_tags()` saat menyimpan `review` di `BookingController::storeReview` dan pertahankan larangan penggunaan `v-html` pada konten masukan pengguna. |
| **Cara Verifikasi** | Masukkan string uji inert `<script>alert(1)</script>` di staging; verifikasi tag HTML dibersihkan saat disimpan dan tampil sebagai teks biasa di UI. |

### Tabel 31. T-06 Privilege Escalation via Mass Assignment (`role=admin`) pada Model `User`

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `E, T` *(KK-01)*; Utama PASTA: `E` *(Elevation of Privilege)* |
| **DREAD** | `37 / 50 (HIGH)` — `Dm=9, Re=8, Ex=7, Af=7, Di=6` |
| **CVSS v4.0** | `9,3 (CRITICAL)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:H/VI:H/VA:H/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-915`, `CWE-269` \| Aset: `A-01; A-02; A-05` \| CIA: `C, I, A` \| Risiko: `R-01` |
| **Deskripsi** | Penyerang menyisipkan parameter `role=admin` dalam payload HTTP saat registrasi atau pembaruan profil sehingga hak aksesnya berpotensi meningkat menjadi Administrator karena `'role'` berada di dalam array `$fillable` model `User`. |
| **Analisis** | Mencantumkan atribut sensitif otorisasi (`'role'`) ke dalam `$fillable` melanggar prinsip *least privilege* pada Eloquent ORM. Apabila ada metode controller atau pembaruan masa depan yang memanggil `User::create($request->all())` atau `update($request->all())`, penyerang publik langsung menjadi Administrator yang lolos `AdminMiddleware` dan menguasai seluruh platform. |
| **Bukti** | `app/Models/User.php` baris 22–31 (khususnya baris 26 mencantumkan `'role'`). |
| **Dasar Penilaian** | **DREAD:** Damage `9` (kendali penuh Admin), Reproducibility `8`, Exploitability `7` (manipulasi payload HTTP), Affected `7`, Discoverability `6`. **CVSS:** `AV:N/PR:N/UI:N/VC:H/VI:H/VA:H` menghasilkan **9,3 CRITICAL** (prioritas teknis #1). |
| **Rekomendasi** | Keluarkan `'role'` dari `$fillable` pada `app/Models/User.php`, gunakan `$request->validated()` secara konsisten, dan atur perubahan role hanya lewat seeder atau endpoint Admin terpisah. |
| **Cara Verifikasi** | Kirim request `POST /register` dan `PATCH /profile` menyertakan `role=admin` di staging; pastikan nilai tersimpan tetap `customer` dan akses admin ditolak (`403`). |

### Tabel 32. T-07 Insecure File Upload (Polyglot / Malicious SVG) pada Fitur Media

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `T, I` *(KK-01)*; Utama PASTA: `T` *(Tampering)* |
| **DREAD** | `34 / 50 (HIGH)` — `Dm=8, Re=7, Ex=6, Af=7, Di=6` |
| **CVSS v4.0** | `5,1 (MEDIUM)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-434`, `CWE-79` \| Aset: `A-05` \| CIA: `I, C` \| Risiko: `R-09` (dan bagian dari `R-05`) |
| **Deskripsi** | Pengguna terautentikasi mengunggah berkas gambar manipulatif (polyglot atau SVG berbisa) pada fitur foto jasa, profil, atau laporan ke direktori penyimpanan publik. |
| **Analisis** | Pada `KK-01`, validasi awal `images.*` disoroti karena menerima gambar hingga 10MB tanpa pengecekan *magic bytes* manual. Namun pada verifikasi kode lanjutan (`KK-03`), `ServiceController` (baris 93–98) dan `BookingController` (baris 485–490) terbukti sudah memproses ulang seluruh gambar melalui `Intervention\Image::read($image)->toWebp()` sebelum disimpan ke disk, serta `laravel/framework v12.69.2` sudah ter-patch dari `CVE-2025-27515`. Pengerasan tetap diperlukan pada folder publik dan pembatasan MIME/ukuran. |
| **Bukti** | `app/Http/Controllers/ServiceController.php` baris 63 & 93–98; `app/Http/Controllers/BookingController.php` baris 473 & 485–489. |
| **Dasar Penilaian** | **DREAD:** Damage `8`, Reproducibility `7`, Exploitability `6`, Affected `7`, Discoverability `6`. **CVSS:** `PR:L/UI:P/VC:L/VI:L` karena butuh login dan interaksi pasif, serta server `storage/` tidak mengeksekusi skrip PHP. |
| **Rekomendasi** | Pertahankan re-encoding `.webp` via `Intervention\Image`, terapkan validasi ketat `mimes:jpeg,png,jpg,webp|max:2048`, dan pastikan konfigurasi web server menonaktifkan eksekusi skrip di `public/storage`. |
| **Cara Verifikasi** | Uji unggah berkas `.svg` berisi tag `<script>` atau `.php` yang diubah ekstensinya menjadi `.jpg`; pastikan validasi menolak (`422`) atau proses encoding membuang seluruh muatan non-piksel. |

### Tabel 33. T-08 Penyimpanan Sesi Tanpa Enkripsi (`SESSION_ENCRYPT=false`)

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `S, I` *(KK-01)*; Utama PASTA: `I` *(Information Disclosure)* |
| **DREAD** | `34 / 50 (HIGH)` — `Dm=8, Re=7, Ex=6, Af=7, Di=6` |
| **CVSS v4.0** | `7,4 (HIGH)` — `CVSS:4.0/AV:A/AC:L/AT:P/PR:N/UI:P/VC:H/VI:H/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-312`, `CWE-311` \| Aset: `A-01` \| CIA: `C, I` \| Risiko: `R-05` |
| **Deskripsi** | Konfigurasi Laravel menyimpan payload sesi pada tabel database `sessions` tanpa enkripsi (`SESSION_ENCRYPT=false`), meningkatkan risiko pembajakan akun jika data sesi tersadap di jaringan lokal atau bocor dari basis data. |
| **Analisis** | Pada `config/session.php`, default driver menggunakan `database` (baris 21) sementara opsi `encrypt` bernilai `false` (baris 50). Tanpa enkripsi payload di penyimpanan serta ketiadaan penegakan cookie `Secure` pada lingkungan lokal non-HTTPS, pihak yang membaca isi tabel `sessions` atau menyadap trafik jaringan lokal dapat mengambil alih sesi aktif pengguna tanpa password. |
| **Bukti** | `config/session.php` baris 21 (`'driver' => env('SESSION_DRIVER', 'database')`) dan baris 50 (`'encrypt' => env('SESSION_ENCRYPT', false)`). |
| **Dasar Penilaian** | **DREAD:** Damage `8` (pembajakan akun penuh), Reproducibility `7`, Exploitability `6` (butuh akses jaringan lokal/DB), Affected `7`, Discoverability `6`. **CVSS:** `AV:A` (jaringan berdekatan), `AT:P` (prasyarat posisi MitM/baca DB), `UI:P`, `VC:H/VI:H`. |
| **Rekomendasi** | Tetapkan `SESSION_ENCRYPT=true` pada `.env` produksi, paksa skema HTTPS via reverse proxy/Cloudflare, serta aktifkan flag cookie `HttpOnly`, `Secure`, dan `SameSite=Lax`. |
| **Cara Verifikasi** | Periksa nilai kolom `payload` pada tabel `sessions` di MySQL (harus berbentuk ciphertext terenkripsi) serta inspeksi header respons `Set-Cookie`. |

### Tabel 34. T-09 IDOR & Ketiadaan Policy Terpusat pada Modul Chat (`ChatController`)

| Atribut | Uraian |
|:---|:---|
| **STRIDE** | `T, I` *(KK-01)*; Utama PASTA: `I` *(Information Disclosure)* |
| **DREAD** | `33 / 50 (HIGH)` — `Dm=6, Re=8, Ex=7, Af=6, Di=6` |
| **CVSS v4.0** | `5,3 (MEDIUM)` — `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` |
| **Referensi** | `CWE-639`, `CWE-862` \| Aset: `A-04` \| CIA: `C, I` \| Risiko: `R-06` |
| **Deskripsi** | Pengguna terautentikasi memanipulasi parameter Hashids (`user_id` / `booking_id`) pada `ChatController::index` tanpa otorisasi Laravel Policy terpusat untuk membuka konteks percakapan atau informasi transaksi pihak lain. |
| **Analisis** | `ChatController::index` mendekode `user_id` dari Hashids lalu menyusun query `->where(closure)->orWhere(closure)` tanpa membungkus kedua kondisi tersebut dalam satu *outer closure* `where(...)` serta belum memvalidasi kepemilikan melalui `ChatPolicy`. *Catatan verifikasi kode (`KK-03`):* pada method `ChatController::destroy` baris 243, pengecekan `if ($chat->sender_id !== Auth::id()) abort(403);` sudah tersedia, sehingga risiko utama terfokus pada pembacaan konteks di `index()` dan ketiadaan Policy terpusat. |
| **Bukti** | `app/Http/Controllers/ChatController.php` baris 59–96 (`index()`) dan baris 240–245 (`destroy()`). |
| **Dasar Penilaian** | **DREAD:** Damage `6` (privasi chat/konteks booking), Reproducibility `8`, Exploitability `7`, Affected `6`, Discoverability `6` (parameter URL tampak). **CVSS:** `PR:L/VC:L/VI:L` karena memerlukan login dan berdampak terbatas pada konteks percakapan. |
| **Rekomendasi** | Bungkus kondisi `where/orWhere` di `ChatController::index` dalam *outer closure*, verifikasi keterlibatan `Auth::id()` pada `booking_id` sebelum dimuat, dan terapkan `ChatPolicy`. |
| **Cara Verifikasi** | Login sebagai User C lalu akses `ChatController::index` dengan parameter `user_id` atau `booking_id` milik pasangan User A & B di staging; pastikan konteks transaksi ditolak (`403/404`). |

---

## Lampiran B. Bukti Izin, Diagram DFD, Cuplikan Kode Sumber, dan Padanan CVE

### B.1 Keterangan Izin Sistem
Aplikasi **FindServices** merupakan sistem perangkat lunak milik pribadi penyusun (**Mohammad Isa**). Seluruh kegiatan inspeksi arsitektur, pembacaan kode sumber, dan perancangan uji keamanan dilakukan secara etis pada lingkungan pengembangan lokal (*Laragon*) tanpa menyentuh maupun mengganggu layanan eksternal atau data pengguna lain.

### B.2 Diagram Aliran Data (DFD)
> **[Sisipkan Gambar `keamanan_sistem_informasi/pasta/dfd_diagram.png` di sini pada dokumen Word]**  
> *Bukti B-01: Diagram Aliran Data (DFD) FindServices dengan batas kepercayaan `TB-1` s.d. `TB-5` dan penomoran aliran `F1` s.d. `F10` (sumber HTML interaktif: `keamanan_sistem_informasi/dfd_threat_modeling.html`).*

### B.3 Cuplikan Kode Sumber Aktual (Bukti Temuan Teknis)

1. **Bukti `T-06` (`app/Models/User.php` baris 22–31):** Atribut `'role'` masuk dalam `$fillable`.
```php
protected $fillable = [
    'name',
    'email',
    'password',
    'role',
    'avatar', // Baru
    'phone',  // Baru
    'bio',    // Baru
    'address'
];
```

2. **Bukti `T-02` (`routes/api.php` baris 12–52):** Endpoint `/test-latency` terbuka tanpa middleware `auth:sanctum` maupun `throttle`.
```php
Route::post('/midtrans/callback', [PaymentCallbackController::class, 'handle'])->name('payment.notification');

// Route ini menerima tembakan dari k6, lalu meneruskannya ke Reverb
Route::post('/test-latency', function (Request $request) {
    $type = $request->input('type', 'simple');
    ...
    TestLatency::dispatch($type, $data);
    return response()->json(['status' => 'fired', 'type' => $type]);
});
```

3. **Bukti `T-03` (`app/Http/Controllers/PaymentCallbackController.php` baris 18–27 & `bootstrap/app.php` baris 21–23):** Pengecualian CSRF dan verifikasi signature tanpa cek `$serverKey` kosong.
```php
// bootstrap/app.php
$middleware->validateCsrfTokens(except: [
    'api/midtrans/callback', // Pengecualian CSRF untuk URL ini
]);

// PaymentCallbackController.php
$serverKey = config('services.midtrans.server_key');
$hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
if ($hashed !== $request->signature_key) {
    Log::warning("Midtrans Invalid Signature: " . $request->order_id);
    return response()->json(['message' => 'Invalid signature'], 403);
}
```

4. **Bukti `T-01` (`app/Http/Controllers/BookingController.php` baris 227–241 & 299–302):** Guard kepemilikan dikomentari dan cabang `else` terbuka.
```php
public function updateStatus(Request $request, Booking $booking)
{
    // 1. Cek Hak Akses (Opsional)
    // if (auth()->id() !== $booking->provider_id && auth()->id() !== $booking->customer_id) abort(403);
    $status = $request->status;
    if ($status === 'confirmed') {
        if (auth()->id() !== $booking->provider_id) abort(403);
        ...
    }
    else {
        $booking->update(['status' => $status]);
        $message = 'Status pesanan diperbarui menjadi ' . $status;
    }
```

5. **Bukti `T-04`, `T-05`, dan `T-07` (`MarketplaceController.php:57–64`, `BookingController.php:470–489`, `ServiceController.php:63, 93–98`):** Rumus Haversine tanpa bounding box, komentar tanpa `strip_tags()`, batas 10MB (`max:10240`), dan kontrol re-encoding `.webp` yang sudah ada.
```php
// MarketplaceController.php
$query->select('*')
    ->selectRaw(
        "(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance", 
        [$latitude, $longitude, $latitude]
    )
    ->having('distance', '<=', $radius)
    ->orderBy('distance', 'asc');

// BookingController::storeReview
$request->validate([
    'rating' => 'required|integer|min:1|max:5',
    'comment' => 'required|string|max:500',
    'images.*' => 'nullable|image|max:10240', // Max 10MB per foto
    'images' => 'nullable|array|max:3'
]);
$manager = Image::read($file);
$encoded = $manager->scaleDown(width: 800)->toWebp(quality: 75);
```

6. **Bukti `T-08` & `T-09` (`config/session.php:21, 50` & `ChatController.php:89–96, 240–245`):**
```php
// config/session.php
'driver' => env('SESSION_DRIVER', 'database'),
...
'encrypt' => env('SESSION_ENCRYPT', false),

// ChatController.php (index baris 89-93: orWhere tanpa outer closure; destroy baris 243 sudah cek sender_id)
->withTrashed()
->where(function($q) use ($userId, $partnerId) {
    $q->where('sender_id', $userId)->where('receiver_id', $partnerId);
})->orWhere(function($q) use ($userId, $partnerId) {
    $q->where('sender_id', $partnerId)->where('receiver_id', $userId);
})
```

### B.4 Tabel Padanan CVE Terverifikasi (`KK-02`, `KK-03`)

**Tabel 35. Rincian padanan CVE per ancaman beserta tautan sumber resmi**

| ID | CVE Padanan | Deskripsi Singkat Pola CVE | Tautan Sumber Resmi | Kecocokan |
|:---:|:---|:---|:---|:---|
| **T-01** | `CVE-2026-21447` | IDOR fitur reorder pesanan di Laravel Bagisto (`< 2.3.10`) oleh user terautentikasi | https://www.cve.org/CVERecord?id=CVE-2026-21447 | Sebagian |
| **T-02** | `CVE-2026-23538` | Flooding koneksi WebSocket `/ws/chat` tanpa auth/rate limit (`CWE-770`) pada Feast (`<= 0.58.0`) | https://www.cve.org/CVERecord?id=CVE-2026-23538 | Sebagian |
| **T-03** | `CVE-2026-9832` | Bypass signature webhook Stripe WooCommerce (`<= 5.0.8`) saat secret kosong -> lunas palsu | https://www.cve.org/CVERecord?id=CVE-2026-9832 | Sebagian |
| **T-04** | `Tidak ditemukan` | Tidak ada CVE presisi untuk query Haversine + batas upload 10MB kustom (`CWE-770`) | https://cwe.mitre.org/data/definitions/770.html | Tidak ditemukan |
| **T-05** | `CVE-2026-105124` | Stored XSS pada kolom komentar PHP WCMS (`<= 3.18.0`) yang dieksekusi di browser admin | https://www.cve.org/CVERecord?id=CVE-2026-105124 | Sebagian |
| **T-06** | `CVE-2026-54175` | Mass assignment pada model User Laravel (`backpack/crud`) memungkinkan eskalasi privilese | https://www.cve.org/CVERecord?id=CVE-2026-54175 | Sebagian |
| **T-07** | `CVE-2021-37330` | Unggah SVG berbahaya pada fitur foto profil Laravel Booking Core 2.0 memicu Stored XSS | https://nvd.nist.gov/vuln/detail/CVE-2021-37330 | Sebagian |
| **T-08** | `CVE-2026-116896` | Eksposur tabel sesi database plaintext pada REDAXO (`< 5.21.5`) berisiko session hijack | https://www.cve.org/CVERecord?id=CVE-2026-116896 | Sebagian |
| **T-09** | `CVE-2021-48022` | Missing Authorization / IDOR livechat Rocket.Chat (`< 3.13.2`) membaca riwayat pesan lain | https://www.cve.org/CVERecord?id=CVE-2021-48022 | Sebagian |

---

## Lampiran C. Contoh Teknis Remediasi & Kontribusi Penyusun

### C.1 Contoh Pola Perbaikan Kode (Laravel 12)

Potongan kode berikut disiapkan sebagai panduan implementasi bagi pengembang FindServices dan wajib diuji melalui *feature test* di lingkungan non-produksi sebelum dirilis:

**1. Hapus `'role'` dari `$fillable` Model `User` (`R-01` / `T-06`)**
```php
// app/Models/User.php
protected $fillable = [
    'name',
    'email',
    'password',
    // 'role' DIHAPUS agar tidak dapat diisi melalui mass assignment
    'avatar',
    'phone',
    'bio',
    'address',
];
```

**2. Guard Kunci Kosong, `hash_equals()`, dan Transaction Lock Webhook Midtrans (`R-02` / `T-03`)**
```php
// app/Http/Controllers/PaymentCallbackController.php
$serverKey = config('services.midtrans.server_key');
if (empty($serverKey)) {
    Log::critical('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
    return response()->json(['message' => 'Payment gateway misconfigured'], 500);
}

$hashed = hash('sha512', $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
if (!hash_equals($hashed, (string) $request->signature_key)) {
    Log::warning('Midtrans Invalid Signature: ' . $request->order_id);
    return response()->json(['message' => 'Invalid signature'], 403);
}
```

**3. Aktifkan Guard Kepemilikan pada `BookingController::updateStatus` (`R-03` / `T-01`)**
```php
// app/Http/Controllers/BookingController.php
public function updateStatus(Request $request, Booking $booking)
{
    if (auth()->id() !== $booking->provider_id && auth()->id() !== $booking->customer_id) {
        abort(403, 'Anda tidak berhak mengubah status pesanan ini.');
    }
    // Lanjutkan validasi transisi status yang diizinkan per peran (Provider vs Customer)
}
```

**4. Pembatasan Route Uji Latensi di Non-Lokal (`R-04` / `T-02`)**
```php
// routes/api.php
if (app()->environment('local')) {
    Route::post('/test-latency', function (Request $request) {
        // ... khusus pengujian lokal
    })->middleware(['auth:sanctum', 'throttle:5,1']);
}
```

**5. Penambahan Enkripsi Sesi & Sanitasi Review + Grouping Query Chat (`R-05`, `R-06`, `R-08`)**
```php
// .env (produksi)
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
APP_DEBUG=false

// BookingController::storeReview
'review' => strip_tags($request->comment),

// ChatController::index (pembungkusan closure luar + verifikasi otorisasi)
$messages = Chat::with(['sender', 'replyTo', 'service.galleries', 'booking.service.galleries'])
    ->withTrashed()
    ->where(function ($outer) use ($userId, $partnerId) {
        $outer->where(function ($q) use ($userId, $partnerId) {
            $q->where('sender_id', $userId)->where('receiver_id', $partnerId);
        })->orWhere(function ($q) use ($userId, $partnerId) {
            $q->where('sender_id', $partnerId)->where('receiver_id', $userId);
        });
    })->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
```

### C.2 Kontribusi Penyusun (Tugas Besar Mandiri)

**Tabel 36. Catatan kontribusi pengerjaan laporan**

| Nama | NIM | Tugas | Bab / Bagian | Kontribusi (%) |
|:---|:---|:---|:---|:---:|
| **Mohammad Isa** | `714240013` | Seluruh identifikasi ancaman, audit kode sumber FindServices, penilaian DREAD & CVSS v4.0, penelusuran CWE/CVE, pemodelan DFD & PASTA, evaluasi risiko OCTAVE, rencana mitigasi, serta penyusunan laporan akhir | Bab 1 s.d. Bab 9 & Lampiran A s.d. D *(Mandiri)* | `100%` |

---

## Lampiran D. Checklist Sebelum Pengumpulan & Daftar Istilah

### D.1 Checklist Kelengkapan Sebelum Pengumpulan (Word Final)

**Tabel 37. Checklist pemeriksaan akhir sebelum laporan dikumpulkan**

| Pemeriksaan | Status di Draf Ini | Catatan Sebelum Submit Word |
|:---|:---:|:---|
| Semua kotak petunjuk dan kotak contoh template dihapus | Terpenuhi | Pastikan tidak menyalin kotak kuning/biru template |
| Teks dalam kurung siku sudah diganti | Hampir selesai | Lengkapi `[NAMA PERGURUAN TINGGI]` pada sampul & sisipkan Logo + Gambar `dfd_diagram.png` |
| Informasi izin pengujian terisi dan bukti terlampir | Terpenuhi | Sesuaikan tanggal periode pengujian di Tabel 1 bila perlu |
| Setiap ancaman `T-xx` (`T-01`–`T-09`) punya formulir temuan di Lampiran A | Terpenuhi | `9` formulir (`Tabel 26` s.d. `Tabel 34`) |
| Setiap risiko `R-xx` (`R-01`–`R-12`) dapat ditelusuri ke ancaman/hipotesis | Terpenuhi | `R-01`–`R-09` ke `T-01`–`T-09`; `R-10`–`R-12` ke `X-01`–`X-03` |
| Skor DREAD konsisten di Bab 5 dan Lampiran A | Terpenuhi | Diverifikasi persis terhadap `KK-01` (`40, 40, 39, 38, 37, 37, 34, 34, 33`) |
| Vektor CVSS ditulis lengkap dan skor cocok kalkulator FIRST | Terpenuhi | Diverifikasi terhadap `KK-02` (`6,83` rata-rata, tertinggi `9,3`) |
| Level risiko sesuai skala Bab 3.1 | Terpenuhi | Skala DREAD, CVSS v4.0, dan `D × L` (`1–25`) selaras |
| Angka di Ringkasan Eksekutif sama dengan Bab 5 sampai 7 | Terpenuhi | `9` ancaman, `6` jalur PASTA, `12` risiko OCTAVE konsisten |
| Kesimpulan menjawab seluruh rumusan masalah | Terpenuhi | Poin 1–3 pada Bab 9.1 menjawab tepat Bab 2.2 |
| Password, token, dan data pribadi disamarkan | Terpenuhi | Tidak ada rahasia `.env` atau kredensial produksi dimuat |
| Daftar Isi diperbarui setelah salin ke Word | Belum (manual di Word) | Klik kanan Daftar Isi di Word → *Update Field* setelah paste |

### D.2 Daftar Istilah

**Tabel 38. Istilah dan singkatan yang digunakan dalam laporan**

| Istilah | Penjelasan |
|:---|:---|
| **BOLA / IDOR** | *Broken Object Level Authorization* / *Insecure Direct Object Reference*, celah otorisasi ketika pengguna dapat memanipulasi ID objek milik pihak lain |
| **CVE / CWE** | *Common Vulnerabilities and Exposures* (identitas publik kerentanan produk tertentu) / *Common Weakness Enumeration* (katalog jenis kelemahan perangkat lunak) |
| **CVSS v4.0** | *Common Vulnerability Scoring System* versi 4.0, standar penilaian keparahan teknis kerentanan berskala `0,0–10,0` |
| **DFD** | *Data Flow Diagram*, diagram aliran data antarentitas eksternal, proses aplikasi, dan penyimpanan data |
| **DREAD** | *Damage, Reproducibility, Exploitability, Affected Users, Discoverability*, metode pemeringkatan risiko ancaman berskala `0–50` |
| **Hashids** | Pustaka penyandian bilangan ID menjadi string acak pendek (bukan enkripsi keamanan atau kontrol akses) |
| **Mass Assignment** | Kerentanan ketika input parameter HTTP langsung dipetakan ke atribut model basis data (mis. kolom `role`) tanpa pembatasan |
| **OCTAVE** | *Operationally Critical Threat, Asset, and Vulnerability Evaluation*, metodologi evaluasi risiko organisasi berbasis aset informasi |
| **PASTA** | *Process for Attack Simulation and Threat Analysis*, metodologi threat modeling 7 tahap berbasis risiko bisnis & simulasi jalur serangan |
| **Risiko Residual** | Sisa risiko yang masih ada setelah kontrol keamanan diterapkan dan diuji |
| **STRIDE** | Enam kategori ancaman: *Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege* |
| **Trust Boundary** | Garis batas pada arsitektur tempat data berpindah antarzona dengan tingkat kepercayaan yang berbeda |
| **UU PDP** | Undang-Undang Republik Indonesia No. 27 Tahun 2022 tentang Pelindungan Data Pribadi |
| **XSS** | *Cross-Site Scripting*, penyisipan skrip berbahaya yang tereksekusi pada browser pengguna saat membuka halaman web |
