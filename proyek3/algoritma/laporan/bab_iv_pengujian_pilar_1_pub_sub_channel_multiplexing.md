# Panduan Penempatan pada Laporan Word (`Laporan_Proyek3_Faidil_Isa_R1.docx`)

> **Catatan sebelum menempel ke Word (bagian ini tidak ikut disalin):**
> - **Bab:** `BAB IV HASIL DAN PEMBAHASAN` (ditempatkan tepat setelah subbab `4.4 Pengujian dan Analisis Perankingan Multi-Kriteria dan Bayesian Rating`).
> - **Subbab:** `4.5 Pengujian dan Analisis Optimasi Publish–Subscribe (Channel Multiplexing)` *(sesuaikan nomor subbab dan nomor `Tabel 4.x` jika urutan di laporan Word berbeda)*.
> - **Jurnal acuan utama:** Twabi, Ding, & Kondo (2025) [*FrameMQ*] dan Motamedi & Villányi (2024) [*SGP*] — silakan sesuaikan nomor sitasi `[x]` dengan urutan di `DAFTAR PUSTAKA` Word.
> - **Sumber data aktual:** `HASIL_PENGUJIAN_PILAR1_PUBSUB.md` dan `ANALISIS_PERBANDINGAN_PILAR_1_PUBSUB.md`.
> - Salin naskah mulai tepat di bawah garis pemisah berikut.

---

## 4.5 Pengujian dan Analisis Optimasi Publish–Subscribe (Channel Multiplexing)

### 4.5.1 Skenario dan Lingkungan Pengujian

Pengujian ini dilakukan untuk mengevaluasi penyederhanaan arsitektur *Publish–Subscribe* pada halaman daftar pemesanan (`/bookings`) FindServices. Pada kondisi awal (*baseline*), setiap pengguna yang membuka halaman `/bookings` harus melakukan langganan (*subscription*) satu per satu untuk setiap data pemesanan yang dimiliki (`booking.{hash_id}`), sehingga jumlah permintaan otorisasi ke server bertambah secara linear mengikuti jumlah booking ($O(B)$). Pada versi optimasi, seluruh *event* status pemesanan digabungkan ke dalam satu kanal tunggal milik masing-masing pengguna (`user.{hash}.bookings`) sehingga kompleksitas *subscription* menjadi konstan ($O(1)$). Selain itu, skema pengenal kanal diseragamkan menggunakan `Hashids`, hasil otorisasi pada kanal `booking.{bookingHash}` diberi *cache* berdurasi 60 detik, serta pengiriman *event* `BookingStatusUpdated` dan `ReviewSubmitted` dipindahkan ke antrean asinkron (`ShouldBroadcast`).

