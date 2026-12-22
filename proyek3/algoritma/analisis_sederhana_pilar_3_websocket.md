# Ringkasan Analisis Pilar 3: Eliminasi HTTP Polling Menuju Full-Duplex WebSocket

**Tujuan Utama:**

> Menghapus mekanisme *HTTP Polling* berkala (tiap 10 detik) dan menggantinya sepenuhnya dengan koneksi **Full-Duplex WebSocket** (Laravel Reverb + Echo) agar notifikasi terkirim secara *real-time* dan pemborosan *bandwidth* saat pengguna diam (*idle*) dapat ditekan semaksimal mungkin.

---

## 1. Apakah Tujuan Tercapai? (Jawaban Singkat)

* **TERCAPAI (Sangat Berhasil):** Pilar 3 ini adalah pilar dengan tingkat kesesuaian tertinggi terhadap jurnal acuan (**78,10%**).
* **LATENSI TURUN DRASTIS:** Waktu tunggu notifikasi terpangkas dari rata-rata **`4,88 detik`** (`4.884,50 ms`) di Baseline menjadi **`36,70 ms`** (lewat antrean Redis, **133× lebih cepat**) dan **`14,23 ms`** (langsung, **343× lebih cepat**).
* **HEMAT BANDWIDTH IDLE 99,72%:** Selama 5 menit diam (*idle*), permintaan HTTP berkala turun dari **`30 request`** (`197,13 KB`) menjadi **`0 request`** (hanya `560 B` sinyal *keep-alive* WebSocket — **352× lebih hemat**).
* **YANG BELUM IDEAL / TIDAK SESUAI EKSPEKTASI (Transparan):**
  1. **Ukuran paket masih lebih gemuk dari jurnal IoT:** Karena memakai format teks JSON bawaan Pusher (`~142 B`), ukuran minimum paket WebSocket kita (`146 B`) masih **2× lebih besar** dibanding protokol biner *LiMP* (`44–68 B`) di jurnal Agyemang.
  2. **Risiko notifikasi terlewat saat internet putus:** Karena polling 10 detik dihapus total, jika koneksi pengguna sempat putus lalu tersambung kembali (*reconnect*), notifikasi yang lewat tidak otomatis ditarik ulang tanpa *refresh* halaman.
  3. **Lingkungan uji masih *localhost*:** Belum diuji di jaringan seluler nyata (seperti jurnal Kurniawan) maupun diuji batas memori server untuk ratusan/ribuan koneksi WebSocket bersamaan.

---

## 2. Perbandingan Konsep: Baseline vs Implementasi vs Jurnal

| Aspek | Baseline (`main`) | Implementasi Optimized | Jurnal 1: *Kurniawan et al.* (2025) | Jurnal 2: *Agyemang et al.* (2022) — *LiMP* |
| :--- | :--- | :--- | :--- | :--- |
| **Cara Terima Notifikasi** | **HTTP Polling tiap 10 detik** (`setInterval` + `router.reload`) meski WebSocket Echo sebenarnya sudah terbuka (boros ganda). | **100% Push WebSocket Full-Duplex** via Laravel Reverb (`App.Models.User.{hash_id}` & `chat.{hash_id}`). | **Push WebSocket Laravel Reverb** (driver kirim data ke server, dashboard terima *real-time* via WebSocket). | **Protokol Biner Ringan (*LiMP*)** di atas TCP & UDP khusus untuk perangkat IoT. |
| **Format & Ukuran Header** | Header HTTP/1.1 penuh (`~542 B`) + JSON Inertia (`~6,5 KB` tiap 10 detik). | Header WebSocket (`4 B`) + metadata teks JSON Pusher (`~142 B`) di 1 koneksi persisten. | WebSocket Secure (`WSS`) + JSON standar Laravel Reverb. | Header biner tetap **`2-byte`** (*LiMP-TCP* `68 B`, *LiMP-UDP* `44 B`). |
| **Penanganan Saat Offline** | Polling terus menembak ulang tiap 10 detik secara paksa. | Auto-reconnect bawaan Echo, tapi belum ada penarikan ulang (*catch-up sync*) notifikasi yang terlewat. | Sama: mengakui belum ada fitur *offline-first* / antrean ulang saat sinyal seluler putus. | Memakai *Message ID 8-bit* & *ETag* untuk keandalan pertukaran pesan IoT. |
| **Lingkungan Pengujian** | Windows 11 *localhost* (`php artisan serve` + Reverb). | Windows 11 *localhost* (Apache + Reverb + Redis). | Android + GPS di lapangan (jaringan seluler nyata). | Perangkat ARM (Raspberry Pi, Jetson, iPhone) di LAN & *remote* **16 hops**. |

---

## 3. Perbandingan Hasil Pengujian (Dengan Transparansi)

### A. Hasil yang Berhasil & Sesuai Ekspektasi

