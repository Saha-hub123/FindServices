# Hasil Pemetaan Padanan CVE untuk Template CVSS v4.0 v2.0 — Proyek FindServices

**Target Input Manual:** `keamanan_sistem_informasi/cvss/cvss_v.2/TemplateLatihan_CVSS_1_v2.0.xlsx` (Sheet: `CVSS_Template`, Kolom `W–Z`)  
**Sumber Ancaman (T-01 s.d. T-09):** `keamanan_sistem_informasi/cvss/714240013_mohammadisa_ksi_Latihan_CVSS_1.xlsx`  
**Referensi Metodologi Pencarian:** `keamanan_sistem_informasi/cvss/cvss_v.2/UTS-Studi_Kasus_CVSS_v4_KlinikSumpahPemuda.pdf` (Alur: Identifikasi CWE → Penelusuran NVD/OSV → Verifikasi deskripsi resmi di CVE.org/NVD).

---

## 1. Catatan Penting & Klarifikasi Sebelum Input ke Excel

1. **Mengapa Tidak Ada CVE Spesifik atas Nama "FindServices"?**  
   Sesuai panduan *Tips Tambahan (c)* pada dokumen referensi PDF (hlm. 8), nomor **CVE hanya diterbitkan untuk perangkat lunak/paket yang didistribusikan ke publik** oleh CNA. Sembilan temuan (`T-01` s.d. `T-09`) pada FindServices adalah bug logika atau kesalahan konfigurasi internal pada kode aplikasi kustom (`BookingController.php`, `routes/api.php`, `PaymentCallbackController.php`, `User.php`, `.env`, dll.), sehingga **secara teknis tidak ada CVE yang terbit khusus untuk FindServices**.
2. **Dua Cara Pengisian Kolom `W–Z` yang Sama-sama Sah (Sesuai `Petunjuk` Baris 13 Template v2.0 & PDF):**
   - **Pendekatan Padanan Pola (Direkomendasikan pada tabel di bawah):** Mengisi kolom `W–Z` dengan **CVE nyata yang sudah diverifikasi di `cve.org` / `nvd.nist.gov`** dari ekosistem Laravel/PHP/Web lain yang memiliki **pola kerentanan serupa**, lalu mengisi kolom `Z (Tingkat Kecocokan)` secara jujur dengan **`Sebagian`** (atau **`Kuat (Pola)`** / **`Tidak ditemukan`** bila memang tidak ada padanan yang pas).
   - **Pendekatan Ketat (Alternatif):** Untuk temuan yang murni kesalahan logika/konfigurasi lokal dan tidak berasal dari bug library pihak ketiga (misalnya `T-01`, `T-02`, `T-04`, `T-08`), menulis **`Tidak ditemukan`** di kolom `Z` (atau `W`/`Z`) adalah jawaban yang benar secara teknis dan dinilai jujur.
3. **Peringatan Terkait CVE pada `Laporan_Threat_Modeling.md` Sebelumnya:**  
   CVE yang tercantum pada file lama `keamanan_sistem_informasi/Laporan_Threat_Modeling.md` (`CVE-2023-28438`, `CVE-2023-34449`, `CVE-2023-45133`, `CVE-2023-38035`, `CVE-2024-21501`, `CVE-2023-22809`, `CVE-2024-21516`, `CVE-2022-31129`, `CVE-2022-31279`) **TIDAK COCOK** setelah dicek ke NVD/CVE.org (contoh: `CVE-2023-28438` adalah CSRF pada Pimcore, `CVE-2023-34449` adalah smart contract Rust `ink!`, `CVE-2023-45133` adalah `@babel/traverse`, `CVE-2023-22809` adalah `sudoedit`, `CVE-2022-31129` adalah `moment.js`). **Jangan salin CVE tersebut ke Template v2.0.**
4. **Peringatan Teknis pada File `TemplateLatihan_CVSS_1_v2.0.xlsx`:**  
   Saat diperiksa struktur Excel-nya, pada sheet `CVSS_Template`, **baris 6 sampai 44 di kolom `O` (Vector String), `R` (Prioritas), `T` (Level DREAD), dan `U` (Sejalan?) belum berisi rumus** (hanya baris 5 yang lengkap rumusnya; baris 6–44 hanya punya rumus di kolom `Q`). Setelah menyalin data `T-01` s.d. `T-09` dari file `714240013_mohammadisa_ksi_Latihan_CVSS_1.xlsx`, pastikan **drag/copy rumus sel `O5`, `R5`, `T5`, dan `U5` ke baris `6–13`**.

