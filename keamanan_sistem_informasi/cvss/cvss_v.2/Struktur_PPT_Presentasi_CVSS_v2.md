# Struktur & Naskah Presentasi (PPT) — Pemetaan Kerentanan CVSS v4.0 & Padanan CVE FindServices

**Sumber Utama Presentasi:** `keamanan_sistem_informasi/cvss/cvss_v.2/714240013_mohammadisaw_TemplateLatihan_CVSS_1_v2.0.xlsx`  
**Sumber Pendukung:** `keamanan_sistem_informasi/dfd_diagram.png` (`dfd_threat_modeling.html`) & `composer.json` / `package.json`  
**Rekomendasi Jumlah Slide:** **10 Slide** (mengikuti 4 bagian inti yang Anda minta, dengan memecah bagian CVSS agar tabel dan grafik tetap mudah dibaca saat presentasi)  
**Versi Visual Siap Tayang (HTML 16:9):** `Presentasi_CVSS_FindServices.html` (bisa dibuka langsung di browser dengan tombol panah `←`/`→`, atau *Print → Save as PDF*).

---

## Peta Alur Slide (4 Bagian Inti → 10 Slide)

| No | Bagian Inti | Judul Slide | Durasi Saran |
|:---:|:---|:---|:---:|
| **1** | Pembuka | Judul, Identitas, & Tujuan Pemetaan | 30 detik |
| **2** | **1. Deskripsi Aplikasi** | Gambaran Umum & Alur Bisnis FindServices | 1 menit |
| **3** | **1. Deskripsi Aplikasi** | Arsitektur Teknologi & Ruang Lingkup Audit | 1 menit |
| **4** | **2. DFD** | Visualisasi DFD & 5 Trust Boundaries (`TB-1`–`TB-5`) | 1,5 menit |
| **5** | **2. DFD** | Pemetaan Aliran Data (`F1–F10`) ke Titik Ancaman (`T-01`–`T-10`) | 1 menit |
| **6** | **3. CVSS (`CVSS_Template`)** | Rekapitulasi Skor CVSS v4.0 (`Ringkasan`) | 1 menit |
| **7** | **3. CVSS (`CVSS_Template`)** | Matriks Lengkap Base Metrics, Vector String, & Severity (`T-01`–`T-09`) | 2 menit |
| **8** | **3. CVSS (`CVSS_Template`)** | Analisis Top-3 Prioritas & Perbandingan CVSS vs DREAD | 1,5 menit |
| **9** | **3. CVSS (`CVSS_Template`)** | Hasil Riset Padanan CVE Dunia Nyata (Kolom `W–Z`) | 1,5 menit |
| **10** | **4. Kesimpulan** | Kesimpulan, Rencana Mitigasi Prioritas, & Catatan Audit Aktual | 1 menit |

---

## Rincian Konten & Catatan Pembicara (*Speaker Notes*) per Slide

### Slide 1 — Judul Presentasi
- **Judul:** Pemetaan Kerentanan & Penilaian Keparahan Berbasis **CVSS v4.0** serta Padanan **CVE** pada Aplikasi **FindServices**
- **Subjudul:** Analisis Keamanan Sistem Informasi — Dari Threat Modeling (DFD & STRIDE–DREAD) ke CVSS v4.0
- **Metadata di Slide:**
  - Nama / NPM: Mohammad Isa (`714240013`)
  - Mata Kuliah: Keamanan Sistem Informasi
  - Berkas Acuan: `714240013_mohammadisaw_TemplateLatihan_CVSS_1_v2.0.xlsx`
- **Speaker Notes:**  
  *"Pada presentasi ini saya memaparkan hasil pemetaan kerentanan pada proyek aplikasi FindServices menggunakan standar CVSS v4.0, perbandingan hasilnya dengan metode DREAD sebelumnya, serta verifikasi padanan CVE nyata berdasarkan template v2.0."*

---

