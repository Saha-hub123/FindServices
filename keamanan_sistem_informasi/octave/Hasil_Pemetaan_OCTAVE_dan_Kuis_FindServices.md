# Panduan Pengisian Manual OCTAVE (Integrasi PASTA) & Jawaban Kuis — Proyek FindServices

**Berkas Sasaran Pengisian Manual:** `keamanan_sistem_informasi/octave/Template_Praktikum_OCTAVE_Integrasi_PASTA.xlsx`  
**Berkas Acuan Contoh:** `keamanan_sistem_informasi/octave/Contoh_OCTAVE_SensoLab_Integrasi_PASTA.xlsx`  
**Sumber Data Lintas-Latihan:**
- **PASTA:** `keamanan_sistem_informasi/pasta/714240013_mohammadisaw_TemplateLatihan_PASTA_1.xlsx`
- **CVSS v4.0 + CVE:** `keamanan_sistem_informasi/cvss/cvss_v.2/714240013_mohammadisaw_TemplateLatihan_CVSS_1_v2.0.xlsx`
- **Soal Kuis:** `keamanan_sistem_informasi/octave/Materi_OCTAVE_KSI_10_Slide.pdf` (Slide 10)

---

## Catatan Penting Sebelum Input ke Excel

1. **Perbedaan Kritis Dropdown pada Template Kosong vs File Contoh SensoLab:**  
   Hasil pemeriksaan validasi data Excel pada `Template_Praktikum_OCTAVE_Integrasi_PASTA.xlsx` menunjukkan beberapa opsi dropdown yang **harus persis** agar Excel tidak menolak input:
   - `F1_Aset!F6:F55` (*Kritikalitas*): `Kritis`, `Penting`, `Pendukung`
   - `F1_Profil!I6:I55` (*Status*): `Belum divalidasi`, `Terverifikasi`, `Hipotesis`
   - `F2_Infrastruktur!H6:H55` (*Status bukti*): `Belum diverifikasi`, `Dalam verifikasi`, `Terverifikasi`
   - `F3_Risiko!D6:D55` (*Asal*): **`Jalur PASTA`**, **`Tambahan`**, **`Hipotesis`** *(Catatan: pada template kosong wajib menulis `Jalur PASTA`, bukan `Jalur 1` seperti pada contoh SensoLab; detail `Jalur 1..6` dicatat di kolom `K` `Dasar penilaian`)*
   - `F3_Risiko!L6:L55` (*Keputusan usulan*): `Mitigasi`, `Terima`, `Hindari`, `Alihkan` *(jangan ketik `Evaluasi`; untuk skenario Hipotesis yang belum dinilai D & L-nya, biarkan kosong sampai bukti terkumpul)*
   - `F3_Risiko!M6:M55` (*Status validasi*): `Belum divalidasi`, `Dalam verifikasi`, `Terverifikasi`, `Hipotesis`
   - `F3_Mitigasi!L6:L55` (*Status*): **`Usulan / belum diuji`**, `Dalam proses`, `Diuji`, `Disetujui`, `Ditolak`
2. **Jangan Menimpa Kolom Rumus Otomatis (Sel Abu-abu):**
   - `F2_Infrastruktur` Kolom **E** (*CVSS sumber*) — otomatis `INDEX/MATCH` dari `PASTA_Ancaman`.
   - `F3_Risiko` Kolom **I** (*Skor D×L*) dan **J** (*Level*) — otomatis dari `G` dan `H`.
   - `F3_Mitigasi` Kolom **B** (*Skor awal*), **I** (*Skor target*), dan **J** (*Level target*) — otomatis.
   - `Ringkasan` — seluruh angka, level, dan matriks `D × L` terisi otomatis.
3. **Sinkronisasi Jumlah Ancaman dengan PASTA (`T-01` s.d. `T-09`):**  
   Pada `714240013_mohammadisaw_TemplateLatihan_PASTA_1.xlsx`, terdapat **9 ancaman aktif (`T-01` s.d. `T-09`)** dan **6 jalur serangan (`Jalur 1` s.d. `Jalur 6`)**, karena `T-10` (`APP_DEBUG=false`) telah dimitigasi. Agar integrasi tetap konsisten, `PASTA_Ancaman` berisi 9 ancaman tersebut (`T-01`–`T-09`), sementara ancaman operasional/konfigurasi seperti kesalahan deploy `.env` (`APP_DEBUG=true`) tetap dipantau pada skenario hipotesis `R-10`.

---

## BAGIAN I — PANDUAN PENGISIAN SHEET PER SHEET

### 1. Sheet `Panduan` — Identitas Praktikum (Sel `B19:B23`)

| Baris | Label (Kolom A) | Isian Siap Salin (Kolom B) |
|:---:|:---|:---|
| **19** | Nama mahasiswa / kelompok | `Mohammad Isa` |
| **20** | NIM / kelas | `714240013` *(tambahkan kelas Anda bila diperlukan)* |
| **21** | Nama aplikasi | `FindServices — Platform Marketplace Penyedia Jasa Lokal Berbasis Web` |
| **22** | Nama & versi dokumen PASTA | `714240013_mohammadisaw_TemplateLatihan_PASTA_1.xlsx` |
| **23** | Tanggal penyusunan | `2026-12-10` |

---

### 2. Sheet `Peta_Konversi` — Kolom `G` (`Lokasi sumber`, Baris `6–12`)

| Baris | Tahap PASTA (B) | Isian Kolom G (`Lokasi sumber`) |
|:---:|:---|:---|
| **6** | Tahap 1 – tujuan dan dampak bisnis | `Tahap1-2_Konteks!B6:C12` |
| **7** | Tahap 2 – lingkup teknis | `Tahap1-2_Konteks!B15:F24` |
| **8** | Tahap 3 – dekomposisi | `Tahap3_Dekomposisi!B5:F29` |
| **9** | Tahap 4 – ancaman | `Tahap4-5_Ancaman_Kerentanan!C7:H15` |
| **10** | Tahap 5 – kerentanan | `Tahap4-5_Ancaman_Kerentanan!I7:M15` |
| **11** | Tahap 6 – pohon serangan | `Tahap6_PohonSerangan!C6:L11` |
| **12** | Tahap 7 – risiko bisnis | `Tahap7_RisikoBisnis!C6:M11` |

---

### 3. Sheet `PASTA_Konteks` (Baris `6–43`, Kolom `A–D`)

#### A. Konteks Bisnis & Kepatuhan (Baris `6–12`, Kolom `B–D`)
*(Kolom A sudah terisi di template; isi kolom `B`, `C` jika perlu, dan `D`)*

| Baris | Elemen / item (A) | Deskripsi / catatan sumber (B) | Jenis / boundary (C) | Referensi sumber (D) |
|:---:|:---|:---|:---|:---|
| **6** | Nama aplikasi/sistem | `FindServices — Platform Marketplace Penyedia Jasa Lokal Berbasis Web` | *(kosongkan)* | `Tahap1-2_Konteks!B6:C6` |
| **7** | Tujuan bisnis utama | `Menghubungkan pelanggan dengan penyedia jasa lokal terdekat secara aman dan real-time, mulai dari pencarian berbasis geolokasi, negosiasi booking, chat, pembayaran digital (Midtrans), hingga ulasan layanan.` | *(kosongkan)* | `Tahap1-2_Konteks!B7:C7` |
| **8** | Dampak finansial | `Kerugian finansial langsung akibat pemalsuan callback webhook pembayaran (pesanan lunas tanpa transfer), manipulasi harga/status booking, dan hilangnya pendapatan admin fee platform.` | *(kosongkan)* | `Tahap1-2_Konteks!B8:C8` |
| **9** | Dampak reputasi | `Menurunnya kepercayaan pelanggan dan penyedia jasa bila akun admin/pengguna diambil alih, percakapan pribadi bocor, atau halaman ulasan disisipi skrip berbahaya.` | *(kosongkan)* | `Tahap1-2_Konteks!B9:C9` |
| **10** | Dampak operasional | `Lumpuhnya fitur chat dan notifikasi real-time (Laravel Reverb DoS), lambatnya pencarian katalog akibat query geolokasi berat, serta penuhnya ruang penyimpanan server.` | *(kosongkan)* | `Tahap1-2_Konteks!B10:C10` |
| **11** | Dampak legal/kepatuhan | `Risiko pelanggaran perlindungan data pribadi pengguna (nama, email, nomor HP, alamat, koordinat lokasi, isi chat) serta pelanggaran standar keamanan transaksi elektronik.` | *(kosongkan)* | `Tahap1-2_Konteks!B11:C11` |
| **12** | Persyaratan kepatuhan | `UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) untuk data identitas, lokasi, & chat; kepatuhan integrasi signature webhook Midtrans (SHA-512) & praktik OWASP Top 10.` | *(kosongkan)* | `Tahap1-2_Konteks!B12:C12` |

#### B. Inventaris Aset & Elemen DFD (Baris `13–43`, Kolom `A–D`)
*(Salin dari `Tahap1-2_Konteks!B16:F24` dan `Tahap3_Dekomposisi!B8:F29`)*

