<?php

namespace App\Services;

use App\Models\AhpComparison;
use App\Models\Kriteria;
use App\Models\Penyewa;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AhpTopsisService
{
    /**
     * Tabel Random Index (RI) Saaty untuk n = 1..10
     */
    public const RI_TABLE = [
        1 => 0.00,
        2 => 0.00,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49,
    ];

    /**
     * 1. Mengambil Matriks Keputusan (X) berdasarkan filter tanggal dan kategori penyewa.
     *
     * @param string $startDate Default '2026-04-01'
     * @param string $endDate   Default '2026-09-30'
     * @param string $kategori  Default 'Semua'
     * @return array<int, array<string, mixed>>
     */
    public function getDecisionMatrix(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        $evalDate = Carbon::parse($endDate)->startOfDay()->addDay();

        $query = Penyewa::query()
            ->select([
                'penyewas.id as penyewa_id',
                'penyewas.kode_alternatif',
                'penyewas.nama_penyewa',
                'penyewas.kategori_penyewa',
                DB::raw('SUM(transaksis.total_harga) as c1_omzet'),
                DB::raw('SUM(transaksis.durasi_hari) as c2_durasi'),
                DB::raw('COUNT(transaksis.id) as c3_frekuensi'),
                DB::raw('MAX(transaksis.tanggal_start) as tgl_order_terakhir'),
                DB::raw('AVG(kendaraans.skor_unit) as c5_indeks_unit'),
            ])
            ->join('transaksis', 'penyewas.id', '=', 'transaksis.penyewa_id')
            ->join('kendaraans', 'transaksis.kendaraan_id', '=', 'kendaraans.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);

        if ($kategori !== 'Semua' && $kategori !== '') {
            $query->where('penyewas.kategori_penyewa', $kategori);
        }

        $rows = $query
            ->groupBy(
                'penyewas.id',
                'penyewas.kode_alternatif',
                'penyewas.nama_penyewa',
                'penyewas.kategori_penyewa'
            )
            ->orderByRaw('CAST(SUBSTRING(penyewas.kode_alternatif, 2) AS UNSIGNED) ASC')
            ->get();

        $matrix = [];
        foreach ($rows as $row) {
            $lastOrderDate = Carbon::parse($row->tgl_order_terakhir)->startOfDay();
            $recencyDays = (int) round($lastOrderDate->diffInDays($evalDate));

            $c1 = (float) $row->c1_omzet;
            $c2 = (int) $row->c2_durasi;
            $c3 = (int) $row->c3_frekuensi;
            $c4 = $recencyDays;
            $c5 = round((float) $row->c5_indeks_unit, 2);
            $c5Raw = (float) $row->c5_indeks_unit;

            $matrix[] = [
                'penyewa_id' => $row->penyewa_id,
                'kode_alternatif' => $row->kode_alternatif,
                'nama_penyewa' => $row->nama_penyewa,
                'kategori_penyewa' => $row->kategori_penyewa,
                'tgl_order_terakhir' => $row->tgl_order_terakhir,
                'C1' => $c1,
                'C2' => $c2,
                'C3' => $c3,
                'C4' => $c4,
                'C5' => $c5,
                'C5_raw' => $c5Raw,
                'values' => [
                    'C1' => $c1,
                    'C2' => (float) $c2,
                    'C3' => (float) $c3,
                    'C4' => (float) $c4,
                    'C5' => $c5,
                ],
            ];
        }

        return $matrix;
    }

    /**
     * 2. Menghitung Bobot Prioritas Kriteria dan Uji Konsistensi menggunakan metode AHP.
     *
     * @return array<string, mixed>
     */
    public function calculateAhp(): array
    {
        $kriterias = Kriteria::where('is_active', true)
            ->orderBy('id')
            ->get();

        $n = $kriterias->count();
        if ($n === 0) {
            return [
                'n' => 0,
                'kriterias' => [],
                'pairwise_matrix' => [],
                'column_sums' => [],
                'normalized_matrix' => [],
                'weights' => [],
                'weighted_sums' => [],
                'consistency_vector' => [],
                'lambda_max' => 0.0,
                'ci' => 0.0,
                'ri' => 0.0,
                'cr' => 0.0,
                'is_consistent' => true,
            ];
        }

        $comparisons = AhpComparison::all()->keyBy(function ($item) {
            return $item->kriteria_1_id . '_' . $item->kriteria_2_id;
        });

        // Bangun matriks perbandingan berpasangan (A)
        $pairwiseMatrix = [];
        $columnSums = [];

        foreach ($kriterias as $k) {
            $columnSums[$k->kode] = 0.0;
        }

        foreach ($kriterias as $k1) {
            $pairwiseMatrix[$k1->kode] = [];
            foreach ($kriterias as $k2) {
                $key = $k1->id . '_' . $k2->id;
                $val = isset($comparisons[$key]) ? (float) $comparisons[$key]->nilai : ($k1->id === $k2->id ? 1.0 : 1.0);
                if (abs($val - 0.333333) < 0.000001) {
                    $val = 1.0 / 3.0;
                } elseif (abs($val - 0.666667) < 0.000001) {
                    $val = 2.0 / 3.0;
                }
                $pairwiseMatrix[$k1->kode][$k2->kode] = $val;
                $columnSums[$k2->kode] += $val;
            }
        }

        // Normalisasi kolom & rata-rata baris sebagai bobot prioritas (W)
        $normalizedMatrix = [];
        $weights = [];
        $rowSumsNormalized = [];

        foreach ($kriterias as $k1) {
            $normalizedMatrix[$k1->kode] = [];
            $rowSum = 0.0;

            foreach ($kriterias as $k2) {
                $colSum = $columnSums[$k2->kode] > 0 ? $columnSums[$k2->kode] : 1.0;
                $normVal = $pairwiseMatrix[$k1->kode][$k2->kode] / $colSum;
                $normalizedMatrix[$k1->kode][$k2->kode] = $normVal;
                $rowSum += $normVal;
            }

            $rowSumsNormalized[$k1->kode] = $rowSum;
            $weights[$k1->kode] = $rowSum / $n;
        }

        // Hitung Weighted Sum Vector (A * W), Consistency Vector, dan Lambda Max
        $weightedSums = [];
        $consistencyVector = [];
        $sumLambda = 0.0;

        foreach ($kriterias as $k1) {
            $ws = 0.0;
            foreach ($kriterias as $k2) {
                $ws += $pairwiseMatrix[$k1->kode][$k2->kode] * $weights[$k2->kode];
            }
            $weightedSums[$k1->kode] = $ws;
            $lambdaI = $weights[$k1->kode] > 0 ? ($ws / $weights[$k1->kode]) : 0.0;
            $consistencyVector[$k1->kode] = $lambdaI;
            $sumLambda += $lambdaI;
        }

        $lambdaMax = $n > 0 ? ($sumLambda / $n) : 0.0;
        $ci = $n > 1 ? (($lambdaMax - $n) / ($n - 1)) : 0.0;
        $ri = self::RI_TABLE[$n] ?? 1.49;
        $cr = $ri > 0 ? ($ci / $ri) : 0.0;

        return [
            'n' => $n,
            'kriterias' => $kriterias,
            'pairwise_matrix' => $pairwiseMatrix,
            'column_sums' => $columnSums,
            'normalized_matrix' => $normalizedMatrix,
            'row_sums_normalized' => $rowSumsNormalized,
            'weights' => $weights,
            'weighted_sums' => $weightedSums,
            'consistency_vector' => $consistencyVector,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'is_consistent' => $cr <= 0.10,
        ];
    }

    /**
     * 3. Menghitung seluruh tahapan metode TOPSIS secara transparan.
     *
     * @param string $startDate Default '2026-04-01'
     * @param string $endDate   Default '2026-09-30'
     * @param string $kategori  Default 'Semua'
     * @return array<string, mixed>
     */
    public function calculateTopsis(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        $ahp = $this->calculateAhp();
        $kriterias = $ahp['kriterias'];
        $weights = $ahp['weights'];

        $matrixX = $this->getDecisionMatrix($startDate, $endDate, $kategori);

        if (empty($matrixX) || count($kriterias) === 0) {
            return [
                'ahp' => $ahp,
                'kriterias' => $kriterias,
                'matrix_x' => [],
                'divisors' => [],
                'matrix_r' => [],
                'matrix_y' => [],
                'ideal_positive' => [],
                'ideal_negative' => [],
                'rankings' => [],
            ];
        }

        // Tahap 1: Hitung Pembagi (Divisors = sqrt(sum(X_ij^2)))
        $divisors = [];
        foreach ($kriterias as $k) {
            $kode = $k->kode;
            $sumSquares = 0.0;
            foreach ($matrixX as $row) {
                $val = (float) ($row['values'][$kode] ?? $row[$kode] ?? 0.0);
                $sumSquares += pow($val, 2);
            }
            $divisors[$kode] = sqrt($sumSquares);
        }

        // Tahap 2 & 3: Matriks Normalisasi (R) dan Matriks Normalisasi Terbobot (Y = R * W)
        $matrixR = [];
        $matrixY = [];

        foreach ($matrixX as $idx => $row) {
            $rValues = [];
            $yValues = [];

            foreach ($kriterias as $k) {
                $kode = $k->kode;
                $xVal = (float) ($row['values'][$kode] ?? $row[$kode] ?? 0.0);
                $divisor = $divisors[$kode] > 0 ? $divisors[$kode] : 1.0;

                // Gunakan bobot dari hasil perhitungan AHP atau fallback ke kolom bobot_ahp
                $weight = $weights[$kode] ?? (float) $k->bobot_ahp;

                $rVal = $xVal / $divisor;
                $yVal = $rVal * $weight;

                $rValues[$kode] = $rVal;
                $yValues[$kode] = $yVal;
            }

            $matrixR[$idx] = [
                'penyewa_id' => $row['penyewa_id'],
                'kode_alternatif' => $row['kode_alternatif'],
                'nama_penyewa' => $row['nama_penyewa'],
                'kategori_penyewa' => $row['kategori_penyewa'],
                'values' => $rValues,
            ];

            $matrixY[$idx] = [
                'penyewa_id' => $row['penyewa_id'],
                'kode_alternatif' => $row['kode_alternatif'],
                'nama_penyewa' => $row['nama_penyewa'],
                'kategori_penyewa' => $row['kategori_penyewa'],
                'values' => $yValues,
            ];
        }

        // Tahap 4: Solusi Ideal Positif (A+) dan Solusi Ideal Negatif (A-)
        $idealPositive = [];
        $idealNegative = [];

        foreach ($kriterias as $k) {
            $kode = $k->kode;
            $colY = array_map(fn ($item) => $item['values'][$kode], $matrixY);

            if ($k->atribut === 'cost') {
                $idealPositive[$kode] = min($colY);
                $idealNegative[$kode] = max($colY);
            } else {
                // benefit
                $idealPositive[$kode] = max($colY);
                $idealNegative[$kode] = min($colY);
            }
        }

        // Tahap 5 & 6: Jarak Solusi Ideal (D+ dan D-) serta Nilai Preferensi (V_i)
        $rankings = [];

        foreach ($matrixX as $idx => $row) {
            $yValues = $matrixY[$idx]['values'];
            $sumPlus = 0.0;
            $sumMinus = 0.0;

            foreach ($kriterias as $k) {
                $kode = $k->kode;
                $yIj = $yValues[$kode];
                $sumPlus += pow($yIj - $idealPositive[$kode], 2);
                $sumMinus += pow($yIj - $idealNegative[$kode], 2);
            }

            $dPlus = sqrt($sumPlus);
            $dMinus = sqrt($sumMinus);
            $vI = ($dPlus + $dMinus) > 0 ? ($dMinus / ($dPlus + $dMinus)) : 0.0;

            $rankings[] = [
                'penyewa_id' => $row['penyewa_id'],
                'kode_alternatif' => $row['kode_alternatif'],
                'nama_penyewa' => $row['nama_penyewa'],
                'kategori_penyewa' => $row['kategori_penyewa'],
                'tgl_order_terakhir' => $row['tgl_order_terakhir'],
                'C1' => $row['C1'],
                'C2' => $row['C2'],
                'C3' => $row['C3'],
                'C4' => $row['C4'],
                'C5' => $row['C5'],
                'values_x' => $row['values'],
                'values_r' => $matrixR[$idx]['values'],
                'values_y' => $yValues,
                'd_plus' => $dPlus,
                'd_minus' => $dMinus,
                'v_i' => $vI,
                'preferensi' => round($vI, 6),
            ];
        }

        // Urutkan berdasarkan nilai preferensi V_i tertinggi ke terendah
        usort($rankings, function (array $a, array $b) {
            $cmp = $b['v_i'] <=> $a['v_i'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int) substr($a['kode_alternatif'], 1) <=> (int) substr($b['kode_alternatif'], 1);
        });

        // Tambahkan nomor peringkat (rank) dan informasi Tier Prioritas
        foreach ($rankings as $index => &$item) {
            $rank = $index + 1;
            $item['rank'] = $rank;
            $item['peringkat'] = $rank;
            $item['tier'] = $this->getTierInfo($rank);
        }
        unset($item);

        return [
            'ahp' => $ahp,
            'kriterias' => $kriterias,
            'matrix_x' => $matrixX,
            'divisors' => $divisors,
            'matrix_r' => $matrixR,
            'matrix_y' => $matrixY,
            'ideal_positive' => $idealPositive,
            'ideal_negative' => $idealNegative,
            'rankings' => $rankings,
        ];
    }

    /**
     * Mengembalikan informasi kebijakan operasional Tier berdasarkan peringkat.
     *
     * @param int $rank
     * @return array<string, string>
     */
    public function getTierInfo(int $rank): array
    {
        if ($rank >= 1 && $rank <= 5) {
            return [
                'kode' => 'Tier 1',
                'label' => 'Tier 1 — VIP Lock Unit Peak Season & Bebas DP',
                'short' => 'VIP Lock Unit & Bebas DP',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-300',
            ];
        }

        if ($rank >= 6 && $rank <= 20) {
            return [
                'kode' => 'Tier 2',
                'label' => 'Tier 2 — Prioritas Booking Harian',
                'short' => 'Prioritas Booking Harian',
                'badge_class' => 'bg-blue-100 text-blue-800 border-blue-300',
            ];
        }

        return [
            'kode' => 'Tier 3',
            'label' => 'Tier 3 — Reguler (Standar DP & First-Come First-Served)',
            'short' => 'Reguler (Standar DP & FCFS)',
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
        ];
    }

    /**
     * Memastikan matriks perbandingan berpasangan lengkap untuk seluruh kriteria
     * dan menyinkronkan bobot_ahp ke tabel kriterias.
     */
    public function syncMatrixAndWeights(): array
    {
        $allKriterias = Kriteria::orderBy('id')->get();

        foreach ($allKriterias as $k1) {
            foreach ($allKriterias as $k2) {
                AhpComparison::firstOrCreate(
                    [
                        'kriteria_1_id' => $k1->id,
                        'kriteria_2_id' => $k2->id,
                    ],
                    [
                        'nilai' => 1.0,
                    ]
                );
            }
        }

        $ahp = $this->calculateAhp();
        foreach ($ahp['kriterias'] as $kriteria) {
            $w = $ahp['weights'][$kriteria->kode] ?? 0.0;
            $kriteria->update([
                'bobot_ahp' => round($w, 6),
            ]);
        }

        return $ahp;
    }
}
