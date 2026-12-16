# Implementasi & Metodologi Pengujian Multi-Criteria Weighted Ranking — FindServices

> **Branch:** `perankingan` (pasca-merge `adding_variables` + `fts_algorithm`)  
> **Fokus Evaluasi:** Kualitas, Relevansi & Keadilan Peringkat (*Ranking Quality, Relevance & Fairness*)  
> **Catatan Pemisahan Topik:** Implementasi & benchmark khusus komputasi jarak spasial (*Haversine & Bounding Box*) terdokumentasi terpisah di [proyek3/haversine & bounding box](../haversine%20&%20bounding%20box/IMPLEMENTASI_DAN_METODOLOGI_HAVERSINE_BOUNDING_BOX.md).

---

## 1. Hasil Audit Kode Pasca-Merge (`adding_variables` + `fts_algorithm`)

Sebelum optimasi perankingan diimplementasikan, kondisi kode pada branch `perankingan` telah menerima:
1. **`adding_variables` (`794d11c`):** Penambahan kolom `tags`, `coverage_radius_km`, `estimated_duration`, `total_completed_orders` (dijaga oleh `BookingController::updateStatus()`), `total_reviews` (dijaga oleh `ReviewObserver`), `users.working_hours`, serta data riil `ScrapedDataSeeder` (74 layanan hasil scraping).
2. **`fts_algorithm` (`b2baf50`):** Migrasi indeks `FULLTEXT` pada `(title, description)` serta `Service::scopeFullTextSearch()` yang menangani *Natural Language Mode* untuk token $\ge 3$ karakter dan *word-boundary* `REGEXP` untuk kata pendek ($< 3$ huruf seperti `AC`, `TV`, `WC`) serta menghasilkan `relevance_score`.

### Celah & Bug yang Ditemukan Sebelum Optimasi Perankingan

| File | Celah / Bug yang Ditemukan | Dampak | Perbaikan yang Diterapkan |
| :--- | :--- | :--- | :--- |
| `MarketplaceController.php` | Belum ada *Multi-Criteria Weighted Ranking* (hanya `distance ASC`, `relevance_score DESC`, atau `latest()`). | Jasa relevan atau berkualitas tinggi kalah dari jasa baru yang kurang relevan / kurang ulasan. | Integrasi `ServiceRankingService` berbasis **SAW + Bayesian Rating** serta kontrol `sort` di UI. |
| `MarketplaceController.php` | Filter `rating_avg` memakai *correlated subquery* `(SELECT AVG(rating) FROM reviews ...)` tanpa filter `deleted_at IS NULL`. | Lambat per baris dan berpotensi salah menghitung ulasan terhapus. | Memakai kolom terindeks `services.rating_avg` yang dijaga `ReviewObserver`. |
| `MarketplaceController.php` | `withAvg('reviews', 'rating')` selalu dijalankan tetapi tidak pernah dipakai di frontend. | Query ekstra mubazir pada setiap halaman. | Menghapus `withAvg` mubazir. |
| `DashboardController.php` | `topProviders` memakai `inRandomOrder()`; `popular` menghitung seluruh `bookings` termasuk `cancelled`; `rating` & `popularServices` memakai raw `rating_avg`. | Rekomendasi acak, pesanan batal ikut terhitung "laris", dan bias *cold-start* 1 ulasan bintang 5. | Ranking deterministik via agregat Bayesian + `total_completed_orders`; memakai `total_completed_orders` & `bayesian_score`. |
| `SearchController.php` & `Search/Index.vue` | Pencarian user memakai `orWhere('email', 'like', ...)` dan merender `user.email` ke publik. | Kebocoran privasi alamat email pengguna. | Hapus pencarian & tampilan `email`; batasi kolom publik user (`id`, `name`, `avatar`, `working_hours`). |

---

## 2. Arsitektur Algoritma & Landasan Jurnal Perankingan