Pengujian dibagi menjadi tiga skenario. Pertama (**Uji 1A**), pengukuran jumlah *subscription* ($N_{\text{sub}}$), ukuran *payload handshake*, dan waktu inisialisasi baik melalui antarmuka browser (`Playwright`, `B = 12` booking) maupun simulasi `k6` pada skala `B = 10`, `B = 50`, dan `B = 100`. Kedua (**Uji 1B**), pengukuran latensi transmisi ($L_{\text{trans}}$), latensi total ($L_{\text{total}}$), dan *jitter* dengan $n = 30$ sampel untuk menguji signifikansi statistik (uji Mann-Whitney U dan Cohen's $d$). Ketiga (**Uji 1C**), pengujian beban jenuh (*saturation load*) menggunakan `30` pengguna virtual (`VU`) yang masing-masing memiliki `B = 50` booking selama 45 detik untuk mengukur *throughput* ($L^*$), rata-rata latensi ($T$), dan *subscription throughput* ($P^* = L^* / T$). Rincian lingkungan pengujian tercantum pada Tabel 4.12.

**Tabel 4.12 Spesifikasi Lingkungan dan Parameter Pengujian Pilar 1 (Publish–Subscribe)**

| Parameter | Keterangan |
| :--- | :--- |
| Prosesor & Memori | Intel Core i9-11900H, 16 GB DDR4 |
| Sistem Operasi | Windows 11 (64-bit) |
| WebSocket Broker | Laravel Reverb (protokol Pusher JSON over TCP/WS) |
| Antrean & Worker | Redis lokal (Laragon) dengan 1 proses `php artisan queue:work redis` |
| Metode Pembanding | `Baseline` ($O(B)$, `ShouldBroadcastNow`) vs `Optimized` ($O(1)$, `ShouldBroadcast`) |
| Skenario Uji | Uji 1A (`Playwright` & `k6`), Uji 1B ($n=30$), Uji 1C (`30 VU`, `B=50`, 45 detik) |

---

### 4.5.2 Hasil Pengujian

Hasil perbandingan jumlah *subscription*, ukuran *payload handshake*, dan waktu inisialisasi pada Uji 1A disajikan pada Tabel 4.13.

**Tabel 4.13 Hasil Uji 1A: Jumlah Subscription, Payload Handshake, dan Waktu Inisialisasi**

| Skenario / Skala | Baseline ($O(B)$) | Optimized ($O(1)$) | Perubahan / Penghematan |
| :--- | :---: | :---: | :---: |
| UI `/bookings` (`Playwright`, `B = 12`) | 13 auth req / 13 frame WS<br>30,811 KB \| 2.834,66 ms | 4 auth req / 3 frame WS<br>9,257 KB \| 397,69 ms | -91,67% sub booking<br>-69,96% byte \| 7,13× lebih cepat |
| `k6` Skala `B = 10` | 10 sub \| 2,539 KB \| 671,60 ms | 1 sub \| 0,259 KB \| 226,60 ms | -90,00% sub \| -89,81% byte \| -66,26% waktu |
| `k6` Skala `B = 50` | 50 sub \| 12,695 KB \| 2.944,00 ms | 1 sub \| 0,259 KB \| 228,80 ms | -98,00% sub \| -97,96% byte \| -92,23% waktu |
| `k6` Skala `B = 100` | 100 sub \| 25,391 KB \| 5.979,00 ms | 1 sub \| 0,259 KB \| 217,20 ms | -99,00% sub \| -98,98% byte \| 27,5× lebih cepat |

Hasil pengukuran latensi transmisi, latensi total, dan kestabilan (*jitter*) pada Uji 1B ($n = 30$) dirangkum pada Tabel 4.14, sedangkan hasil pengujian beban jenuh Uji 1C (`30 VU`, `B = 50`, 45 detik) ditampilkan pada Tabel 4.15.

**Tabel 4.14 Hasil Uji 1B: Latensi Transmisi, Latensi Total, dan Jitter ($n = 30$)**

| Metrik | Baseline (Mean ± SD) | Optimized (Mean ± SD) | Perubahan | Uji Statistik |
| :--- | :---: | :---: | :---: | :--- |
| Latensi Transmisi ($L_{\text{trans}}$) | 280,80 ± 53,60 ms | 530,20 ± 30,06 ms | +249,40 ms (+88,82%) | $p = 3,01 \times 10^{-11}$, $d = -5,739$ |
| Latensi Total ($L_{\text{total}}$) | 935,27 ± 132,50 ms | 789,90 ± 31,28 ms | -145,37 ms (-15,54%) | $p = 8,42 \times 10^{-9}$, $d = 1,510$ |
| Jitter | 52,41 ± 63,36 ms | 31,17 ± 19,81 ms | -21,24 ms (-40,53%) | $p = 0,858$, $d = 0,453$ |

**Tabel 4.15 Hasil Uji 1C: Beban Jenuh dan Subscription Throughput (`30 VU`, `B = 50`, 45 Detik)**

| Metrik | Baseline ($O(B)$) | Optimized ($O(1)$) | Perubahan |
| :--- | :---: | :---: | :---: |
| Handshake 30 VU (`N_sub` / Payload / Waktu) | 1.500 sub \| 380,859 KB \| 40.223,83 ms | 30 sub \| 7,764 KB \| 487,13 ms | -98,00% sub \| 82,57× lebih cepat |
| Message Throughput ($L^*$) | 30,67 msgs/s | 30,67 msgs/s | 0,00% (100% terkirim) |
| Rata-Rata Latensi Beban ($T$) | 18,00 ms | 1.464,79 ms | +8.037,7% (lebih lambat) |
| Subscription Throughput ($P^* = L^* / T$) | 1.703,29 | 20,94 | -98,77% |

---

### 4.5.3 Pembahasan

Hasil Uji 1A pada Tabel 4.13 membuktikan bahwa penyederhanaan kanal menjadi $O(1)$ berhasil menghilangkan lonjakan permintaan otorisasi saat data pemesanan bertambah. Pada skala `B = 100`, waktu inisialisasi *baseline* membengkak hingga 5.979,00 ms dengan 100 permintaan *subscription*, sedangkan pada versi optimasi waktu inisialisasi tetap datar di kisaran 217,20–228,80 ms dengan hanya 1 kanal. Tren pengurangan *overhead* sesi ini sejalan dengan prinsip pengelompokan topik pada protokol *SGP* oleh Motamedi & Villányi (2024), yang memangkas ukuran paket hingga 80%. Bahkan pada kondisi 30 pengguna bersamaan (`Uji 1C`), total permintaan *handshake* turun drastis dari 1.500 permintaan (40,22 detik) menjadi hanya 30 permintaan (0,49 detik) atau 82,57 kali lebih cepat.

Pada Uji 1B (Tabel 4.14), terlihat bahwa latensi total ($L_{\text{total}}$) membaik sebesar 15,54% (dari 935,27 ms menjadi 789,90 ms) dan *jitter* menjadi lebih stabil sebesar 40,53%. Perbaikan ini terjadi karena permintaan HTTP `PATCH` tidak lagi menunggu proses pengiriman WebSocket selesai. Namun, latensi transmisi ($L_{\text{trans}}$) justru meningkat sebesar 249,40 ms (dari 280,80 ms menjadi 530,20 ms). Selain karena perubahan mekanisme dari pengiriman langsung (`ShouldBroadcastNow`) ke antrean asinkron (`ShouldBroadcast`) yang harus melewati antrean Redis dan satu proses *worker*, terdapat pula perbedaan pencatatan waktu: *payload baseline* belum menyertakan penanda waktu server (`server_sent_at`), sehingga pengukuran *baseline* dimulai dari sisi klien.

Sementara itu, pada Uji 1C (Tabel 4.15), nilai *subscription throughput* ($P^*$) turun tajam dari 1.703,29 menjadi 20,94. Kondisi ini berlawanan dengan temuan *SGP* yang melaporkan peningkatan hingga 5 kali lipat. Penyebab utamanya adalah arsitektur antrean tunggal pada lingkungan pengujian: setiap satu pembaruan status pemesanan pada versi optimasi memicu dua *job* asinkron sekaligus (`BookingStatusUpdated` dan `BookingStatusUpdatedNotification`), yang semuanya diproses secara bergantian oleh hanya satu proses `queue:work redis` di Windows. Ketika 30 pengguna mengirim pembaruan bersamaan, antrean menumpuk dan menaikkan latensi rata-rata ($T$) menjadi 1.464,79 ms.

Secara keseluruhan, dari sisi kesesuaian terhadap literatur (*SGP* dan *FrameMQ*), implementasi Pilar 1 berhasil mencapai tingkat kesesuaian **63,55%** (tinggi pada konsolidasi topik dan penghematan *handshake*, namun menurun pada *throughput* beban tinggi akibat antrean tunggal). Sebagai perbaikan di tahap produksi, *event* berbeban kecil seperti `BookingStatusUpdated` sebaiknya dikembalikan ke mode pengiriman langsung (`ShouldBroadcastNow`) atau dijalankan pada antrean khusus (*dedicated queue*) dengan beberapa *worker* paralel.