---

## 2. Tabel Siap Salin — Kolom `W` s.d. `Z` (`CVSS_Template`, Baris 5–13)

> Data kolom `B` s.d. `V` tetap diambil dari `714240013_mohammadisa_ksi_Latihan_CVSS_1.xlsx` (9 kerentanan aktif `T-01` s.d. `T-09`, karena `T-10` sudah dimitigasi). Berikut isian siap salin untuk **Kolom W–Z**:

| Baris | ID (B) | CWE Terkait | Kolom W: CVE Padanan | Kolom X: Deskripsi Singkat CVE | Kolom Y: Sumber (terverifikasi) | Kolom Z: Tingkat Kecocokan |
|:---:|:---:|:---:|:---|:---|:---|:---|
| **5** | **T-01** | `CWE-639` | `CVE-2026-21447` *(atau `-` jika memilih opsi ketat)* | Kerentanan IDOR pada fitur reorder pesanan di platform e-commerce Laravel Bagisto (< 2.3.10) yang memungkinkan pengguna terautentikasi memanipulasi ID pesanan untuk mengakses data pesanan milik pengguna lain tanpa otorisasi. | `https://www.cve.org/CVERecord?id=CVE-2026-21447` | `Sebagian` *(Pola IDOR order Laravel sama; bukan bug spesifik FindServices)* |
| **6** | **T-02** | `CWE-770`, `CWE-306` | `CVE-2026-23538` *(atau `-`)* | Kerentanan alokasi resource tanpa batas (CWE-770) pada endpoint `/ws/chat` Feast Feature Server (<= 0.58.0) yang mengizinkan penyerang tanpa autentikasi membuka banyak koneksi WebSocket sekaligus tanpa rate limiting sehingga memicu DoS. | `https://www.cve.org/CVERecord?id=CVE-2026-23538` | `Sebagian` *(Pola WebSocket flooding tanpa auth/rate-limit sama; endpoint `/api/test-latency` kustom)* |
| **7** | **T-03** | `CWE-345`, `CWE-347` | `CVE-2026-9832` | Kerentanan verifikasi signature webhook pada plugin Stripe WooCommerce (<= 5.0.8); ketika webhook secret dibiarkan kosong/belum dikonfigurasi, validasi signature dilewati sehingga penyerang dapat memalsukan callback untuk menandai pesanan belum bayar menjadi lunas. | `https://www.cve.org/CVERecord?id=CVE-2026-9832` | `Sebagian` *(Pola sangat mirip: secret kosong pada webhook payment gateway -> status lunas palsu)* |
| **8** | **T-04** | `CWE-770` | `Tidak ditemukan` | Tidak ditemukan padanan CVE publik yang presisi untuk kombinasi query geolokasi Haversine tanpa spatial index dan batas upload 10MB pada aplikasi kustom (`MarketplaceController.php`). Kategori kelemahan: `CWE-770` (Resource Allocation Without Limits). | `https://cwe.mitre.org/data/definitions/770.html` | `Tidak ditemukan` |
| **9** | **T-05** | `CWE-79` | `CVE-2026-105124` | Kerentanan Stored XSS pada aplikasi PHP WCMS (<= 3.18.0) di mana input komentar pengunjung tidak disanitasi/di-escape sehingga skrip berbahaya tersimpan dan tereksekusi di browser administrator saat membuka halaman tampilan. | `https://www.cve.org/CVERecord?id=CVE-2026-105124` | `Sebagian` *(Pola Stored XSS komentar PHP sama; catatan: Vue FindServices saat ini memakai `{{ }}`)* |
| **10** | **T-06** | `CWE-915`, `CWE-269` | `CVE-2026-54175` | Kerentanan Mass Assignment dan Broken Access Control pada paket Laravel `backpack/crud` (< 6.8.11 / < 7.0.34) yang meneruskan parameter request ke model User tanpa pembatasan field tervalidasi, memungkinkan modifikasi atribut sensitif dan eskalasi hak akses. | `https://www.cve.org/CVERecord?id=CVE-2026-54175` | `Sebagian` *(Sama-sama Mass Assignment pada model User di ekosistem Laravel)* |
| **11** | **T-07** | `CWE-434`, `CWE-79` | `CVE-2021-37330` | Kerentanan pada Laravel Booking System Booking Core 2.0 di mana fitur unggah avatar profil mengizinkan file SVG berisi JavaScript yang memicu Stored XSS ketika gambar dilihat pengguna atau admin lain. | `https://nvd.nist.gov/vuln/detail/CVE-2021-37330` | `Sebagian` *(Pola upload media Laravel sama; catatan: FindServices memakai `Intervention\Image::toWebp()`)* |
| **12** | **T-08** | `CWE-312`, `CWE-311` | `CVE-2026-116896` *(atau `Tidak ditemukan`)* | Kerentanan pada REDAXO (< 5.21.5) yang mengekspos tabel sesi database (`rex_user_session`) berisi session ID plaintext sehingga berisiko menyebabkan pembajakan sesi / pengambilalihan akun apabila data sesi bocor. | `https://www.cve.org/CVERecord?id=CVE-2026-116896` | `Sebagian` *(Sama-sama risiko session ID plaintext di DB; di FindServices murni konfigurasi `.env` `SESSION_ENCRYPT=false`)* |
| **13** | **T-09** | `CWE-639`, `CWE-862` | `CVE-2021-48022` | Kerentanan Missing Authorization / IDOR (`CWE-639`) pada fitur livechat Rocket.Chat (< 3.13.2) karena tidak memverifikasi keanggotaan pengguna terhadap ID ruang chat yang diminta sehingga pihak tidak berwenang dapat membaca riwayat pesan. | `https://www.cve.org/CVERecord?id=CVE-2021-48022` | `Sebagian` *(Pola IDOR riwayat chat sama; implementasi Hashids pada `ChatController.php` bersifat internal)* |

