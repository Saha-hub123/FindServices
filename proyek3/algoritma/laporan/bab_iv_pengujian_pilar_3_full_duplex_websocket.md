# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (ditempatkan tepat setelah subbab `4.6 Pengujian dan Analisis Asynchronous Message Queue dan Redis In-Memory Broker`).
> - **Subbab:** `4.7 Pengujian dan Analisis Eliminasi HTTP Polling Menuju Full-Duplex WebSocket` *(sesuaikan nomor subbab dan nomor `Tabel 4.x` jika urutan di laporan Word berbeda)*.
> - **Jurnal acuan utama:** Kurniawan, Mumpuni, & Al Haromainy (2025) dan Agyemang dkk. (2022) [*LiMP*] — silakan sesuaikan nomor sitasi `[x]` dengan `DAFTAR PUSTAKA` Word.
> - **Sumber data aktual:** `HASIL_PENGUJIAN_PILAR3_WEBSOCKET.md` dan `ANALISIS_PERBANDINGAN_PILAR_3_WEBSOCKET.md`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

## 4.7 Pengujian dan Analisis Eliminasi HTTP Polling Menuju Full-Duplex WebSocket

### 4.7.1 Skenario dan Lingkungan Pengujian

Pengujian ini dilakukan untuk mengukur dampak penghapusan mekanisme *HTTP polling* berkala setiap 10 detik (`setInterval` pada `AuthenticatedLayout.vue`) dan menggantinya sepenuhnya dengan koneksi *Full-Duplex WebSocket* menggunakan Laravel Reverb dan Laravel Echo. Pada kondisi awal (*baseline*), browser pengguna mengirim permintaan HTTP berulang setiap 10 detik untuk mengecek notifikasi dan jumlah pesan *chat* baru, padahal koneksi WebSocket juga sudah aktif di latar belakang. Pada versi optimasi, seluruh pembaruan notifikasi dikirim langsung (*push*) melalui kanal `App.Models.User.{hash_id}` dan pembaruan *chat* melalui kanal `chat.{hash_id}` tanpa permintaan HTTP periodik.

Pengujian dilakukan dalam tiga bagian. Pertama, uji latensi pengiriman notifikasi sebanyak $n = 30$ sampel untuk membandingkan *HTTP Polling* 10 detik, *WebSocket Queued* (melalui antrean Redis ke Reverb), dan *WebSocket Direct* (`ShouldBroadcastNow`) mengacu pada Kurniawan dkk. (2025). Kedua, uji efisiensi ukuran paket jaringan (*wire PDU*) dan waktu tempuh pada 21 titik ukuran *payload* mulai dari `0 B` hingga `1.000 B` dengan kenaikan `50 B` ($n = 30$ per titik) mengacu pada Agyemang dkk. (2022). Ketiga, audit lalu lintas jaringan selama kondisi diam (*idle*) 5 menit (`300 detik`) untuk menghitung penghematan jumlah permintaan HTTP dan penggunaan *bandwidth*.

**Tabel 4.20 Spesifikasi Lingkungan dan Parameter Pengujian Pilar 3 (WebSocket)**

