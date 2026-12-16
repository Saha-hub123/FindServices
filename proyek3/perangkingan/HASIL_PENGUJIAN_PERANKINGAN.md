# Hasil Pengujian Algoritma Multi-Criteria Weighted Ranking — FindServices

> **Tanggal Pengujian:** 16 Desember 2026  
> **Branch:** `perankingan`  
> **Sumber Data Mentah:** [ranking_evaluation_results.json](./ranking_evaluation_results.json)  
> **Acuan Metodologi:** [IMPLEMENTASI_DAN_METODOLOGI_PERANKINGAN.md](./IMPLEMENTASI_DAN_METODOLOGI_PERANKINGAN.md)  
> *(Untuk hasil uji jarak Haversine & Bounding Box, lihat [HASIL_PENGUJIAN_HAVERSINE_BOUNDING_BOX.md](../haversine%20&%20bounding%20box/HASIL_PENGUJIAN_HAVERSINE_BOUNDING_BOX.md).)*

---

## 1. Ringkasan Validasi Unit, Database & UI Seeder

| Pemeriksaan | Lingkungan / Cakupan | Hasil Terverifikasi |
| :--- | :--- | :--- |
| **PHPUnit Test Suite** (`php artisan test`) | Seluruh unit + feature test termasuk `RankingAlgorithmTest` (7 test) | **133 passed (654 assertions)**, 2 pre-existing skipped |
| **Seeder Ulasan UI (`ReviewRatingSeeder`)** | Pengisian tabel `bookings` (`completed`) & `reviews` | **`790` reviews** dan **`1.147` bookings completed** tersedia di MySQL |
| **Dataset MySQL Aktif (`findservices`)** | Kondisi riil pasca-seed `ReviewRatingSeeder` | **119 jasa aktif**, **116 jasa berulasan**, prior global **$C = 4{,}7911$**, $m = 5$ |

### Hasil Uji Fungsional Controller pada MySQL Aktif (Pasca-Seed Ulasan)

| Skenario Uji | HTTP Status | Waktu Eksekusi (ms) | Jumlah Cocok | Layanan Peringkat #1 | Skor Akhir / Bayesian |
| :--- | :---: | :---: | :---: | :--- | :---: |
| Browse Umum (SAW Default) | `200` | `63,67` *(cold)* | `119` | Arsitek | `rank = 0,9640` / `bayes = 4,7003` |
| Search Teks (`"Website"`) + SAW | `200` | `13,69` | `23` | Jasa Optimasi Website | `rank = 0,8921` / `bayes = 4,9613` |
| Short Token (`"AC"`) + SAW | `200` | `14,68` | `4` | Service AC | `rank = 0,9218` / `bayes = 4,7997` |
| Geo Bounding Box + Haversine (`Jakarta 25km`) | `200` | `33,96` | `62` | Jasa Pembuatan Akun Alibaba Cloud Free \$450 1 Tahun | `rank = 0,8755` / `bayes = 4,9963` |
| Full 4-Kriteria (`"Website"` + `Jakarta 50km`) | `200` | `26,69` | `22` | Jasa Optimasi Website | `rank = 0,9010` / `bayes = 4,9613` |
| Sort Rating Bayesian + Filter `rating >= 4` | `200` | `15,48` | `112` | Jasa Pembuatan Akun Alibaba Cloud Free \$450 1 Tahun | `rank = 0,9028` / `bayes = 4,9963` |
| Dashboard Filter `popular` (`completed` only) | `200` | `10,69` | `119` | Arsitek | `bayes = 4,7003` |
| Dashboard Filter `rating` (Bayesian) | `200` | `7,71` | `119` | Jasa Pembuatan Akun Alibaba Cloud Free \$450 1 Tahun | `bayes = 4,9963` |

---

## 2. Hasil Evaluasi Kualitas & Akurasi Peringkat Multi-Kriteria (Narulita dkk., 2024 & IR Metrics)