---

## 3. Detail Alur Pencarian & Verifikasi per Ancaman (Mengikuti Metode PDF)

### T-01 — BOLA/IDOR Status Booking (`BookingController::updateStatus`)
- **Bukti Kode FindServices:** `app/Http/Controllers/BookingController.php` baris 227–230 (pengecekan `auth()->id() !== $booking->provider_id && auth()->id() !== $booking->customer_id` dikomentari pada bagian awal method; cek otorisasi hanya ada pada cabang `$status === 'confirmed'`, sedangkan cabang `else` pada baris 299–300 langsung memanggil `$booking->update(['status' => $status])` tanpa cek pemilik!).
- **Alur Pencarian:**
  1. **CWE:** `CWE-639` (*Authorization Bypass Through User-Controlled Key* / IDOR).
  2. **NVD / CVE.org:** Pencarian IDOR pada pengelolaan order/booking berbasis Laravel menghasilkan `CVE-2026-21447` (Bagisto Laravel eCommerce IDOR manipulasi ID order oleh pengguna terautentikasi).
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-21447`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-21447`
- **Kecocokan:** **Sebagian** (pola sama-sama IDOR pada objek pesanan/booking di Laravel; perbedaan: di FindServices adalah bug logika internal aplikasi sendiri).

---

### T-02 — DoS / Flooding Endpoint `/api/test-latency` (WebSocket Reverb)
- **Bukti Kode & Versi:** `routes/api.php` baris 15–52 (`POST /api/test-latency` memanggil `TestLatency::dispatch(...)` ke Reverb tanpa middleware `auth:sanctum` maupun `throttle`). Di `composer.lock`, proyek memakai `laravel/reverb` versi `v1.11.1`.
- **Alur Pencarian:**
  1. **CWE:** `CWE-770` (*Allocation of Resources Without Limits or Throttling*) dan `CWE-306` (*Missing Authentication for Critical Function*).
  2. **Cek Paket `laravel/reverb`:** CVE resmi pada `laravel/reverb` yang ada di NVD adalah `CVE-2024-50347` (signature bypass API Pusher pada `< 1.4.0`) dan `CVE-2026-23524` (deserialisasi Redis pada `<= 1.6.3`), sehingga versi `v1.11.1` **tidak terdampak** kedua CVE tersebut.
  3. **Padanan Pola:** `CVE-2026-23538` (Feast Feature Server `/ws/chat`, CWE-770 — endpoint WebSocket tanpa autentikasi dan rate limiting yang memicu kelelahan memori/CPU/file descriptor akibat banjir koneksi).
  4. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-23538`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-23538`