| Parameter | Keterangan |
| :--- | :--- |
| Lingkungan Sistem | Windows 11 localhost (`php artisan serve` vs Apache + Reverb + Redis) |
| Mekanisme Pembanding | `HTTP Polling` (10 detik) vs `Full-Duplex WebSocket` (Laravel Reverb / RFC 6455) |
| Uji Latensi | $n = 30$ sampel (Mean, SD, Min–Max, CI95, Mann-Whitney U, Cohen's $d$) |
| Uji Efisiensi PDU | 21 titik ukuran *payload* (`0 – 1.000 B`, langkah `50 B`, $n = 30$ per titik) |
| Uji Idle Bandwidth | Pengamatan jaringan HAR dan *frame* WebSocket selama 5 menit (`300 detik`) |

---

### 4.7.2 Hasil Pengujian

Hasil pengukuran latensi penerimaan notifikasi ($n = 30$) dibandingkan dengan acuan Kurniawan dkk. (2025) disajikan pada Tabel 4.21.

**Tabel 4.21 Hasil Uji Latensi Pengiriman Notifikasi ($n = 30$ Sampel)**

| Varian Sistem / Acuan | Mean (ms) | SD (ms) | Min – Max (ms) | Percepatan vs Polling |
| :--- | :---: | :---: | :---: | :---: |
| Baseline (`HTTP Polling` 10 detik) | 4.884,50 | 2.475,79 | 918 – 8.888 | 1× (Acuan awal) |
| Optimized (`WebSocket Queued` via Redis) | 36,70 | 16,81 | 14 – 63 | 133,09× (-99,25%) |
| Optimized (`WebSocket Direct`) | 14,23 | 9,08 | 5 – 31 | 343,17× (-99,71%) |
| Jurnal: Kurniawan dkk. (2025) — Reverb | 44,03 | 4,38 | 36 – 55 | 23–68× *(vs polling 1–3 detik)* |

Selanjutnya, perbandingan ukuran paket (*wire PDU*) dan penghematan *bandwidth* pada kondisi diam selama 5 menit ditampilkan pada Tabel 4.22.

**Tabel 4.22 Hasil Uji Efisiensi Paket (*Wire PDU*) dan Penghematan *Bandwidth Idle* 5 Menit**

| Metrik Uji | Baseline (`HTTP Polling`) | Optimized (`WebSocket Reverb`) | Penghematan / Efisiensi |
| :--- | :---: | :---: | :---: |
| Wire PDU pada `0 B` Payload | 542,1 B *(header HTTP)* | 146,0 B *(header WS 4 B + JSON)* | -73,07% ukuran paket |
| Wire PDU pada `1.000 B` Payload | 1.545,2 B | 1.146,1 B | -25,83% ukuran paket |
| Permintaan HTTP *Idle* (5 Menit) | 30 permintaan (6 req/menit) | 0 permintaan | -100,00% |
| Total *Bandwidth Idle* (5 Menit) | 197.130 B (39.426 B/menit) | 560 B *(20 Ping/Pong WS)* | -99,72% (352× lebih hemat) |

---

### 4.7.3 Pembahasan

Hasil pengujian pada Tabel 4.21 membuktikan bahwa penghapusan *HTTP polling* menuju *Full-Duplex WebSocket* menghasilkan penurunan latensi yang sangat besar. Pada *baseline*, pengguna rata-rata harus menunggu hampir 5 detik (4.884,50 ms) dengan sebaran waktu yang tidak menentu (SD 2.475,79 ms) karena bergantung pada kapan siklus *polling* 10 detik berikutnya berjalan. Setelah beralih ke WebSocket, notifikasi diterima dalam rata-rata **36,70 ms** pada mode antrean Redis (133,09 kali lebih cepat) dan hanya **14,23 ms** pada mode langsung (343,17 kali lebih cepat). Angka mode antrean ini sangat dekat dengan hasil pengujian lapangan pada penelitian Kurniawan dkk. (2025) yang juga menggunakan Laravel Reverb (44,03 ± 4,38 ms).

Dari sisi efisiensi jaringan (Tabel 4.22), WebSocket memangkas ukuran paket pengiriman dari 542,1 B menjadi 146,0 B pada *payload* kosong (-73,07%) karena tidak lagi membawa *header* teks HTTP/1.1 di setiap siklus. Pola persentase penghematan yang mengecil seiring bertambahnya ukuran *payload* (dari -73,07% pada `0 B` menjadi -25,83% pada `1.000 B`) juga sesuai dengan karakteristik protokol ringan pada studi Agyemang dkk. (2022). Keunggulan paling nyata terlihat pada kondisi diam selama 5 menit: penghapusan *polling* menurunkan trafik dari 197.130 B (30 permintaan HTTP penuh) menjadi hanya 560 B untuk menjaga koneksi *Ping/Pong* tetap hidup, atau **99,72% lebih hemat bandwidth** (352 kali lebih efisien). Jika terdapat 1.000 pengguna yang membuka halaman secara bersamaan dalam kondisi diam, hal ini mencegah sekitar 39,4 MB trafik sia-sia per menit ke server.

Secara keseluruhan, Pilar 3 menjadi pilar dengan tingkat kesesuaian tertinggi terhadap literatur acuan, yaitu **78,10%**. Keterbatasan yang masih tersisa adalah tidak adanya sinkronisasi otomatis apabila koneksi internet pengguna sempat terputus lalu tersambung kembali (*reconnect*), serta belum tersedianya indikator status koneksi *real-time* pada antarmuka. Oleh karena itu, disarankan untuk menambahkan mekanisme sinkronisasi satu kali (*catch-up sync*) tepat saat *event* `connected` aktif kembali agar tidak ada notifikasi yang terlewat tanpa harus kembali menggunakan *polling* berkala.