<?php

namespace Database\Seeders;

use App\Models\AhpComparison;
use App\Models\Kendaraan;
use App\Models\Kriteria;
use App\Models\Penyewa;
use App\Models\Transaksi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $csvPath = database_path('seeders/data/transaksi_clean_did_grup.csv');

        if (! file_exists($csvPath)) {
            throw new RuntimeException("File CSV tidak ditemukan di: {$csvPath}");
        }

        DB::transaction(function () use ($csvPath) {
            // 0. Seed Akun Admin Resmi PT DID Grup Indonesia
            $this->call(AdminUserSeeder::class);

            // 1. Seed 5 Kriteria Default (100% BENEFIT sesuai Revisi Laporan Akhir Kelompok 8)
            $kriteriasData = [
                [
                    'kode' => 'C1',
                    'nama_kriteria' => 'Total Pendapatan (Omzet)',
                    'atribut' => 'benefit',
                    'bobot_ahp' => 0.401733,
                    'is_active' => true,
                ],
                [
                    'kode' => 'C2',
                    'nama_kriteria' => 'Total Durasi Sewa',
                    'atribut' => 'benefit',
                    'bobot_ahp' => 0.244200,
                    'is_active' => true,
                ],
                [
                    'kode' => 'C3',
                    'nama_kriteria' => 'Frekuensi Order',
                    'atribut' => 'benefit',
                    'bobot_ahp' => 0.137330,
                    'is_active' => true,
                ],
                [
                    'kode' => 'C4',
                    'nama_kriteria' => 'Kontinuitas Bulan Aktif',
                    'atribut' => 'benefit',
                    'bobot_ahp' => 0.137330,
                    'is_active' => true,
                ],
                [
                    'kode' => 'C5',
                    'nama_kriteria' => 'Indeks Kelas Armada',
                    'atribut' => 'benefit',
                    'bobot_ahp' => 0.079408,
                    'is_active' => true,
                ],
            ];

            $kriteriaModels = [];
            foreach ($kriteriasData as $item) {
                $kriteriaModels[] = Kriteria::updateOrCreate(
                    ['kode' => $item['kode']],
                    $item
                );
            }

            // 2. Seed Matriks Perbandingan Berpasangan Default (AHP Pairwise Matrix — CR = 0.007393)
            $pairwiseMatrix = [
                [1,    2,      3,   3,   4],
                [0.5,  1,      2,   2,   3],
                [1/3,  0.5,    1,   1,   2],
                [1/3,  0.5,    1,   1,   2],
                [0.25, 1/3,  0.5, 0.5,   1],
            ];

            foreach ($pairwiseMatrix as $i => $row) {
                foreach ($row as $j => $nilai) {
                    AhpComparison::updateOrCreate(
                        [
                            'kriteria_1_id' => $kriteriaModels[$i]->id,
                            'kriteria_2_id' => $kriteriaModels[$j]->id,
                        ],
                        [
                            'nilai' => round($nilai, 6),
                        ]
                    );
                }
            }

            // 3. Baca CSV & Seed Kendaraan (13 unit), Penyewa (99 unik), dan Transaksi (653 baris)
            //    Jalankan hanya jika tabel transaksi masih kosong agar seeder aman dijalankan ulang.
            if (Transaksi::count() === 0) {
                $handle = fopen($csvPath, 'r');
                if ($handle === false) {
                    throw new RuntimeException("Gagal membuka file CSV: {$csvPath}");
                }

                $header = fgetcsv($handle);
                if ($header !== false && isset($header[0])) {
                    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                }

                while (($row = fgetcsv($handle)) !== false) {
                    if (empty($row) || count($row) < 12) {
                        continue;
                    }

                    $periodeBulan    = trim($row[0]);
                    $noInvoice       = trim($row[1]) !== '' ? trim($row[1]) : null;
                    $kodeAlternatif  = trim($row[2]);
                    $namaPenyewa     = trim($row[3]);
                    $kategoriPenyewa = trim($row[4]);
                    $kelasArmada     = trim($row[5]);
                    $skorUnit        = (int) trim($row[6]);
                    $unitClean       = trim($row[7]);
                    $tanggalStart    = trim($row[8]);
                    $tanggalFinish   = trim($row[9]);
                    $durasiHari      = (int) trim($row[10]);
                    $totalHarga      = (int) trim($row[11]);
                    $keterangan      = isset($row[12]) && trim($row[12]) !== '' ? trim($row[12]) : null;

                    $kendaraan = Kendaraan::firstOrCreate(
                        ['unit_clean' => $unitClean],
                        [
                            'kelas_armada' => $kelasArmada,
                            'skor_unit' => $skorUnit,
                            'status' => 'aktif',
                        ]
                    );

                    $penyewa = Penyewa::firstOrCreate(
                        ['nama_penyewa' => $namaPenyewa],
                        [
                            'kode_alternatif' => $kodeAlternatif,
                            'kategori_penyewa' => $kategoriPenyewa,
                        ]
                    );

                    Transaksi::create([
                        'periode_bulan' => $periodeBulan,
                        'no_invoice' => $noInvoice,
                        'penyewa_id' => $penyewa->id,
                        'kendaraan_id' => $kendaraan->id,
                        'tanggal_start' => $tanggalStart,
                        'tanggal_finish' => $tanggalFinish,
                        'durasi_hari' => $durasiHari,
                        'total_harga' => $totalHarga,
                        'keterangan' => $keterangan,
                    ]);
                }

                fclose($handle);
            }

            // 4. Urutkan ulang kode_alternatif A1..A99 berdasarkan Omzet (C1) tertinggi
            //    agar A1..A50 100% identik dengan Tabel 4.4 Laporan Akhir Kelompok 8
            $orderedPenyewaIds = DB::table('penyewas')
                ->leftJoin('transaksis', 'penyewas.id', '=', 'transaksis.penyewa_id')
                ->select('penyewas.id', DB::raw('COALESCE(SUM(transaksis.total_harga), 0) as total_omzet'), DB::raw('COALESCE(SUM(transaksis.durasi_hari), 0) as total_durasi'))
                ->groupBy('penyewas.id')
                ->orderByDesc('total_omzet')
                ->orderByDesc('total_durasi')
                ->orderBy('penyewas.id')
                ->pluck('penyewas.id');

            // Hindari bentrok unique constraint kode_alternatif saat re-indexing
            foreach ($orderedPenyewaIds as $idx => $penyewaId) {
                DB::table('penyewas')
                    ->where('id', $penyewaId)
                    ->update(['kode_alternatif' => 'TMP_' . ($idx + 1)]);
            }

            foreach ($orderedPenyewaIds as $idx => $penyewaId) {
                DB::table('penyewas')
                    ->where('id', $penyewaId)
                    ->update(['kode_alternatif' => 'A' . ($idx + 1)]);
            }
        });
    }
}
