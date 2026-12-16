# Hasil Pengujian Algoritma Haversine & Bounding Box — FindServices

> **Tanggal Pengujian:** 16 Desember 2026  
> **Lingkungan MySQL:** MySQL `8.4.3` | PHP `8.3.37` | Radius Bumi FindServices `6.371 km`  
> **Sumber Data Mentah:** [haversine_evaluation_results.json](./haversine_evaluation_results.json)  
> **Acuan Metodologi:** [IMPLEMENTASI_DAN_METODOLOGI_HAVERSINE_BOUNDING_BOX.md](./IMPLEMENTASI_DAN_METODOLOGI_HAVERSINE_BOUNDING_BOX.md)

---

## 1. Validasi Fungsional & Unit Test Spasial

* **PHPUnit `HaversineBoundingBoxTest`:** **2 passed** — memverifikasi:
  1. Penyaringan 2 tahap membuang titik di luar radius (`118 km`), membuang **False Drop sudut kotak (`12,69 km > 10 km`)**, serta mengurutkan kandidat dalam radius (`0,0 km` untuk titik identik dan `3,34 km` untuk kandidat terdekat) tanpa error *domain* atau `NaN`.
  2. Kesesuaian rumus `2 * 6371 * asin(sqrt(...))` terhadap tolok ukur geodesik Jovanović dkk. (2015).

---

## 2. Uji Akurasi Geodesik (Replikasi 6 Titik Jovanović dkk., 2015)

| Pasangan Titik Uji (Belgrade) | Referensi Vincenty Jurnal (m) | Haversine di Jurnal (m) | SQL Haversine FindServices `R=6371 km` (m) | Selisih vs Haversine Jurnal (m) | Selisih vs Vincenty (%) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Ex 1:** Slavija $\leftrightarrow$ 261 Kumodraška | `5.359,439` | `5.359,086` | **`5.359,087`** | `0,001 m` | `0,007%` |
| **Ex 2:** Slavija $\leftrightarrow$ 32 Danijelova | `2.465,224` | `2.465,385` | **`2.465,385`** | `0,000 m` | `0,007%` |
| **Ex 3:** Slavija $\leftrightarrow$ 7 Dušana Popovića | `4.288,330` | `4.277,791` | **`4.277,792`** | `0,001 m` | `0,246%` |
| **Ex 4:** 32 Danijelova $\leftrightarrow$ 261 Kumodraška | `2.900,245` | `2.899,706` | **`2.899,705`** | `0,001 m` | `0,019%` |
| **Ex 5:** 32 Danijelova $\leftrightarrow$ 7 Dušana Popovića | `3.233,526` | `3.225,458` | **`3.225,458`** | `0,000 m` | `0,249%` |
| **Ex 6:** 261 Kumodraška $\leftrightarrow$ 7 Dušana Popovića | `3.863,032` | `3.862,879` | **`3.862,879`** | `0,000 m` | `0,004%` |
| **Uji Titik Identik (Bandung $\leftrightarrow$ Bandung)** | `0,000` | — | **`0,000` km** | Aman *(anti-NaN)* | `0,000%` |

> **Temuan Akurasi:** Implementasi SQL Haversine dengan `R = 6.371 km` cocok dengan angka tabel jurnal Jovanović dkk. (2015) hingga selisih maksimal **`1 milimeter` (`0,001 m`)** dan menjaga deviasi terhadap model ellipsoid Vincenty di bawah **`0,25%`** (jauh di bawah batas distorsi bola $0{,}56\%$ yang dinyatakan Pandey dkk., 2021).

---

## 3. Perbandingan Distorsi Geometri Planar (Euclidean) vs Haversine (Pandey dkk., 2021)

| Kasus Uji Koordinat ($\Delta = 0{,}09^\circ$) | Jarak Euclidean Datar ($\times 111{,}32$ km) | Haversine Permukaan Bola (km) | Galat / Distorsi Planar (%) |
| :--- | :---: | :---: | :---: |
| Bandung Timur–Barat ($\Delta \text{lon} = 0{,}09^\circ$) | `10,019 km` | `9,935 km` | `0,85%` |
| Jakarta Utara–Selatan ($\Delta \text{lat} = 0{,}09^\circ$) | `10,019 km` | `10,008 km` | `0,11%` |
| Lintang Tinggi $60^\circ$ LU (Oslo, $\Delta \text{lon} = 0{,}09^\circ$) | `10,019 km` | `5,017 km` | **`99,71%`** |

---

## 4. Efisiensi *Filter-and-Refine*: *Pruning* & *False Drops* (Pandey dkk., 2021)

Pengujian dijalankan pada tabel benchmark MySQL terisolasi `bench_spatial_services` ($N = 5.000$ dan $N = 50.000$ titik, pusat Bandung `-6.9175, 107.6191`):

### 4.1 Skala $N = 5.000$ Baris

