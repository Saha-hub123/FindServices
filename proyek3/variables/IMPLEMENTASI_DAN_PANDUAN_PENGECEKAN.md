# Dokumentasi Implementasi Variabel Baru & Panduan Pengecekan Fitur

Dokumen ini merangkum seluruh implementasi variabel baru pada proyek **FindServices** (skema basis data, seeder, backend Laravel, dan frontend Vue/Inertia) serta panduan langkah demi langkah untuk menguji setiap fitur yang telah ditambahkan.

---

## 1. Ringkasan Variabel Baru & Aturan Implementasi

### A. Tabel `services`
| Kolom | Tipe SQL | Default / Nullable | Keterangan & Mekanisme |
| :--- | :--- | :--- | :--- |
| `tags` | `TEXT` | `nullable` | Disimpan sebagai string dipisahkan koma (contoh: `cuci ac, isi freon, inverter`). Diinput menggunakan komponen kotak chip/pill ala Facebook (`TagInput.vue`) dan dinormalisasi (trim + anti-duplikat) di `ServiceController`. |
| `coverage_radius_km` | `INT UNSIGNED` | `default(15)` | Input angka bulat positif tanpa titik/koma (`1`–`500` km). |
| `estimated_duration` | `VARCHAR(50)` | `nullable` | Input di form Create/Edit berupa angka bulat positif dalam satuan **jam** (tanpa titik/koma), lalu disimpan dalam format `"<angka> jam"` (mis. `"2 jam"`). Data hasil seeder seperti `"7 hari"` otomatis dikonversi ke jam (`168`) saat halaman Edit dibuka. |
| `total_completed_orders` | `INT UNSIGNED` | `default(0)` | Counter pesanan selesai. Di-backfill saat migration, diisi oleh seeder, dan bertambah/berkurang otomatis saat status booking berubah ke/dari `completed` di `BookingController::updateStatus()`. |
| `total_reviews` | `INT UNSIGNED` | `default(0)` | Counter jumlah ulasan aktif. Di-backfill saat migration, diisi oleh seeder, dan diperbarui otomatis oleh `ReviewObserver` setiap review dibuat, diubah rating-nya, dihapus, atau di-restore. |

### B. Tabel `users`
| Kolom | Tipe SQL | Default / Nullable | Keterangan & Mekanisme |
| :--- | :--- | :--- | :--- |
| `working_hours` | `VARCHAR(100)` | `nullable` | Jadwal/jam operasional kerja penyedia jasa. Dapat diisi bebas atau memakai tombol preset cepat di halaman Edit Profil Publik. |

### C. Tabel `reviews`
| Kolom | Tipe SQL | Default / Nullable | Keterangan & Mekanisme |
| :--- | :--- | :--- | :--- |
| `provider_reply` | `TEXT` | `nullable` | Tanggapan resmi dari pemilik jasa terhadap ulasan pelanggan. |
| `provider_replied_at` | `TIMESTAMP` | `nullable` | Terisi otomatis (`now()`) saat balasan disimpan/diperbarui, dan dikosongkan (`null`) bila balasan dihapus. |

---

## 2. Daftar File yang Dibuat & Diperbarui

### A. Database, Model, Observer & Seeder
* **Migrations:**
  * `database/migrations/2026_12_08_220001_add_algorithm_columns_to_services_table.php`
  * `database/migrations/2026_12_08_220002_add_working_hours_to_users_table.php`
  * `database/migrations/2026_12_08_220003_add_provider_reply_to_reviews_table.php`
* **Models & Observer:**
  * `app/Models/Service.php` (`$fillable` & `$casts`)
  * `app/Models/User.php` (`$fillable`)
  * `app/Models/Review.php` (`$casts` untuk `provider_replied_at`)
  * `app/Observers/ReviewObserver.php` (sinkronisasi `rating_avg` dan `total_reviews`)
* **Data Clean & Seeder:**
  * `proyek3/data_scraping/data/clean/services.json` & `services.csv` (penambahan `coverage_radius_km` variasi `10`–`30` km dan estimasi `total_reviews`)
  * `database/seeders/ScrapedDataSeeder.php` & `proyek3/data_scraping/data/seeds/ScrapedDataSeeder.php`

### B. Routes, Controllers & Requests
* `routes/web.php`:
  * `POST /reviews/{review}/reply` (`reviews.reply`)
  * `DELETE /reviews/{review}/reply` (`reviews.reply.destroy`)
* `app/Http/Controllers/ServiceController.php`:
  * Validasi & penyimpanan `tags`, `coverage_radius_km`, `estimated_duration` (satuan jam), serta helper `normalizeTags()`.