- **Kecocokan:** **Sebagian** (atau **Tidak ditemukan** jika fokus hanya pada paket Reverb/aplikasi FindServices karena `/api/test-latency` adalah route pengujian kustom).

---

### T-03 — Pemalsuan Webhook Callback Midtrans (Risiko `server_key` Kosong)
- **Bukti Kode & Versi:** `app/Http/Controllers/PaymentCallbackController.php` baris 18–27. Kode sudah memvalidasi `hash("sha512", order_id . status_code . gross_amount . $serverKey)`, **tetapi** tidak ada pengecekan bila `$serverKey` bernilai `null`/string kosong dari `.env`, dan tidak ada proteksi replay/lock transaksi. Proyek memakai `midtrans/midtrans-php` `2.6.2` (tidak ada CVE bypass signature untuk library tersebut).
- **Alur Pencarian:**
  1. **CWE:** `CWE-345` (*Insufficient Verification of Data Authenticity*) / `CWE-347` (*Improper Verification of Cryptographic Signature*).
  2. **NVD / CVE.org:** Pencarian `"webhook" "signature" "payment" bypass` menemukan pola yang sangat identik pada `CVE-2026-9832` (serta `CVE-2026-5167` pada Masteriyo LMS), yaitu ketika secret webhook belum dikonfigurasi/kosong, penyerang dapat memalsukan callback agar order ditandai sudah dibayar/selesai.
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-9832`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-9832`
- **Kecocokan:** **Sebagian** (pola teknis kegagalan validasi webhook pembayaran akibat secret kosong sangat mirip, hanya berbeda platform target).

---

### T-04 — DoS via Query Geolokasi Haversine & Upload File 10MB
- **Bukti Kode:** `app/Http/Controllers/MarketplaceController.php` baris 52–65 (rumus trigonometri Haversine via `selectRaw` tanpa bounding box/spatial index) serta `BookingController.php:473` dan `ServiceController.php:63` (`max:10240`).
- **Alur Pencarian:**
  1. **CWE:** `CWE-770` (*Allocation of Resources Without Limits or Throttling*).
  2. **NVD / CVE.org:** Tidak ada CVE publik pada Laravel/MySQL yang cocok dengan kombinasi spesifik query Haversine aplikasi + batas upload 10MB yang memang diset oleh developer sendiri.
  3. **Link Verifikasi CWE:** `https://cwe.mitre.org/data/definitions/770.html`
- **Kecocokan:** **Tidak ditemukan** *(Ini jawaban yang paling tepat secara akademis dan sesuai ketentuan PDF).*

---

### T-05 — Stored XSS pada Ulasan Review & Catatan Booking
- **Bukti Kode:** `app/Http/Controllers/BookingController.php` baris 472 & 500 (kolom `comment` hanya divalidasi `string|max:500` tanpa sanitasi tag HTML). *Catatan hasil pengecekan codebase:* pada frontend Vue (`resources/js`), komentar review tidak dirender dengan `v-html` (`v-html` hanya dipakai pada komponen pagination `link.label`), sehingga selama tetap memakai `{{ }}` di Vue, browser otomatis melakukan escaping; namun risiko tetap ada bila data pernah ditampilkan dengan `{!! !!}` di Blade atau `v-html`.
- **Alur Pencarian:**
  1. **CWE:** `CWE-79` (*Cross-site Scripting*).
  2. **NVD / CVE.org:** Pencarian Stored XSS pada komentar/ulasan PHP menemukan `CVE-2026-105124` (WCMS, Stored XSS pada input komentar pengunjung yang tereksekusi di sisi admin). Alternatif ekosistem Laravel: `CVE-2026-21451` (Stored XSS pada CMS Bagisto Laravel).
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-105124`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-105124`
- **Kecocokan:** **Sebagian** (pola Stored XSS pada input komentar PHP sama, namun belum terbukti tereksekusi di FindServices karena Vue melakukan auto-escape pada `{{ }}`).

