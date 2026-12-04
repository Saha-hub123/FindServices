# Panduan Pengisian Manual PASTA — Proyek FindServices

**Berkas Sasaran Pengisian Manual:** `keamanan_sistem_informasi/pasta/TemplateLatihan_PASTA_1.xlsx`  
**Berkas Acuan Format:** `keamanan_sistem_informasi/pasta/isian_contoh_PASTA_yusrilhelmi.xlsx`  
**Sumber Rujukan Lintas-Latihan:**
- **Latihan 3.1 (STRIDE–DREAD & DFD):** `keamanan_sistem_informasi/1. template_baru_Praktikum_STRIDE-DREAD.xlsx`, `keamanan_sistem_informasi/dfd_threat_modeling.html` (dirender menjadi `dfd_diagram.png`), serta `keamanan_sistem_informasi/dfd_trust_boundary.dot` (detail alur teknis pendukung)
- **Latihan 3.2 (CVSS v4.0 & Padanan CVE v2.0):** `keamanan_sistem_informasi/cvss/714240013_mohammadisa_ksi_Latihan_CVSS_1.xlsx` & `keamanan_sistem_informasi/cvss/cvss_v.2/Hasil_Padanan_CVE_CVSS_v2.md`

---

## Analisis Pemilihan DFD Acuan: `dfd_threat_modeling.html` vs `dfd_trust_boundary.dot`

**Kesimpulan:** **`dfd_threat_modeling.html` (beserta hasil rendernya `dfd_diagram.png`) adalah yang paling sesuai** dijadikan rujukan utama pada PASTA (`Tahap3_Dekomposisi`), sedangkan **`dfd_trust_boundary.dot`** dipakai sebagai pelengkap detail alur teknis internal.

| Aspek Perbandingan | `dfd_threat_modeling.html` (`dfd_diagram.png`) | `dfd_trust_boundary.dot` |
|:---|:---|:---|
| **Status di Latihan 3.1** | **Dipakai langsung & ditempel** ke `1. template_baru_Praktikum_STRIDE-DREAD.xlsx` sel `A53` (via `embed_dfd_image.py`). | Sumber skema Graphviz awal sebelum visualisasi HTML/SVG dibuat. |
| **Penomoran Aliran Data** | **`F1–F10`** — konsisten 100% dengan Bagian C `Profil_Aplikasi` Latihan 3.1. | **`DF1–DF36`** — lebih rinci per rute/controller, tetapi penomorannya berbeda dari `Profil_Aplikasi`. |
| **Penandaan Ancaman (`T-xx`)** | Memuat tag `[T-01]` s.d. `[T-10]` langsung pada kotak proses & data store (`P1.0`–`P10.0`, `D1`, `D3`). | Tidak menampilkan tag `[T-01]` s.d. `[T-10]`. |
| **Kejelasan Aliran Internal** | Beberapa panah digabung (mis. `Provider`/`Admin` ke `Cloudflare` atau aliran ke `D3` log diringkas). | Menggambarkan seluruh aliran antar proses secara eksplisit (`DF1–DF36`, termasuk `P9.0 Notifications` & `D3 Log`). |
| **Catatan Kritis** | Tabel Bagian 3 di HTML masih memuat **CVE lama yang salah** (`CVE-2023-28438` dst.) & skor DREAD sebelum penyelarasan CVSS; **jangan salin CVE dari HTML ini** — gunakan `Hasil_Padanan_CVE_CVSS_v2.md`. | Format label `TB 1`–`TB 5` memakai spasi, sedangkan di HTML & Excel memakai `TB-1`–`TB-5`. |

---

## Catatan Penting Sebelum Input ke Excel

1. **Konsistensi Seluruh Dropdown Excel:** Setiap kolom yang memiliki dropdown di `TemplateLatihan_PASTA_1.xlsx` sudah disesuaikan persis dengan daftar pilihannya agar tidak muncul error validasi saat Anda input:
   - `Tahap1-2_Konteks` Kolom **D** (*Jenis Aset*): `Perangkat IoT`, `Aplikasi/Server`, `Basis Data`, `Pihak Ketiga`, `Entitas Pengguna`, `Jaringan`, `Lainnya`.
   - `Tahap3_Dekomposisi` Kolom **C** (*Tipe Elemen*): `Entitas Luar`, `Proses`, `Penyimpanan Data`, `Trust Boundary`.
   - `Tahap4-5_Ancaman_Kerentanan` Kolom **E** (*Kategori STRIDE Utama*): **hanya boleh 1 huruf** (`S`, `T`, `R`, `I`, `D`, atau `E`). *(Catatan: pada file contoh dosen tertulis `S/I`, `T/I`, tetapi pada template kosong Anda dropdown-nya dibatasi ketat menjadi 1 huruf `S,T,R,I,D,E` — tabel di bawah sudah memakai 1 huruf utama dan mencantumkan kategori sekunder di kolom Catatan `N`).*
   - `Tahap6_PohonSerangan` Kolom **K** (*Status Pengujian*): `Belum diuji`, `Diuji - berhasil`, `Diuji - gagal`, `Tidak relevan`.
   - `Tahap7_RisikoBisnis`: Kolom **E** (`Finansial`, `Reputasi`, `Operasional`, `Legal/Kepatuhan`), Kolom **F & G** (`1`–`5`), Kolom **J** (`Mitigasi`, `Terima`, `Transfer`, `Hindari`).