* `app/Http/Requests/ProfileUpdateRequest.php` & `app/Http/Controllers/ProfileController.php`:
  * Validasi `working_hours` dan pengamanan hapus avatar lokal (tidak menghapus URL eksternal hasil seeder).
* `app/Http/Controllers/BookingController.php`:
  * Sinkronisasi `total_completed_orders` pada `updateStatus()`.
  * Penambahan method `replyReview()` dan `destroyReviewReply()` dengan pengecekan kepemilikan layanan (`$review->service->user_id`).
* `app/Http/Controllers/MarketplaceController.php` & `app/Http/Controllers/SearchController.php`:
  * Pencarian kata kunci kini ikut mencocokkan kolom `tags`.

### C. Frontend Vue (`resources/js`)
* **Komponen & Helper Baru:**
  * `resources/js/Components/TagInput.vue`: input tag interaktif ala Facebook (ketik lalu tekan `Enter`/`,` untuk membungkus tag menjadi kotak chip dengan tombol `&times;` untuk menghapus).
  * `resources/js/utils/media.js`: helper `getAvatarUrl()` untuk membedakan avatar path lokal (`/storage/...`) dan URL eksternal (`http://` / `https://` dari seeder).
* **Form CRUD & Tampilan:**
  * `resources/js/Pages/Service/Create.vue` & `Edit.vue`: input integer bebas `coverage_radius_km` (km), `estimated_duration` (Jam), dan `TagInput`.
  * `resources/js/Pages/Service/Show.vue`: tampilan `total_reviews`, `total_completed_orders`, `coverage_radius_km` (di bar statistik & kartu lokasi), `estimated_duration`, chip `tags` yang bisa diklik untuk mencari, `working_hours` penyedia, serta tampilan & form balas/edit/hapus `provider_reply`.
  * `resources/js/Pages/Bookings/Show.vue`: tampilan `provider_reply` & `provider_replied_at`, serta form tulis/edit/hapus balasan khusus penyedia jasa.
  * `resources/js/Pages/Profile/Edit.vue`: input `working_hours` lengkap dengan tombol preset cepat.
  * `resources/js/Pages/Profile/Index.vue` & `Profile/Show.vue`: tampilan `working_hours` di profil serta tampilan balasan provider pada tab ulasan (tanpa form balas di `Profile/Index.vue`).
  * `resources/js/Components/MarketplaceCard.vue` & `ServiceCard.vue`: menampilkan `total_reviews` (fallback `reviews_count`).
  * Perbaikan render avatar via `getAvatarUrl()` pada `MarketplaceCard.vue`, `ServiceCard.vue`, `BookingCard.vue`, `AuthenticatedLayout.vue`, `Dashboard.vue`, `Search/Index.vue`, `Chats/Index.vue`, `Bookings/Show.vue`, `Service/Show.vue`, `Profile/Index.vue`, `Profile/Show.vue`, `Profile/Edit.vue`.

---

## 3. Petunjuk Persiapan & Pengecekan Fitur

### Langkah 0: Jalankan Migration, Seeder & Build Asset
Pastikan MySQL/Laragon berjalan dan kategori ID `1`–`12` sudah tersedia (bila belum, jalankan `UpdateCategoriesSeeder` terlebih dahulu):

```bash
php artisan migrate
php artisan db:seed --class=ScrapedDataSeeder
npm run build
```
*(Untuk development aktif bisa jalankan `npm run dev`)*

---

### Skenario Uji 1: Create & Edit Jasa (`tags`, `coverage_radius_km`, `estimated_duration`)
1. Login sebagai user, buka menu **Buat Jasa Baru** (`/services/create`).
2. Cek input **Radius Jangkauan Layanan (km)** dan **Estimasi Durasi Pengerjaan (Jam)**:
   * Coba ketik huruf, koma (`,`), atau titik (`.`) — karakter non-angka otomatis ditolak, hanya angka bulat positif yang diterima.
   * Isi misalnya radius `20` dan durasi `3`.
3. Cek input **Tags / Kata Kunci Keahlian**:
   * Ketik `cuci ac` lalu tekan `Enter` -> otomatis berubah menjadi kotak chip biru `cuci ac` dengan tombol `×`.
   * Tambahkan beberapa tag lain (mis. `isi freon`, `inverter`). Coba tambahkan tag duplikat `Cuci AC` -> otomatis diabaikan.
   * Klik tombol `×` pada salah satu tag untuk memastikan tag terhapus.
4. Simpan jasa, lalu buka halaman detail jasa tersebut (`/service/{slug}`):
   * Pastikan tampil **Jangkauan 20 km** (di statistik atas dan kotak Lokasi Jasa), **Estimasi 3 jam**, dan daftar chip **`#cuci ac`**, **`#isi freon`**, dll.
