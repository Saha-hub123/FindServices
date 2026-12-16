# Implementasi & Metodologi Pengujian Haversine Formula + Bounding Box — FindServices

> **Branch:** `perankingan`  
> **Fokus:** Komputasi Jarak Spasial (*Haversine Formula*) & *Two-Stage Filter-and-Refine* (*Bounding Box Pre-Filtering*)  
> **Jurnal Acuan:**  
> 1. **Jovanović, V., Lazović, V., & Minić, N. (2015)** — *SQL Query Execution Time Between Two Singidunum University Locations* (`SYNTHESIS 2015`, [`624-628.pdf`](../../Proyek%203/Jurnal/Haversine%20&%20Bounding%20Box/624-628.pdf))  
> 2. **Pandey, V., van Renen, A., Kipf, A., & Kemper, A. (2021)** — *How Good Are Modern Spatial Libraries?* (`Data Science and Engineering`, [`s41019-020-00147-9.pdf`](../../Proyek%203/Jurnal/Haversine%20&%20Bounding%20Box/s41019-020-00147-9.pdf))

---

## 1. Kondisi Baseline & Celah yang Diperbaiki

Sebelum optimalisasi, filter lokasi di `MarketplaceController.php`:
1. Menggunakan rumus Great Circle berbasis `ACOS(...)` secara langsung pada **seluruh baris tabel `services`** (`Full Table Scan`) lalu menyaring dengan `HAVING distance <= $radius`.
2. Belum memiliki **Bounding Box Pre-Filtering** maupun *composite B-Tree index* pada kolom `(status, latitude, longitude)`, sehingga setiap request lokasi memaksa MySQL mengevaluasi fungsi trigonometri (`cos`, `sin`, `acos`, `radians`) di seluruh record tabel.
3. Belum melakukan *clamping* domain kosinus/radicand sehingga koordinat titik yang persis sama berpotensi menghasilkan kesalahan pembulatan *floating-point* (`ACOS(> 1.0)`).

---

## 2. Arsitektur Implementasi *Filter-and-Refine* di FindServices

