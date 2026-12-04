# **LAPORAN FINAL PROJECT**

# **MATA KULIAH SISTEM PENDUKUNG KEPUTUSAN**

## **IMPLEMENTASI MULTI-ATTRIBUTE DECISION MAKING (MADM) DALAM PENGEMBANGAN APLIKASI SISTEM PENDUKUNG KEPUTUSAN BERBASIS WEB**

**Studi Kasus: Pemeringkatan Penyewa Loyal untuk Pemberian Reward dan Penawaran Kontrak pada PT DID Grup Indonesia Menggunakan Metode AHP dan TOPSIS**

[SISIPKAN LOGO UPN "VETERAN" JAWA TIMUR]

**Disusun oleh: Kelompok 8 – Kelas E**

| No | Nama Lengkap Anggota | NPM |
| :---- | :---- | :---- |
| 1 | Raka Hanasta Syahrafi (Ketua) | 23082010199 |
| 2 | Aditya Herumurti | 23082010031 |
| 3 | Chelvin Bintang Samudera Haryanto | 23082010194 |
| 4 | Muhammad Irsyadul Ibad | 23082010169 |
| 5 | Muhammad Farell Altivan Ramadhan | 23082010171 |

**Dosen Pengampu:** Mohammad Al Hafidz, S.Kom., M.Kom.  
PROGRAM STUDI SISTEM INFORMASI — FAKULTAS ILMU KOMPUTER  
UNIVERSITAS PEMBANGUNAN NASIONAL "VETERAN" JAWA TIMUR — SURABAYA  
TAHUN AKADEMIK 2026/2027

# **HALAMAN IDENTITAS KELOMPOK**

## **A. Identitas Proyek**

