# Sistem Pendukung Keputusan (SPK) Pemeringkatan Penyewa Loyal — PT DID Grup Indonesia

Aplikasi **Sistem Pendukung Keputusan (SPK)** berbasis web menggunakan integrasi metode **Analytical Hierarchy Process (AHP)** dan **Technique for Order Preference by Similarity to Ideal Solution (TOPSIS)** untuk menentukan peringkat loyalitas penyewa sebagai dasar pemberian *reward* potongan harga dan penawaran kontrak jangka panjang pada **PT DID Grup Indonesia** (Surabaya).

- **Live Demo (Alwaysdata):** https://spkdidgrup.alwaysdata.net
- **Repository:** https://github.com/rurururu01/spk-did-grup

---

## Identitas Proyek (Kelompok 8 — Kelas E)

Program Studi Sistem Informasi, Fakultas Ilmu Komputer  
Universitas Pembangunan Nasional "Veteran" Jawa Timur — Tahun Akademik 2026/2027  
**Dosen Pengampu:** Mohammad Al Hafidz, S.Kom., M.Kom.

| No | Nama Anggota | NPM | Peran Utama |
| :-: | :--- | :--- | :--- |
| 1 | **Raka Hanasta Syahrafi** *(Ketua)* | `23082010199` | Koordinator proyek, pengumpulan & pembersihan data riil, wawancara pengelola |
| 2 | **Aditya Herumurti** | `23082010031` | Pembobotan AHP, pengujian konsistensi CR, serta verifikasi Excel (`Lampiran B`) |
| 3 | **Chelvin Bintang Samudera Haryanto** | `23082010194` | Perhitungan TOPSIS, analisis kontribusi kriteria, dan analisis sensitivitas Spearman |
| 4 | **Muhammad Irsyadul Ibad** | `23082010169` | Perancangan basis data (ERD), seeder data 6 bulan, dan layanan backend (`AhpTopsisService`) |
| 5 | **Muhammad Farell Altivan Ramadhan** | `23082010171` | Antarmuka Blade & Tailwind CSS, grafik Dashboard Chart.js, dan fitur cetak PDF/Excel |

---

## Ringkasan Studi Kasus & Metode MADM

- **Objek & Periode Data:** 653 transaksi riil sewa kendaraan periode **April – September 2026** pada **13 unit armada aktif** (`6` Toyota Innova Zenix Q, `1` Zenix G, `4` Innova Reborn, `2` Avanza Veloz) dengan total omzet **Rp 861.386.250** (`1.753` hari sewa) dan **99 penyewa unik bersih**, yang diseleksi menjadi **50 alternatif utama (`A1–A50`)**.
- **Kriteria Penilaian (100% Benefit):**

| Kode | Nama Kriteria | Atribut | Bobot AHP (`w`) | Persentase |
| :-: | :--- | :-: | :-: | :-: |
| `C1` | Total Pendapatan (Omzet) | Benefit | `0,401733` | `40,17%` |
| `C2` | Total Durasi Sewa (Hari) | Benefit | `0,244200` | `24,42%` |
| `C3` | Frekuensi Order | Benefit | `0,137330` | `13,73%` |
| `C4` | Kontinuitas Bulan Aktif (`1–6` bulan) | Benefit | `0,137330` | `13,73%` |
| `C5` | Indeks Kelas Armada (`1,00–4,00`) | Benefit | `0,079408` | `7,94%` |

- **Uji Konsistensi AHP:** `λmax = 5,033119`, `CI = 0,008280`, `RI = 1,12`, **`CR = 0,007393` (`≤ 0,10` — KONSISTEN)**.
- **Hasil Puncak TOPSIS (50 Alternatif):**
  - Peringkat `#1`: **`A1` — HERMAN CAKRA BETON** (`Vi = 0,832324`)
  - Peringkat `#50`: **`A49` — DIAN** (`Vi = 0,029160`)
- **Kebijakan Reward Berjenjang:**
  - **Tier 1 — VIP Utama (`#1 – #5`):** Potongan **Rp100.000/hari** (maks. 2 order terbaru) + prioritas penawaran kontrak jangka panjang.
  - **Tier 2 — Penyewa Loyal (`#6 – #15`):** Potongan **Rp50.000/hari** (maks. 2 order terbaru).
  - **Tier 3 — Reguler (`#16 – #50`):** Tarif standar normal tanpa potongan khusus.

---

## Fitur Utama Aplikasi

1. **Autentikasi Aman & RBAC 3 Peran** (`RoleMiddleware`):
   - Validasi email `@gmail.com`, *rate limiter* (5 percobaan/menit), CSRF protection, dan header *anti-cache*.
   - **Direktur** (`direktur`): Akses penuh termasuk ubah/reset matriks AHP, simulasi sensitivitas, manajemen pengguna (`/users`), dan pengesahan laporan.
   - **Admin** (`admin`): CRUD master armada, master penyewa, transaksi, impor CSV, serta kriteria (matriks AHP bersifat *read-only*).
   - **Marketing** (`marketing`): Akses *read-only* pada Dashboard, Insight, Hasil Ranking TOPSIS, dan Laporan resmi PDF/Excel sebagai referensi negosiasi penawaran.