| Baris | Elemen / item (A) | Deskripsi / catatan sumber (B) | Jenis / boundary (C) | Referensi sumber (D) |
|:---:|:---|:---|:---|:---|
| **13** | `Browser Customer & Service Provider` | Mengakses katalog jasa, membuat/konfirmasi booking, chat real-time, dan pembayaran | `Entitas Pengguna \| TB-1` | `Tahap1-2_Konteks!B16:F16` |
| **14** | `Browser Administrator Sistem (Admin Platform)` | Mengelola kategori jasa, meninjau laporan keluhan pengguna, dan memantau metrik | `Entitas Pengguna \| TB-1` | `Tahap1-2_Konteks!B17:F17` |
| **15** | `Midtrans Payment Gateway` | Layanan eksternal pemrosesan Snap Token dan pengirim callback webhook ke `/api/midtrans/callback` | `Pihak Ketiga \| TB-1` | `Tahap1-2_Konteks!B18:F18` |
| **16** | `Cloudflare Tunnel & Laravel Web/API Router` | Terminasi SSL/TLS (`app/ws.cornel.my.id`), verifikasi CSRF, Session, Sanctum, dan `AdminMiddleware` | `Jaringan \| TB-2` | `Tahap1-2_Konteks!B19:F19` |
| **17** | `Aplikasi Web Laravel 12 + Inertia/Vue 3 (P1.0–P9.0)` | Menjalankan seluruh proses bisnis inti (Auth, Marketplace, Service, Booking, Payment, Chat, Review, Admin, Notifikasi) | `Aplikasi/Server \| TB-3` | `Tahap1-2_Konteks!B20:F20` |
| **18** | `Laravel Reverb WebSocket Daemon (P10.0)` | Server daemon real-time (port 8080) untuk broadcast event pesan chat dan pembaruan status booking | `Aplikasi/Server \| TB-4` | `Tahap1-2_Konteks!B21:F21` |
| **19** | `MySQL Database (D1: findservices)` | Menyimpan tabel `users`, `services`, `bookings`, `chats`, `reviews`, `reports`, `notifications`, dan `sessions` | `Basis Data \| TB-5` | `Tahap1-2_Konteks!B22:F22` |
| **20** | `Local File Storage (D2: storage/app/public)` | Menyimpan berkas gambar avatar, galeri jasa, foto ulasan, dan bukti laporan (`.webp`) | `Basis Data \| TB-5` | `Tahap1-2_Konteks!B23:F23` |
| **21** | `Laravel Log (D3: storage/logs/laravel.log)` | Menyimpan log error internal aplikasi dan jejak verifikasi callback Midtrans | `Lainnya \| TB-5` | `Tahap1-2_Konteks!B24:F24` |
| **22** | `E1 • Customer (Pelanggan)` | Sumber request untrusted (`F1–F3`, `F7`); berisiko spoofing & manipulasi parameter input | `Entitas Luar` | `Tahap3_Dekomposisi!B8:F8` |
| **23** | `E2 • Service Provider (Tukang)` | Mengelola jasa & status booking (`F4`, `F7`); rentan terdampak BOLA booking & Stored XSS ulasan | `Entitas Luar` | `Tahap3_Dekomposisi!B9:F9` |
| **24** | `E3 • Admin Platform` | Mengelola kategori & tinjau laporan; target utama eskalasi hak akses (`T-06`) & XSS (`T-05`) | `Entitas Luar` | `Tahap3_Dekomposisi!B10:F10` |
| **25** | `E4 • Midtrans Payment Gateway` | Mengirim webhook POST ke `/api/midtrans/callback` (`F6`) dan menerima request Snap (`F5`); butuh cek SHA-512 (`T-03`) | `Entitas Luar` | `Tahap3_Dekomposisi!B11:F11` |
| **26** | `P0 • Cloudflare Tunnel, Web & API Router` | Terminasi TLS (`app/ws.cornel.my.id`), CSRF/Session/AdminMiddleware; rute `/api/test-latency` tanpa auth/rate limit (`T-02`) | `Proses` | `Tahap3_Dekomposisi!B12:F12` |
| **27** | `P1.0 • Auth & Profile` | Menangani registrasi & profil; atribut `role` ada di `$fillable` model `User` — rawan Mass Assignment (`T-06`) | `Proses` | `Tahap3_Dekomposisi!B13:F13` |
| **28** | `P2.0 • Marketplace & Search` | Pencarian katalog & radius Haversine (`F2`) tanpa spatial index/cache — rawan CPU DoS (`T-04`) | `Proses` | `Tahap3_Dekomposisi!B14:F14` |
| **29** | `P3.0 • Service Management` | Upload foto jasa max 10MB (`F10`); validasi MIME & batas ukuran besar (`T-04`, `T-07`) | `Proses` | `Tahap3_Dekomposisi!B15:F15` |
| **30** | `P4.0 • Booking Workflow` | Mengelola transisi status booking (`F3`, `F4`); pengecekan `auth()->id()` dikomentari di `updateStatus` (`T-01`) | `Proses` | `Tahap3_Dekomposisi!B16:F16` |
| **31** | `P5.0 • Payment Handler` | Validasi SHA-512 callback Midtrans (`F6`); rentan bila `MIDTRANS_SERVER_KEY` kosong & tanpa replay lock (`T-03`) | `Proses` | `Tahap3_Dekomposisi!B17:F17` |
| **32** | `P6.0 • Chat & Messaging` | Mengelola chat real-time (`F7`); decode Hashids di `index()` tanpa Laravel Policy terpusat (`T-09`) | `Proses` | `Tahap3_Dekomposisi!B18:F18` |
| **33** | `P7.0 • Review & Rating` | Menyimpan ulasan & rating (`F10`); input teks tanpa sanitasi HTML berisiko Stored XSS (`T-05`) | `Proses` | `Tahap3_Dekomposisi!B19:F19` |
| **34** | `P8.0–P9.0 • Admin Moderation & Notifications` | Moderasi laporan/kategori & pemicu notifikasi DB/email; bergantung pada integritas `role` admin (`T-06`) | `Proses` | `Tahap3_Dekomposisi!B20:F20` |
| **35** | `P10.0 • Laravel Reverb` | Menerima broadcast event (`F8`) & WSS; rawan kehabisan memori akibat flooding `/api/test-latency` (`T-02`) | `Proses` | `Tahap3_Dekomposisi!B21:F21` |
| **36** | `D1 • MySQL Database (findservices)` | Menyimpan `users`, `bookings`, `chats`, `reviews`, `reports`, dan `sessions` plaintext `SESSION_ENCRYPT=false` (`T-08`) | `Penyimpanan Data` | `Tahap3_Dekomposisi!B22:F22` |
| **37** | `D2 • File Storage Disk` | Menyimpan `avatars`, `services`, `reviews` (`.webp`); berisiko kehabisan disk dari upload 10MB (`T-04`, `T-07`) | `Penyimpanan Data` | `Tahap3_Dekomposisi!B23:F23` |
| **38** | `D3 • Log File Storage` | Menyimpan stack trace & log Midtrans; sudah terlindungi dari publik sejak `APP_DEBUG=false` (`T-10` termitigasi) | `Penyimpanan Data` | `Tahap3_Dekomposisi!B24:F24` |
| **39** | `TB-1 • Zona Eksternal (Untrusted Public)` | Zona klien internet publik & pihak ketiga; seluruh input (`F1`, `F6`) wajib diautentikasi dan divalidasi | `Trust Boundary` | `Tahap3_Dekomposisi!B25:F25` |
| **40** | `TB-2 • Perimeter & Ingress` | Lapisan edge proxy, verifikasi CSRF token, sesi, dan pengecualian API webhook (`/api/midtrans/callback`) | `Trust Boundary` | `Tahap3_Dekomposisi!B26:F26` |
| **41** | `TB-3 • Core Application (Laravel 12)` | Batas proses bisnis internal `P1.0–P9.0`; titik eksekusi celah `T-01`, `T-03`, `T-04`, `T-05`, `T-06`, `T-07`, `T-09` | `Trust Boundary` | `Tahap3_Dekomposisi!B27:F27` |
| **42** | `TB-4 • Real-time WebSocket (Reverb)` | Batas daemon WebSocket terpisah (`P10.0`, `F8`); rentan kehabisan memori & koneksi (`T-02`) | `Trust Boundary` | `Tahap3_Dekomposisi!B28:F28` |
| **43** | `TB-5 • Persistent Storage Layer` | Batas penyimpanan data sensitif (`D1–D3`, `F9–F10`), termasuk tabel `sessions` plaintext (`T-08`) | `Trust Boundary` | `Tahap3_Dekomposisi!B29:F29` |

---

### 4. Sheet `PASTA_Risiko` (Baris `6–11`, Kolom `A–O`)

> Salin **persis** baseline skenario dari `Tahap6_PohonSerangan` dan `Tahap7_RisikoBisnis` pada file PASTA Anda (`714240013_mohammadisaw_TemplateLatihan_PASTA_1.xlsx`).