### Slide 2 — [Bagian 1: Deskripsi Aplikasi] Gambaran Umum & Alur Bisnis FindServices
- **Apa itu FindServices?**  
  Platform web *marketplace* penyedia jasa lokal terdekat berbasis geolokasi (*radius search*) yang mempertemukan pelanggan dan penyedia jasa secara *real-time*.
- **3 Peran Pengguna Utama:**
  1. **Customer (Pelanggan):** Mencari jasa terdekat, membuat *booking*, membayar via Midtrans/Tunai, *chat real-time*, dan memberi ulasan/rating.
  2. **Service Provider (Penyedia Jasa):** Mengelola katalog & galeri jasa, menyepakati harga final (*agreed price*), memperbarui status *booking*, dan *chat*.
  3. **Administrator:** Mengelola master kategori jasa dan meninjau laporan pengaduan pengguna.
- **Alur Bisnis Ringkas (5 Langkah Visual Horizontal):**  
  `1. Cari Jasa (Haversine)` → `2. Booking & Kuota` → `3. Deal Harga & Konfirmasi` → `4. Pembayaran (Midtrans / Tunai)` → `5. Chat Real-time & Ulasan`
- **Speaker Notes:**  
  *"FindServices adalah marketplace jasa lokal. Karena melibatkan transaksi finansial (Midtrans), data lokasi, chat pribadi, dan otorisasi multi-role, setiap titik alur bisnis ini memiliki aset kritis yang harus dinilai keparahan kerentanannya."*

---

### Slide 3 — [Bagian 1: Deskripsi Aplikasi] Arsitektur Teknologi & Ruang Lingkup Audit
- **Tumpukan Teknologi (*Tech Stack* Aktual Proyek):**
  - **Backend:** PHP `^8.2` + **Laravel Framework** (`v12.69.2`), Sanctum (`v4.3.3`)
  - **Frontend:** **Vue 3** (`^3.4.0`) + **Inertia.js** (`^2.0.27` / `@inertiajs/vue3`) + Tailwind CSS
  - **Database & Storage:** MySQL (`findservices`) + Local Storage Disk (`storage/app/public`, konversi `.webp` via `Intervention Image`)
  - **Real-time & Integrasi:** **Laravel Reverb** (`v1.11.1`, WebSocket port 8080), **Midtrans** (`midtrans/midtrans-php 2.6.2`), `vinkla/hashids` (`13.0.0`), dan **Cloudflare Tunnel** (reverse proxy TLS)
- **Ruang Lingkup & Metode Pengujian:**
  - *Static code review* & audit konfigurasi `.env` secara non-destruktif terhadap *controller*, *model*, *route*, dan *middleware*.
  - Fokus pada **9 kerentanan aktif (`T-01` s.d. `T-09`)** dari 10 ancaman Latihan 3.1 (`T-10` `APP_DEBUG=false` telah dimitigasi).
- **Speaker Notes:**  
  *"Secara teknis FindServices dibangun dengan Laravel 12, Vue 3 Inertia, MySQL, Reverb WebSocket, dan Midtrans. Penilaian dilakukan melalui tinjauan kode sumber dan konfigurasi tanpa menyerang sistem produksi. Dari 10 ancaman awal, 9 ancaman aktif dinilai dengan CVSS v4.0."*

---

### Slide 4 — [Bagian 2: DFD] Visualisasi DFD & 5 Trust Boundaries
- **Visual Utama:** Sisipkan gambar **`keamanan_sistem_informasi/dfd_diagram.png`** (dirender dari `dfd_threat_modeling.html`).
- **Ringkasan 5 Zona Batas Kepercayaan (*Trust Boundaries*):**
  - **TB-1 (Zona Eksternal / Untrusted Public):** Customer, Service Provider, Admin Platform, dan Midtrans Payment Gateway.
  - **TB-2 (Perimeter & Ingress):** Cloudflare Tunnel (`app/ws.cornel.my.id`), Laravel Web Router (CSRF/Session/Admin), & Laravel API Router (webhook & endpoint publik).
  - **TB-3 (Core Application — Laravel 12):** Proses bisnis inti `P1.0` s.d. `P9.0`.
  - **TB-4 (Real-time WebSocket):** Daemon background `P10.0` Laravel Reverb (port 8080).
  - **TB-5 (Persistent Storage Layer):** `D1` MySQL Database, `D2` File Storage Disk, `D3` Log File Storage.