2. **Jangan Ubah Kolom Abu-abu (Rumus Otomatis):**
   - `Tahap4-5_Ancaman_Kerentanan`: Kolom **J** (`Severity`) dan **M** (`Prioritas Gabungan`).
   - `Tahap7_RisikoBisnis`: Kolom **H** (`Risk Score`) dan **I** (`Risk Level`).
   - `Ringkasan`: Semua sel hitungan & indikator terisi otomatis.
3. **Perlakuan untuk `T-10` (Sudah Termitigasi):**
   - Pada Latihan 3.1 ada 10 ancaman (`T-01` s.d. `T-10`), sedangkan pada Latihan 3.2 CVSS ada 9 ancaman aktif (`T-01` s.d. `T-09`) karena `T-10` (`APP_DEBUG=false`) sudah dimitigasi.
   - Mengikuti pola `T-14` pada `isian_contoh_PASTA_yusrilhelmi.xlsx`, Anda bisa memasukkan **9 ancaman aktif (`T-01`–`T-09`)** dan opsional mencantumkan `T-10` di baris 10 **tanpa skor CVSS** (kolom `I` dikosongkan) agar `Total ternilai` di `Ringkasan` tetap **9** sesuai Latihan 3.2 sekaligus menjaga keterlacakan penuh dengan Latihan 3.1.

---

## 1. Sheet `Tahap1-2_Konteks`

### Bagian A: TAHAP 1 — DEFINE OBJECTIVES (Sel `C6:C12`)

| Sel | Parameter | Isian Siap Salin |
|:---:|:---|:---|
| **C6** | Nama Aplikasi/Sistem | `FindServices — Platform Marketplace Penyedia Jasa Lokal Berbasis Web` |
| **C7** | Tujuan Bisnis Utama | `Menghubungkan pelanggan dengan penyedia jasa lokal terdekat secara aman dan real-time, mulai dari pencarian berbasis geolokasi, negosiasi booking, chat, pembayaran digital (Midtrans), hingga ulasan layanan.` |
| **C8** | Dampak jika Gagal — Finansial | `Kerugian finansial langsung akibat pemalsuan callback webhook pembayaran (pesanan lunas tanpa transfer), manipulasi harga/status booking, dan hilangnya pendapatan admin fee platform.` |
| **C9** | Dampak jika Gagal — Reputasi | `Menurunnya kepercayaan pelanggan dan penyedia jasa bila akun admin/pengguna diambil alih, percakapan pribadi bocor, atau halaman ulasan disisipi skrip berbahaya.` |
| **C10** | Dampak jika Gagal — Operasional | `Lumpuhnya fitur chat dan notifikasi real-time (Laravel Reverb DoS), lambatnya pencarian katalog akibat query geolokasi berat, serta penuhnya ruang penyimpanan server.` |
| **C11** | Dampak jika Gagal — Legal/Kepatuhan | `Risiko pelanggaran perlindungan data pribadi pengguna (nama, email, nomor HP, alamat, koordinat lokasi, isi chat) serta pelanggaran standar keamanan transaksi elektronik.` |
| **C12** | Persyaratan Kepatuhan Terkait | `UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) untuk data identitas, lokasi, & chat; kepatuhan integrasi signature webhook Midtrans (SHA-512) & praktik OWASP Top 10.` |

### Bagian B: TAHAP 2 — DEFINE TECHNICAL SCOPE / Inventaris Aset (Baris `16–24`, Kolom `B–F`)

> Penomoran `TB-1` s.d. `TB-5` diselaraskan persis dengan zona pada `dfd_threat_modeling.html` (`dfd_diagram.png`).

