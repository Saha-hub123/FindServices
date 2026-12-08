# Glosarium Istilah & Panduan Memahami Hasil Pengujian Pilar 1 (Pub/Sub)

Dokumen ini berisi kamus istilah teknis, metrik performa, konsep statistik, serta panduan cara menjelaskan angka-angka pada **HASIL_PENGUJIAN_PILAR1_PUBSUB.md** (baik untuk penulisan laporan maupun presentasi/sidang).

---

## 1. Istilah Arsitektur & Protokol Realtime

* **Publish–Subscribe (Pub/Sub):** Pola komunikasi di mana pengirim pesan (*publisher*, yaitu server Laravel) mengirim event ke sebuah saluran (*channel*) tanpa perlu tahu siapa penerimanya, lalu penerima (*subscriber*, yaitu browser klien via Laravel Echo) menerima pesan dari channel yang mereka ikuti.
* **Channel Multiplexing:** Teknik menggabungkan banyak saluran terpisah (misalnya 1 channel per booking: `private-booking.{hash_id}`) menjadi **1 saluran terpusat per pengguna** (`private-user.{hash_id}.bookings`).
* **Kompleksitas $O(B) \to O(1)$:**
  * **$O(B)$ (Baseline):** Jumlah subscription bertambah secara linear mengikuti jumlah booking ($B$). Jika ada 100 booking, klien harus membuat 100 subscription.
  * **$O(1)$ (Optimized):** Jumlah subscription selalu konstan (**1 channel booking saja**) berapa pun jumlah booking yang dimiliki pengguna (10, 50, 100, atau lebih).
* **Laravel Reverb:** Server WebSocket resmi Laravel (berjalan di port `8080`) yang bertindak sebagai *broker* untuk meneruskan pesan realtime dari backend ke browser klien.
* **`POST /broadcasting/auth`:** Request HTTP yang dikirim browser ke Laravel setiap kali ingin bergabung ke *private channel*, bertujuan memverifikasi apakah pengguna berhak mengakses channel tersebut.
* **Frame `pusher:subscribe`:** Pesan WebSocket yang dikirim dari klien ke Reverb untuk mendaftarkan diri ke suatu channel (setelah lolos otorisasi `/broadcasting/auth`).
* **Frame `pusher_internal:subscription_succeeded`:** Pesan balasan (ACK) dari Reverb ke klien yang menandakan proses pendaftaran ke suatu channel telah berhasil.
* **`ShouldBroadcastNow` (Sinkron — Baseline):** Mode pengiriman event di mana Laravel langsung mengirim pesan ke Reverb di dalam proses HTTP yang sama. Kelebihannya: pesan cepat sampai ke Reverb; kekurangannya: memblokir respons HTTP pengguna jika trafik tinggi.
* **`ShouldBroadcast` (Asinkron — Optimized):** Mode pengiriman event di mana Laravel menitipkan event ke antrean (*message queue* Redis), lalu proses terpisah (`php artisan queue:work redis`) yang mengirimkannya ke Reverb.
* **Queueing Hop Delay:** Tambahan waktu tunggu karena pesan harus melewati tahapan antrean terlebih dahulu (`Laravel -> Redis -> Queue Worker -> Reverb -> Browser`), bukan langsung ke Reverb.

---

## 2. Istilah Metrik Pengujian (Uji 1A, 1B, 1C)

### A. Metrik Uji 1A (Skalabilitas & Handshake)
* **$B$ (Jumlah Booking Aktif):** Variabel skala pengujian yang merepresentasikan banyaknya booking milik pengguna (diuji pada UI $B = 12$ dan skala `k6` $B = 10, 50, 100$).
* **$N_{\text{sub}}$ (Jumlah Subscription):** Total channel yang harus didaftarkan oleh satu klien saat membuka halaman.
* **Overhead Handshake (Bytes / KB):** Total ukuran data jaringan yang dihabiskan hanya untuk proses "kenalan" awal (otorisasi HTTP + frame subscribe WebSocket) sebelum data bisnis apa pun dikirim.
* **Waktu Selesai Inisialisasi (`init_ws_ms`):** Durasi dari saat klien mulai mengirim `pusher:subscribe` pertama hingga seluruh channel mendapat balasan `subscription_succeeded`.