---

### T-06 — Privilege Escalation via Mass Assignment (`role=admin`)
- **Bukti Kode:** `app/Models/User.php` baris 22–31 mencantumkan `'role'` di dalam array `protected $fillable`.
- **Alur Pencarian:**
  1. **CWE:** `CWE-915` (*Improperly Controlled Modification of Dynamically-Determined Object Attributes* / Mass Assignment) dan `CWE-269` (*Improper Privilege Management*).
  2. **NVD / CVE.org:** Pada framework Laravel lama pernah ada `CVE-2020-24941` (bypass `$guarded` di `< 6.18.35 / < 7.24.0`), namun FindServices memakai Laravel `v12.69.2`. Untuk pola Mass Assignment pada model `User` di ekosistem Laravel, padanan terverifikasi adalah `CVE-2026-54175` (`backpack/crud` Laravel, mass assignment parameter request ke model User).
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-54175`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-54175`
- **Kecocokan:** **Sebagian** (pola Mass Assignment di Laravel sama; di FindServices penyebabnya adalah konfigurasi `$fillable` di model kustom `User.php`).

---

### T-07 — Insecure File Upload (Polyglot / Malicious SVG)
- **Bukti Kode & Versi:** `ServiceController.php:63` (`mimes:jpeg,png,jpg,webp|max:10240`), `BookingController.php:473` (`image|max:10240`), `UserReportController.php:36` (`image|max:5120`). *Catatan hasil pengecekan codebase:*
  - Ketiga controller sebenarnya **sudah memproses ulang gambar melalui `Intervention\Image::read($file)->toWebp()`** sebelum disimpan sebagai `.webp` di `Storage::disk('public')`, yang secara efektif membuang muatan polyglot/SVG mentah apabila GD/Imagick menolak atau me-render ulang pikselnya.
  - Untuk library Laravel sendiri, pernah ada `CVE-2025-27515` (bypass aturan validasi wildcard `images.*` pada `laravel/framework < 12.1.1`), namun FindServices sudah memakai **`v12.69.2`** (sudah ter-patch).
- **Alur Pencarian:**
  1. **CWE:** `CWE-434` (*Unrestricted Upload of File with Dangerous Type*) dan `CWE-79`.
  2. **NVD / CVE.org:** Padanan pola pada aplikasi booking berbasis Laravel adalah `CVE-2021-37330` (*Laravel Booking System Booking Core 2.0*, upload file SVG berbahaya pada fitur foto profil yang memicu Stored XSS). *(Alternatif paket Laravel upload SVG/HTML: `CVE-2025-63307` pada `alexusmai/laravel-file-manager`).*
  3. **Link Verifikasi:**
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2021-37330`
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2021-37330`
- **Kecocokan:** **Sebagian** (pola fitur unggah media pada aplikasi booking Laravel serupa, meski di kode aktual FindServices sudah ada mitigasi re-encoding ke WebP).

---

### T-08 — Penyimpanan Sesi Tanpa Enkripsi (`SESSION_ENCRYPT=false`)
- **Bukti Kode:** `config/session.php` baris 21 & 50 (`SESSION_DRIVER=database`, `SESSION_ENCRYPT=false`).
- **Alur Pencarian:**
  1. **CWE:** `CWE-312` (*Cleartext Storage of Sensitive Information*) / `CWE-311` (*Missing Encryption of Sensitive Data*).
  2. **NVD / CVE.org:** Karena ini murni konfigurasi `.env` aplikasi Laravel, tidak ada CVE spesifik untuk konfigurasi lokal tersebut. Jika ingin mencantumkan padanan pola paparan tabel sesi database plaintext, dapat merujuk `CVE-2026-116896` (REDAXO, eksposur tabel `rex_user_session` yang menyimpan session ID plaintext).
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2026-116896`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2026-116896`
- **Kecocokan:** **Sebagian** *(atau **Tidak ditemukan** — lebih disarankan menulis `Tidak ditemukan` bila menilai bahwa `SESSION_ENCRYPT=false` murni opsi konfigurasi environment, bukan kerentanan eksposur endpoint seperti pada REDAXO).*