| Radius ($r$) | Total Baris ($N$) | Lolos Bounding Box *(Tahap 1)* | Candidate Hits *(distance $\le r$)* | **False Drops** *(Sudut Kotak)* | **False Drop Ratio** | **Pruning Efficiency** |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `1 km` | `5.000` | `2` | `1` | `1` | `1,0000` | **`99,96%`** |
| `5 km` | `5.000` | `54` | `46` | `8` | `0,1739` | **`98,92%`** |
| `10 km` | `5.000` | `254` | `200` | `54` | `0,2700` | **`94,92%`** |
| `25 km` | `5.000` | `1.538` | `1.237` | `301` | `0,2433` | **`69,24%`** |

### 4.2 Skala $N = 50.000$ Baris

| Radius ($r$) | Total Baris ($N$) | Lolos Bounding Box *(Tahap 1)* | Candidate Hits *(distance $\le r$)* | **False Drops** *(Sudut Kotak)* | **False Drop Ratio** | **Pruning Efficiency** |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `1 km` | `50.000` | `16` | `14` | `2` | `0,1429` | **`99,97%`** |
| `5 km` | `50.000` | `690` | `543` | `147` | `0,2707` | **`98,62%`** |
| `10 km` | `50.000` | `2.548` | `2.017` | `531` | `0,2633` | **`94,90%`** |
| `25 km` | `50.000` | `15.404` | `12.540` | `2.864` | `0,2284` | **`69,19%`** |

> **Analisis False Drops:** Pada radius pencarian umum (`5–10 km`), *Bounding Box* langsung membuang **`94,90%–98,92%`** baris tabel sebelum fungsi trigonometri `asin/sin/cos` dijalankan, sedangkan rasio *false drops* (`0,2633–0,2707`) berada tepat di sekitar batas teoretis geometri lingkaran terhadap persegi pembatasnya ($\frac{4-\pi}{\pi} \approx 0{,}2732$).

---

## 5. Benchmark Kecepatan Eksekusi SQL & `EXPLAIN ANALYZE` (Jovanović dkk., 2015)

Pengujian radius default $r = 10\text{ km}$ (rata-rata dari 7 eksekusi setelah 1 *warm-up*):

| Skala Data | Konfigurasi Kueri SQL | Rata-rata Waktu (ms) | `EXPLAIN` Type / Key | `EXPLAIN` Est. Rows | *Actual Time & Rows* (`EXPLAIN ANALYZE`) | Peningkatan vs Baseline |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| **$N = 5.000$** | **Code 1 (Baseline):** Tanpa BBox, Tanpa Index | `4,529` | `ALL` / *(null)* | `5.000` | `3,61 ms` (`4.500` rows aktif discan) | — |
| **$N = 5.000$** | **Code 2 (No Index):** BBox Tanpa Index | `2,567` | — | — | — | `-43,32%` |
| **$N = 5.000$** | **Code 2 + Index FindServices (`BBox + B-Tree`)** | **`1,052`** | `range` / `bench_status_lat_lng_idx` | **`772`** | **`0,582 ms`** (`772` index rows) | **`4,31×` lebih cepat (`-76,77%`)** |
| **$N = 5.000$** | **Code 4:** Stored Procedure + BBox + Index | **`1,016`** | — | — | — | **`4,46×` lebih cepat (`-77,57%`)** |
| **$N = 50.000$** | **Code 1 (Baseline):** Tanpa BBox, Tanpa Index | `45,106` | `ALL` / *(null)* | `50.000` | `39,70 ms` (`45.000` rows aktif discan) | — |
| **$N = 50.000$** | **Code 2 (No Index):** BBox Tanpa Index | `20,231` | — | — | — | `-55,15%` |
| **$N = 50.000$** | **Code 2 + Index FindServices (`BBox + B-Tree`)** | **`8,252`** | `range` / `bench_status_lat_lng_idx` | **`14.390`** | **`7,03 ms`** (`7.816` index rows) | **`5,47×` lebih cepat (`-81,71%`)** |
| **$N = 50.000$** | **Code 4:** Stored Procedure + BBox + Index | `9,595` | — | — | — | `4,70×` lebih cepat (`-78,73%`) |

### Interpretasi Teknis

1. **Mengatasi Anomali Code 2 pada Jovanović dkk. (2015):** Dalam makalah aslinya, kueri *non-procedure* dengan *Bounding Box* (Code 2: `225 ms`) lebih lambat dari Code 1 tanpa index (`130 ms`). Pemasangan *composite B-Tree index* `(status, latitude, longitude)` pada MySQL 8 mengubah rencana eksekusi dari `ALL` (*full scan*) menjadi **`Covering index range scan` (`type = range`)** sehingga mempercepat eksekusi hingga **5,47× (`45,106 ms` $\to$ `8,252 ms`)** di $N = 50.000$ baris.
2. **Stored Procedure vs Prepared SQL Laravel:** Pada skala $N = 50.000$, *direct parameterized query* Laravel (`8,252 ms`) bersaing seimbang dan bahkan sedikit lebih cepat daripada `CALL Stored Procedure` (`9,595 ms`) pada konektor PDO/MySQL 8 karena overhead *procedure call* terhindari tanpa mengorbankan indeks B-Tree.
