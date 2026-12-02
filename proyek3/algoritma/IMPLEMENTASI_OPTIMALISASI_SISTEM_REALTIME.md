# Ringkasan Implementasi Optimalisasi Sistem Realtime — FindServices

> **Tanggal:** 2026-12-02  
> **Dokumen Terkait:** [ANALISIS_SISTEM_REALTIME.md](./ANALISIS_SISTEM_REALTIME.md) | [REFERENSI_JURNAL_SISTEM_REALTIME.md](./REFERENSI_JURNAL_SISTEM_REALTIME.md) | [METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md](./METODOLOGI_PENGUKURAN_SISTEM_REALTIME.md)

Dokumen ini merangkum perubahan kode dan konfigurasi yang telah diimplementasikan pada proyek **FindServices** untuk tiga pilar optimalisasi sistem realtime (Laravel Reverb, Redis, Laravel Echo/Vue).

---

## 1. Optimasi Arsitektur Publish–Subscribe (Channel Routing & Multiplexing)

*Acuan jurnal: Twabi et al. (2025, DOI: 10.3390/fi17090426) & Motamedi & Villányi (2024, DOI: 10.3390/app14156407).*

1. **Channel Multiplexing untuk Update Booking (`O(N)` → `O(1)` subscription per user):**
   * `app/Events/BookingStatusUpdated.php`: mengubah target broadcast dari per-booking (`booking.{hash_id}`) menjadi channel terpusat per pengguna: `user.{customer_hash_id}.bookings` dan `user.{provider_hash_id}.bookings` (menggunakan `Hashids::encode(...)` + `array_unique`).
   * `resources/js/Pages/Bookings/Index.vue`: menghapus loop `all.forEach(...)` dan menggantinya dengan 1 subscription `window.Echo.private(\`user.${authHashId.value}.bookings\`)` beserta pembersihan listener pada `onUnmounted`.
   * `resources/js/Pages/Bookings/Show.vue`: memindahkan listener `BookingStatusUpdated` ke channel `user.${authHashId}.bookings` (difilter berdasarkan `props.booking.hash_id`), mempertahankan `booking.${props.booking.hash_id}` untuk `ReviewSubmitted`, serta membersihkan kedua channel pada `onUnmounted`.

2. **Perbaikan Channel Mismatch & Penyeragaman `hash_id` di Seluruh Private Channel:**
   * `app/Events/ReviewSubmitted.php`: memperbaiki channel mismatch dari integer `booking_id` menjadi `booking.{hash_id}` via `Hashids::encode($this->review->booking_id)`.
   * `app/Models/User.php`: menambahkan method `receivesBroadcastNotificationsOn()` yang mengembalikan `'App.Models.User.' . $this->hash_id` sehingga notifikasi Laravel Broadcast juga memakai `hash_id`.
   * `app/Events/MessageSent.php`, `app/Events/MessageRead.php`, `app/Events/MessageDeleted.php`: seluruh channel `chat.*` diubah agar menggunakan `Hashids::encode(...)`.
   * `resources/js/Pages/Chats/Index.vue`: listener WebSocket dipindahkan dari `chat.${props.auth_id}` ke `chat.${authHashId.value}`, serta menggunakan `.stopListening(...)` saat unmount agar tidak memutus listener `AuthenticatedLayout.vue` pada channel yang sama.
   * `routes/channels.php`: menyeragamkan seluruh aturan otorisasi private channel (`chat.{userHash}`, `user.{userHash}.bookings`, `App.Models.User.{userHash}`, dan `booking.{bookingHash}`) dengan decode `Hashids`.
   * `routes/web.php`: menghapus duplikasi definisi lama `Broadcast::channel('chat.{userId}', ...)`.

---

## 2. Optimasi Asynchronous Message Queue & In-Memory Broker (Redis)

*Acuan jurnal: Maharjan et al. (2023, DOI: 10.3390/telecom4020018), Fu et al. (2021, DOI: 10.1109/ACCESS.2020.3046503), & Zulfa et al. (2024).*

1. **Instalasi Driver & Konfigurasi Redis:**
   * `composer.json` / `composer.lock`: menginstal paket `predis/predis` (`^3.8`).
   * `.env`: mengubah konfigurasi ke Redis:
     * `REDIS_CLIENT=predis`
     * `QUEUE_CONNECTION=redis`
     * `CACHE_STORE=redis`
     * `SESSION_DRIVER=redis`