2. **Dashboard KPI & 4-Level Drill-Down:**
   - Menampilkan metrik armada, kriteria, alternatif, transaksi, omzet, CR AHP, bobot tertinggi, alternatif terbaik, serta 4 grafik interaktif **Chart.js** dengan penelusuran dari level tier/bulan/kelas hingga rincian transaksi.
3. **Manajemen Data Master & Transaksi:**
   - CRUD 13 unit armada, penyewa (filter segmen B2C/B2B + fitur **Merge Alias/Typo**), dan pencatatan/impor CSV transaksi.
4. **Modul Pembobotan AHP (`/ahp`):**
   - Pengisian skala Saaty `1–9` segitiga atas dengan perhitungan kebalikan otomatis (*real-time*), matriks normalisasi, bobot prioritas, `WSV`, `CV`, `λmax`, `CI`, `RI`, dan `CR`, serta dukungan kriteria dinamis.
5. **Modul Perankingan TOPSIS Transparan (`/topsis`):**
   - Tab lengkap **Step 1** (Matriks Keputusan `X` & pembagi Euclidean), **Step 2** (Normalisasi `R`), **Step 3** (Matriks Terbobot `Y` & solusi ideal `A+/A−`), **Step 4** (Jarak `D+/D−`, skor `Vi`, dan Tier Reward), atau tampilkan semua tahap sekaligus.
   - **Simulasi Analisis Sensitivitas & Korelasi Spearman (`ρ`)** *real-time* (Skenario 1 `C1 +0,10`: `ρ = 0,9969`; Skenario 2 `C4 +0,10`: `ρ = 0,9844`).
   - **Tab Insight Keputusan Ranking & Asisten AI Hybrid:** Dekomposisi kontribusi `y1,j` juara `#1`, **Radar Kenaikan Tier** kandidat perbatasan (`#6–#8` & `#16–#18`), proyeksi dampak anggaran diskon 2 order, prioritas kontrak, serta Tanya AI (`Groq / Gemini` dengan fallback analitik lokal).
6. **Reporting Resmi (`/topsis/print` & `/topsis/export-excel`):**
   - Pratinjau cetak siap **PDF** dan ekspor **Excel-ready CSV (UTF-8 BOM)** dengan kop PT DID Grup Indonesia, waktu cetak WIB, dan identitas pengguna pencetak dinamis.

---

## Akun Uji Resmi (Demo)

| Peran | Nama / Jabatan | Email | Password |
| :--- | :--- | :--- | :--- |
| **Direktur Utama** *(Full Access)* | Ida Fitriyah | `direkturdid@gmail.com` | `direkturganteng123` |
| **Direktur Pemasaran** *(Full Access)* | Moh. Ambali | `pemasarandid@gmail.com` | `direkturganteng123` |
| **Admin Sistem** *(CRUD Data & Kriteria)* | Fitri | `admindid@gmail.com` | `adminganteng123` |
| **Marketing** *(Read-Only Referensi)* | Dodi Purnama | `marketingdid@gmail.com` | `marketing123` |

---

## Teknologi yang Digunakan

- **Backend:** PHP `^8.3` (lokal `8.3.33` / Alwaysdata `8.4.28`), Laravel Framework `^13.17` (`13.42.0`)
- **Database:** MySQL / MariaDB (`6` tabel inti relasional + `sessions`)
- **Frontend:** Laravel Blade, Tailwind CSS, Alpine.js 3, Chart.js 4.4.1
- **Asisten AI (Opsional):** Groq Cloud API (`openai/gpt-oss-120b`) / Gemini API dengan fallback lokal deterministik
- **Data & Lampiran:**
  - `database/seeders/data/transaksi_clean_did_grup.csv` (653 transaksi bersih)
  - `database/seeders/data/alternatif_clean_50_utama.csv` (50 alternatif utama Full-Benefit)
  - `docs/Lampiran_B_SPK_DID_Grup_50_Alternatif.xlsx` (workbook verifikasi Excel berformula aktif)

---

## Instalasi Lokal

```bash
git clone https://github.com/rurururu01/spk-did-grup.git
cd spk-did-grup
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database pada `.env` (dan isi `GEMINI_API_KEY` jika memakai Groq/Gemini), lalu jalankan migrasi, seeder, dan server:

```bash
php artisan migrate --seed
php artisan serve
```

### Pengujian & Verifikasi

```bash
php artisan test        # Pengujian keamanan, auth, dan RBAC 3 peran
php artisan spk:verify  # Verifikasi seeding, bobot AHP, ranking TOPSIS, dan 26 endpoint
```

---

## Pembaruan Deploy (Alwaysdata)

Server produksi pada **Alwaysdata** dilengkapi skrip [`deploy-alwaysdata.sh`](deploy-alwaysdata.sh). Setelah melakukan *push* pembaruan ke GitHub, jalankan di SSH server:

```bash
cd /home/spkdidgrup/spk-did-grup
git pull origin main
bash deploy-alwaysdata.sh
```