| Pengujian | Baseline (HTTP Polling 10s) | Implementasi (WebSocket Reverb) | Peningkatan | Pembanding Jurnal |
| :--- | :---: | :---: | :---: | :--- |
| **Latensi Notifikasi ($n=30$)** | **`4.884,50 ms`** (`± 2.475 ms`) | **`36,70 ms`** (*queued*)<br>**`14,23 ms`** (*direct*) | **133× – 343× lebih cepat** | Sangat dekat dengan *Kurniawan et al.* (**`44,03 ms`**, percepatan 23–68× vs polling 1–3s). |
| **Request HTTP Idle (5 Menit)** | **`30` request** (`6 req/menit`) | **`0` request** | **-100%** (bebas polling) | Memenuhi tujuan eliminasi request berulang pada *Kurniawan et al.*. |
| **Bandwidth Idle (5 Menit)** | **`197.130 B`** (`~39,4 KB/menit`) | **`560 B`** (`112 B/menit`) | **-99,72%** (**352× lebih hemat**) | Menghemat `~39,4 MB/menit` untuk setiap 1.000 pengguna yang *idle*. |
| **Ukuran Paket (`0 B` Payload)** | `542,1 B` (header HTTP) | `146,0 B` (WS + JSON Pusher) | **-73,07%** lebih ramping | Searah dengan penghematan header *LiMP* (-16% TCP / -23% UDP). |
| **Ukuran Paket (`1000 B` Payload)** | `1.545,2 B` | `1.146,1 B` | **-25,83%** lebih ramping | Sesuai teori *Agyemang*: porsi hemat header mengecil saat isi pesan membesar. |
| **Kecepatan Kirim (`0–1000 B`)** | `161 – 190 ms` (HTTP RTT) | **`6,96 – 14,90 ms`** (WS delivery) | **10,8× – 23,1× lebih cepat** | Pengiriman lewat jalur WebSocket nyaris instan. |

### B. Hasil yang Belum Ideal / Kesenjangan (Transparan)

| Aspek / Metrik | Implementasi Kita | Jurnal Acuan / Target Ideal | Kesenjangan |
| :--- | :---: | :---: | :--- |
| **Ukuran Paket Minimum (`0 B`)** | `146,0 B` (teks JSON Pusher) | `68 B` (*LiMP-TCP*) / `44 B` (*LiMP-UDP*) | **>2× lebih besar** karena keterbatasan format teks WebSocket browser. |
| **Stabilitas Latensi (SD)** | `16,81 ms` (*queued*) / `9,08 ms` (*direct*) | `4,38 ms` (*Kurniawan et al.*) | Variasi latensi kita sedikit lebih lebar akibat jeda polling `queue:work` di Windows. |
| **Latensi End-to-End (E2E Trigger+WS)** | `159,7 – 245,8 ms` | `6,96 – 14,90 ms` (WS murni) | Mayoritas waktu E2E (`~150–230 ms`) habis di proses HTTP POST Laravel, bukan di WebSocket. |
| **Indikator Koneksi & Offline Sync** | Belum tersedia di UI / Echo | Ada badge *Real-time Connected* (*Kurniawan*) | Pengguna tidak tahu jika socket terputus & notifikasi saat *offline* bisa terlewat. |

---

## 4. Mengapa Ada Kesenjangan? (Penjelasan Sederhana)

1. **Keterbatasan Browser vs Protokol IoT (*Agyemang et al.*):**
   * Browser web tidak bisa menjalankan protokol biner mentah di atas UDP seperti *LiMP* atau *CoAP*. Aplikasi web wajib memakai standar WebSocket (TCP) dengan bungkus teks JSON Pusher (`~142 B`). Meski begitu, dibandingkan HTTP Polling (`542 B`), penghematannya sudah sangat besar (**-73%**).
2. **Kenapa Rasio Speedup Kita (133×–343×) Jauh Lebih Tinggi dari Jurnal Kurniawan (23×–68×)?**
   * Bukan karena server kita jauh lebih sakti, melainkan karena Baseline kita memakai jeda polling **10 detik** (rata-rata tunggu `4,88 detik`), sedangkan acuan di jurnal Kurniawan memakai jeda polling **1–3 detik**. Angka murni WebSocket kita (`36,70 ms`) sebenarnya sangat mirip dengan jurnal (`44,03 ms`).
3. **Kenapa Variasi Latensi (SD) Lebih Lebar di Mode *Queued*?**
   * Pada mode *queued*, pesan harus menunggu diambil oleh worker Redis di Windows (`~50 ms` *jitter window*), sehingga SD naik ke `16,81 ms`. Saat diubah ke pengiriman langsung (*direct*), SD langsung menyusut ke `9,08 ms`.

---

## 5. Kesimpulan & Posisi Terhadap Jurnal

Secara keseluruhan, implementasi Pilar 3 memiliki tingkat kesesuaian **~78,10% (Tinggi)** dengan jurnal acuan:
* **Sangat selaras dengan *Kurniawan et al.* (~92%)** karena sama-sama menggunakan Laravel + Laravel Reverb Full-Duplex WebSocket dengan hasil latensi yang hampir identik (`36,70 ms` vs `44,03 ms`).
* **Berbeda lapisan teknologi dengan *Agyemang et al.* (~39% di protokol, tapi searah di kurva efisiensi)** karena kita bekerja di level web (WebSocket JSON), bukan perangkat IoT biner (*LiMP*).

**Kesimpulan Jujur untuk Laporan:**
Menghapus *HTTP Polling* 10 detik dan beralih penuh ke **Full-Duplex WebSocket** adalah optimasi yang **terbukti paling bersih dan konsisten**, memangkas latensi hingga **133×–343×** dan menghemat *bandwidth idle* sebesar **99,72%**. Pekerjaan rumah yang tersisa hanyalah penanganan sinkronisasi saat koneksi putus (*reconnect*) dan uji beban memori untuk ratusan koneksi serentak.

---

## 6. Saran Perbaikan Singkat

1. **Tambahkan *Catch-Up Sync* Saat Reconnect:** Jalankan `router.reload({ only: ['auth'] })` **hanya satu kali saat event `connected` (reconnect)** terjadi, agar tidak ada notifikasi yang terlewat saat internet sempat putus tanpa perlu mengembalikan polling 10 detik.
2. **Tambahkan Indikator Status Koneksi di UI:** Tampilkan titik/badge kecil (hijau/merah) di navbar agar pengguna tahu status koneksi *real-time* mereka.
3. **Uji Skala Koneksi Simultan:** Lakukan pengujian beban memori Laravel Reverb untuk `200–500` koneksi WebSocket bersamaan di server Linux produksi.