Implementasi berada pada [ServiceRankingService.php](file:///c:/laragon/www/FindServices/app/Services/ServiceRankingService.php) (`applySpatialFilter`, `computeBoundingBox`, `haversineSqlExpression`) dan migrasi indeks [2026_12_16_000001_add_ranking_indexes_to_services_table.php](file:///c:/laragon/www/FindServices/database/migrations/2026_12_16_000001_add_ranking_indexes_to_services_table.php).

### 2.1 Tahap 1 — *Bounding Box Pre-Filtering* (Range Index Lookup)
Mengacu pada *Range Query* (Pandey dkk., 2021 Bagian 3.1) dan *Code 2/4* (Jovanović dkk., 2015 hlm. 627–628), sistem terlebih dahulu menghitung batas kotak persegi $(\text{lat}_{\min}, \text{lat}_{\max}, \text{lon}_{\min}, \text{lon}_{\max})$ di sekitar posisi pengguna $(\varphi_u, \lambda_u)$ dengan radius pencarian $r$ (km) dan jari-jari rata-rata bumi $R = 6.371\text{ km}$:

$$\Delta \text{lat} = \text{rad2deg}\left(\frac{r}{R}\right), \qquad \Delta \text{lon} = \text{rad2deg}\left(\frac{r}{R \cdot \max(\lvert \cos(\text{deg2rad}(\varphi_u)) \rvert,\; 0{,}0001)}\right)$$

Kueri SQL langsung memangkas baris di luar kotak melalui perbandingan B-Tree terindeks (`services_status_lat_lng_index` pada `['status', 'latitude', 'longitude']`):

```sql
WHERE services.status = 'active'
  AND services.latitude BETWEEN :min_lat AND :max_lat
  AND services.longitude BETWEEN :min_lng AND :max_lng
```

### 2.2 Tahap 2 — *Haversine Refinement* (Spherical Distance Query)
Mengacu pada Jovanović dkk. (2015, Persamaan 3 hlm. 626) yang terbukti lebih akurat di jarak perkotaan pendek dibanding *Great Circle* (`ACOS`) dan menghindari distorsi geometri planar (*Euclidean*) hingga `99,71%` pada lintang tinggi (Pandey dkk., 2021 Bagian 2.1–2.2), kandidat di dalam kotak dihitung jarak lingkar besar riilnya menggunakan **Haversine Formula**:

$$a = \sin^2\left(\frac{\varphi_s - \varphi_u}{2}\right) + \cos(\varphi_u) \cdot \cos(\varphi_s) \cdot \sin^2\left(\frac{\lambda_s - \lambda_u}{2}\right)$$

$$d = 2 R \cdot \arcsin\left(\sqrt{\text{clamp}(a,\; 0{,}0,\; 1{,}0)}\right)$$

* Radicand $a$ di-*clamp* pada `[0.0, 1.0]` menggunakan `CASE WHEN` sehingga titik identik ($d = 0\text{ km}$) aman dari error *domain* atau `NaN`.
* Baris di sudut kotak yang bernilai $d > r$ (**False Drops**, sekitar $1 - \frac{\pi}{4} \approx 21{,}5\%$ luas kotak atau rasio teoretis $\frac{4 - \pi}{\pi} \approx 0{,}273$) dibuang pada tahap penyaringan akhir (`HAVING distance <= r` di MySQL; `WHERE` numerik `<= (? + 0.0)` di SQLite test).
* Nilai jarak $d$ yang tervalidasi kemudian diteruskan ke modul perankingan ([proyek3/perangkingan](../perangkingan/IMPLEMENTASI_DAN_METODOLOGI_PERANKINGAN.md)) untuk menghitung skor kedekatan $S_{\text{jarak}} = \max(0, 1 - d / r)$.

---

## 3. Metodologi Pengujian Haversine & Bounding Box

Pengujian dipisahkan ke dalam PHPUnit Feature Test ([HaversineBoundingBoxTest.php](file:///c:/laragon/www/FindServices/tests/Feature/HaversineBoundingBoxTest.php)) dan command benchmark MySQL terisolasi ([EvaluateHaversineBoundingBox.php](file:///c:/laragon/www/FindServices/app/Console/Commands/EvaluateHaversineBoundingBox.php)):

1. **Uji Akurasi Geodesik (*Jovanović dkk., 2015 Sec. 4.1*):**
   Membandingkan hasil kueri SQL Haversine (`R = 6378 km` dan `R = 6371 km`) terhadap 6 pasangan koordinat uji asli di Belgrade (`Slavija`, `261 Kumodraška`, `32 Danijelova`, `7 Dušana Popovića`) beserta referensi Vincenty, plus uji titik identik `0,0 km`.
2. **Uji Distorsi Geometri Planar vs Bola (*Pandey dkk., 2021 Sec. 2.1–2.2*):**
   Menghitung persentase galat penggunaan jarak *Euclidean* datar pada koordinat GPS mentah dibanding Haversine di ekuator (Bandung/Jakarta) hingga lintang $60^\circ$ LU.
3. **Uji *Filter-and-Refine*: *False Drops Ratio* & *Pruning Efficiency* (*Pandey dkk., 2021 Sec. 7.1*):**
   Mengukur di tabel terisolasi `bench_spatial_services` ($N = 5.000$ dan $N = 50.000$ titik, radius $r \in \{1, 5, 10, 25\}\text{ km}$):
   $$\text{False Drop Ratio} = \frac{\text{False Drops}}{\text{Candidate Hits}}, \qquad \text{Pruning Efficiency} = \left(1 - \frac{\text{BBox Candidates}}{N}\right) \times 100\%$$
4. **Benchmark Waktu Eksekusi SQL & `EXPLAIN ANALYZE` (*Jovanović dkk., 2015 Code 1–4*):**
   Membandingkan 4 konfigurasi query MySQL (7 iterasi + 1 *warm-up*):
   * *Code 1:* Tanpa Bounding Box, tanpa index (`Full Table Scan`)
   * *Code 2 (No Index):* Bounding Box tanpa index B-Tree
   * *Code 2 + Index FindServices:* Bounding Box dengan `bench_status_lat_lng_idx`
   * *Code 4:* Stored Procedure + Bounding Box dengan index B-Tree.

### Cara Menjalankan Ulang Pengujian Spasial

```powershell
# 1. Unit & Feature Test Haversine + Bounding Box
php artisan test --filter=HaversineBoundingBoxTest

# 2. Benchmark MySQL Akurasi, False Drops & EXPLAIN ANALYZE (tabel bench_spatial_services otomatis dibersihkan)
php artisan spatial:evaluate
```