| No (B) | Nama Aset (C) | Jenis Aset (D - Dropdown) | Deskripsi Singkat (E) | Termasuk Trust Boundary (F) |
|:---:|:---|:---|:---|:---|
| **1** | Browser Customer & Service Provider | `Entitas Pengguna` | Mengakses katalog jasa, membuat/konfirmasi booking, chat real-time, dan pembayaran | `TB-1` |
| **2** | Browser Administrator Sistem (`Admin Platform`) | `Entitas Pengguna` | Mengelola kategori jasa, meninjau laporan keluhan pengguna, dan memantau metrik | `TB-1` |
| **3** | Midtrans Payment Gateway | `Pihak Ketiga` | Layanan eksternal pemrosesan Snap Token dan pengirim callback webhook ke `/api/midtrans/callback` | `TB-1` |
| **4** | Cloudflare Tunnel & Laravel Web/API Router | `Jaringan` | Terminasi SSL/TLS (`app`/`ws.cornel.my.id`), verifikasi CSRF, Session, Sanctum, dan `AdminMiddleware` | `TB-2` |
| **5** | Aplikasi Web Laravel 12 + Inertia/Vue 3 (`P1.0–P9.0`) | `Aplikasi/Server` | Menjalankan seluruh proses bisnis inti (Auth, Marketplace, Service, Booking, Payment, Chat, Review, Admin, Notifikasi) | `TB-3` |
| **6** | Laravel Reverb WebSocket Daemon (`P10.0`) | `Aplikasi/Server` | Server daemon real-time (port 8080) untuk broadcast event pesan chat dan pembaruan status booking | `TB-4` |
| **7** | MySQL Database (`D1: findservices`) | `Basis Data` | Menyimpan tabel `users`, `services`, `bookings`, `chats`, `reviews`, `reports`, `notifications`, dan `sessions` | `TB-5` |
| **8** | Local File Storage (`D2: storage/app/public`) | `Basis Data` | Menyimpan berkas gambar avatar, galeri jasa, foto ulasan, dan bukti laporan (`.webp`) | `TB-5` |
| **9** | Laravel Log (`D3: storage/logs/laravel.log`) | `Lainnya` | Menyimpan log error internal aplikasi dan jejak verifikasi callback Midtrans | `TB-5` |

---

## 2. Sheet `Tahap3_Dekomposisi`

- **Sel `E5` (Nama Berkas DFD Latihan 3.1):** `dfd_diagram.png (sumber: dfd_threat_modeling.html)`

### Tabel Elemen DFD & Trust Boundary (Baris `8–29`, Kolom `B–F`)

> **Catatan Baris Excel:** Template menyediakan 20 baris default (`8–27`) dan sheet ini **tidak terkunci** serta **tidak dirujuk rumus `Ringkasan`**. Untuk memuat seluruh komponen `dfd_threat_modeling.html` (`22 baris` di bawah), cukup tambah 2 baris di bawah baris 27 (atau jika ingin tetap tepat 20 baris tanpa menambah baris, gabungkan `P8.0 & P9.0` ke catatan `Admin Platform` dan gabungkan komponen `TB-2` ke deskripsi `TB-2`).