| Jalur (A) | Ancaman (B) | Deskripsi risiko (asli) (C) | Dampak bisnis (D) | D (E) | L (F) | Skor (G) | Level (H) | Keputusan (I) | Mitigasi (asli) (J) | PIC (asli) (K) | Target (asli) (L) | CVSS maks. (M) | Uji jalur (N) | Referensi sumber (O) |
|:---:|:---:|:---|:---|:---:|:---:|:---:|:---:|:---|:---|:---|:---|:---:|:---|:---|
| `Jalur 1` | `T-06` | Pengambilalihan hak akses Administrator melalui mass assignment `role=admin` pada model `User` | `Legal/Kepatuhan` | `5` | `4` | `20` | `KRITIS` | `Mitigasi` | Hapus `'role'` dari `$fillable` di `app/Models/User.php`; tetapkan role hanya lewat controller/seeder terotorisasi | Backend Developer | Segera (< 48 jam) | `9.3` | `Belum diuji` | `Tahap7_RisikoBisnis!C6:M6; Tahap6_PohonSerangan!I6:K6` |
| `Jalur 2` | `T-03, T-01` | Pemalsuan callback webhook Midtrans yang melunaskan transaksi booking tanpa pembayaran uang nyata | `Finansial` | `5` | `3` | `15` | `TINGGI` | `Mitigasi` | Tolak callback jika `MIDTRANS_SERVER_KEY` kosong (`abort(500)`), gunakan `hash_equals()`, tambah DB `lockForUpdate()` & verifikasi ke API Status Midtrans | Backend Developer | Segera (< 1 minggu) | `8.2` | `Belum diuji` | `Tahap7_RisikoBisnis!C7:M7; Tahap6_PohonSerangan!I7:K7` |
| `Jalur 3` | `T-01` | Perubahan status pesanan milik pengguna lain secara sepihak akibat cek kepemilikan `BookingController::updateStatus` dikomentari | `Operasional` | `4` | `4` | `16` | `KRITIS` | `Mitigasi` | Aktifkan kembali cek `auth()->id()` untuk semua transisi status di `BookingController::updateStatus` dan terapkan `BookingPolicy` | Backend Developer | Segera (< 48 jam) | `7.1` | `Belum diuji` | `Tahap7_RisikoBisnis!C8:M8; Tahap6_PohonSerangan!I8:K8` |
| `Jalur 4` | `T-02, T-04` | Kelumpuhan layanan WebSocket Reverb dan degradasi CPU/disk server akibat banjir request `/api/test-latency`, query Haversine, & upload 10MB | `Operasional` | `4` | `4` | `16` | `KRITIS` | `Mitigasi` | Hapus/nonaktifkan `/api/test-latency` di production (atau pasang `auth:sanctum` + `throttle`), cache query Haversine, dan batasi upload max 2MB | Backend / DevOps | Segera (< 1 minggu) | `8.7` | `Belum diuji` | `Tahap7_RisikoBisnis!C9:M9; Tahap6_PohonSerangan!I9:K9` |
| `Jalur 5` | `T-08, T-05, T-07` | Pembajakan akun pengguna melalui sesi database tidak terenkripsi (`SESSION_ENCRYPT=false`), atau injeksi konten pada ulasan/media | `Reputasi` | `4` | `2` | `8` | `SEDANG` | `Mitigasi` | Aktifkan `SESSION_ENCRYPT=true` dan cookie `Secure/HttpOnly`; tambahkan `strip_tags()` pada ulasan dan pertahankan konversi `.webp` | Backend / SysAdmin | < 2 minggu | `7.4` | `Belum diuji` | `Tahap7_RisikoBisnis!C10:M10; Tahap6_PohonSerangan!I10:K10` |
| `Jalur 6` | `T-09` | Kebocoran privasi percakapan atau konteks booking antar pengguna akibat ketiadaan Policy terpusat di `ChatController` | `Legal/Kepatuhan` | `3` | `2` | `6` | `SEDANG` | `Mitigasi` | Bungkus kondisi `where/orWhere` di `ChatController::index` dalam closure dan terapkan `ChatPolicy` untuk memverifikasi relasi transaksi | Backend Developer | < 2 minggu | `5.3` | `Belum diuji` | `Tahap7_RisikoBisnis!C11:M11; Tahap6_PohonSerangan!I11:K11` |

---

### 5. Sheet `PASTA_Ancaman` (Baris `6–14`, Kolom `A–L`)

> Salin **9 ancaman aktif (`T-01` s.d. `T-09`)** persis dari `Tahap4-5_Ancaman_Kerentanan!C7:M15` pada file PASTA Anda.

| ID (A) | Deskripsi sumber (B) | STRIDE (C) | Aktor (D) | Motif (E) | Teknik / referensi (F) | CVSS (G) | Severity (H) | CVE padanan (sumber) (I) | Sinyal eksploitasi (J) | Prioritas (K) | Referensi sumber (L) |
|:---:|:---|:---:|:---|:---|:---|:---:|:---:|:---|:---|:---:|:---|
| `T-01` | Penyerang yang terautentikasi memanipulasi parameter order_id pada endpoint status booking di BookingController tanpa verifikasi kepemilikan akun, sehingga dapat mengubah status pesanan milik pengguna lain secara sepihak. | `T` | Pengguna terdaftar (Customer/Provider) yang sudah login | Sabotase pesanan kompetitor atau memanipulasi status transaksi | Broken Object Level Authorization / IDOR (OWASP API1 / `CWE-639`) | `7.1` | `HIGH` | `CVE-2026-21447` (pola IDOR order Laravel; bug internal FindServices) | Pola dikenal, kecocokan sebagian | `5` | `Tahap4-5_Ancaman_Kerentanan!C7:M7` |
| `T-02` | Penyerang tanpa autentikasi mengirimkan ribuan request ke endpoint uji latensi WebSocket Reverb secara masif, sehingga membanjiri channel Reverb dan mengakibatkan server socket mengalami kehabisan memori serta lumpuh. | `D` | Penyerang eksternal anonim / bot otomatis dari internet | Melumpuhkan layanan komunikasi real-time platform (sabotase) | Flooding endpoint tanpa autentikasi & rate limit (MITRE ATT&CK T1499 / `CWE-770`) | `8.7` | `HIGH` | `CVE-2026-23538` (pola flooding WebSocket tanpa auth; endpoint kustom) | Exploit publik tersedia (pola serupa CVE nyata) | `2` | `Tahap4-5_Ancaman_Kerentanan!C8:M8` |
| `T-03` | Penyerang memalsukan notifikasi callback webhook Midtrans dengan mengeksploitasi kemungkinan kunci rahasia kosong pada berkas konfigurasi, sehingga status pembayaran booking berubah menjadi lunas tanpa transfer uang sesungguhnya. | `S` | Penyerang eksternal yang mengetahui format payload callback Midtrans | Fraud finansial: memperoleh layanan jasa tanpa membayar | Webhook Signature Bypass / Spoofing akibat secret kosong (OWASP A07 / `CWE-345`) | `8.2` | `HIGH` | `CVE-2026-9832` (pola secret webhook kosong -> order lunas palsu) | Exploit publik tersedia (pola serupa CVE nyata) | `3` | `Tahap4-5_Ancaman_Kerentanan!C9:M9` |
| `T-04` | Pengguna jahat memicu pencarian katalog dengan koordinat radius geolokasi secara berulang dan mengunggah banyak berkas berukuran 10MB, sehingga membebani CPU database dan menghabiskan ruang penyimpanan server. | `D` | Pengguna berakun atau pengunjung otomatis dengan bot skrip | Degradasi performa server dan pengisian kapasitas disk | Resource Exhaustion via heavy Haversine query & large upload (`CWE-770`) | `5.3` | `MEDIUM` | `Tidak ditemukan` (kelemahan desain query & batas upload lokal) | Belum ada exploit publik (pola dikenal, CWE) | `6` | `Tahap4-5_Ancaman_Kerentanan!C10:M10` |
| `T-05` | Pengguna menyisipkan skrip berbahaya berupa payload JavaScript pada kolom ulasan review atau catatan pemesanan jasa, sehingga skrip dieksekusi di browser penyedia jasa atau administrator saat membuka halaman. | `T` | Customer/Provider berakun yang mengisi form ulasan atau catatan booking | Pencurian sesi admin/provider atau defacement tampilan | Stored Cross-Site Scripting (OWASP A03 / `CWE-79`) | `5.1` | `MEDIUM` | `CVE-2026-105124` (pola Stored XSS kolom komentar PHP) | Exploit publik tersedia (pola serupa CVE nyata) | `8` | `Tahap4-5_Ancaman_Kerentanan!C11:M11` |
| `T-06` | Pengguna mendaftar atau memperbarui profil lalu menambahkan parameter role=admin melalui manipulasi HTTP request payload, sehingga hak akses akun meningkat menjadi administrator karena atribut role masuk ke fillable model. | `E` | Penyerang publik saat registrasi atau pengguna biasa saat update profil | Mengambil alih hak akses Administrator untuk kontrol penuh platform | Mass Assignment Privilege Escalation (OWASP API3 / `CWE-915`) | `9.3` | `CRITICAL` | `CVE-2026-54175` (pola Mass Assignment pada model User di Laravel) | Exploit publik tersedia (pola serupa CVE nyata) | `1` | `Tahap4-5_Ancaman_Kerentanan!C12:M12` |
| `T-07` | Pengguna mengunggah berkas gambar manipulasi (seperti polyglot file atau SVG berbisa) pada fitur foto jasa dan avatar profil, sehingga berkas berbahaya tersimpan di direktori publik server dan dapat memicu SSRF atau XSS. | `T` | Pengguna terdaftar yang memiliki akses unggah foto jasa/profil/laporan | Menyisipkan skrip XSS atau payload berbahaya via berkas media | Unrestricted File Upload / Malicious SVG (OWASP A04 / `CWE-434`) | `5.1` | `MEDIUM` | `CVE-2021-37330` (pola upload gambar/SVG di aplikasi booking Laravel) | Exploit publik tersedia (pola serupa CVE nyata) | `8` | `Tahap4-5_Ancaman_Kerentanan!C13:M13` |
| `T-08` | Pihak ketiga pada jaringan lokal atau perantara sniffing mencuri session ID pengguna karena konfigurasi sesi di database tidak dienkripsi, sehingga penyerang dapat membajak sesi login pengguna tanpa memerlukan password. | `I` | Penyerang di jaringan lokal (WiFi/LAN) atau pihak yang mengakses tabel DB | Pembajakan akun (Account Takeover) tanpa mengetahui password | Session Hijacking & Cleartext Session Storage (`CWE-312` / `CWE-311`) | `7.4` | `HIGH` | `CVE-2026-116896` (atau `Tidak ditemukan` — opsi konfigurasi `.env`) | Pola dikenal, kecocokan sebagian | `4` | `Tahap4-5_Ancaman_Kerentanan!C14:M14` |
| `T-09` | Pengguna yang terautentikasi memanipulasi parameter hash_id pada URL percakapan atau request penghapusan pesan, sehingga dapat membaca pesan rahasia atau menghapus riwayat chat milik pihak lain tanpa izin. | `I` | Pengguna berakun yang mencoba mengakses percakapan pengguna lain | Mengintip negosiasi harga/privasi atau mengganggu riwayat chat | IDOR / Missing Centralized Authorization Policy (`CWE-639` / `CWE-862`) | `5.3` | `MEDIUM` | `CVE-2021-48022` (pola IDOR riwayat chat berdasarkan ID) | Pola dikenal, kecocokan sebagian | `6` | `Tahap4-5_Ancaman_Kerentanan!C15:M15` |

