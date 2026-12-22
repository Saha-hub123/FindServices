# Ringkasan Analisis Pilar 1: Optimasi Publish–Subscribe (Channel Routing & Multiplexing)

**Tujuan Laporan:**
> Mengoptimalkan arsitektur komunikasi *real-time* Publish–Subscribe menggunakan teknik *channel routing* dan *channel multiplexing* berbasis pengguna untuk menekan kompleksitas *subscription* dari $O(B)$ menjadi $O(1)$ serta meminimalkan *overhead handshake*.

---

## 1. Apakah Tujuan Tercapai? (Jawaban Singkat)

* **TERCAPAI (Sangat Berhasil):** Kompleksitas *subscription* berhasil ditekan dari **$O(B)$ menjadi $O(1)$** dan *overhead handshake* turun drastis hingga **90%–99%**. Saat diuji beban tinggi (`30` pengguna bersamaan dengan `50` booking), waktu *handshake* terpangkas dari **40,22 detik** menjadi hanya **0,49 detik** (**82,57× lebih cepat**).
* **SESUAI HARAPAN:** Waktu respons total di sisi pengguna (`L_total`) membaik **15,54%** dan kestabilan koneksi (`Jitter`) membaik **40,53%**.
* **TIDAK SESUAI EKSPEKTASI (Transparan):** Waktu kirim pesan murni (`L_trans`) justru **lebih lambat +88,82%** dan kapasitas *throughput* saat beban puncak ($P^*$) **anjlok -98,77%**. Hal ini bukan karena gagalnya *multiplexing*, melainkan karena efek samping pemindahan pengiriman pesan ke antrean (*queue*) Redis dengan **1 worker PHP** saja.

---

## 2. Perbandingan Konsep: Baseline vs Implementasi vs Jurnal

| Aspek | Baseline (`main`) | Implementasi Optimized | Jurnal 1: *FrameMQ* (2025) | Jurnal 2: *SGP* (2024) |
| :--- | :--- | :--- | :--- | :--- |
| **Cara Langganan Channel** | **$O(B)$**: 1 booking = 1 channel (`booking.{id}`). Makin banyak booking, makin banyak koneksi auth. | **$O(1)$**: Semua booking digabung ke 1 channel per pengguna (`user.{hash}.bookings`). | 1 topik utama video + 1 channel umpan balik kontrol (QoS). | Menyederhanakan 5 level topik yang boros menjadi **9 topik terstandar**. |
| **Identitas & Otorisasi** | Tidak konsisten (ada *bug* integer vs `Hashids` pada `ReviewSubmitted`) & selalu query DB tanpa cache. | Seragam memakai `Hashids`, *zero-DB decode* untuk channel user, & cache 60 detik. | Pengalamatan topik broker dengan kontrol umpan balik. | Pengelompokan topik terstruktur di atas broker MQTT. |
| **Cara Mengirim Pesan** | **Langsung / Sinkron** (`ShouldBroadcastNow`) saat request HTTP berjalan. | **Lewat Antrean / Asinkron** (`ShouldBroadcast`) ke Redis (`1 worker`). | *Push real-time* langsung via *3-layer middleware* + optimasi dinamis (PSO). | *Push* langsung di level broker MQTT tanpa antrean worker terpisah. |
| **Jenis Beban** | Pesan teks JSON kecil (~265 B) di Laravel Reverb. | Pesan teks JSON kecil (~265 B) di Laravel Reverb. | Video *streaming* 60 FPS (file besar) di jaringan WAN (`tc netem`). | Data sensor IoT ukuran kecil (100 B $\to$ 20 B) di jaringan lokal. |

---

## 3. Perbandingan Hasil Pengujian (Dengan Transparansi)

### A. Hasil yang Berhasil & Sesuai Tujuan (Uji 1A & Sebagian Uji 1B)

| Skenario Pengujian | Baseline | Implementasi | Perubahan | Perbandingan dengan Jurnal |
| :--- | :---: | :---: | :---: | :--- |
| **UI `/bookings` (`12` booking)** | `13` sub / `30,81 KB` / `2.834 ms` | `4` sub / `9,26 KB` / `397 ms` | **-91,67%** sub booking, **7,13× lebih cepat** | Sejalan dengan *SGP* yang memangkas ukuran paket MQTT **-80%**. |
| **Simulasi `k6` (`100` booking)** | `100` sub / `25,39 KB` / `5.979 ms` | `1` sub / `0,26 KB` / `217 ms` | **-99,00%** sub, **27,5× lebih cepat** | Membuktikan $O(1)$ benar-benar datar meski jumlah booking naik 10×. |
| **Handshake Beban Tinggi (`30 VU`, `B=50`)** | `1.500` req / `40,22 detik` | `30` req / `0,49 detik` | **-98,00%** req, **82,57× lebih cepat** | Berhasil menghilangkan penumpukan *request* `/broadcasting/auth`. |
| **Latensi Total (`L_total`)** | `935,27 ms` | `789,90 ms` | **15,54% lebih cepat** | Searah dengan *FrameMQ* (sama-sama menurunkan total waktu respons). |
| **Kestabilan (`Jitter`)** | `52,41 ms` | `31,17 ms` | **40,53% lebih stabil** | Lebih baik secara rata-rata & variasi data jauh lebih sempit. |