| No (B) | Tipe Elemen (C - Dropdown) | ID (D) | Nama / Deskripsi (E) | Catatan Keamanan (F) |
|:---:|:---|:---:|:---|:---|
| **1** | `Entitas Luar` | `E1` | Customer (Pelanggan) — Web Browser / Mobile Client | Sumber request untrusted (`F1–F3`, `F7`); berisiko spoofing & manipulasi parameter input |
| **2** | `Entitas Luar` | `E2` | Service Provider (Tukang) — Web Browser Client | Mengelola jasa & status booking (`F4`, `F7`); rentan terdampak BOLA booking & Stored XSS ulasan |
| **3** | `Entitas Luar` | `E3` | Admin Platform — Web Browser (Back-office) | Mengelola kategori & tinjau laporan; target utama eskalasi hak akses (`T-06`) & XSS (`T-05`) |
| **4** | `Entitas Luar` | `E4` | Midtrans Payment Gateway (Third-Party) | Mengirim webhook POST ke `/api/midtrans/callback` (`F6`) dan menerima request Snap (`F5`); butuh cek SHA-512 (`T-03`) |
| **5** | `Proses` | `P0` | Cloudflare Tunnel, Laravel Web Router & Laravel API Router | Terminasi TLS (`app`/`ws.cornel.my.id`), CSRF/Session/AdminMiddleware; rute `/api/test-latency` tanpa auth/rate limit (`T-02`) |
| **6** | `Proses` | `P1.0` | Auth & Profile (`ProfileController / Register`) | Menangani registrasi & profil; atribut `role` ada di `$fillable` model `User` — rawan Mass Assignment (`T-06`) |
| **7** | `Proses` | `P2.0` | Marketplace & Search (`MarketplaceController`) | Pencarian katalog & radius Haversine (`F2`) tanpa spatial index/cache — rawan CPU DoS (`T-04`) |
| **8** | `Proses` | `P3.0` | Service Management (`ServiceController & Gallery`) | Upload foto jasa max 10MB (`F10`); validasi MIME & batas ukuran besar (`T-04`, `T-07`) |
| **9** | `Proses` | `P4.0` | Booking Workflow (`BookingController`) | Mengelola transisi status booking (`F3`, `F4`); pengecekan `auth()->id()` dikomentari di `updateStatus` (`T-01`) |
| **10** | `Proses` | `P5.0` | Payment Handler (`PaymentCallbackController`) | Validasi SHA-512 callback Midtrans (`F6`); rentan bila `MIDTRANS_SERVER_KEY` kosong & tanpa replay lock (`T-03`) |
| **11** | `Proses` | `P6.0` | Chat & Messaging (`ChatController - Hashids`) | Mengelola chat real-time (`F7`); decode Hashids di `index()` tanpa Laravel Policy terpusat (`T-09`) |
| **12** | `Proses` | `P7.0` | Review & Rating (`Review System / Observers`) | Menyimpan ulasan & rating (`F10`); input teks tanpa sanitasi HTML berisiko Stored XSS (`T-05`) |
| **13** | `Proses` | `P8.0–P9.0` | Admin Moderation & Notifications (`Report/Category Ctrl`, `DB/Mail`) | Moderasi laporan/kategori & pemicu notifikasi DB/email; bergantung pada integritas `role` admin (`T-06`) |
| **14** | `Proses` | `P10.0` | Laravel Reverb (`WebSocket Daemon Port 8080`) | Menerima broadcast event (`F8`) & WSS; rawan kehabisan memori akibat flooding `/api/test-latency` (`T-02`) |
| **15** | `Penyimpanan Data` | `D1` | MySQL Database (`findservices`) | Menyimpan `users`, `bookings`, `chats`, `reviews`, `reports`, dan `sessions` plaintext `SESSION_ENCRYPT=false` (`T-08`) |
| **16** | `Penyimpanan Data` | `D2` | File Storage Disk (`storage/app/public/`) | Menyimpan `avatars`, `services`, `reviews` (`.webp`); berisiko kehabisan disk dari upload 10MB (`T-04`, `T-07`) |
| **17** | `Penyimpanan Data` | `D3` | Log File Storage (`storage/logs/laravel.log`) | Menyimpan stack trace & log Midtrans; sudah terlindungi dari publik sejak `APP_DEBUG=false` (`T-10` termitigasi) |
| **18** | `Trust Boundary` | `TB-1` | Zona Eksternal (`Untrusted Public`) | Zona klien internet publik & pihak ketiga; seluruh input (`F1`, `F6`) wajib diautentikasi dan divalidasi |
| **19** | `Trust Boundary` | `TB-2` | Perimeter & Ingress (`Cloudflare & Routers`) | Lapisan edge proxy, verifikasi CSRF token, sesi, dan pengecualian API webhook (`/api/midtrans/callback`) |
| **20** | `Trust Boundary` | `TB-3` | Core Application (`Laravel 12 / PHP 8.3 Host`) | Batas proses bisnis internal `P1.0–P9.0`; titik eksekusi celah `T-01`, `T-03`, `T-04`, `T-05`, `T-06`, `T-07`, `T-09` |
| **21** | `Trust Boundary` | `TB-4` | Real-time WebSocket (`Laravel Reverb Port 8080`) | Batas daemon WebSocket terpisah (`P10.0`, `F8`); rentan kehabisan memori & koneksi (`T-02`) |
| **22** | `Trust Boundary` | `TB-5` | Persistent Storage Layer (`MySQL & Disk`) | Batas penyimpanan data sensitif (`D1–D3`, `F9–F10`), termasuk tabel `sessions` plaintext (`T-08`) |

---

## 3. Sheet `Tahap4-5_Ancaman_Kerentanan` (Baris `7–16`, Kolom `B–N`)

> **Perhatian:** Kolom **J** (*Severity*) dan **M** (*Prioritas Gabungan*) terisi **otomatis** oleh rumus Excel — jangan ditimpa. Kolom **E** (*Kategori STRIDE Utama*) diisi **1 huruf** sesuai dropdown (`S`, `T`, `R`, `I`, `D`, `E`).