---

### 6. Sheet `F1_Aset` — Fase 1: Aset Informasi Kritis & Wawancara Organisasi

#### A. Daftar Aset Informasi Kritis (Baris `6–11`, Kolom `A–I`)

> Kolom `F` (*Kritikalitas*) menggunakan dropdown: `Kritis`, `Penting`, `Pendukung`.

| ID aset (A) | Aset informasi (B) | Tujuan / nilai organisasi (C) | Pemilik aset (D) | CIA prioritas (E) | Kritikalitas (F) | Komponen pendukung (G) | Konsekuensi bisnis (H) | Referensi PASTA (I) |
|:---:|:---|:---|:---|:---:|:---:|:---|:---|:---|
| `A-01` | Data akun, peran (`role`), & sesi pengguna (`users`, `sessions` / `D1`) | Menjaga keabsahan identitas, batas otorisasi Admin/Provider/Customer, dan sesi login aktif | Product Owner / Lead Backend Developer (usulan) | `C, I, A` | `Kritis` | `P1.0` (`User.php`), `P0` WebRouter, `D1` MySQL, `TB-1/2/3/5` | Pengambilalihan akun Admin (`T-06`) & pembajakan sesi (`T-08`) → kontrol total sistem & pelanggaran UU PDP | `Tahap1-2_Konteks!C11:C12; Tahap3_Dekomposisi!B13:F27; T-06, T-08` |
| `A-02` | Data transaksi booking & status pembayaran (`bookings`, callback Midtrans / `D1`) | Menjamin keabsahan status pesanan, harga deal final, dan validitas status pembayaran lunas | Finance / Operasional Marketplace (usulan) | `I, C, A` | `Kritis` | `P4.0` (`BookingController`), `P5.0` (`PaymentCallbackController`), `E4` Midtrans, `D1` MySQL, `TB-1/2/3/5` | Kerugian finansial langsung akibat lunas palsu (`T-03`) & perubahan status pesanan sepihak (`T-01`) | `Tahap1-2_Konteks!C8; Tahap3_Dekomposisi!B16:F27; T-01, T-03` |
| `A-03` | Layanan real-time WebSocket & API pencarian jasa (`P10.0` Reverb, `P2.0` Geolokasi) | Menjamin ketersediaan chat real-time, notifikasi status booking, dan pencarian katalog terdekat | DevOps / Backend Lead (usulan) | `A` | `Kritis` | `P0` (`routes/api.php`), `P10.0` Reverb (port 8080), `P2.0` (`MarketplaceController`), `D1` MySQL, `TB-2/3/4` | Fitur komunikasi real-time lumpuh (`T-02`) & CPU/disk server jenuh (`T-04`) sehingga transaksi terhenti | `Tahap1-2_Konteks!C10; Tahap3_Dekomposisi!B14:F28; T-02, T-04` |
| `A-04` | Data percakapan chat pribadi antar pengguna (`chats` / `D1`) | Melindungi kerahasiaan negosiasi harga, alamat layanan, dan privasi pesan pengguna | Product Owner / Data Protection Officer (usulan) | `C, I` | `Penting` | `P6.0` (`ChatController`, `vinkla/hashids`), `P10.0` Reverb, `D1` MySQL, `TB-3/4/5` | Kebocoran privasi percakapan (`T-09`) → hilangnya kepercayaan pengguna & potensi pelanggaran UU PDP | `Tahap1-2_Konteks!C9,C11; Tahap3_Dekomposisi!B18:F27; T-09` |
| `A-05` | Konten ulasan & media publik platform (`reviews`, `service_galleries`, `D2` Storage) | Menjaga keandalan rating/ulasan jasa serta keamanan gambar avatar, portofolio jasa, dan laporan | Admin Platform / Tim Moderasi (usulan) | `I, C, A` | `Penting` | `P3.0` (`ServiceController`), `P7.0` (`storeReview`), `P8.0` (`UserReportController`), `D2` Storage, `TB-2/3/5` | Eksekusi skrip di browser admin/provider (`T-05`) & penyalahgunaan penyimpanan/media (`T-07`, `T-04`) | `Tahap1-2_Konteks!C9:C10; Tahap3_Dekomposisi!B15:F23; T-05, T-07` |
| `A-06` | Rekam jejak audit, log keamanan, & cadangan data (`D3` Logs & backup DB — aset audit) | Mendukung investigasi insiden, ketertelusuran aksi sensitif, dan pemulihan sistem | SysAdmin / DevOps (usulan) | `I, A, C` | `Penting` | `D3` (`storage/logs/laravel.log`), `P4.0`, `P5.0`, `P8.0`, backup DB (usulan), `TB-3/5` | Insiden (mis. callback palsu atau ubah role) sulit diinvestigasi dan pemulihan data tertunda bila terjadi gangguan | `Tahap3_Dekomposisi!B24:F24; kebutuhan operasional (belum tersedia penuh)` |

#### B. Wawancara / Pengumpulan Pengetahuan Organisasi (Baris `60–62`, Kolom `D–F`)

| Baris | Peran narasumber (B) | Topik wawancara (C) | Nama / jabatan (D) | Hasil / bukti (E) | Status (F) |
|:---:|:---|:---|:---|:---|:---|
| **60** | Manajemen senior | Prioritas, toleransi risiko, persetujuan | `Product Owner / Pemilik Proyek FindServices (usulan)` | `Prioritas bisnis pada keabsahan transaksi pembayaran, perlindungan data pengguna (UU PDP), dan persetujuan risiko residual.` | `Belum diwawancarai (asumsi praktikum)` |
| **61** | Manajemen operasional | SOP, pemulihan, kontrol dan dependensi | `Admin Platform & DevOps / Lead Developer (usulan)` | `Perlu konfirmasi SOP rotasi MIDTRANS_SERVER_KEY, konfigurasi .env production (APP_DEBUG, SESSION_ENCRYPT), serta jadwal uji restore backup DB.` | `Belum diwawancarai (asumsi praktikum)` |
| **62** | Staf / operator | Praktik sehari-hari dan pelaporan insiden | `Admin Moderasi & Tim Dukungan Layanan (usulan)` | `Perlu validasi alur penanganan sengketa booking, moderasi laporan/ulasan, dan eskalasi bila layanan chat/notifikasi terganggu.` | `Belum diwawancarai (asumsi praktikum)` |

---

### 7. Sheet `F1_Profil` — Fase 1: Profil Ancaman Berbasis Aset (Baris `6–17`, Kolom `A–I`)

> Kolom `I` (*Status*) menggunakan dropdown: `Belum divalidasi`, `Terverifikasi`, `Hipotesis`.  
> Catatan: `T-01` s.d. `T-09` berasal dari PASTA; `X-01` s.d. `X-03` ditambahkan sebagai hipotesis non-siber/operasional (kesalahan manusia, kegagalan infrastruktur, ketergantungan pihak ketiga) sesuai panduan OCTAVE.