Pengujian membandingkan 3 metode baseline sistem lama, metode **TOPSIS**, dan metode **SAW + Bayesian ($m = 5$)** pada 6 skenario kueri (*Teks+Lokasi*, *Teks*, *Lokasi*, dan *Browsing Umum*).

### 2.1 Ringkasan Rata-rata Metrik Keseluruhan (6 Skenario)

| Metode Perankingan | **NDCG@5** | **NDCG@10** | **Precision@5** | **Top-1 Accuracy** | **Spearman ($r_s$)** | **MSE Korelasi ($m_r$)** |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Baseline `latest()` *(urutan lama tanpa filter)* | `0,2471` | `0,6078` | `0,2000` | `0,00%` | `-0,4949` | `0,2384` |
| Baseline `distance ASC` *(lokasi lama)* | `0,6658` | `0,7861` | `0,6000` | `0,00%` | `0,4444` | `0,2521` |
| Baseline `rating_avg` mentah *(rating lama)* | `0,8300` | `0,8474` | `0,8000` | `0,00%` | `0,8121` | `0,1074` |
| TOPSIS Multi-Criteria *(pembanding Narulita 2024)* | `0,9518` | `0,9778` | `0,7333` | `83,33%` | `0,8101` | `0,1078` |
| **SAW + Bayesian ($m = 5$) [Implementasi Akhir]** | **`0,9848`** | **`0,9951`** | **`0,8000`** | **`83,33%`** | **`0,8626`** | **`0,0806`** |

> **Analisis Komparasi:**
> * **Dibanding Baseline `latest()`:** `NDCG@5` meningkat **+298,54%** (`0,2471` $\to$ `0,9848`) dan `Precision@5` naik **4× lipat** (`0,20` $\to$ `0,80`).
> * **Dibanding Baseline `distance ASC`:** `NDCG@5` meningkat **+47,91%** (`0,6658` $\to$ `0,9848`) dan Top-1 Accuracy meningkat dari **0% $\to$ 83,33%**.
> * **Dibanding TOPSIS:** Sejalan dengan temuan **Narulita dkk. (2024)**, **SAW** menghasilkan korelasi peringkat lebih tinggi (`0,8626` vs `0,8101`), `NDCG@5` lebih unggul (`0,9848` vs `0,9518`), serta galat **MSE korelasi $m_r$ lebih rendah 25,23%** (`0,0806` vs `0,1078`).

### 2.2 Rincian Per Skenario Kueri (`NDCG@5` dan `Spearman r_s`)

| Skenario Kueri | `latest()` *(NDCG@5 / $r_s$)* | `distance` *(NDCG@5 / $r_s$)* | `raw rating` *(NDCG@5 / $r_s$)* | `TOPSIS` *(NDCG@5 / $r_s$)* | **`SAW + Bayesian` *(NDCG@5 / $r_s$)*** |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Q1:** `"Servis AC"` + Radius 15 km | `0,2612` / `-0,5152` | `0,6832` / `0,3939` | `0,8318` / `0,8303` | `0,9723` / `0,7939` | **`0,9908`** / **`0,8545`** |
| **Q2:** `"Pembuatan Website"` + Radius 25 km | `0,2612` / `-0,5152` | `0,6832` / `0,3939` | `0,8318` / `0,8303` | `0,9723` / `0,7939` | **`0,9908`** / **`0,8545`** |
| **Q3:** `"Tukang Listrik"` (Teks saja) | `0,2343` / `-0,5152` | `0,6538` / `0,3939` | `0,8299` / `0,8303` | `0,9099` / `0,7818` | **`0,9761`** / **`0,8303`** |
| **Q4:** `"Cuci Sofa"` (Teks saja) | `0,2343` / `-0,5152` | `0,6538` / `0,3939` | `0,8299` / `0,8303` | `0,9099` / `0,7818` | **`0,9761`** / **`0,8303`** |
| **Q5:** Radius 10 km Terdekat (Lokasi saja) | `0,3110` / `-0,4303` | `0,7315` / `0,5636` | `0,8444` / `0,7697` | `0,9466` / `0,7818` | **`0,9751`** / **`0,9030`** |
| **Q6:** Browsing Katalog Umum | `0,1804` / `-0,4788` | `0,5892` / `0,5273` | `0,8121` / `0,7818` | `1,0000` / `0,9273` | **`1,0000`** / `0,9030` |