2. **Asynchronous Dispatch (`ShouldBroadcast` & `ShouldQueue`):**
   * `app/Events/BookingStatusUpdated.php` dan `app/Events/ReviewSubmitted.php`: diubah dari `ShouldBroadcastNow` menjadi `ShouldBroadcast` (diproses asinkron oleh queue worker Redis).
   * Event chat (`MessageSent`, `MessageRead`, `MessageDeleted`) tetap memakai `ShouldBroadcastNow` demi menjaga latensi instan percakapan.
   * Seluruh class notifikasi di `app/Notifications/` (`BookingStatusUpdatedNotification`, `NewBookingNotification`, `NewReviewNotification`, `PaymentConfirmedNotification`, `NewReportNotification`, `ReportActionNotification`, `ReportStatusUpdated`) diubah mengimplementasikan `ShouldQueue` dan `via()` mengembalikan `['database', 'broadcast']`.
   * Pada `app/Notifications/ReportActionNotification.php`, nama aktor dan subjek laporan ditangkap di `__construct()` agar aman saat dijalankan oleh queue worker tanpa sesi HTTP (`auth()->user()`).

3. **Caching Otorisasi & `unread_global_count` di Redis:**
   * `routes/channels.php`:
     * Channel berbasis user (`chat.{userHash}`, `user.{userHash}.bookings`, `App.Models.User.{userHash}`) diotorisasi via decode `Hashids` tanpa query database tambahan.
     * Channel `booking.{bookingHash}` membungkus pengecekan kepemilikan `Booking` dengan `Cache::remember("auth:booking:{$bookingId}:user:{$user->id}", 60, ...)`.
   * `app/Models/Chat.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `app/Http/Controllers/ChatController.php`: menambahkan `Chat::unreadCountForUser()` (TTL 300 detik di cache) dan `Chat::forgetUnreadCountCache()` yang diinvalidasi saat pesan dikirim (`store`), dibaca (`index`, `markAsRead`), maupun dihapus saat belum dibaca (`destroy`).

---

## 3. Eliminasi HTTP Polling Menuju Full-Duplex WebSocket

*Acuan jurnal: Kurniawan et al. (2025, DOI: 10.32877/bt.v8i2.3275) & Agyemang et al. (2022, DOI: 10.3390/technologies10010021).*

1. **Penghapusan HTTP Polling 10 Detik:**
   * `resources/js/Layouts/AuthenticatedLayout.vue`: menghapus blok `setInterval(..., 10000)` yang sebelumnya melakukan `router.reload({ only: ['auth'] })` setiap 10 detik.

2. **Notifikasi & Badge Chat Full-Duplex Realtime:**
   * `resources/js/Layouts/AuthenticatedLayout.vue`: mengubah `notifications` dan `unreadCount` menjadi state lokal reaktif (`ref`) yang tetap tersinkron dengan `page.props.auth` saat navigasi Inertia, dan langsung diperbarui secara push melalui `window.Echo.private(\`App.Models.User.${user.value.hash_id}\`).notification(...)`.
   * `app/Events/MessageRead.php` & `app/Http/Controllers/ChatController.php`: menyiarkan `MessageRead` ke channel pengirim dan channel pembaca (`reader_unread_count`), lalu `AuthenticatedLayout.vue` mendengarkan `MessageRead` pada `chat.${user.value.hash_id}` untuk menyinkronkan badge `unreadMsgCount` tanpa reload halaman.

3. **Endpoint Benchmark:**
   * `routes/api.php` (`POST /api/test-latency`) dan `app/Events/TestLatency.php` tetap dipertahankan sebagai instrumen pengujian latensi dengan `k6`.

---

## 4. Verifikasi & Pengujian

* **Frontend Build (`npm run build`):** Berhasil (`vite v7.3.8`).
* **Automated Tests (`php artisan test`):** **126 passed** (535 assertions), **2 skipped** (bawaan sebelumnya pada `DashboardControllerTest` dan `MarketplaceControllerTest`), termasuk pembaruan/penambahan test:
  * `tests/Unit/EventTest.php`
  * `tests/Unit/NotificationTest.php`
  * `tests/Feature/RealtimeChannelAuthTest.php`
* *(Catatan operasional lokal: jalankan Redis server, `php artisan queue:work redis`, dan `php artisan reverb:start` saat menguji fitur realtime maupun benchmark).*