| ID ancaman (A) | Aset terdampak (B) | Aktor (PASTA) (C) | Akses / sumber (D) | Skenario terhadap aset (E) | Akibat bagi aset (F) | CIA (G) | ID risiko (H) | Status (I) |
|:---:|:---|:---|:---|:---|:---|:---:|:---:|:---|
| `T-01` | `A-02` | Pengguna terdaftar (Customer/Provider) yang sudah login | Endpoint web `BookingController::updateStatus` | Pengguna terautentikasi memanipulasi ID booking untuk mengubah status pesanan pihak lain | Integritas status booking & kesepakatan transaksi rusak | `I, C` | `R-03` | `Belum divalidasi` |
| `T-02` | `A-03` | Penyerang eksternal anonim / bot otomatis dari internet | API publik `POST /api/test-latency` | Ribuan request paralel membanjiri channel WebSocket Reverb tanpa autentikasi | Layanan chat & notifikasi real-time lumpuh | `A` | `R-04` | `Belum divalidasi` |
| `T-03` | `A-02` | Penyerang eksternal yang mengetahui format payload callback Midtrans | Endpoint webhook `POST /api/midtrans/callback` | Callback palsu dikirim memanfaatkan kemungkinan `MIDTRANS_SERVER_KEY` kosong | Status pembayaran berubah lunas tanpa transfer nyata | `I` | `R-02` | `Belum divalidasi` |
| `T-04` | `A-03; A-05` | Pengguna berakun atau pengunjung otomatis dengan bot skrip | Pencarian katalog & form unggah foto | Query radius Haversine berulang dan unggahan berulang 10MB menguras CPU & disk | Degradasi performa database & kapasitas penyimpanan habis | `A` | `R-07` | `Belum divalidasi` |
| `T-05` | `A-05; A-01` | Customer/Provider berakun yang mengisi form ulasan atau catatan booking | Form ulasan & catatan booking | Payload JavaScript disisipkan ke kolom teks komentar tanpa sanitasi backend | Potensi eksekusi skrip di browser bila dirender unescaped | `I, C` | `R-08` | `Belum divalidasi` |
| `T-06` | `A-01; A-02; A-05` | Penyerang publik saat registrasi atau pengguna biasa saat update profil | Payload HTTP registrasi / update profil | Parameter `role=admin` dikirim dan diterima `$fillable` model `User` | Hak akses meningkat menjadi Administrator penuh | `C, I, A` | `R-01` | `Belum divalidasi` |
| `T-07` | `A-05` | Pengguna terdaftar yang memiliki akses unggah foto jasa/profil/laporan | Form upload foto jasa, profil, laporan | Berkas gambar manipulatif/polyglot diunggah ke direktori publik | Penyalahgunaan penyimpanan publik / risiko klien | `I, C` | `R-09` | `Belum divalidasi` |
| `T-08` | `A-01` | Penyerang di jaringan lokal (WiFi/LAN) atau pihak yang mengakses tabel DB | Jaringan lokal / tabel `sessions` | Session ID plaintext dicuri dari lalu lintas lokal atau tabel DB `sessions` | Pembajakan akun pengguna tanpa password | `C, I` | `R-05` | `Belum divalidasi` |
| `T-09` | `A-04` | Pengguna berakun yang mencoba mengakses percakapan pengguna lain | URL `ChatController::index` (`user_id` Hashids) | Parameter Hashids dimanipulasi tanpa Policy terpusat untuk membuka konteks chat | Kebocoran privasi percakapan & konteks transaksi | `C, I` | `R-06` | `Belum divalidasi` |
| `X-01` | `A-01; A-02; A-06` | Staf pengembang / admin (kesalahan manusia) | Operasional & rilis `.env` | Salah konfigurasi saat deploy (`APP_DEBUG=true`, kunci Midtrans kosong, atau migrasi terlewat) | Kredensial/stack trace bocor atau transaksi gagal tervalidasi | `C, I` | `R-10` | `Hipotesis` |
| `X-02` | `A-03; A-06` | Kegagalan teknis perangkat keras / daemon | Infrastruktur server & disk | Daemon Reverb crash, MySQL korup, atau disk penuh tanpa backup restore teruji | Layanan marketplace terhenti dan data sulit dipulihkan | `A, I` | `R-11` | `Hipotesis` |
| `X-03` | `A-02; A-03` | Gangguan layanan pihak ketiga eksternal | Koneksi eksternal (Midtrans / Cloudflare) | API Midtrans atau Cloudflare Tunnel mengalami gangguan atau terputus | Pembayaran digital & akses publik pengguna terhenti | `A` | `R-12` | `Hipotesis` |

---

### 8. Sheet `F2_Infrastruktur` — Fase 2: Evaluasi Kerentanan Infrastruktur (Baris `6–14`, Kolom `A–H`)

> **Perhatian:** Kolom **E** (*CVSS sumber*) sudah berisi rumus otomatis `INDEX/MATCH` ke `PASTA_Ancaman` — **jangan ditimpa**.  
> Kolom **H** (*Status bukti*) menggunakan dropdown: `Belum diverifikasi`, `Dalam verifikasi`, `Terverifikasi`.  
> Karena temuan kode sumber statis (`User.php`, `BookingController.php`, `routes/api.php`, dll.) sudah diaudit secara statis namun **uji eksploitasi dinamis (`Belum diuji` di PASTA) dan pemeriksaan konfigurasi server produksi belum selesai**, status ditulis **`Dalam verifikasi`** (untuk bukti kode statis yang sudah ada) dan **`Belum diverifikasi`** (untuk yang bergantung pada `.env` live).

| ID ancaman (A) | Aset (B) | Komponen / boundary (C) | Kelemahan dari PASTA (ringkas) (D) | CVSS sumber (E - Auto) | ID risiko (F) | Rencana verifikasi aman (G) | Status bukti (H) |
|:---:|:---|:---|:---|:---:|:---:|:---|:---|
| `T-01` | `A-02` | `P4.0` (`BookingController.php:230`); `TB-3` | Pengecekan kepemilikan `auth()->id()` dikomentari sehingga cabang `else` bebas ubah status | *(7.1)* | `R-03` | Review kode & uji akses akun Customer/Provider berbeda di lingkungan staging lokal (harus `403`). | `Dalam verifikasi` |
| `T-02` | `A-03` | `P0 / P10.0` (`routes/api.php:15-52`); Reverb; `TB-2/TB-4` | Endpoint `/api/test-latency` terbuka tanpa `auth:sanctum` maupun `throttle` | *(8.7)* | `R-04` | Audit daftar route produksi (`php artisan route:list`) & uji batas rate limit aman di staging. | `Dalam verifikasi` |
| `T-03` | `A-02` | `P5.0` (`PaymentCallbackController.php:18-27`); `TB-2/TB-3` | Tidak ada guard bila `MIDTRANS_SERVER_KEY` kosong & belum ada replay/DB lock | *(8.2)* | `R-02` | Periksa `.env` production (`MIDTRANS_SERVER_KEY` terisi) & uji penolakan signature invalid (`403`) di sandbox. | `Belum diverifikasi` |
| `T-04` | `A-03; A-05` | `P2.0` (`MarketplaceController.php:57-64`); `P3.0`; `D1/D2`; `TB-3/5` | Query Haversine tanpa spatial index/cache & batas upload 10MB (`max:10240`) | *(5.3)* | `R-07` | Profiling `EXPLAIN` query geolokasi, pantau CPU/disk pada uji beban terbatas, & audit batas ukuran upload. | `Dalam verifikasi` |
| `T-05` | `A-05; A-01` | `P7.0` (`BookingController.php:472`); Vue (`resources/js`); `TB-3/5` | Input teks ulasan belum disanitasi di backend (catatan: Vue saat ini sudah auto-escape `{{ }}`) | *(5.1)* | `R-08` | Audit seluruh template Vue (`v-html`) & Blade (`{!! !!}`), lalu uji string inert `<script>` di staging. | `Dalam verifikasi` |
| `T-06` | `A-01; A-02; A-05` | `P1.0` (`app/Models/User.php:26`); `AdminMiddleware`; `TB-3` | Atribut `'role'` tercantum di `protected $fillable` model `User` | *(9.3)* | `R-01` | Review `User.php`, `RegisteredUserController`, & `ProfileController`, lalu uji penolakan parameter `role=admin` di staging. | `Dalam verifikasi` |
| `T-07` | `A-05` | `P3.0` (`ServiceController.php:63`, `UserReportController.php:36`); `D2`; `TB-3/5` | Validasi MIME/ekstensi awal pada array upload (catatan: server sudah re-encode via `Intervention\Image::toWebp()`) | *(5.1)* | `R-09` | Uji penolakan berkas non-gambar/SVG manipulatif pada endpoint upload di staging & cek izin folder `storage`. | `Dalam verifikasi` |
| `T-08` | `A-01` | `P1.0` (`config/session.php:50`); `D1` (`sessions`); `TB-1/2/5` | `SESSION_DRIVER=database` dengan `SESSION_ENCRYPT=false` (sesi plaintext) | *(7.4)* | `R-05` | Audit `.env` & `config/session.php` server target, cek isi tabel `sessions` serta flag cookie `HttpOnly/Secure`. | `Belum diverifikasi` |
| `T-09` | `A-04` | `P6.0` (`ChatController.php:59-96`); `D1`; `TB-3/5` | Decode Hashids pada `index()` tanpa `Policy` terpusat & `orWhere` tanpa grouping luar *(catatan: `destroy` sudah cek `sender_id`)* | *(5.3)* | `R-06` | Review query `ChatController::index` dan uji akses percakapan antar akun non-partisipan di staging. | `Dalam verifikasi` |

---

### 9. Sheet `F3_Risiko` — Fase 3: Register Risiko Organisasi (Baris `6–17`, Kolom `A–M`)