5. Klik **Edit Jasa** (`/services/{slug}/edit`):
   * Pastikan chip `tags`, angka `20` pada radius, dan angka `3` pada durasi termuat kembali dengan benar.
   * Coba juga membuka halaman Edit untuk jasa hasil `ScrapedDataSeeder` (mis. yang berdurasi `"7 hari"`) -> di form edit akan otomatis terkonversi ke jam (`168`).

---

### Skenario Uji 2: Pencarian Berdasarkan `tags` & Tampilan Kartu (`MarketplaceCard` & `ServiceCard`)
1. Buka **Marketplace** (`/marketplace`) dan **Beranda** (`/dashboard`).
2. Pada kartu jasa hasil seeder (`ScrapedDataSeeder`), pastikan angka ulasan di samping bintang menggunakan nilai `total_reviews` (bukan `0`), dan foto avatar dari `ui-avatars.com` tampil normal (tidak broken `/storage/https://...`).
3. Pada halaman detail jasa (`/service/{slug}`), klik salah satu chip `#tag`, atau cari kata kunci tag (mis. `Penetration Testing` atau `NodeJS`) di search bar `/search` maupun filter `/marketplace`:
   * Pastikan jasa yang memiliki tag tersebut muncul di hasil pencarian.

---

### Skenario Uji 3: Jam Operasional Profil (`working_hours`)
1. Buka **Edit Profil Publik** (`/profile/edit`).
2. Isi kolom **Jam Operasional Kerja** secara manual atau klik salah satu tombol preset (mis. `Senin - Jumat: 08:00 - 17:00 WIB`), lalu klik **Simpan Perubahan**.
3. Cek tampilan di 3 tempat:
   * **Profil Saya** (`/profile/me`): ikon jam + teks `working_hours` muncul di bawah alamat.
   * **Profil Publik** (`/user/{hash_id}` saat dilihat akun lain): `working_hours` muncul di header profil.
   * **Detail Jasa** (`/service/{slug}`) pada bagian **"Tentang Penyedia Jasa"**: `working_hours` tampil di bawah tahun bergabung.

---

### Skenario Uji 4: Sinkronisasi `total_completed_orders` & `total_reviews`
1. **Pesanan Selesai (`total_completed_orders`):**
   * Buat booking baru pada sebuah jasa, jalankan alur hingga status berubah menjadi `completed`.
   * Refresh halaman detail jasa -> jumlah `Selesai` (`total_completed_orders`) bertambah `1`.
   * *(Catatan: untuk jasa hasil seeder yang sudah memiliki angka historis mis. `276`, angka tersebut bertambah menjadi `277` dan tidak tertimpa menjadi `1`).*
2. **Jumlah Ulasan (`total_reviews`):**
   * Sebagai customer pada booking yang sudah `completed`, kirim ulasan baru.
   * Pastikan `total_reviews` dan `rating_avg` pada jasa ikut terupdate otomatis di kartu maupun halaman detail jasa.

---

### Skenario Uji 5: Balasan Penyedia Jasa (`provider_reply` & `provider_replied_at`)
1. Login sebagai **pemilik jasa (provider)** untuk pesanan yang sudah memiliki ulasan.
2. **Uji di Detail Pesanan** (`/bookings/{hash_id}`):
   * Di bawah ulasan customer pada bagian **Ulasan Pekerjaan**, muncul form **Balas Ulasan Pelanggan**.
   * Tulis balasan lalu klik **Kirim Balasan** -> balasan beserta tanggal balasan (`provider_replied_at`) langsung tampil.
   * Uji tombol **Edit** untuk mengubah teks balasan, dan tombol **Hapus** untuk menghapus balasan.
3. **Uji di Detail Jasa** (`/service/{slug}`):
   * Scroll ke bagian **Ulasan Pengguna**:
     * Jika ulasan belum dibalas, muncul tombol **Balas Ulasan** khusus untuk pemilik jasa; klik untuk membuka form balas inline.
     * Jika sudah dibalas, tampil kotak **Balasan Penyedia Jasa** lengkap dengan tombol **Edit** dan **Hapus**.
4. **Uji Tampilan di Profil & Keamanan Akses:**
   * Login sebagai customer atau user lain: kotak **Balasan Penyedia Jasa** tetap terlihat di `Service/Show`, `Bookings/Show`, `Profile/Index`, dan `Profile/Show`, tetapi **tanpa** tombol Balas/Edit/Hapus.
   * Di `Profile/Index` (`/profile/me`), tab **Review** hanya menampilkan balasan secara *read-only* (tidak ada form tulis/edit balasan).
   * Jika user non-pemilik mencoba mengirim request `POST /reviews/{id}/reply`, server akan menolak dengan status `403 Forbidden`.