| No (B) | ID (C) | Deskripsi (D) | STRIDE (E) | Pelaku / Aktor (F) | Motif (G) | Teknik Serangan / Referensi (H) | CVSS (I) | Severity (J - Auto) | CVE Padanan (K) | Sinyal Eksploitasi (L) | Prioritas (M - Auto) | Catatan / Alasan (N) |
|:---:|:---:|:---|:---:|:---|:---|:---|:---:|:---:|:---|:---|:---:|:---|
| **1** | **T-01** | Penyerang yang terautentikasi memanipulasi parameter order_id pada endpoint status booking di BookingController tanpa verifikasi kepemilikan akun, sehingga dapat mengubah status pesanan milik pengguna lain secara sepihak. | `T` | Pengguna terdaftar (Customer/Provider) yang sudah login | Sabotase pesanan kompetitor atau memanipulasi status transaksi | Broken Object Level Authorization / IDOR (OWASP API1 / `CWE-639`) | `7.1` | *(HIGH)* | `CVE-2026-21447` *(pola IDOR order Laravel; bug internal FindServices)* | Pola dikenal, kecocokan sebagian | *(5)* | STRIDE sekunder: `E`. Di `BookingController.php:230` cek `auth()->id()` dikomentari, sehingga cabang `else` baris 299 langsung memperbarui status. |
| **2** | **T-02** | Penyerang tanpa autentikasi mengirimkan ribuan request ke endpoint uji latensi WebSocket Reverb secara masif, sehingga membanjiri channel Reverb dan mengakibatkan server socket mengalami kehabisan memori serta lumpuh. | `D` | Penyerang eksternal anonim / bot otomatis dari internet | Melumpuhkan layanan komunikasi real-time platform (sabotase) | Flooding endpoint tanpa autentikasi & rate limit (MITRE ATT&CK T1499 / `CWE-770`) | `8.7` | *(HIGH)* | `CVE-2026-23538` *(pola flooding WebSocket tanpa auth; endpoint kustom)* | Exploit publik tersedia (pola serupa CVE nyata) | *(2)* | Route `POST /api/test-latency` di `routes/api.php:15-52` terbuka publik tanpa `auth:sanctum` maupun `throttle`. Reverb terpasang `v1.11.1` (aman dari `CVE-2024-50347`). |
| **3** | **T-03** | Penyerang memalsukan notifikasi callback webhook Midtrans dengan mengeksploitasi kemungkinan kunci rahasia kosong pada berkas konfigurasi, sehingga status pembayaran booking berubah menjadi lunas tanpa transfer uang sesungguhnya. | `S` | Penyerang eksternal yang mengetahui format payload callback Midtrans | Fraud finansial: memperoleh layanan jasa tanpa membayar | Webhook Signature Bypass / Spoofing akibat secret kosong (OWASP A07 / `CWE-345`) | `8.2` | *(HIGH)* | `CVE-2026-9832` *(pola secret webhook kosong -> order lunas palsu)* | Exploit publik tersedia (pola serupa CVE nyata) | *(3)* | STRIDE sekunder: `T`. Di `PaymentCallbackController.php:18-27` sudah ada cek `hash('sha512', ...)`, namun belum ada guard jika `$serverKey` kosong serta belum ada replay lock. |
| **4** | **T-04** | Pengguna jahat memicu pencarian katalog dengan koordinat radius geolokasi secara berulang dan mengunggah banyak berkas berukuran 10MB, sehingga membebani CPU database dan menghabiskan ruang penyimpanan server. | `D` | Pengguna berakun atau pengunjung otomatis dengan bot skrip | Degradasi performa server dan pengisian kapasitas disk | Resource Exhaustion via heavy Haversine query & large upload (`CWE-770`) | `5.3` | *(MEDIUM)* | `Tidak ditemukan` *(kelemahan desain query & batas upload lokal)* | Belum ada exploit publik (pola dikenal, CWE) | *(6)* | `MarketplaceController.php:57-64` menjalankan trigonometri Haversine tanpa spatial index/cache, ditambah batas upload `max:10240` (10MB). |
| **5** | **T-05** | Pengguna menyisipkan skrip berbahaya berupa payload JavaScript pada kolom ulasan review atau catatan pemesanan jasa, sehingga skrip dieksekusi di browser penyedia jasa atau administrator saat membuka halaman. | `T` | Customer/Provider berakun yang mengisi form ulasan atau catatan booking | Pencurian sesi admin/provider atau defacement tampilan | Stored Cross-Site Scripting (OWASP A03 / `CWE-79`) | `5.1` | *(MEDIUM)* | `CVE-2026-105124` *(pola Stored XSS kolom komentar PHP)* | Exploit publik tersedia (pola serupa CVE nyata) | *(8)* | STRIDE sekunder: `I`. Backend (`BookingController.php:472`) belum sanitasi HTML; namun frontend Vue saat ini merender dengan `{{ }}` (auto-escape), bukan `v-html`. |
| **6** | **T-06** | Pengguna mendaftar atau memperbarui profil lalu menambahkan parameter role=admin melalui manipulasi HTTP request payload, sehingga hak akses akun meningkat menjadi administrator karena atribut role masuk ke fillable model. | `E` | Penyerang publik saat registrasi atau pengguna biasa saat update profil | Mengambil alih hak akses Administrator untuk kontrol penuh platform | Mass Assignment Privilege Escalation (OWASP API3 / `CWE-915`) | `9.3` | *(CRITICAL)* | `CVE-2026-54175` *(pola Mass Assignment pada model User di Laravel)* | Exploit publik tersedia (pola serupa CVE nyata) | *(1)* | STRIDE sekunder: `T`. `app/Models/User.php:26` mencantumkan `'role'` di dalam `protected $fillable`. Prioritas remediasi #1. |
| **7** | **T-07** | Pengguna mengunggah berkas gambar manipulasi (seperti polyglot file atau SVG berbisa) pada fitur foto jasa dan avatar profil, sehingga berkas berbahaya tersimpan di direktori publik server dan dapat memicu SSRF atau XSS. | `T` | Pengguna terdaftar yang memiliki akses unggah foto jasa/profil/laporan | Menyisipkan skrip XSS atau payload berbahaya via berkas media | Unrestricted File Upload / Malicious SVG (OWASP A04 / `CWE-434`) | `5.1` | *(MEDIUM)* | `CVE-2021-37330` *(pola upload gambar/SVG di aplikasi booking Laravel)* | Exploit publik tersedia (pola serupa CVE nyata) | *(8)* | STRIDE sekunder: `I`. Catatan kode aktual: `ServiceController`, `BookingController`, `UserReportController` sudah re-encode via `Intervention\Image::toWebp()` & Laravel `v12.69.2` sudah aman dari `CVE-2025-27515`. |
| **8** | **T-08** | Pihak ketiga pada jaringan lokal atau perantara sniffing mencuri session ID pengguna karena konfigurasi sesi di database tidak dienkripsi, sehingga penyerang dapat membajak sesi login pengguna tanpa memerlukan password. | `I` | Penyerang di jaringan lokal (WiFi/LAN) atau pihak yang mengakses tabel DB | Pembajakan akun (Account Takeover) tanpa mengetahui password | Session Hijacking & Cleartext Session Storage (`CWE-312` / `CWE-311`) | `7.4` | *(HIGH)* | `CVE-2026-116896` *(atau `Tidak ditemukan` — opsi konfigurasi `.env`)* | Pola dikenal, kecocokan sebagian | *(4)* | STRIDE sekunder: `S`. `config/session.php:50` menggunakan `SESSION_ENCRYPT=false` dengan driver `database`. |
| **9** | **T-09** | Pengguna yang terautentikasi memanipulasi parameter hash_id pada URL percakapan atau request penghapusan pesan, sehingga dapat membaca pesan rahasia atau menghapus riwayat chat milik pihak lain tanpa izin. | `I` | Pengguna berakun yang mencoba mengakses percakapan pengguna lain | Mengintip negosiasi harga/privasi atau mengganggu riwayat chat | IDOR / Missing Centralized Authorization Policy (`CWE-639` / `CWE-862`) | `5.3` | *(MEDIUM)* | `CVE-2021-48022` *(pola IDOR riwayat chat berdasarkan ID)* | Pola dikenal, kecocokan sebagian | *(6)* | STRIDE sekunder: `T`. Catatan kode: `ChatController::destroy` (baris 243) sudah cek `sender_id !== Auth::id()`, namun `index()` (baris 59-96) belum memakai Laravel Policy terpusat & `orWhere` tanpa grouping luar. |
| **10** | **T-10** | [TERMITIGASI] Pengunjung website memicu error sistem untuk melihat tampilan stack trace lengkap dan kredensial sensitif, namun saat ini risiko telah diminimalisasi karena parameter APP_DEBUG telah dinonaktifkan di berkas .env. | `I` | Pengunjung anonim pemicu HTTP 500 error | Reconnaissance struktur tabel & kredensial `.env` | Information Exposure Through Error Message (`CWE-209`) | *(kosongkan)* | *(kosong)* | `Tidak ditemukan` *(rujukan: `CWE-209`; termitigasi)* | Sengaja tidak diberi skor CVSS (sudah dimitigasi `APP_DEBUG=false`, lihat Latihan 3.2) | *(kosong)* | Opsional dimasukkan mengikuti pola `T-14` pada contoh dosen agar 10 ancaman Latihan 3.1 terlacak utuh tanpa mengubah `Total ternilai = 9`. |