> **Perhatian:**  
> - Kolom **I** (*Skor D×L*) dan **J** (*Level*) terisi **otomatis** — jangan ditimpa.  
> - Kolom **D** (*Asal*) memakai dropdown: `Jalur PASTA`, `Tambahan`, `Hipotesis`.  
> - Kolom **L** (*Keputusan usulan*) memakai dropdown: `Mitigasi`, `Terima`, `Hindari`, `Alihkan` (biarkan kosong untuk `R-10`–`R-12` yang `BELUM DINILAI`).  
> - Kolom **M** (*Status validasi*) memakai dropdown: `Belum divalidasi`, `Dalam verifikasi`, `Terverifikasi`, `Hipotesis`.

| ID risiko (A) | Aset (B) | ID ancaman (C) | Asal (D - Dropdown) | Skenario risiko (E) | Kategori dampak (F) | D (G) | L (H) | Skor D×L (I - Auto) | Level (J - Auto) | Dasar penilaian (K) | Keputusan usulan (L) | Status validasi (M) |
|:---:|:---|:---:|:---|:---|:---|:---:|:---:|:---:|:---:|:---|:---|:---|
| `R-01` | `A-01; A-02; A-05` | `T-06` | `Jalur PASTA` | Pengambilalihan hak akses Administrator melalui mass assignment `role=admin` pada model `User` | `Legal/Kepatuhan` | `5` | `4` | *(20)* | *(KRITIS)* | Baseline PASTA (Jalur 1); `'role'` ditemukan di `$fillable` `User.php:26` | `Mitigasi` | `Dalam verifikasi` |
| `R-02` | `A-02` | `T-03; T-01` | `Jalur PASTA` | Pemalsuan callback webhook Midtrans yang melunaskan transaksi booking tanpa pembayaran uang nyata | `Finansial` | `5` | `3` | *(15)* | *(TINGGI)* | Baseline PASTA (Jalur 2); butuh cek `.env` `MIDTRANS_SERVER_KEY` kosong & tanpa replay lock | `Mitigasi` | `Belum divalidasi` |
| `R-03` | `A-02` | `T-01` | `Jalur PASTA` | Perubahan status pesanan milik pengguna lain secara sepihak akibat cek kepemilikan `BookingController::updateStatus` dikomentari | `Operasional` | `4` | `4` | *(16)* | *(KRITIS)* | Baseline PASTA (Jalur 3); cek `auth()->id()` dikomentari di baris 230 & cabang `else` terbuka | `Mitigasi` | `Dalam verifikasi` |
| `R-04` | `A-03` | `T-02; T-04` | `Jalur PASTA` | Kelumpuhan layanan WebSocket Reverb dan degradasi CPU/disk server akibat banjir request `/api/test-latency`, query Haversine, & upload 10MB | `Operasional` | `4` | `4` | *(16)* | *(KRITIS)* | Baseline PASTA (Jalur 4); `/api/test-latency` tanpa auth & tanpa rate limit | `Mitigasi` | `Dalam verifikasi` |
| `R-05` | `A-01; A-05` | `T-08; T-05; T-07` | `Jalur PASTA` | Pembajakan akun pengguna melalui sesi database tidak terenkripsi (`SESSION_ENCRYPT=false`), atau injeksi konten pada ulasan/media | `Reputasi` | `4` | `2` | *(8)* | *(SEDANG)* | Baseline PASTA (Jalur 5); butuh posisi jaringan/DB untuk `T-08`, serta mitigasi sebagian di `T-05`/`T-07` | `Mitigasi` | `Belum divalidasi` |
| `R-06` | `A-04` | `T-09` | `Jalur PASTA` | Kebocoran privasi percakapan atau konteks booking antar pengguna akibat ketiadaan Policy terpusat di `ChatController` | `Legal/Kepatuhan` | `3` | `2` | *(6)* | *(SEDANG)* | Baseline PASTA (Jalur 6); perlu login & manipulasi Hashids pada `index()`; `destroy()` sudah cek `sender_id` | `Mitigasi` | `Dalam verifikasi` |
| `R-07` | `A-03; A-05` | `T-04` | `Tambahan` | Degradasi CPU database & penuhnya disk server akibat query radius Haversine berulang tanpa cache dan batas upload 10MB | `Operasional` | `3` | `3` | *(9)* | *(SEDANG)* | Tambahan OCTAVE (dipisah dari Jalur 4): butuh akun/otomatisasi, berdampak parsial pada performa & disk | `Mitigasi` | `Dalam verifikasi` |
| `R-08` | `A-05; A-01` | `T-05` | `Tambahan` | Penyisipan payload skrip pada kolom ulasan/catatan booking yang berisiko Stored XSS bila dirender tanpa escaping | `Reputasi` | `3` | `2` | *(6)* | *(SEDANG)* | Tambahan OCTAVE (dipisah dari Jalur 5): input backend belum disanitasi, namun Vue `{{ }}` sudah auto-escape | `Mitigasi` | `Dalam verifikasi` |
| `R-09` | `A-05` | `T-07` | `Tambahan` | Pengunggahan berkas gambar manipulatif pada fitur foto jasa, profil, atau laporan ke direktori publik | `Operasional` | `3` | `2` | *(6)* | *(SEDANG)* | Tambahan OCTAVE (dipisah dari Jalur 5): controller sudah re-encode gambar ke `.webp` via `Intervention\Image` | `Mitigasi` | `Dalam verifikasi` |
| `R-10` | `A-01; A-02; A-06` | `X-01` | `Hipotesis` | Kesalahan manusia saat deployment menyebabkan `APP_DEBUG=true` atau kunci rahasia `.env` kosong di produksi | `Legal/Kepatuhan` | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Belum dinilai: perlu audit konfigurasi produksi & checklist rilis dari wawancara | *(kosong)* | `Hipotesis` |
| `R-11` | `A-03; A-06` | `X-02` | `Hipotesis` | Kegagalan daemon Reverb, crash MySQL, atau disk penuh menghentikan layanan tanpa pemulihan cepat | `Operasional` | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Belum dinilai: perlu wawancara operasional terkait SOP backup, monitoring, & uji restore | *(kosong)* | `Hipotesis` |
| `R-12` | `A-02; A-03` | `X-03` | `Hipotesis` | Gangguan layanan pihak ketiga (Midtrans API atau Cloudflare Tunnel) memutus pembayaran digital & akses publik | `Operasional` | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Belum dinilai: perlu evaluasi SLA pihak ketiga & skenario fallback pembayaran tunai | *(kosong)* | `Hipotesis` |

---

### 10. Sheet `F3_Mitigasi` — Fase 3: Strategi Perlindungan & Rencana Mitigasi (Baris `6–17`, Kolom `A–L`)

> **Perhatian:**  
> - Kolom **B** (*Skor awal*), **I** (*Skor target*), dan **J** (*Level target*) terisi **otomatis** — jangan ditimpa.  
> - Kolom **L** (*Status*) wajib memakai dropdown: `Usulan / belum diuji`, `Dalam proses`, `Diuji`, `Disetujui`, `Ditolak`.