---

### T-09 — IDOR pada Percakapan Chat via Hashids (`ChatController.php`)
- **Bukti Kode:** `app/Http/Controllers/ChatController.php` baris 59–96 (mendekode `user_id` dari Hashids dan menjalankan query `where(...)->orWhere(...)` tanpa pengelompokan tanda kurung luar untuk `$userId`, serta belum menggunakan Laravel Policy terpusat). *Catatan hasil pengecekan codebase:* pada method `destroy(Chat $chat)` baris 240–245, pengecekan `if ($chat->sender_id !== Auth::id()) abort(403);` **sebenarnya sudah ada**. Proyek memakai `vinkla/hashids` `13.0.0`.
- **Alur Pencarian:**
  1. **CWE:** `CWE-639` (*Authorization Bypass Through User-Controlled Key*) / `CWE-862` (*Missing Authorization*).
  2. **NVD / CVE.org:** Padanan pola IDOR pada fitur percakapan/chat adalah `CVE-2021-48022` (Rocket.Chat < 3.13.2, missing authorization/IDOR pada metode pemuatan riwayat chat berdasarkan ID ruang percakapan).
  3. **Link Verifikasi:**
     - CVE.org: `https://www.cve.org/CVERecord?id=CVE-2021-48022`
     - NVD: `https://nvd.nist.gov/vuln/detail/CVE-2021-48022`
- **Kecocokan:** **Sebagian** (pola IDOR pembacaan riwayat chat sama, namun implementasi Hashids pada `ChatController.php` merupakan logika internal FindServices).

---

## 4. Saran & Catatan Audit Tambahan untuk Penyempurnaan Tugas Anda

1. **Konsistensi Deskripsi dengan Kode Aktual FindServices:**
   - Pada **T-09**, di deskripsi file CVSS lama tertulis *"menghapus riwayat chat milik pihak lain"*, padahal di `ChatController.php` baris 243 sudah ada `if ($chat->sender_id !== Auth::id()) abort(403);`. Yang lebih rentan justru query `index()` (baris 89–93) yang berisiko bocor apabila ada kondisi query tambahan karena `orWhere` tidak dibungkus closure, serta tidak adanya `Policy` terpusat.
   - Pada **T-07**, karena `ServiceController`, `BookingController`, dan `UserReportController` sudah melakukan konversi ke `.webp` via `Intervention\Image`, Anda bisa menambahkan catatan tersebut di kolom `V` agar analisis terlihat sangat teliti terhadap kode sumber asli.
   - Pada **T-05**, karena frontend memakai Inertia + Vue (`{{ }}` auto-escape) dan tidak menggunakan `v-html` untuk komentar ulasan, Anda dapat menjelaskan bahwa kerentanan ini bersifat *defense-in-depth* (mencegah Stored XSS jika suatu saat output dirender di Blade `{!! !!}` atau `v-html`).
2. **Periksa Ulang Rumus Excel Template v2.0:**  
   Jangan lupa menyalin rumus dari baris 5 ke baris 6–13 untuk kolom `O`, `R`, `T`, dan `U` di `TemplateLatihan_CVSS_1_v2.0.xlsx`, lalu cek apakah sheet `Ringkasan` otomatis menampilkan angka yang benar (`CRITICAL: 1`, `HIGH: 4`, `MEDIUM: 4`, `Rata-rata: 6.83`, `Prioritas 1: T-06`).
3. **Jika Memilih Jawaban Konservatif di Kolom `W–Z`:**  
   Apabila dosen mengutamakan padanan yang hanya berasal dari bug library/software persis sama (bukan analogi aplikasi lain), Anda bebas mengganti baris `T-01`, `T-02`, `T-04`, `T-08`, `T-09` menjadi **`Tidak ditemukan`** di kolom `Z` (dan `-` di kolom `W`), sambil tetap menyimpan CWE + penjelasan di kolom `X`/`V`. Itu 100% selaras dengan instruksi pada `UTS-Studi_Kasus_CVSS_v4_KlinikSumpahPemuda.pdf` halaman 3–4 dan 8.