---

## 3. Hasil Evaluasi Keadilan & Mitigasi *Cold-Start* (Ma dkk., 2025)

### 3.1 Akurasi Estimasi Kualitas Fase *Cold-Start* ($t = 3$ ulasan awal)

| Kekuatan Prior ($m$) | MSE Estimasi ($t = 3$) | Selisih vs Baseline ($m = 0$) | Interpretasi |
| :---: | :---: | :---: | :--- |
| **`m = 0`** *(Sample mean eksisting)* | `0,1813` | — | Varians error tinggi saat ulasan masih sedikit (*noisy ratings*) |
| `m = 1` | `0,1444` | **-20,35%** | Pengurangan error besar pada prior minimal |
| `m = 3` | **`0,1436`** | **-20,79%** | Minimum MSE pada fase sangat awal ($t=3$) |
| **`m = 5`** *(Nilai produksi)* | **`0,1568`** | **-13,51%** | **Titik seimbang**: meredam bias *cold-start* tanpa terlalu kaku |
| `m = 10` | `0,1833` | `+1,10%` | Bias mulai mengimbangi penurunan varians |
| `m = 50` | `0,2313` | `+27,58%` | *Over-smoothing* — ulasan nyata lambat memengaruhi skor |
| `m = 100` | `0,2405` | `+32,65%` | Prior terlalu dominan (sesuai peringatan Ma dkk., 2025) |

### 3.2 Kurva Pareto *Producer Unfairness vs Consumer Regret* (Simulasi Pasar Responsif, 20 Ronde $\times$ 400 Langkah)

| Kekuatan Prior ($m$) | *Producer Unfairness* ($\sigma$ Selection Rate) | *Mean Total Regret* (Inefisiensi Konsumen) | Reduksi Unfairness vs $m=0$ |
| :---: | :---: | :---: | :---: |
| **`m = 0`** *(Sample mean)* | `0,3606` | `1,84` | — |
| `m = 1` | `0,3440` | `2,23` | `-4,60%` |
| **`m = 5`** *(Nilai produksi)* | **`0,3170`** | **`4,23`** | **`-12,09%`** |
| `m = 10` | `0,2766` | `5,11` | `-23,30%` |
| `m = 50` | `0,1989` | `20,80` | `-44,84%` *(regret melonjak 11,3×)* |
| `m = 100` | `0,1251` | `40,90` | `-65,31%` *(regret melonjak 22,2×)* |

### 3.3 Observasi Dataset Riil MySQL (`116` Jasa Berulasan)

* Pasca pengisian `ReviewRatingSeeder`, **Top-10** rating Bayesian ($m = 5$, $C = 4{,}7911$) pada dataset aktif memiliki rata-rata **`85,6` ulasan** (`0%` item $\le 3$ ulasan) dan peringkat #1 ditempati jasa mapan dengan **`274` ulasan** (bintang `5,0`), sedangkan kasus *cold-start* 1 ulasan bintang `5,0` otomatis ditarik ke nilai posterior di bawah layanan mapan berbintang tinggi.
* Hal ini diverifikasi juga di [RankingAlgorithmTest.php](file:///c:/laragon/www/FindServices/tests/Feature/RankingAlgorithmTest.php), di mana layanan mapan (**50 ulasan bintang `4,85`** $\to$ skor Bayesian `4,8136`) mengungguli layanan baru (**1 ulasan bintang `5,0`** $\to$ skor Bayesian `4,5417`).