---

## 4. Sheet `Tahap6_PohonSerangan` (Baris `6–11`, Kolom `B–L`)

> **Perhatian:** Kolom **K** (*Status Pengujian*) wajib memakai nilai dropdown: `Belum diuji`, `Diuji - berhasil`, `Diuji - gagal`, atau `Tidak relevan`.

| No (B) | Jalur (C) | Tujuan Penyerang (D) | Langkah 1 (E) | Langkah 2 (F) | Langkah 3 (G) | Langkah 4 (H) | ID Ancaman Dipakai (I) | CVSS Tertinggi (J) | Status Pengujian (K) | Catatan (L) |
|:---:|:---:|:---|:---|:---|:---|:---|:---:|:---:|:---|:---|
| **1** | `Jalur 1` | Mengambil alih kendali penuh platform sebagai Administrator | Analisis endpoint registrasi & pembaruan profil Inertia/Laravel | Kirim request HTTP dengan tambahan field `role=admin` (`T-06`) | Eloquent menyimpan `role=admin` karena ada di `$fillable` `User.php` | Akses fitur Admin (`AdminMiddleware` lolos) & kendalikan data sistem | `T-06` | `9.3` | `Belum diuji` | Jalur paling kritis — cukup manipulasi payload HTTP saat daftar/ubah profil |
| **2** | `Jalur 2` | Memperoleh layanan jasa gratis tanpa pembayaran sah (Fraud Finansial) | Buat booking jasa & amati format `order_id` (`BOOK-hash-ts`) | Susun payload JSON callback Midtrans `settlement` memanfaatkan risiko `server_key` kosong (`T-03`) | Kirim `POST /api/midtrans/callback` (CSRF-exempt) hingga status berubah lunas | Manipulasi lanjutan status booking bila perlu lewat celah otorisasi (`T-01`) | `T-03, T-01` | `8.2` | `Belum diuji` | Bergantung pada prasyarat konfigurasi `MIDTRANS_SERVER_KEY` kosong di `.env` |
| **3** | `Jalur 3` | Menyabotase atau mengubah status pesanan pengguna lain secara sepihak | Login sebagai Customer atau Provider biasa | Dapatkan atau enumerasi `booking_id` milik pengguna lain | Kirim request `PATCH` status booking (selain `confirmed`) ke `BookingController::updateStatus` (`T-01`) | Status booking korban berubah sepihak karena cek `auth()->id()` dikomentari | `T-01` | `7.1` | `Belum diuji` | Hanya cabang `confirmed` yang mengecek `provider_id`; cabang `else` terbuka |
| **4** | `Jalur 4` | Melumpuhkan layanan real-time dan memperlambat server aplikasi (DoS) | Identifikasi endpoint publik `POST /api/test-latency` tanpa auth/rate limit (`T-02`) | Banjiri endpoint dengan ribuan request paralel hingga daemon Reverb kehabisan memori | Kombinasikan dengan query geolokasi Haversine berulang & upload file 10MB (`T-04`) | Fitur chat/notifikasi mati dan responsivitas DB/disk server menurun drastis | `T-02, T-04` | `8.7` | `Belum diuji` | Jalur DoS tanpa autentikasi; dapat dieksekusi dengan skrip load test sederhana |
| **5** | `Jalur 5` | Membajak sesi pengguna/admin aktif dan mengeksekusi skrip di browser korban | Posisikan diri di jaringan lokal/WiFi yang sama untuk mengintai token sesi (`T-08`) | Ambil alih sesi plaintext karena `SESSION_ENCRYPT=false` di driver database | *(Atau)* Sisipkan payload XSS pada ulasan (`T-05`) / unggah media manipulatif (`T-07`) | Masuk ke akun korban tanpa password untuk menyalahgunakan transaksi | `T-08, T-05, T-07` | `7.4` | `Belum diuji` | Risiko `T-05`/`T-07` di kode aktual sudah teredam oleh auto-escape Vue & re-encode WebP |
| **6** | `Jalur 6` | Membaca percakapan pribadi antar pengguna tanpa hak akses (Kebocoran Privasi) | Login sebagai pengguna terdaftar dan amati parameter `user_id` (Hashids) di URL chat | Manipulasi atau enumerasi nilai Hashids partner pada `ChatController::index` (`T-09`) | Muat daftar pesan/konteks karena belum ada Laravel Policy terpusat | *(kosongkan)* | `T-09` | `5.3` | `Belum diuji` | `ChatController::destroy` sudah cek `sender_id`, fokus risiko di pembacaan konteks `index()` |