- **Speaker Notes:**  
  *"Diagram DFD ini memisahkan sistem menjadi 5 trust boundary. Ancaman keamanan muncul setiap kali data melintasi batas kepercayaan—terutama dari zona eksternal TB-1 masuk ke perimeter TB-2, diproses di TB-3/TB-4, lalu disimpan di TB-5."*

---

### Slide 5 — [Bagian 2: DFD] Pemetaan Aliran Data (`F1–F10`) ke Titik Ancaman (`T-01`–`T-10`)
- **Tabel Ringkas Pemetaan DFD → Ancaman:**

| Proses / Storage (DFD) | Aliran Data (`F1–F10`) | Trust Boundary | ID Ancaman Terpetakan |
|:---|:---|:---:|:---|
| `P1.0` Auth & Profile | `F1` (Login/Register), `F9` (DB Users) | `TB-3 / TB-5` | **T-06** (Mass Assignment `role=admin`), **T-08** (Session DB plaintext di `D1`) |
| `P2.0` Marketplace & Search | `F2` (Search Geo), `F9` (Query DB) | `TB-3` | **T-04** (DoS Haversine tanpa cache + upload 10MB) |
| `P3.0` Service Management | `F10` (Upload File) | `TB-3 / TB-5` | **T-07** (Upload gambar manipulatif/polyglot) |
| `P4.0` Booking Workflow | `F3–F4` (Create & Status Booking) | `TB-3` | **T-01** (BOLA/IDOR `updateStatus`) |
| `P5.0` Payment Handler | `F5` (Snap API), `F6` (Webhook) | `TB-2 / TB-3` | **T-03** (Spoofing webhook Midtrans bila server key kosong) |
| `P6.0` Chat & Messaging | `F7` (Kirim/Baca Chat) | `TB-3` | **T-09** (IDOR Hashids pada percakapan chat) |
| `P7.0` Review & Rating | `F10` (Review + Foto) | `TB-3 / TB-5` | **T-05** (Stored XSS pada ulasan/catatan) |
| `P10.0` Laravel Reverb | `F8` (Broadcast Event WS) | `TB-4` | **T-02** (Flooding `/api/test-latency` tanpa auth/rate limit) |
| `Router / D3` Log Storage | Error Handling (`500`) | `TB-2 / TB-5` | **T-10** *(Termitigasi — `APP_DEBUG=false`, tidak dinilai di CVSS)* |

- **Speaker Notes:**  
  *"Slide ini menunjukkan letak tepat kesembilan kerentanan aktif di DFD kita, serta alasan T-10 tidak masuk penilaian CVSS v4.0 karena konfigurasi `APP_DEBUG=false` sudah memitigasi paparan stack trace."*

---

### Slide 6 — [Bagian 3: CVSS (`CVSS_Template`)] Rekapitulasi Skor CVSS v4.0 (`Ringkasan`)
- **4 Kartu KPI Utama (dari Sheet `Ringkasan`):**
  - Total Kerentanan Ternilai: **`9`** (`T-01` s.d. `T-09`)
  - Rata-rata Skor Base CVSS: **`6.83`**
  - Skor Base Tertinggi: **`9.3`** (`CRITICAL`)
  - Kerentanan Prioritas 1: **`T-06`** (Privilege Escalation `role=admin`)