### B. Metrik Uji 1B (Latensi & Kestabilan 30 Sampel)
* **Warm-up (2 Sampel Pertama):** Pengiriman uji awal yang sengaja dibuang dari perhitungan agar kondisi sistem (koneksi Redis, OPcache PHP, dan soket WebSocket) sudah stabil terlebih dahulu.
* **$t_{\text{produce}}$:** Titik waktu (dalam milidetik) saat event mulai dipicu/diproduksi di server.
* **$t_{\text{consume}}$:** Titik waktu saat frame WebSocket `BookingStatusUpdated` diterima oleh browser klien.
* **$t_{\text{render}}$:** Titik waktu saat antarmuka (DOM Vue/Inertia) di browser selesai diperbarui dan terlihat oleh pengguna.
* **Transmission Latency ($L_{\text{trans}}$):** Waktu tempuh pesan dari server hingga diterima klien:
  $$L_{\text{trans}} = t_{\text{consume}} - t_{\text{produce}}$$
* **Total Latency ($L_{\text{total}}$):** Waktu total dari event dipicu hingga tampilan layar pengguna benar-benar berubah (mencakup $L_{\text{trans}}$ + waktu proses render UI):
  $$L_{\text{total}} = t_{\text{render}} - t_{\text{produce}}$$
* **Jitter ($J_i$ dan $\bar{J}$):** Ukuran **kestabilan** latensi antar-pesan yang berurutan. Dihitung dari selisih absolut latensi sampel saat ini dengan sampel sebelumnya:
  $$J_i = |L_i - L_{i-1}|$$
  Semakin kecil nilai rata-rata jitter ($\bar{J}$), semakin konsisten dan stabil performa sistem (tidak naik-turun drastis).

### C. Metrik Uji 1C (Beban Konkuren 30 VU)
* **VU (Virtual Users):** Pengguna virtual yang disimulasikan oleh `k6` untuk mengakses sistem secara bersamaan (pada Uji 1C digunakan 30 VU serentak).
* **Pesan Terdeliver per Detik ($L^*$):** Rata-rata jumlah pesan yang berhasil diterima oleh seluruh subscriber setiap detiknya ($\text{msgs/s}$). Dengan 30 VU dan 1 trigger/detik selama 45 detik, target idealnya sekitar $30\text{ msgs/s}$.
* **Rata-rata Latensi Beban ($T$):** Rata-rata waktu tempuh pengiriman pesan di bawah beban 30 VU secara bersamaan (dalam detik atau milidetik).
* **Subscription Throughput ($P^*$):** Metrik kapasitas efektif broker yang membandingkan kecepatan pengiriman pesan terhadap rata-rata latensinya:
  $$P^* = \frac{L^*}{T}$$
  Semakin besar $L^*$ dan semakin kecil $T$, semakin tinggi nilai $P^*$.

---

## 3. Istilah Statistik & Analisis Data

* **Mean (Rata-rata):** Nilai tengah aritmetika dari seluruh sampel (misalnya rata-rata dari 30 sampel latensi).
* **SD (Standar Deviasi):** Ukuran seberapa menyebar data dari nilai rata-ratanya. SD yang kecil (misal `31,28 ms` pada Optimized vs `132,50 ms` pada Baseline) menandakan performa jauh lebih konsisten dan dapat diprediksi.
* **$\text{CI}_{95\%}$ (Confidence Interval 95%):** Rentang keyakinan 95% di sekitar nilai rata-rata (misalnya `789,90 ± 11,68 ms`). Semakin sempit rentangnya, semakin presisi hasil pengukuran.
* **Uji Mann-Whitney U:** Uji statistik non-parametrik untuk membandingkan dua kelompok data (Baseline vs Optimized) ketika data tidak diasumsikan berdistribusi normal (sangat umum untuk data latensi jaringan).
* **$p$-value:** Nilai probabilitas untuk menentukan apakah perbedaan antara Baseline dan Optimized benar-benar nyata (signifikan) atau hanya kebetulan:
  * **$p < 0{,}05$:** Perbedaan **signifikan secara statistik** (contoh: $L_{\text{total}}$ memiliki $p = 8{,}42 \times 10^{-9}$).
  * **$p \ge 0{,}05$:** Perbedaan tidak signifikan secara statistik (contoh: Jitter $p = 0{,}858$, meski rata-rata dan SD-nya turun drastis).
* **Cohen's $d$ (Effect Size):** Ukuran seberapa **besar** dampak optimasi secara praktis (tidak hanya signifikan, tapi seberapa terasa bedanya):
  * $|d| \approx 0{,}2$: Efek kecil.
  * $|d| \approx 0{,}5$: Efek sedang.
  * $|d| \ge 0{,}8$: **Efek besar** (contoh: $L_{\text{total}}$ memiliki $d = 1{,}510$, artinya perbaikan sangat besar).