---

## 5. Sheet `Tahap7_RisikoBisnis` (Baris `6–11`, Kolom `B–M`)

> **Perhatian:** Kolom **H** (*Risk Score*) dan **I** (*Risk Level*) terisi **otomatis** oleh rumus Excel (`Risk Score = Dampak × Likelihood`). Nilai yang dicantumkan dalam tanda kurung di kolom H & I hanya untuk pengecekan hasil.

| No (B) | ID Skenario (C) | Deskripsi Skenario Risiko (D) | Dampak Bisnis Utama (E - Dropdown) | Dampak 1–5 (F) | Likelihood 1–5 (G) | Risk Score (H - Auto) | Risk Level (I - Auto) | Keputusan (J - Dropdown) | Rekomendasi Mitigasi (K) | PIC (L) | Target Waktu (M) |
|:---:|:---:|:---|:---|:---:|:---:|:---:|:---:|:---|:---|:---|:---|
| **1** | `Jalur 1` | Pengambilalihan hak akses Administrator melalui mass assignment `role=admin` pada model `User` | `Legal/Kepatuhan` | `5` | `4` | *(20)* | *(KRITIS)* | `Mitigasi` | Hapus `'role'` dari `$fillable` di `app/Models/User.php`; tetapkan role hanya lewat controller/seeder terotorisasi | Backend Developer | Segera (< 48 jam) |
| **2** | `Jalur 2` | Pemalsuan callback webhook Midtrans yang melunaskan transaksi booking tanpa pembayaran uang nyata | `Finansial` | `5` | `3` | *(15)* | *(TINGGI)* | `Mitigasi` | Tolak callback jika `MIDTRANS_SERVER_KEY` kosong (`abort(500)`), gunakan `hash_equals()`, tambah DB `lockForUpdate()` & verifikasi ke API Status Midtrans | Backend Developer | Segera (< 1 minggu) |
| **3** | `Jalur 3` | Perubahan status pesanan milik pengguna lain secara sepihak akibat cek kepemilikan `BookingController::updateStatus` dikomentari | `Operasional` | `4` | `4` | *(16)* | *(KRITIS)* | `Mitigasi` | Aktifkan kembali cek `auth()->id()` untuk semua transisi status di `BookingController::updateStatus` dan terapkan `BookingPolicy` | Backend Developer | Segera (< 48 jam) |
| **4** | `Jalur 4` | Kelumpuhan layanan WebSocket Reverb dan degradasi CPU/disk server akibat banjir request `/api/test-latency`, query Haversine, & upload 10MB | `Operasional` | `4` | `4` | *(16)* | *(KRITIS)* | `Mitigasi` | Hapus/nonaktifkan `/api/test-latency` di production (atau pasang `auth:sanctum` + `throttle`), cache query Haversine, dan batasi upload max 2MB | Backend / DevOps | Segera (< 1 minggu) |
| **5** | `Jalur 5` | Pembajakan akun pengguna melalui sesi database tidak terenkripsi (`SESSION_ENCRYPT=false`), atau injeksi konten pada ulasan/media | `Reputasi` | `4` | `2` | *(8)* | *(SEDANG)* | `Mitigasi` | Aktifkan `SESSION_ENCRYPT=true` dan cookie `Secure`/`HttpOnly`; tambahkan `strip_tags()` pada ulasan dan pertahankan konversi `.webp` | Backend / SysAdmin | < 2 minggu |
| **6** | `Jalur 6` | Kebocoran privasi percakapan atau konteks booking antar pengguna akibat ketiadaan Policy terpusat di `ChatController` | `Legal/Kepatuhan` | `3` | `2` | *(6)* | *(SEDANG)* | `Mitigasi` | Bungkus kondisi `where`/`orWhere` di `ChatController::index` dalam closure dan terapkan `ChatPolicy` untuk memverifikasi relasi transaksi | Backend Developer | < 2 minggu |