Implementasi dipusatkan pada [ServiceRankingService.php](file:///c:/laragon/www/FindServices/app/Services/ServiceRankingService.php) bersama index `services_ranking_metrics_index` pada [2026_12_16_000001_add_ranking_indexes_to_services_table.php](file:///c:/laragon/www/FindServices/database/migrations/2026_12_16_000001_add_ranking_indexes_to_services_table.php).

### 2.1 *Bayesian / Prior-Weighted Rating* (Ma dkk., 2025 [`2207.04369v6.pdf`](../../Proyek%203/Jurnal/Perankingan/2207.04369v6.pdf))
Mengacu pada formulasi Appendix D Ma dkk. (2025):
$$q_i = \frac{v_i}{v_i + m} \cdot R_i + \frac{m}{v_i + m} \cdot C = \frac{v_i \cdot R_i + m \cdot C}{v_i + m}$$
* $v_i = \text{total\_reviews}_i$, $R_i = \text{rating\_avg}_i$.
* $m = 5$: kekuatan *prior* moderat ($\eta \in [1, 10]$ per temuan empiris Ma dkk. untuk menekan ketidakadilan *cold-start* & efek *rich-get-richer* tanpa menutupi performa nyata penyedia berpengalaman).
* $C$: rata-rata `rating_avg` **hanya dari layanan aktif dengan `total_reviews > 0`** (mencegah distorsi ke bawah oleh layanan baru berating `0`), *fallback* `4.0`.
* Normalisasi ke $[0, 1]$: $R_{\text{rating}, i} = q_i / 5{,}0$.

### 2.2 Normalisasi Kriteria & *Simple Additive Weighting (SAW)* (Narulita dkk., 2024 [`21.+NARULITA.pdf`](../../Proyek%203/Jurnal/Perankingan/21.+NARULITA.pdf); Cong dkk., 2009)
Seluruh kriteria dinormalisasi ke skala $[0, 1]$ (*benefit matrix*):
* **Relevansi Teks ($R_{\text{teks}, i}$):** `MIN(1.0, relevance_score_i / MAX(relevance_score))` menggunakan `Service::relevanceSqlExpression()`.
* **Kedekatan Spasial ($R_{\text{jarak}, i}$):** `MAX(0.0, 1.0 - (distance_i / radius_max))` menggunakan jarak Haversine yang disaring *Bounding Box*.
* **Reputasi Bayesian ($R_{\text{rating}, i}$):** `bayesian_score_i / 5.0`.
* **Popularitas Pengalaman ($R_{\text{pop}, i}$):** Data `total_completed_orders` memiliki distribusi *heavy-tailed* (`1` s.d. `3.807`, median `21`), sehingga dinormalisasi dengan skala logaritmik:
  $$R_{\text{pop}, i} = \frac{\ln(1 + \text{total\_completed\_orders}_i)}{\ln(1 + \max_k \text{total\_completed\_orders}_k)}$$

Skor preferensi akhir dihitung lewat penjumlahan terbobot linier $V_i = \sum_j W_j \cdot R_{ij}$ ($\sum W_j = 1{,}00$) dengan bobot adaptif sesuai konteks input:

| Skenario Input Marketplace | $W_{\text{teks}}$ | $W_{\text{jarak}}$ | $W_{\text{rating}}$ *(Bayes)* | $W_{\text{pop}}$ *(Orders)* | Total Bobot |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Lengkap (Teks + Lokasi)** | `0,35` | `0,30` | `0,20` | `0,15` | `1,00` |
| **Kata Kunci Saja** | `0,50` | — | `0,30` | `0,20` | `1,00` |
| **Lokasi / Radius Saja** | — | `0,45` | `0,35` | `0,20` | `1,00` |
| **Browsing Umum** | — | — | `0,60` | `0,40` | `1,00` |

Opsi pengurutan pada UI ([Marketplace/Index.vue](file:///c:/laragon/www/FindServices/resources/js/Pages/Marketplace/Index.vue)): **Rekomendasi Terbaik (`recommended`)**, **Terdekat (`nearest`)**, **Rating Tertinggi (`rating`)**, **Paling Laris (`popular`)**, **Harga Termurah (`price_asc`)**, dan **Terbaru (`latest`)**.

---

## 3. Seeder Data Rating & Ulasan (`ReviewRatingSeeder`)

Karena sebelumnya tabel `reviews` hanya memiliki `1` baris (layanan dari `ScrapedDataSeeder` hanya mengisi kolom agregat tanpa baris `reviews`), telah ditambahkan seeder idempotent [ReviewRatingSeeder.php](file:///c:/laragon/www/FindServices/database/seeders/ReviewRatingSeeder.php) yang mengisi:
* `bookings` (`status = 'completed'`, `payment_status = 'paid'`) dan `reviews` (`rating` $1\text{–}5$ bintang, komentar realistis bahasa Indonesia, serta `provider_reply` contoh).
* Layanan lokal mendapatkan profil ulasan bervariasi (kasus *cold-start* 1 ulasan bintang 5, layanan mapan 15–20 ulasan, serta rating 2–4 bintang) lengkap dengan sinkronisasi `rating_avg`, `total_reviews`, dan `total_completed_orders`; layanan hasil `ScrapedDataSeeder` diisi hingga 8 sampel ulasan riil agar halaman Detail Jasa tampil penuh di browser tanpa merusak angka historisnya.

---

## 4. Metodologi Pengujian Kualitas, Relevansi & Keadilan Peringkat

Pengujian dijalankan melalui [RankingAlgorithmTest.php](file:///c:/laragon/www/FindServices/tests/Feature/RankingAlgorithmTest.php) dan command evaluasi [EvaluateRankingQuality.php](file:///c:/laragon/www/FindServices/app/Console/Commands/EvaluateRankingQuality.php):
1. **Validasi MySQL Aktif (`119` jasa aktif, `790` reviews):** Mengecek respons seluruh mode `MarketplaceController` dan `DashboardController`.
2. **Evaluasi Keadilan & Mitigasi *Cold-Start* (*Ma dkk., 2025*):** Mengukur *Cold-Start MSE* ($t=3$) dan kurva Pareto *Producer Unfairness ($\sigma$ Selection Rate) vs Consumer Regret* untuk $m \in \{0, 1, 5, 10, 50, 100\}$.
3. **Evaluasi Akurasi & Kualitas Urutan Multi-Kriteria (*Narulita dkk., 2024 & IR Metrics*):** Membandingkan 5 metode (`latest()`, `distance ASC`, `raw rating`, `TOPSIS`, dan `SAW + Bayesian`) pada 6 skenario kueri memakai metrik **NDCG@5**, **NDCG@10**, **Precision@5**, **Top-1 Accuracy (%)**, **Spearman Rank Correlation ($r_s$)**, dan **Correlation MSE ($m_r = \frac{1 - r_s^2}{\sqrt{n}}$)** (Narulita dkk., 2024 Persamaan 9–12).

```powershell
# Jalankan seeder ulasan (idempotent)
php artisan db:seed --class=ReviewRatingSeeder

# Jalankan test perankingan & evaluasi kualitas/keadilan
php artisan test --filter=RankingAlgorithmTest
php artisan ranking:evaluate
```