* **Speedup:** Faktor percepatan, dihitung dari $\frac{\text{Waktu Baseline}}{\text{Waktu Optimized}}$. Contoh: inisialisasi 30 VU turun dari `40,22 detik` ke `0,49 detik` $\rightarrow$ **82,57× speedup**.

---

## 4. Istilah Teknis & Catatan Eksperimen

* **Baseline (`main`) vs Optimized (`real-time_algoritm`):** Dua versi kode yang dibandingkan secara *apple-to-apple*. Baseline adalah kondisi awal sebelum optimasi; Optimized adalah kondisi setelah menerapkan ketiga pilar optimasi.
* **`used_server_sent_at`:** Penanda pada hasil JSON Playwright apakah titik awal ($t_{\text{produce}}$) diambil dari jam server (`true`) atau *fallback* jam browser saat mengirim request (`false`).
* **`http_status: 405` pada Uji 1B:** Kode *Method Not Allowed* yang muncul di log `fetch()` karena setelah `PATCH /bookings/{hash}/status` sukses dieksekusi oleh Laravel, server membalas `302 Redirect` ke halaman sebelumnya (`back()`), lalu `fetch()` mencoba mengikuti redirect tersebut tetap menggunakan metode `PATCH`. **Ini bukan kegagalan update**, karena status booking tetap berubah dan 30/30 event WebSocket tetap terkirim.
* **Seeder Idempotent:** Skrip pengisi data (`RealtimeBenchmarkSeeder`) yang aman dijalankan berulang kali karena selalu membersihkan data benchmark lama terlebih dahulu sehingga jumlah data uji selalu tepat 100.

---

## 5. Panduan Singkat Menjelaskan Hasil Pengujian (Siap Presentasi)

Jika Anda diminta menjelaskan hasil Pilar 1 secara ringkas atau menjawab pertanyaan kritis dari penguji, gunakan 3 poin utama berikut:

1. **Kemenangan Utama Pilar 1 ada di Efisiensi Handshake ($O(B) \to O(1)$):**
   * *Cara menjelaskan:* "Dengan Channel Multiplexing, jumlah request otorisasi dan subscription WebSocket berhasil ditekan hingga **98% ($B=50$) dan 99% ($B=100$)**. Saat 30 pengguna mengakses bersamaan, waktu siap koneksi (*handshake*) terpangkas drastis dari **40,22 detik** menjadi hanya **0,49 detik (82,57× lebih cepat)**."
2. **Kenapa $L_{\text{trans}}$ (Uji 1B) dan $T$ (Uji 1C) di Optimized Lebih Tinggi dari Baseline?**
   * *Cara menjelaskan:* "Hal ini terjadi karena pada branch Optimized kita sudah mengaktifkan **antrean asinkron Redis (`ShouldBroadcast`)** dengan **1 proses `queue:work` tunggal** yang memproses 2 job berurutan per trigger (Notifikasi + Update Booking), sedangkan Baseline masih memakai `ShouldBroadcastNow` (sinkron langsung). Jadi kenaikan $L_{\text{trans}}$ dan turunnya $P^*$ adalah *trade-off* dari arsitektur antrean tunggal, bukan kelemahan Channel Multiplexing. Jika ingin mempercepatnya di produksi, solusinya cukup menambah jumlah *queue worker* (misalnya dengan Supervisor/Horizon)."
3. **Kenapa $L_{\text{total}}$ dan Jitter di Optimized Tetap Lebih Unggul Meski $L_{\text{trans}}$ Lebih Tinggi?**
   * *Cara menjelaskan:* "Meskipun pesan WebSocket tiba sedikit lebih lambat di transport ($L_{\text{trans}}$), beban pemrosesan di browser jauh lebih ringan karena klien hanya mengelola **1 channel booking** (bukan belasan channel) dan bebas dari beban polling. Akibatnya, waktu total hingga layar benar-benar berubah ($L_{\text{total}}$) justru **15,54% lebih cepat** (`789,90 ms` vs `935,27 ms`, signifikan secara statistik $p < 0{,}001$, Cohen's $d = 1{,}510$) dan **40,53% lebih stabil** (Jitter turun dari `52,41 ms` ke `31,17 ms`)."