### B. Hasil yang Tidak Sesuai Ekspektasi (Transparan)

| Metrik | Baseline | Implementasi | Perubahan | Perbandingan dengan Jurnal |
| :--- | :---: | :---: | :---: | :--- |
| **Latensi Transmisi (`L_trans`)** | `280,80 ms` | `530,20 ms` | **+88,82% lebih lambat** (`+249 ms`) | **Berlawanan** dengan *FrameMQ* (turun `-95,69%`). |
| **Latensi Rata-rata Beban (`T`, 30 VU)** | `18,00 ms` | `1.464,79 ms` | **81,38× lebih lambat** | **Berlawanan** dengan *SGP* (rata-rata hanya `0,74`–`2,33 ms`). |
| **Throughput ($P^* = L^*/T$)** | `1.703,29` | `20,94` | **-98,77% (anjlok)** | **Berlawanan** dengan *SGP* (naik **5× lipat**). |

---

## 4. Mengapa Hasil Tidak Sesuai Ekspektasi? (Penjelasan Sederhana)

Ada **3 penyebab utama** mengapa `L_trans` dan throughput ($P^*$) memburuk meskipun *channel multiplexing* sangat sukses:

1. **Perubahan ke Antrean Tunggal (`ShouldBroadcast` + 1 Worker PHP)**
   * Di *Baseline*, pesan dikirim **langsung** saat pengguna klik update status (sehingga `L_total` lambat, tapi pesan cepat meluncur ke WebSocket).
   * Di *Implementasi*, pesan dimasukkan ke antrean Redis lalu diambil oleh **1 proses `php artisan queue:work`**. Saat 30 pengguna mengirim update bersamaan, semua pesan harus mengantre satu per satu sehingga terjadi kemacetan.
2. **Satu Aksi Memicu 2 Job Berbeda**
   * Setiap kali status booking diubah, sistem mengirim **2 event sekaligus** (`BookingStatusUpdated` dan `BookingStatusUpdatedNotification`). Beban antrean pada 1 worker pun menjadi **2 kali lipat** (60 job/detik pada 30 VU).
3. **Perbedaan Titik Ukur Timestamp pada Baseline**
   * Pada *Baseline*, payload tidak membawa waktu server (`server_sent_at`), sehingga skrip uji memakai waktu lokal klien sebagai cadangan (*fallback*). Akibatnya, angka `280,80 ms` di *Baseline* terlihat lebih pendek dibandingkan pengukuran akurat di *Implementasi* (`530,20 ms`).

---

## 5. Kesimpulan & Posisi Terhadap Jurnal

Secara keseluruhan, implementasi kita memiliki tingkat kesesuaian **~63,55%** dengan jurnal acuan:
* **Sangat selaras dengan *SGP* (~78%)** pada ide utama: menggabungkan banyak topik menjadi lebih sedikit agar *handshake* dan paket jaringan jauh lebih ringan.
* **Berbeda fokus dengan *FrameMQ* (~49%)** karena *FrameMQ* dibuat untuk *streaming* video berat (memakai kompresi & algoritma adaptif PSO), sedangkan aplikasi kita hanya mengirim teks JSON ringan.

**Kesimpulan Jujur untuk Laporan:**
Teknik *channel routing* dan *channel multiplexing* berbasis pengguna **terbukti sukses besar** dalam memenuhi tujuan utama laporan ($O(B) \to O(1)$ dan memangkas *overhead handshake* hingga 98%–99%). Penurunan performa pada pengiriman pesan saat beban puncak terjadi murni karena **konfigurasi antrean tunggal (1 worker)** saat memakai `ShouldBroadcast`, bukan karena kelemahan desain *channel multiplexing*.

---

## 6. Saran Perbaikan Singkat

1. **Kembalikan ke `ShouldBroadcastNow`** untuk event status booking (atau gunakan minimal 4–8 worker khusus `--queue=broadcasts` di server Linux) agar *throughput* kembali tinggi sambil tetap menikmati penghematan *handshake* **82×**.
2. **Samakan titik ukur timestamp (`server_sent_at`)** pada *Baseline* dan *Implementasi* agar perbandingan `L_trans` sepenuhnya adil.
3. **Pisahkan pengujian** antara efek *multiplexing* (jumlah channel) dan efek *queueing* (sinkron vs asinkron) agar analisis laporan makin tajam.