| Data | Keterangan |
| :---- | :---- |
| Nama/Nomor Kelompok | Kelompok 8 |
| Kelas | E |
| Mata Kuliah | Sistem Pendukung Keputusan (SPK) |
| Dosen Pengampu | Mohammad Al Hafidz, S.Kom., M.Kom. |
| Studi Kasus | Pemeringkatan Penyewa Loyal untuk Pemberian Reward dan Penawaran Kontrak pada PT DID Grup Indonesia |
| Metode | AHP (pembobotan kriteria) dan TOPSIS (pemeringkatan alternatif) |
| Jumlah Kriteria / Alternatif | 5 kriteria (100% Benefit); 50 alternatif utama (A1–A50) dari 99 penyewa unik bersih |
| Periode Data Transaksi | 6 Bulan (April 2026 – September 2026; total 653 transaksi riil) |
| Tautan Aplikasi dan Akun Uji | http://127.0.0.1:8000 ; admindid@gmail.com / adminganteng123 |
| Tautan Repository | [Repository SPK DID Grup](https://github.com/rurururu01/spk-did-grup.git) |

## **B. Anggota Kelompok dan Pembagian Tugas**

| No | Nama Anggota | NPM | Pembagian Tugas |
| :---- | :---- | :---- | :---- |
| 1 | Raka Hanasta Syahrafi (Ketua) | 23082010199 | Koordinator proyek, pengumpulan dan pembersihan data riil PT DID Grup Indonesia, wawancara pengelola, serta penyusunan Bab I–II |
| 2 | Aditya Herumurti | 23082010031 | Perhitungan pembobotan AHP, pengujian konsistensi CR, serta penyusunan dan verifikasi Microsoft Excel (Lampiran B) |
| 3 | Chelvin Bintang Samudera Haryanto | 23082010194 | Perhitungan metode TOPSIS, analisis kontribusi kriteria, analisis sensitivitas Spearman, dan penyusunan Bab IV & VI |
| 4 | Muhammad Irsyadul Ibad | 23082010169 | Perancangan basis data (ERD), migrasi, seeder data 6 bulan, serta pengembangan backend Laravel (SpkDataService & AhpTopsisService) |
| 5 | Muhammad Farell Altivan Ramadhan | 23082010171 | Pengembangan antarmuka Blade & Tailwind CSS, visualisasi dashboard Chart.js, fitur cetak PDF/Excel, serta dokumentasi Bab V |

# **DAFTAR ISI**

* HALAMAN IDENTITAS KELOMPOK
* BAB I PENDAHULUAN (1.1 Latar Belakang; 1.2 Rumusan Masalah; 1.3 Tujuan; 1.4 Manfaat; 1.5 Ruang Lingkup dan Batasan)
* BAB II PROFIL ORGANISASI DAN ANALISIS PERMASALAHAN (2.1 Profil; 2.2 Proses As-Is; 2.3 User Analysis; 2.4 Analisis Masalah; 2.5 Solusi To-Be; 2.6 Kebutuhan Sistem)
* BAB III LANDASAN TEORI DAN PENELITIAN TERDAHULU (3.1 SPK; 3.2 MADM; 3.3 AHP; 3.4 TOPSIS; 3.5 Penelitian Terdahulu & Research Gap; 3.6 Kerangka Pemikiran)
* BAB IV ANALISIS DAN IMPLEMENTASI METODE MADM (4.1 Kriteria; 4.2 Skala; 4.3 50 Alternatif; 4.4 Matriks Keputusan; 4.5 AHP; 4.6 TOPSIS; 4.7 Integrasi)
* BAB V PERANCANGAN DAN PENGEMBANGAN SISTEM SPK (5.1 Arsitektur; 5.2 Teknologi; 5.3 Database; 5.4 Fungsional; 5.5–5.9 Implementasi Modul & Reporting)
* BAB VI EVALUASI HASIL KEPUTUSAN DAN PENGUJIAN (6.1 Pemeringkatan; 6.2 Kontribusi; 6.3 Sensitivitas; 6.4 Verifikasi Excel; 6.5 Kelayakan Rekomendasi)
* BAB VII PENUTUP (7.1 Kesimpulan; 7.2 Saran)
* DAFTAR PUSTAKA
* LAMPIRAN (Lampiran A, Lampiran B, Lampiran C)

# **BAB I PENDAHULUAN**

## **1.1 Latar Belakang**

PT DID Grup Indonesia merupakan perusahaan yang bergerak di bidang jasa transportasi dan penyewaan kendaraan (rental mobil) yang baru didirikan pada 2 Oktober 2025 dan telah beroperasi selama sekitar satu tahun di kawasan Gunung Anyar Emas XV Blok BB-6, Surabaya, Jawa Timur. Dalam menjalankan kegiatan operasionalnya, perusahaan mengelola 13 unit armada kendaraan aktif yang terbagi ke dalam empat kelas unit, yakni 6 unit Toyota Innova Zenix Q, 1 unit Toyota Innova Zenix G, 4 unit Toyota Innova Reborn, dan 2 unit Toyota Avanza Veloz. Layanan penyewaan tersebut melayani dua segmen pelanggan utama, yaitu segmen perorangan serta segmen perusahaan, instansi, dan agen rekanan, dengan penerapan dua struktur tarif operasional yang dibedakan bagi pelanggan akhir (end user) dan mitra rekanan.

Dalam operasional harian, pemesanan reguler yang telah terkonfirmasi tetap dilayani secara profesional berdasarkan prinsip urutan kedatangan pesanan (first-come, first-served). Namun, di tingkat manajerial, PT DID Grup Indonesia menghadapi permasalahan pengambilan keputusan berkala setiap periode enam bulan, yaitu menentukan pemeringkatan penyewa paling loyal yang layak menerima program apresiasi (reward) berupa potongan harga sewa sebesar Rp100.000/hari (Tier 1) maupun Rp50.000/hari (Tier 2) untuk maksimal 2 kali order terbaru, serta penawaran kontrak penyewaan jangka panjang. Program retensi ini sangat krusial mengingat perusahaan masih berada pada tahap awal pertumbuhan dengan kapasitas armada terbatas pada 13 unit, sehingga manajemen perlu memastikan program diskon dan kontrak tepat sasaran kepada pelanggan dengan kontribusi tertinggi.

Berdasarkan hasil observasi lapangan, wawancara dengan pengelola perusahaan, serta analisis dokumen pembukuan penjualan PT DID Grup Indonesia, proses penentuan penyewa loyal untuk pemberian reward berupa diskon atau potongan harga saat ini masih dilakukan secara manual, sewaktu-waktu tanpa jadwal pasti, dan subjektif melalui komunikasi lisan maupun chat tanpa didukung instrumen penilaian yang terstandar dan terdokumentasi. Kondisi tersebut disebabkan oleh belum tersedianya sistem evaluasi kinerja transaksi penyewa yang terintegrasi, ditambah pencatatan administrasi yang masih mengandalkan lembar kerja Microsoft Excel manual sehingga sempat memunculkan duplikasi data dan kesalahan penulisan (typo) nama pelanggan. Dampak dari belum adanya pemeringkatan yang objektif adalah pemberian diskon dan potongan harga berisiko tidak tepat sasaran; di lapangan masih ditemukan beberapa pelanggan rekanan yang telah memperoleh tarif murah meskipun tingkat loyalitas dan kontribusi transaksinya belum terukur secara menyeluruh, sedangkan penyewa lain yang berkontribusi besar belum tentu mendapatkan apresiasi yang sepadan. Permasalahan ini dibuktikan secara empiris melalui analisis dokumen resmi rekapan penjualan per unit PT DID Grup Indonesia selama enam bulan (periode April hingga September 2026), yang mencatat sebanyak 653 transaksi order (rata-rata sekitar 109 order per bulan) dengan total 1.753 hari sewa dan total omzet mencapai Rp 861.386.250 yang dilayani oleh 13 unit armada, serta menghasilkan 99 entitas penyewa unik bersih setelah pembersihan data—terdiri atas 81 penyewa perorangan (508 order; 1.273 hari sewa; omzet Rp 643.312.750 atau 74,68%) dan 18 penyewa perusahaan/instansi/agen (145 order; 480 hari sewa; omzet Rp 218.073.500 atau 25,32%).

Menentukan urutan penyewa terbaik dari puluhan pelanggan tersebut menjadi pekerjaan yang kompleks karena karakteristik pola sewa antar-pelanggan sangat beragam. Seluruh segmen perorangan maupun perusahaan digabungkan ke dalam satu matriks evaluasi utama karena keduanya memanfaatkan 13 unit armada yang sama dan jumlah entitas perusahaan hanya 18 penyewa. Dari 99 penyewa unik bersih tersebut, dipilih 50 penyewa utama (A1 sampai A50) sebagai alternatif evaluasi yang memiliki rentang nilai transaksi sangat kontras, mulai dari omzet Rp 3.575.000 hingga Rp 88.246.000 serta durasi 5 hari hingga 156 hari. Selain itu, penilaian harus menyeimbangkan lima kriteria yang berbeda sifat dan satuannya: penyewa kontrak jangka panjang umumnya unggul pada total durasi sewa tetapi berfrekuensi order rendah, sedangkan penyewa atau rekanan harian memiliki frekuensi order dan kontinuitas bulan aktif sangat tinggi namun durasi per transaksi lebih singkat.

Menghadapi volume data transaksi yang besar dan keragaman dimensi penilaian tersebut, PT DID Grup Indonesia memerlukan dukungan Sistem Pendukung Keputusan (SPK) berbasis web yang mampu mengolah rekapan transaksi historis menjadi peringkat loyalitas yang objektif, transparan, dan dapat dipertanggungjawabkan. Menurut Turban, Sharda, dan Delen (2011), Sistem Pendukung Keputusan adalah sistem informasi berbasis komputer interaktif yang memadukan data, model analitis, serta preferensi pengambil keputusan untuk memecahkan permasalahan semi-terstruktur secara lebih efektif. Sprague dan Carlson (1982) menegaskan bahwa SPK tidak bertujuan menggantikan peran pengelola, melainkan menyediakan landasan kuantitatif yang terukur dalam menetapkan kebijakan strategis perusahaan.

Karena pemeringkatan penyewa loyal melibatkan evaluasi terhadap 50 alternatif diskrit berdasarkan lima kriteria kuantitatif yang memiliki satuan pengukuran berbeda (rupiah, hari, jumlah order, jumlah bulan aktif, dan skor indeks kelas armada), permasalahan ini termasuk ke dalam ranah Multi-Attribute Decision Making (MADM). Hwang dan Yoon (1981) menjelaskan bahwa pendekatan MADM dirancang untuk mengevaluasi dan memeringkat sejumlah alternatif terbatas berdasarkan beberapa atribut secara simultan. Melalui kerangka MADM, perbedaan satuan antar-kriteria dapat dinormalisasi dan diberikan bobot kepentingan sesuai prioritas manajemen sehingga seluruh dimensi loyalitas penyewa dapat diagregasikan secara adil (Tzeng & Huang, 2011).

Penelitian ini mengintegrasikan metode Analytical Hierarchy Process (AHP) untuk menentukan bobot kriteria dan Technique for Order Preference by Similarity to Ideal Solution (TOPSIS) untuk memeringkat 50 alternatif penyewa loyal. Metode AHP yang dikembangkan oleh Saaty (1980) dipilih karena mampu menerjemahkan kebijakan manajemen melalui matriks perbandingan berpasangan (pairwise comparison) menjadi bobot numerik yang tervalidasi secara matematis dengan syarat rasio konsistensi CR ≤ 0,10. Sementara itu, metode TOPSIS (Hwang & Yoon, 1981) dipilih karena ketangguhannya dalam menangani rentang nilai transaksi yang sangat lebar melalui pengukuran jarak Euclidean terdekat terhadap Solusi Ideal Positif (A+) dan jarak terjauh dari Solusi Ideal Negatif (A-). Keandalan integrasi AHP dan TOPSIS dalam evaluasi pelanggan serta sistem pendukung keputusan berbasis web telah dibuktikan oleh berbagai penelitian terdahulu (Khajvand et al., 2011; Kusumadewi et al., 2006; Behzadian et al., 2012; Pratama et al., 2024; Setiawan et al., 2021).

## **1.2 Rumusan Masalah**

* Apa saja kriteria penilaian dan alternatif penyewa yang digunakan dalam pemeringkatan penyewa loyal untuk pemberian reward dan penawaran kontrak pada PT DID Grup Indonesia?
* Bagaimana menentukan bobot kepentingan setiap kriteria penilaian penyewa menggunakan metode AHP yang memenuhi syarat konsistensi CR ≤ 0,10?
* Bagaimana memeringkat 50 alternatif penyewa loyal pada PT DID Grup Indonesia menggunakan metode TOPSIS dengan bobot kriteria hasil perhitungan AHP?
* Bagaimana merancang dan mengembangkan aplikasi sistem pendukung keputusan berbasis web menggunakan framework Laravel 11 yang mengintegrasikan metode AHP dan TOPSIS secara dinamis?
* Bagaimana hasil evaluasi keputusan pemeringkatan penyewa loyal yang dihasilkan sistem berdasarkan analisis sensitivitas, verifikasi perhitungan Microsoft Excel, dan penilaian kelayakan oleh pengambil keputusan pada PT DID Grup Indonesia?

## **1.3 Tujuan Pengembangan Sistem**

* Mengidentifikasi lima kriteria penilaian bertipe benefit dan 50 alternatif penyewa utama riil yang digunakan dalam pemeringkatan penyewa loyal pada PT DID Grup Indonesia.
* Menentukan bobot kepentingan setiap kriteria penilaian penyewa menggunakan metode Analytical Hierarchy Process (AHP) yang memenuhi ketentuan rasio konsistensi CR ≤ 0,10.
* Menerapkan metode Technique for Order Preference by Similarity to Ideal Solution (TOPSIS) untuk memeringkat 50 alternatif penyewa loyal berdasarkan bobot hasil AHP.
* Mengembangkan aplikasi sistem pendukung keputusan berbasis web menggunakan framework Laravel 11 yang mengintegrasikan pengelolaan data transaksi, pembobotan AHP, pemeringkatan TOPSIS, dasbor analitik, dan pelaporan secara dinamis.
* Mengevaluasi kestabilan dan kelayakan hasil pemeringkatan penyewa loyal melalui analisis sensitivitas, verifikasi perhitungan independen Microsoft Excel, serta validasi langsung bersama pengambil keputusan pada PT DID Grup Indonesia.

## **1.4 Manfaat Pengembangan Sistem**

**Tabel 1.1 Manfaat Pengembangan Sistem**

| No | Pihak | Arah Manfaat | Manfaat Spesifik |
| :---- | :---- | :---- | :---- |
| 1 | Manajemen / Direksi PT DID Grup Indonesia | Objektivitas dan ketepatan kebijakan retensi pelanggan | Menyediakan dasar kuantitatif yang objektif, konsisten, dan terdokumentasi untuk menetapkan penyewa loyal Tier 1 (potongan Rp100.000/hari) dan Tier 2 (potongan Rp50.000/hari) untuk maksimal 2 kali order terbaru serta penawaran kontrak jangka panjang setiap periode 6 bulan. |
| 2 | Admin Digital & Staf Operasional | Efisiensi pengolahan data transaksi dan pelaporan berkala | Menghilangkan rekapitulasi manual Microsoft Excel yang rawan typo nama penyewa melalui basis data terpusat, fitur penggabungan (merge) alias nama, impor data Excel/CSV, serta ekspor laporan pemeringkatan otomatis dalam format PDF dan Excel. |
| 3 | Penyewa / Pelanggan PT DID Grup Indonesia | Transparansi apresiasi loyalitas | Memberikan penilaian yang adil antara penyewa kontrak jangka panjang dan penyewa harian/rekanan berfrekuensi tinggi berdasarkan data transaksi nyata, sehingga pelanggan paling berkontribusi memperoleh apresiasi yang sepadan. |
| 4 | Pengembang Sistem / Akademisi | Implementasi metode MADM pada aplikasi web | Menjadi bukti penerapan nyata integrasi metode AHP (CR ≤ 0,10) dan TOPSIS menggunakan 50 alternatif data riil pada framework Laravel 11 serta referensi bagi penelitian SPK pada sektor jasa rental kendaraan. |

## **1.5 Ruang Lingkup dan Batasan Sistem**

**Ruang Lingkup Sistem:**

* **Jenis Keputusan:** Pemeringkatan penyewa loyal secara berkala (per 6 bulan) sebagai dasar pemberian reward potongan harga sewa berjenjang (Rp100.000/hari untuk Tier 1 dan Rp50.000/hari untuk Tier 2 dengan batasan maksimal 2 kali order terbaru) serta penawaran kontrak jangka panjang.
* **Kriteria Penilaian:** Menggunakan 5 kriteria operasional yang seluruhnya bertipe Benefit, yaitu Total Pendapatan/Omzet (C1), Total Durasi Sewa (C2), Frekuensi Order (C3), Kontinuitas Bulan Aktif (C4), dan Indeks Kelas Armada (C5).
* **Alternatif:** Mengevaluasi 50 alternatif penyewa utama (A1 sampai A50) yang disaring dari 99 penyewa unik bersih pada 653 transaksi riil periode April hingga September 2026.
* **Metode SPK:** Integrasi metode AHP untuk pembobotan kriteria (CR ≤ 0,10) dan metode TOPSIS untuk pemeringkatan alternatif.
* **Fitur Aplikasi:** Dashboard KPI, manajemen kriteria dinamis (mendukung penambahan kriteria di atas 5), manajemen armada, manajemen penyewa (termasuk filter segmen Perorangan vs Perusahaan/Instansi/Agen), manajemen transaksi, modul AHP, detail tahapan TOPSIS, simulasi sensitivitas, dan cetak laporan.
* **Teknologi:** Dibangun berbasis web menggunakan PHP 8.3, framework Laravel 11, basis data relasional SQLite/MySQL, Tailwind CSS, Alpine.js, dan Chart.js.

**Batasan Sistem:**

* Sistem tidak mengatur antrean pemesanan harian reguler (yang tetap menerapkan prinsip first-come, first-served), tidak mencakup akuntansi keuangan umum/pajak, dan tidak melakukan pelacakan GPS kendaraan secara real-time.
* Penilaian matriks perbandingan berpasangan AHP berasal dari pimpinan perusahaan, yaitu Direktur Utama (Ida Fitriyah) dan/atau Direktur Pemasaran (Moh. Ambali) pada PT DID Grup Indonesia.
* Data historis transaksi yang digunakan untuk pemodelan evaluasi berfokus pada periode enam bulan operasional perusahaan, yaitu 1 April 2026 hingga 30 September 2026.

# **BAB II PROFIL ORGANISASI DAN ANALISIS PERMASALAHAN**

## **2.1 Profil Organisasi (Studi Kasus)**

PT DID Grup Indonesia merupakan perusahaan penyedia jasa transportasi dan penyewaan kendaraan (rental armada) yang baru didirikan pada 2 Oktober 2025 (sekitar satu tahun operasional) dan berkantor pusat di Gunung Anyar Emas XV Blok BB-6, Kota Surabaya, Provinsi Jawa Timur (website: didgrupindonesia.com; email: didgrupindonesia@gmail.com). Berdasarkan hasil wawancara bersama pengelola serta dokumen rekapan penjualan resmi perusahaan, PT DID Grup Indonesia mengoperasikan 13 unit kendaraan aktif yang terbagi ke dalam empat kelas armada, yaitu 6 unit Toyota Innova Zenix Q, 1 unit Toyota Innova Zenix G, 4 unit Toyota Innova Reborn, dan 2 unit Toyota Avanza Veloz.

Dalam menjalankan operasionalnya, PT DID Grup Indonesia memiliki struktur organisasi yang terdiri atas Komisaris (Moch Ambali), Direktur Utama (Ida Fitriyah), Direktur Pemasaran (Moh. Ambali), Direktur Operasional (M. Solahudin), Admin (Fitri), Marketing (Dodi Purnama), Helper (Moch. Dhany S), dan Koordinator Driver (Moch. Dava MP). Perusahaan melayani segmen penyewa perorangan maupun perusahaan, instansi, dan agen rekanan dengan tarif standar harian unit meliputi Toyota Innova Reborn sebesar Rp450.000, Toyota Innova Zenix G sebesar Rp600.000, dan Toyota Innova Zenix Q sebesar Rp800.000.

## **2.5 Solusi yang Diusulkan (To-Be)**

Hasil pemeringkatan TOPSIS diterjemahkan langsung menjadi kebijakan pemberian reward potongan harga berjenjang dari tarif standar armada (Innova Reborn Rp450.000, Innova Zenix G Rp600.000, dan Innova Zenix Q Rp800.000) dengan batasan pemakaian maksimal untuk 2 kali order terbaru pada periode berikutnya:

* **Tier 1 — VIP Utama (Peringkat #1 – #5):** Mendapatkan reward potongan harga sebesar Rp100.000/hari dari tarif standar (Reborn menjadi Rp350.000, Zenix G menjadi Rp500.000, Zenix Q menjadi Rp700.000) yang berlaku untuk 2 kali order terbaru, serta menjadi prioritas penawaran kontrak jangka panjang.
* **Tier 2 — Penyewa Loyal (Peringkat #6 – #15):** Mendapatkan reward potongan harga sebesar Rp50.000/hari dari tarif standar (Reborn menjadi Rp400.000, Zenix G menjadi Rp550.000, Zenix Q menjadi Rp750.000) yang berlaku untuk 2 kali order terbaru.
* **Tier 3 — Reguler (Peringkat #16 – #50):** Dikenakan tarif standar normal tanpa potongan reward khusus hingga mencapai peningkatan performa transaksi pada periode evaluasi berikutnya.

# **BAB IV ANALISIS DAN IMPLEMENTASI METODE MADM**

## **4.1 Identifikasi Kriteria (100% Benefit)**

| Kode | Nama Kriteria | Definisi Operasional | Atribut | Satuan |
| :---- | :---- | :---- | :---- | :---- |
| C1 | Total Pendapatan (Omzet) | Akumulasi nominal rupiah seluruh transaksi penyewaan selama 6 bulan. | Benefit | Rupiah (Rp) |
| C2 | Total Durasi Sewa | Akumulasi jumlah hari pemakaian unit armada selama 6 bulan. | Benefit | Hari |
| C3 | Frekuensi Order | Total jumlah kejadian pemesanan berulang (repeat order) selama 6 bulan. | Benefit | Kali |
| C4 | Kontinuitas Bulan Aktif | Jumlah bulan berbeda di mana penyewa aktif bertransaksi dalam 6 bulan (1–6). | Benefit | Bulan |
| C5 | Indeks Kelas Armada | Rata-rata skor bobot kelas kendaraan dari seluruh unit yang disewa pelanggan (1–4). | Benefit | Indeks (1,00–4,00) |

## **4.5 Hasil AHP**

* C1 = 0,401733 (40,17%)
* C2 = 0,244200 (24,42%)
* C3 = 0,137330 (13,73%)
* C4 = 0,137330 (13,73%)
* C5 = 0,079408 (7,94%)
* λmax = 5,033119 | CI = 0,008280 | RI (n=5) = 1,120000 | CR = 0,007393 (KONSISTEN ≤ 0,10)

## **4.6 Hasil TOPSIS (50 Alternatif Utama A1–A50)**

* Pembagi Euclidean: C1 = 167.009.920,0377; C2 = 329,2689; C3 = 105,5272; C4 = 28,2489; C5 = 20,9879.
* Ideal Positif (A+ = MAX): C1 = 0,212271; C2 = 0,115696; C3 = 0,059863; C4 = 0,029169; C5 = 0,015134.
* Ideal Negatif (A- = MIN): C1 = 0,008599; C2 = 0,003708; C3 = 0,001301; C4 = 0,004861; C5 = 0,003784.
* Top 5 Tier 1 VIP:
  1. A1 HERMAN CAKRA BETON — D+ 0,045588 | D- 0,226293 | Vi = 0,832324
  2. A2 TM (TRANS MONANG) — D+ 0,070560 | D- 0,174494 | Vi = 0,712064
  3. A3 BERLI — D+ 0,085517 | D- 0,159246 | Vi = 0,650613
  4. A4 PT. MINARTA DUTA HUTAMA — D+ 0,105600 | D- 0,159344 | Vi = 0,601427
  5. A5 HANS — D+ 0,104484 | D- 0,138029 | Vi = 0,569160
* Peringkat #50: A49 DIAN — Vi = 0,029160.