- **Distribusi Level Severity CVSS v4.0:**
  - `CRITICAL (9.0–10.0)`: **1** kerentanan (`T-06`: 9.3)
  - `HIGH (7.0–8.9)`: **4** kerentanan (`T-02`: 8.7, `T-03`: 8.2, `T-08`: 7.4, `T-01`: 7.1)
  - `MEDIUM (4.0–6.9)`: **4** kerentanan (`T-04`: 5.3, `T-09`: 5.3, `T-05`: 5.1, `T-07`: 5.1)
  - `LOW (0.1–3.9)`: **0** | `NONE (0.0)`: **0**
- **Perbandingan dengan DREAD (Latihan 3.1):**
  - **Sama:** **2** temuan (`T-03`, `T-08`) | **Berbeda:** **7** temuan
- **Speaker Notes:**  
  *"Dari sheet Ringkasan terlihat distribusi tingkat keparahan yang proporsional: 1 Critical, 4 High, dan 4 Medium dengan rata-rata skor 6.83. Perbedaan hasil dengan DREAD terjadi pada 7 dari 9 temuan karena CVSS v4.0 memisahkan bobot autentikasi, prasyarat sistem, dan batas plafon dampak."*

---

### Slide 7 — [Bagian 3: CVSS (`CVSS_Template`)] Matriks Lengkap 9 Kerentanan
- **Tabel Utama (Diambil Langsung dari Sheet `CVSS_Template`):**