---

## 6. Ekspektasi Hasil Otomatis pada Sheet `Ringkasan`

Setelah seluruh data di atas diinput ke Excel, sheet **`Ringkasan`** akan menghitung nilai berikut secara otomatis:

- **Severity CVSS (Tahap 5):** `CRITICAL = 1`, `HIGH = 4`, `MEDIUM = 4`, `LOW = 0`, `NONE = 0`, **Total ternilai = `9`**
- **Risk Level (Tahap 7):** `KRITIS = 3` (Jalur 1, Jalur 3, Jalur 4), `TINGGI = 1` (Jalur 2), `SEDANG = 2` (Jalur 5, Jalur 6), `RENDAH = 0`, **Total skenario risiko = `6`**
- **Keputusan Risiko (Tahap 7):** `Mitigasi = 6`, `Terima = 0`, `Transfer = 0`, `Hindari = 0`
- **Indikator:**
  - Rata-rata Skor CVSS Base (Tahap 5): **`6.83`**
  - Skor CVSS Base tertinggi: **`9.3`**
  - Ancaman prioritas 1 (Tahap 5): **`T-06`**
  - Rata-rata Risk Score (Tahap 7): **`13.5`**
  - Risk Score tertinggi: **`20`**
  - Skenario risiko prioritas tertinggi: **`Jalur 1`**