| ID risiko (A) | Skor awal (B - Auto) | Kontrol teknis usulan (C) | Kontrol organisasi usulan (D) | PIC (E) | Target waktu (F) | D residual (G) | L residual (H) | Skor target (I - Auto) | Level target (J - Auto) | Bukti / kriteria keberhasilan (K) | Status (L - Dropdown) |
|:---:|:---:|:---|:---|:---|:---|:---:|:---:|:---:|:---:|:---|:---|
| `R-01` | *(20)* | Hapus `'role'` dari `$fillable` `User.php`; gunakan `$request->validated()` & pisahkan endpoint penetapan role khusus admin | Kebijakan review kode sebelum merge & prinsip *least privilege* penetapan role | Backend Developer | Segera (< 48 jam) | `5` | `1` | *(5)* | *(RENDAH)* | Uji HTTP POST `role=admin` saat daftar/update profil ditolak/diabaikan; diff `User.php`; unit test lolos | `Usulan / belum diuji` |
| `R-02` | *(15)* | Tolak callback jika `MIDTRANS_SERVER_KEY` kosong (`abort(500)`), pakai `hash_equals()`, tambah DB `lockForUpdate()` & cek status ke API Midtrans | SOP verifikasi `.env` & rotasi kunci Midtrans sebelum rilis; audit log transaksi | Backend Developer | Segera (< 1 minggu) | `5` | `1` | *(5)* | *(RENDAH)* | Callback dengan signature invalid atau secret kosong menghasilkan `403/500`; callback duplikat terblokir lock; log audit tercatat | `Usulan / belum diuji` |
| `R-03` | *(16)* | Aktifkan kembali cek `auth()->id()` pada semua cabang `BookingController::updateStatus` dan terapkan `BookingPolicy` | Checklist otorisasi endpoint state-changing & code review wajib | Backend Developer | Segera (< 48 jam) | `4` | `1` | *(4)* | *(RENDAH)* | Uji akun lain mengubah status booking menghasilkan `403 Forbidden`; feature test otorisasi lulus | `Usulan / belum diuji` |
| `R-04` | *(16)* | Hapus/nonaktifkan `/api/test-latency` di production (atau lindungi `auth:sanctum` + `throttle`); tambah caching & rate limit | SOP pembersihan endpoint uji sebelum deploy produksi & pemantauan kapasitas Reverb | Backend / DevOps | Segera (< 1 minggu) | `4` | `1` | *(4)* | *(RENDAH)* | Route `/api/test-latency` tidak tersedia di produksi (`404`) atau terbatasi `429 Too Many Requests` | `Usulan / belum diuji` |
| `R-05` | *(8)* | Aktifkan `SESSION_ENCRYPT=true`, paksa HTTPS/TLS, dan aktifkan flag cookie `HttpOnly`, `Secure`, `SameSite=Lax` | Standar konfigurasi keamanan `.env` produksi & audit berkala sesi | Backend / SysAdmin | < 2 minggu | `4` | `1` | *(4)* | *(RENDAH)* | Payload di tabel `sessions` tersimpan terenkripsi (ciphertext) & header `Set-Cookie` memuat `HttpOnly; Secure` | `Usulan / belum diuji` |
| `R-06` | *(6)* | Bungkus kondisi `where/orWhere` di `ChatController::index` dalam closure dan terapkan `ChatPolicy` untuk memverifikasi relasi user | Review kontrol akses modul privat & kebijakan privasi percakapan (UU PDP) | Backend Developer | < 2 minggu | `3` | `1` | *(3)* | *(RENDAH)* | Uji akun non-partisipan mengakses percakapan pihak lain ditolak (`403/404`); feature test lulus | `Usulan / belum diuji` |
| `R-07` | *(9)* | Implementasikan bounding box/spatial index & cache hasil query Haversine; turunkan batas upload menjadi `max:2048` (2MB) + throttle | Kebijakan batas kuota penyimpanan per pengguna & pemantauan disk/CPU server | Backend / DevOps | < 2 minggu | `3` | `1` | *(3)* | *(RENDAH)* | Waktu respons pencarian geolokasi stabil pada uji beban terbatas; unggahan > 2MB ditolak (`422`) | `Usulan / belum diuji` |
| `R-08` | *(6)* | Tambahkan sanitasi `strip_tags()` di backend (`BookingController::storeReview`) dan pertahankan auto-escape `{{ }}` tanpa `v-html` | Standar *secure coding* pencegahan XSS pada review & template Vue/Blade | Backend / Frontend Dev | < 2 minggu | `3` | `1` | *(3)* | *(RENDAH)* | Payload uji `<script>` tersimpan bersih atau tampil sebagai teks inert tanpa eksekusi DOM | `Usulan / belum diuji` |
| `R-09` | *(6)* | Pertahankan re-encoding `.webp` via `Intervention\Image`, batasi `mimes:jpeg,png,jpg,webp`, dan blokir eksekusi skrip di direktori storage | Kebijakan hardening web server untuk direktori unggahan publik | Backend / SysAdmin | < 2 minggu | `3` | `1` | *(3)* | *(RENDAH)* | File SVG/PHP yang disamarkan menjadi gambar ditolak validasi (`422`); direktori storage non-executable | `Usulan / belum diuji` |
| `R-10` | *(kosong)* | Buat skrip validasi `.env` otomatis saat deploy (`APP_DEBUG=false`, `SESSION_ENCRYPT=true`, secret non-empty) | SOP checklist pra-rilis produksi & pemisahan hak akses `.env` | DevOps / Lead Dev | Belum ditetapkan | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Checklist rilis terisi & hasil audit `.env` produksi terdokumentasi sebelum go-live | `Usulan / belum diuji` |
| `R-11` | *(kosong)* | Siapkan backup otomatis harian MySQL + storage, supervisor daemon Reverb, serta alert disk/RAM | SOP backup, retensi, & jadwal uji *restore* berkala | SysAdmin / DevOps | Belum ditetapkan | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Log backup otomatis & berita acara uji *restore* sukses di lingkungan staging | `Usulan / belum diuji` |
| `R-12` | *(kosong)* | Tangani timeout/circuit breaker pada pemanggilan API Midtrans & sediakan fallback metode pembayaran tunai yang aman | Rencana kontinuitas layanan (*BCP*) & pemantauan status gateway pihak ketiga | Backend / Operasional | Belum ditetapkan | *(kosong)* | *(kosong)* | *(kosong)* | *(BELUM DINILAI)* | Simulasi kegagalan koneksi Midtrans ditangani anggun tanpa error 500 terbuka atau status booking rusak | `Usulan / belum diuji` |

---

### 11. Ekspektasi Hasil Otomatis pada Sheet `Ringkasan`

Setelah seluruh sheet di atas diisi ke `Template_Praktikum_OCTAVE_Integrasi_PASTA.xlsx`, sheet **`Ringkasan`** akan menampilkan:

- **Ancaman asli PASTA:** `9`
- **Skenario PASTA:** `6`
- **Risiko tambahan PASTA:** `3` (`R-07`, `R-08`, `R-09`)
- **Hipotesis baru:** `3` (`R-10`, `R-11`, `R-12`)
- **Risiko dengan skor awal:** `9` (`R-01` s.d. `R-09`)
- **Risiko kritis awal:** `3` (`R-01`=20, `R-03`=16, `R-04`=16)
- **Risiko tinggi awal:** `1` (`R-02`=15)
- **Risiko sedang awal:** `5` (`R-05`=8, `R-06`=6, `R-07`=9, `R-08`=6, `R-09`=6)
- **Risiko rendah awal:** `0`
- **Risiko belum dinilai:** `3` (`R-10`, `R-11`, `R-12`)
- **Target residual tersedia:** `9` (seluruh `R-01`–`R-09` diproyeksikan turun ke level **`RENDAH`** dengan skor `3–5`)
- **Aset informasi:** `6` (`A-01` s.d. `A-06`)

---

## BAGIAN II — JAWABAN KUIS ANALISIS & PENALARAN (KONTEKS FINDSERVICES)

> Mengacu pada `Materi_OCTAVE_KSI_10_Slide.pdf` Slide 10 (*"Jawab dengan argumentasi berbasis aset, ancaman, bukti, dampak, dan keputusan"*), seluruh konteks soal SIAKAD telah diadaptasi ke aplikasi **FindServices**.

---

### Soal 01 — Prioritas Aset
**Pertanyaan (konteks FindServices):** *Jika **`A-01` (Data akun, peran `role`, & sesi pengguna)** dan **`A-02` (Data transaksi booking & status pembayaran)** sama-sama kritis, bagaimana menentukan aset yang harus dilindungi lebih dahulu?*

**Jawaban:**  
Dalam pendekatan OCTAVE yang berbasis aset, ketika dua aset sama-sama berstatus **Kritis**, penentuan aset yang dilindungi lebih dahulu tidak dilakukan secara acak, melainkan berdasarkan **empat pertimbangan utama**:
1. **Ketergantungan antar aset (*dependency*) & *blast radius*:** Pada FindServices, keutuhan `A-02` (booking & pembayaran) dan seluruh aset lain (`A-04` chat, `A-05` ulasan/moderasi) bergantung penuh pada validitas otorisasi di `A-01`. Apabila peran `role=admin` pada `A-01` berhasil diambil alih (`T-06`), penyerang otomatis memegang kendali admin lintas modul sehingga dapat mengintervensi transaksi maupun laporan di `A-02`–`A-05`.
2. **Bukti kerentanan dan kemudahan eksploitasi:** Berdasarkan bukti kode aktual, `A-01` memiliki celah `T-06` (`'role'` berada di `$fillable` `app/Models/User.php:26`) yang dapat dieksploitasi secara publik tanpa autentikasi awal (`PR:N`, CVSS `9.3`, Risk Score `20 KRITIS`), sedangkan `T-01` pada `A-02` (`BookingController.php:230`) memerlukan akun login (`PR:L`, CVSS `7.1`, Risk Score `16 KRITIS`) dan `T-03` bergantung pada prasyarat `MIDTRANS_SERVER_KEY` kosong (`AT:P`, Risk Score `15 TINGGI`).
3. **Dampak langsung terhadap misi organisasi & kepatuhan:** Kebocoran dan pengambilalihan akun pada `A-01` berdampak menyeluruh pada aspek legal/kepatuhan (UU PDP), reputasi platform, serta operasional, tidak hanya satu transaksi tunggal.
4. **Keputusan:** **`A-01` harus diprioritaskan lebih dahulu** (hotfix < 48 jam untuk menghapus `'role'` dari `$fillable` dan mengaktifkan `SESSION_ENCRYPT=true`), lalu segera diikuti atau dikerjakan paralel dengan pengamanan `A-02` (`BookingController::updateStatus` & validasi `MIDTRANS_SERVER_KEY`).

---

### Soal 02 — Analisis Sebab-Akibat
**Pertanyaan (konteks FindServices):** *Akun admin / hak akses admin diperoleh pihak tidak sah dan status booking / data platform diubah secara ilegal. Bedakan **aset**, **ancaman**, **kerentanan yang mungkin**, serta **risiko organisasinya**.*

**Jawaban:**  
Mengacu pada definisi empat konsep inti OCTAVE (Slide 03) dalam konteks FindServices:
1. **Aset (*Asset*):** Sumber daya bernilai yang harus dilindungi bagi kelangsungan misi FindServices, yaitu **`A-01`** (Data akun, atribut `role`, kredensial, dan sesi login administrator/pengguna) serta **`A-02`** (Data transaksi booking, kesepakatan harga final, dan status pembayaran pada tabel `bookings`).
2. **Ancaman (*Threat*):** Peristiwa atau tindakan pelaku yang merugikan aset, yaitu penyerang menyisipkan parameter `role=admin` saat registrasi/pembaruan profil untuk memperoleh hak akses administrator (`T-06`), atau membajak sesi admin yang tidak terenkripsi (`T-08`), lalu memanipulasi status booking (`T-01`) maupun data master platform secara ilegal.
3. **Kerentanan yang Mungkin (*Vulnerability*):** Kelemahan teknis atau konfigurasi yang memungkinkan ancaman terjadi, antara lain:
   - Atribut `'role'` tercantum di array `protected $fillable` pada `app/Models/User.php` baris 26 (Mass Assignment, `CWE-915`).
   - `SESSION_ENCRYPT=false` pada `config/session.php` baris 50 sehingga payload sesi tersimpan plaintext di tabel `sessions` (`CWE-312`), ditambah belum diterapkannya MFA untuk akun admin.
   - Pengecekan kepemilikan `auth()->id()` pada `BookingController::updateStatus` baris 230 sempat dikomentari (`CWE-639`).