| Rank | ID | Kerentanan (Ringkas) | Vector String CVSS v4.0 | Skor | Severity | DREAD | Sejalan? |
|:---:|:---:|:---|:---|:---:|:---:|:---:|:---:|
| **1** | **T-06** | Mass Assignment `role=admin` di model `User` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:H/VI:H/VA:H/SC:N/SI:N/SA:N` | **9.3** | `CRITICAL` | 37 (`HIGH`) | Berbeda |
| **2** | **T-02** | Flooding DoS `/api/test-latency` ke Reverb WS | `CVSS:4.0/AV:N/AC:L/AT:N/PR:N/UI:N/VC:N/VI:N/VA:H/SC:N/SI:N/SA:N` | **8.7** | `HIGH` | 40 (`CRITICAL`) | Berbeda |
| **3** | **T-03** | Spoofing Webhook Midtrans (secret kosong) | `CVSS:4.0/AV:N/AC:L/AT:P/PR:N/UI:N/VC:N/VI:H/VA:N/SC:N/SI:N/SA:N` | **8.2** | `HIGH` | 39 (`HIGH`) | **Sama** |
| **4** | **T-08** | Session DB tidak terenkripsi (`SESSION_ENCRYPT=false`) | `CVSS:4.0/AV:A/AC:L/AT:P/PR:N/UI:P/VC:H/VI:H/VA:N/SC:N/SI:N/SA:N` | **7.4** | `HIGH` | 34 (`HIGH`) | **Sama** |
| **5** | **T-01** | BOLA/IDOR status booking di `BookingController` | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:H/VA:N/SC:N/SI:N/SA:N` | **7.1** | `HIGH` | 40 (`CRITICAL`) | Berbeda |
| **6** | **T-04** | DoS Query Haversine & Upload File 10MB | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:N/VI:N/VA:L/SC:N/SI:N/SA:N` | **5.3** | `MEDIUM` | 38 (`HIGH`) | Berbeda |
| **6** | **T-09** | IDOR pada percakapan chat via Hashids | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:N/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5.3** | `MEDIUM` | 33 (`HIGH`) | Berbeda |
| **8** | **T-05** | Stored XSS pada ulasan review & catatan booking | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5.1** | `MEDIUM` | 37 (`HIGH`) | Berbeda |
| **8** | **T-07** | Insecure File Upload (Polyglot / SVG) | `CVSS:4.0/AV:N/AC:L/AT:N/PR:L/UI:P/VC:L/VI:L/VA:N/SC:N/SI:N/SA:N` | **5.1** | `MEDIUM` | 34 (`HIGH`) | Berbeda |

*(Saran tampilan di PPT: warnai badge Severity `CRITICAL` merah, `HIGH` oranye, `MEDIUM` kuning agar audiens langsung menangkap peringkatnya dalam 3 detik.)*

- **Speaker Notes:**  
  *"Ini adalah keseluruhan isi tabel CVSS_Template yang dihitung menggunakan kalkulator resmi FIRST CVSS v4.0. Seluruh metrik `SC/SI/SA` bernilai `N` karena dampak berpusat pada sistem rentan FindServices sendiri."*

---

### Slide 8 — [Bagian 3: CVSS (`CVSS_Template`)] Justifikasi Top-3 & Mengapa Berbeda dengan DREAD
- **Fokus 3 Kerentanan Prioritas Tertinggi:**
  1. **Prioritas #1 — `T-06` (9.3 CRITICAL):** Tanpa autentikasi saat registrasi (`PR:N`), penyerang bisa menjadi `admin` sehingga seluruh CIA sistem runtuh (`VC:H/VI:H/VA:H`). *Di DREAD hanya 37 (HIGH) karena Discoverability diberi nilai moderat (6).*
  2. **Prioritas #2 — `T-02` (8.7 HIGH):** Serangan jarak jauh tanpa login (`AV:N/PR:N`) melumpuhkan Reverb (`VA:H`), namun karena DoS murni (`VC:N/VI:N`), plafon CVSS v4.0 berada di **8.7 High** *(berbeda dengan DREAD 40 Critical)*.
  3. **Prioritas #3 — `T-03` (8.2 HIGH):** Manipulasi status pembayaran (`VI:H`) tanpa login (`PR:N`), tetapi membutuhkan prasyarat konfigurasi `server_key` kosong (`AT:P`). **Sejalan** dengan DREAD (`39 High`).
- **Pola Pergeseran Skor Lainnya (`T-01`, `T-04`, `T-05`, `T-07`, `T-09`):**
  - `T-01` turun dari Critical (40) ke **7.1 High** karena mewajibkan login (`PR:L`).
  - `T-04`, `T-05`, `T-07`, `T-09` turun ke **Medium (5.1–5.3)** karena membutuhkan akun (`PR:L`), interaksi pasif korban (`UI:P` pada `T-05/T-07`), atau dampak terbatas (`VC:L/VI:L/VA:L`).

- **Speaker Notes:**  
  *"Bagian paling menarik dari analisis ini adalah pergeseran prioritas: di DREAD, T-01 dan T-02 berada di puncak, sedangkan di CVSS v4.0, T-06 melesat menjadi satu-satunya Critical (9.3) karena memberi kendali penuh sebagai administrator."*

---

### Slide 9 — [Bagian 3: CVSS (`CVSS_Template`)] Padanan CVE Dunia Nyata (Kolom `W–Z`)
- **Metodologi Pencarian & Prinsip Kejujuran:**  
  Alur: `CWE` → `NVD / OSV.dev` → Verifikasi deskripsi resmi di `CVE.org` / `NVD`.  
  Karena FindServices adalah aplikasi kustom (*bukan produk software publik*), tidak ada CVE atas nama FindServices — sehingga padanan diisi **CVE nyata berpola serupa (`Sebagian`)** atau **`Tidak ditemukan`**.
- **Ringkasan Tabel Kolom `W–Z`:**

| ID | CWE | CVE Padanan | Produk Referensi | Tingkat Kecocokan |
|:---:|:---:|:---|:---|:---|
| **T-01** | `CWE-639` | `CVE-2026-21447` | Bagisto Laravel (< 2.3.10) — IDOR order | **Sebagian** |
| **T-02** | `CWE-770` | `CVE-2026-23538` | Feast Feature Server — WS flooding tanpa auth | **Sebagian** |
| **T-03** | `CWE-345` | `CVE-2026-9832` | Stripe WooCommerce — webhook secret kosong | **Sebagian** |
| **T-04** | `CWE-770` | `Tidak ditemukan` | *(Desain query Haversine & upload 10MB kustom)* | **Tidak ditemukan** |
| **T-05** | `CWE-79` | `CVE-2026-105124` | PHP WCMS — Stored XSS kolom komentar | **Sebagian** |
| **T-06** | `CWE-915` | `CVE-2026-54175` | Laravel `backpack/crud` — Mass Assignment `User` | **Sebagian** |
| **T-07** | `CWE-434` | `CVE-2021-37330` | Laravel Booking Core — upload SVG XSS | **Sebagian** |
| **T-08** | `CWE-312` | `CVE-2026-116896` | REDAXO — eksposur tabel sesi DB plaintext | **Sebagian** |
| **T-09** | `CWE-639` | `CVE-2021-48022` | Rocket.Chat — IDOR riwayat chat tanpa authz | **Sebagian** |

- **Speaker Notes:**  
  *"Pada kolom W–Z template v2.0, seluruh CVE padanan telah diverifikasi ke cve.org dan nvd.nist.gov. Kami jujur mencantumkan kecocokan Sebagian (karena kesamaan pola di ekosistem Laravel/PHP/Web) dan Tidak ditemukan untuk T-04 karena merupakan desain query internal."*

---

### Slide 10 — [Bagian 4: Kesimpulan] Ringkasan Hasil, Rencana Mitigasi, & Catatan Audit Aktual
- **3 Kesimpulan Utama:**
  1. **Profil Keparahan Sistem:** Dari **9 kerentanan aktif**, diperoleh **1 CRITICAL (`T-06`: 9.3)**, **4 HIGH (`T-02`, `T-03`, `T-08`, `T-01`)**, dan **4 MEDIUM (`T-04`, `T-09`, `T-05`, `T-07`)** dengan rata-rata **6.83**.
  2. **Keunggulan CVSS v4.0 vs DREAD:** CVSS v4.0 lebih objektif dan konsisten membedakan dampak total vs parsial (`T-06` naik ke prioritas #1, sedangkan `T-04/T-05/T-07/T-09` terkalibrasi ke Medium).
  3. **Akurasi Padanan CVE:** Paket inti FindServices (`laravel/framework v12.69.2`, `laravel/reverb v1.11.1`) sudah berada di versi aman terhadap CVE library terkait (seperti `CVE-2025-27515` & `CVE-2024-50347`); risiko utama berasal dari logika dan konfigurasi aplikasi internal.
- **Rencana Mitigasi Prioritas:**
  - **Darurat (Prioritas 1–3):** Hapus `'role'` dari `$fillable` `User.php` (`T-06`); hapus/proteksi `/api/test-latency` dengan `auth:sanctum` & `throttle` (`T-02`); tolak webhook jika `MIDTRANS_SERVER_KEY` kosong + tambah replay/DB lock (`T-03`).
  - **Prioritas Lanjutan:** Aktifkan kembali cek `auth()->id()` di `BookingController::updateStatus` (`T-01`), set `SESSION_ENCRYPT=true` (`T-08`), cache query Haversine & turunkan batas upload (`T-04`), serta terapkan `ChatPolicy` (`T-09`).
- **Catatan Audit Kode Aktual (Nilai Tambah Saat Tanya-Jawab):**
  - Frontend Vue sudah otomatis melakukan *escaping* `{{ }}` pada komentar ulasan (`T-05`), controller unggahan sudah melakukan *re-encoding* ke `.webp` via `Intervention\Image` (`T-07`), dan `ChatController::destroy` sudah mengecek `sender_id` (`T-09`).
- **Speaker Notes:**  
  *"Sebagai penutup, fokus perbaikan darurat kami adalah T-06, T-02, dan T-03. Penilaian CVSS v4.0 ini memberi peta jalan remediasi yang jauh lebih tajam dibanding DREAD, sekaligus membuktikan bahwa pengamanan logika bisnis di level controller dan model sama pentingnya dengan pembaruan versi framework."*
