<?php

namespace App\Services;

use App\Models\AhpComparison;
use App\Models\Kriteria;
use App\Models\Penyewa;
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
     * Tarif standar harian armada PT DID Grup Indonesia (sebelum potongan reward)
     */
    public const STANDARD_RATES = [
        'Innova Reborn' => 450000,
        'Zenix G' => 600000,
        'Zenix Q' => 800000,
        'Avanza Veloz' => 350000,
    ];

    /**
     * 1. Mengambil Matriks Keputusan (X) berdasarkan filter tanggal, kategori penyewa, dan batas alternatif.
     *    Default limit = 50 alternatif utama (A1-A50) sesuai Laporan Akhir SPK Kelompok 8.
     *    Seluruh 5 kriteria (C1-C5) bertipe BENEFIT:
     *      - C1: Total Pendapatan / Omzet (Rp)
     *      - C2: Total Durasi Sewa (Hari)
     *      - C3: Frekuensi Order (Kali)
     *      - C4: Kontinuitas Bulan Aktif (1-6 Bulan unik)
     *      - C5: Indeks Kelas Armada (Rata-rata skor unit 1.00-4.00)
     *
     * @param string   $startDate Default '2026-04-01'
     * @param string   $endDate   Default '2026-09-30'
     * @param string   $kategori  Default 'Semua'
     * @param int|null $limit     Default 50 (null atau 0 untuk semua penyewa aktif)
     * @return array<int, array<string, mixed>>
     */
    public function getDecisionMatrix(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua',
        ?int $limit = 50
    ): array {
        $query = Penyewa::query()
            ->select([
                'penyewas.id as penyewa_id',
                'penyewas.kode_alternatif',
                'penyewas.nama_penyewa',
                'penyewas.kategori_penyewa',
                DB::raw('SUM(transaksis.total_harga) as c1_omzet'),
                DB::raw('SUM(transaksis.durasi_hari) as c2_durasi'),
                DB::raw('COUNT(transaksis.id) as c3_frekuensi'),
                DB::raw('COUNT(DISTINCT transaksis.periode_bulan) as c4_kontinuitas'),
                DB::raw('MAX(transaksis.tanggal_start) as tgl_order_terakhir'),
                DB::raw('AVG(kendaraans.skor_unit) as c5_indeks_unit'),
            ])
            ->join('transaksis', 'penyewas.id', '=', 'transaksis.penyewa_id')
            ->join('kendaraans', 'transaksis.kendaraan_id', '=', 'kendaraans.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);

        if ($kategori !== 'Semua' && $kategori !== '') {
            $query->where('penyewas.kategori_penyewa', $kategori);
        }

        $query->groupBy(
            'penyewas.id',
            'penyewas.kode_alternatif',
            'penyewas.nama_penyewa',
            'penyewas.kategori_penyewa'
        )
        ->orderByDesc('c1_omzet')
        ->orderByDesc('c2_durasi');

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        $rows = $query->get();

        $matrix = [];
        foreach ($rows as $row) {
            $c1 = (float) $row->c1_omzet;
            $c2 = (int) $row->c2_durasi;
            $c3 = (int) $row->c3_frekuensi;
            $c4 = (int) $row->c4_kontinuitas;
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
                'kriterias' => collect(),
                'pairwise_matrix' => [],
                'column_sums' => [],
                'normalized_matrix' => [],
                'row_sums_normalized' => [],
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
                $val = isset($comparisons[$key]) ? (float) $comparisons[$key]->nilai : 1.0;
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

        // Hitung Weighted Sum Vector (WSV = A * W), Consistency Vector (CV), dan Lambda Max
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
     *    Default mengevaluasi 50 alternatif utama (A1-A50) sesuai Laporan Akhir Kelompok 8.
     *
     * @param string   $startDate Default '2026-04-01'
     * @param string   $endDate   Default '2026-09-30'
     * @param string   $kategori  Default 'Semua'
     * @param int|null $limit     Default 50 (null atau 0 untuk semua penyewa)
     * @return array<string, mixed>
     */
    public function calculateTopsis(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua',
        ?int $limit = 50
    ): array {
        $ahp = $this->calculateAhp();
        $kriterias = $ahp['kriterias'];
        $weights = $ahp['weights'];

        $matrixX = $this->getDecisionMatrix($startDate, $endDate, $kategori, $limit);

        if (empty($matrixX) || count($kriterias) === 0) {
            return [
                'ahp' => $ahp,
                'kriterias' => $kriterias,
                'limit' => $limit,
                'matrix_x' => [],
                'divisors' => [],
                'matrix_r' => [],
                'matrix_y' => [],
                'ideal_positive' => [],
                'ideal_negative' => [],
                'rankings' => [],
            ];
        }

        // Tahap 1: Hitung Pembagi Euclidean (Divisors = sqrt(sum(X_ij^2)))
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
        // (Untuk 5 kriteria default 100% Benefit: A+ = MAX, A- = MIN)
        $idealPositive = [];
        $idealNegative = [];

        foreach ($kriterias as $k) {
            $kode = $k->kode;
            $colY = array_map(fn ($item) => $item['values'][$kode], $matrixY);

            if ($k->atribut === 'cost') {
                $idealPositive[$kode] = min($colY);
                $idealNegative[$kode] = max($colY);
            } else {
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

        // Tambahkan nomor peringkat (rank) dan informasi Reward Tier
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
            'limit' => $limit,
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
     * Kebijakan Reward Potongan Harga & Penawaran Kontrak PT DID Grup Indonesia (Bab 2.5 & Bab 6.1):
     * - Tier 1 (Rank #1-#5): Potongan Rp100.000/hari (maks. 2 order terbaru) + Prioritas Penawaran Kontrak Jangka Panjang
     * - Tier 2 (Rank #6-#15): Potongan Rp50.000/hari (maks. 2 order terbaru)
     * - Tier 3 (Rank #16 ke atas): Tarif Standar Normal (tanpa potongan reward khusus)
     *
     * @param int $rank
     * @return array<string, mixed>
     */
    public function getTierInfo(int $rank): array
    {
        if ($rank >= 1 && $rank <= 5) {
            return [
                'slug' => 'tier1',
                'kode' => 'Tier 1',
                'nama' => 'VIP Utama',
                'label' => 'Tier 1 — VIP Utama (Potongan Rp100.000/hr • Maks. 2 Order & Penawaran Kontrak)',
                'short' => 'Potongan Rp100rb/hr + Kontrak',
                'reward_summary' => 'Diskon Rp100.000/hari (maks. 2 order terbaru) & penawaran kontrak jangka panjang',
                'discount_per_day' => 100000,
                'max_orders' => 2,
                'rates' => [
                    'Innova Reborn' => 350000,
                    'Zenix G' => 500000,
                    'Zenix Q' => 700000,
                ],
                'badge_class' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
            ];
        }

        if ($rank >= 6 && $rank <= 15) {
            return [
                'slug' => 'tier2',
                'kode' => 'Tier 2',
                'nama' => 'Penyewa Loyal',
                'label' => 'Tier 2 — Penyewa Loyal (Potongan Rp50.000/hr • Maks. 2 Order Terbaru)',
                'short' => 'Potongan Rp50rb/hr (Maks 2 Order)',
                'reward_summary' => 'Diskon Rp50.000/hari untuk maksimal 2 kali order terbaru',
                'discount_per_day' => 50000,
                'max_orders' => 2,
                'rates' => [
                    'Innova Reborn' => 400000,
                    'Zenix G' => 550000,
                    'Zenix Q' => 750000,
                ],
                'badge_class' => 'bg-blue-500/15 text-blue-500 border-blue-500/20',
            ];
        }

        return [
            'slug' => 'tier3',
            'kode' => 'Tier 3',
            'nama' => 'Reguler',
            'label' => 'Tier 3 — Reguler (Tarif Standar Normal)',
            'short' => 'Tarif Standar Normal',
            'reward_summary' => 'Tarif standar normal tanpa potongan reward khusus',
            'discount_per_day' => 0,
            'max_orders' => 0,
            'rates' => [
                'Innova Reborn' => 450000,
                'Zenix G' => 600000,
                'Zenix Q' => 800000,
            ],
            'badge_class' => 'bg-zinc-100 dark:bg-[#1E1E24] text-zinc-500 border-zinc-200 dark:border-[#2C2C35]',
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