4. **Risiko Organisasi (*Organizational Risk*):** Konsekuensi bisnis yang merugikan organisasi FindServices apabila ancaman mengeksploitasi kerentanan tersebut, meliputi: kerugian finansial langsung (manipulasi harga/status booking), rusaknya kepercayaan pelanggan dan penyedia jasa terhadap keandalan platform (dampak reputasi), lumpuhnya operasional moderasi, serta sanksi hukum/kepatuhan akibat kebocoran data pribadi pengguna (UU PDP).

---

### Soal 03 — Penalaran Risiko
**Pertanyaan (konteks FindServices):** *Risiko A memiliki CVSS 9,8 pada layanan uji (staging/pengujian FindServices); Risiko B memiliki CVSS 6,5 (atau level Medium/High seperti `T-04`/`T-05`/`T-09` bernilai 5,1–5,3 atau `T-01` bernilai 7,1) pada sistem FindServices produksi. Apakah A selalu lebih prioritas? Jelaskan.*

**Jawaban:**  
**Tidak, Risiko A tidak selalu lebih prioritas.** Alasannya berdasarkan prinsip OCTAVE:
1. **CVSS hanya mengukur keparahan teknis intrinsik, bukan risiko organisasi:** Skor CVSS 9,8 pada layanan uji mengukur seberapa parah celah secara teknis bila dieksploitasi di lingkungannya, tetapi belum memperhitungkan **nilai bisnis aset** maupun **konteks paparan produksi**.
2. **Perbedaan nilai aset dan dampak misi:** Layanan uji/staging yang terisolasi umumnya hanya berisi data *dummy/seeder* dan tidak diakses pelanggan maupun transaksi uang nyata. Sebaliknya, sistem **FindServices produksi** menyimpan aset kritis bernilai tinggi: data transaksi pembayaran Midtrans (`A-02`), identitas dan sesi pengguna aktif (`A-01`), serta percakapan pribadi (`A-04`).
3. **Eksposur terhadap ancaman nyata:** Celah di produksi terbuka langsung ke internet publik (`TB-1` melalui Cloudflare Tunnel `app.cornel.my.id`) dan menghadapi pelaku ancaman nyata setiap saat, sehingga kemungkinan eksploitasi (*likelihood*) dan dampak bisnisnya jauh lebih tinggi daripada layanan uji internal yang tertutup.
4. **Keputusan:** **Risiko B di sistem produksi FindServices harus diprioritaskan untuk dimitigasi lebih dahulu** guna melindungi pengguna nyata dan keberlangsungan transaksi. Namun, Risiko A tetap harus diperbaiki sebelum fitur/kode dari lingkungan uji tersebut digabungkan ke cabang produksi (sebagai pelajaran dari temuan `T-02`: endpoint uji `/api/test-latency` di `routes/api.php` yang terbawa terbuka ke aplikasi).

---

### Soal 04 — Keputusan Berbasis Bukti
**Pertanyaan (konteks FindServices):** *Dalam register risiko FindServices, **`R-01` berskor 20 (KRITIS — Mass Assignment `role=admin`)**, sedangkan **`R-02` berskor 15 (TINGGI — Spoofing Webhook Midtrans)** atau **`R-04` berskor 16 (KRITIS — DoS Reverb & Haversine)**. Misalkan **besok berlangsung acara peluncuran promo besar / puncak transaksi nasional FindServices** (yang bertumpu pada kelancaran pembayaran Midtrans & ketersediaan server). Apakah prioritas eksekusi perlu disesuaikan? Bukti apa yang diperlukan?*

**Jawaban:**  
**Ya, prioritas eksekusi operasional jangka pendek perlu disesuaikan (atau ditangani secara paralel dengan pengawalan ketat sebelum hari-H besok)**, karena OCTAVE menekankan penentuan prioritas berdasarkan **dampak pada misi organisasi saat ini dan bukti risiko**, bukan hanya angka skor di atas kertas:
1. **Alasan Penyesuaian Prioritas:** Meskipun `R-01` memiliki skor tertinggi (`20`), peristiwa bisnis kritis besok (lonjakan trafik & pembayaran promo) secara langsung bergantung pada keabsahan pembayaran Midtrans (`A-02` / `R-02`) dan ketahanan layanan real-time/katalog (`A-03` / `R-04`). Jika webhook Midtrans dipalsukan atau server Reverb/MySQL lumpuh di tengah kampanye promo besok, kerugian finansial, kegagalan transaksi, dan krisis reputasi akan terjadi seketika. Oleh karena itu, sebelum acara besok:
   - Pastikan **kontrol cepat (*quick-win*)** untuk `R-01` (menghapus `'role'` dari `$fillable` `User.php`), `R-02` (memastikan `MIDTRANS_SERVER_KEY` terisi dan aktif), dan `R-04` (menutup route `/api/test-latency`) **semuanya diverifikasi aktif sebelum jam peluncuran**.
2. **Bukti yang Diperlukan untuk Mengambil Keputusan:**
   - **Bukti Konfigurasi & Kode Produksi:** Verifikasi langsung bahwa `MIDTRANS_SERVER_KEY` di `.env` produksi tidak kosong, `APP_DEBUG=false`, `'role'` tidak ada di `$fillable`, dan route `/api/test-latency` sudah dihapus/dilindungi middleware `auth:sanctum` + `throttle`.
   - **Bukti Pengujian Terkendali (Staging):** Hasil uji penolakan callback Midtrans dengan signature palsu (`HTTP 403`), hasil uji penolakan `role=admin`, serta hasil *load test* terbatas pada pencarian geolokasi Haversine & daemon Reverb.
   - **Bukti Kesiapan Pemulihan & Otorisasi Manajemen:** Log cadangan database terbaru yang sudah diuji *restore* serta persetujuan resmi dari pemilik risiko (*Product Owner* / Manajemen Senior).

---

### Soal 05 — Evaluasi Mitigasi
**Pertanyaan (konteks FindServices):** *Setelah kontrol teknis utama diterapkan (misalnya setelah `'role'` dihapus dari `$fillable` untuk `R-01`, atau setelah validasi kunci server/MFA dan `SESSION_ENCRYPT=true` diaktifkan untuk `R-02` / `R-05`), manajemen menganggap risiko tersebut "selesai". Bagaimana membuktikan efektivitas kontrol dan menilai risiko residualnya?*

**Jawaban:**  
Dalam kerangka kerja OCTAVE (Fase 3 Proses 8), penerapan kontrol **belum berarti risiko selesai**. Angka skor target pada `F3_Mitigasi` hanyalah **proyeksi sementara**, bukan bukti efektivitas. Untuk membuktikan efektivitas kontrol dan menilai risiko residual secara sah pada FindServices, diperlukan langkah berikut:
1. **Pengujian Verifikasi Pasca-Perbaikan (*Post-Fix Testing*):**
   - Untuk **`R-01`**: kirim simulasi request registrasi dan update profil dengan menyertakan parameter `role=admin` di lingkungan *staging*; buktikan bahwa database tetap menyimpan role `customer` (atau request ditolak).
   - Untuk **`R-02`**: uji pengiriman webhook callback Midtrans dengan signature salah dan skenario secret kosong di staging; buktikan sistem mengembalikan `403`/`500` dan tidak mengubah `payment_status` menjadi `paid`.
   - Untuk **`R-05`**: periksa langsung isi kolom `payload` pada tabel `sessions` di MySQL (harus berupa *ciphertext* terenkripsi setelah `SESSION_ENCRYPT=true`), serta verifikasi atribut cookie `HttpOnly` dan `Secure`.
2. **Pengumpulan Bukti Objektif (*Audit Trail*):**
   - Dokumentasikan hasil *automated feature test* (`php artisan test`), tangkapan layar/log penolakan akses (`403`), diff kode Git/PR yang sudah direview, serta catatan log monitoring setelah deploy.
3. **Penilaian Ulang Risiko Residual & Persetujuan Pemilik Risiko:**
   - Evaluasi kembali **Dampak (`D`)** dan **Likelihood (`L`)** setelah kontrol terbukti berjalan. Pada `R-01`, misalnya, dampak potensial bila akun admin dibobol tetap besar (**`D residual = 5`**), namun peluang eksploitasi via mass assignment turun drastis menjadi sangat jarang (**`L residual = 1`**), sehingga **skor risiko residual turun dari `20 (KRITIS)` menjadi `5 (RENDAH)`**.
   - Catat bukti pengujian pada kolom `K` (`F3_Mitigasi`), ubah status menjadi `Diuji`, lalu mintakan persetujuan formal dari pemilik aset/risiko (`Status = Disetujui`) untuk menerima sisa risiko residual atau menjadwalkan audit berkala.
