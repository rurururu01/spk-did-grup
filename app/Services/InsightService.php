<?php

namespace App\Services;

use App\Models\Kendaraan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class InsightService
{
    public function __construct(
        protected AhpTopsisService $spkService
    ) {}

    /**
     * Menghasilkan insight analitik lengkap 100% lokal (deterministik dari database)
     * berbasis 5 kriteria Full Benefit (C1-C5) dan 50 alternatif utama sesuai Laporan Akhir Kelompok 8.
     */
    public function generateAnalytics(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        // Evaluasi 50 alternatif utama sesuai Laporan Akhir Kelompok 8
        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, $kategori, 50);
        $rankings = $topsis['rankings'];
        $ahp = $topsis['ahp'];

        // Total keseluruhan periode (termasuk seluruh 99 penyewa unik)
        $allTxSummary = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->when($kategori !== 'Semua' && $kategori !== '', fn ($q) => $q->where('penyewas.kategori_penyewa', $kategori))
            ->selectRaw('COUNT(DISTINCT transaksis.penyewa_id) as total_penyewa_unik, COUNT(transaksis.id) as total_order, COALESCE(SUM(transaksis.durasi_hari), 0) as total_hari, COALESCE(SUM(transaksis.total_harga), 0) as total_omzet')
            ->first();

        $totalPenyewaEvaluasi = count($rankings);
        $totalPenyewaUnik = (int) ($allTxSummary->total_penyewa_unik ?? $totalPenyewaEvaluasi);
        $totalOmzet = (float) ($allTxSummary->total_omzet ?? array_sum(array_column($rankings, 'C1')));
        $totalHari = (int) ($allTxSummary->total_hari ?? array_sum(array_column($rankings, 'C2')));
        $totalOrder = (int) ($allTxSummary->total_order ?? array_sum(array_column($rankings, 'C3')));

        // 1. Analisis Pareto (Konsentrasi Omzet Tier 1 Top 5 & Penerima Reward Top 15)
        $top5 = array_slice($rankings, 0, 5);
        $top15 = array_slice($rankings, 0, 15);
        $omzetTop5 = array_sum(array_column($top5, 'C1'));
        $omzetTop15 = array_sum(array_column($top15, 'C1'));

        $paretoTop5Pct = $totalOmzet > 0 ? round(($omzetTop5 / $totalOmzet) * 100, 1) : 0.0;
        $paretoTop15Pct = $totalOmzet > 0 ? round(($omzetTop15 / $totalOmzet) * 100, 1) : 0.0;

        // 2. Deteksi Pelanggan Potensial dengan Kontinuitas Bulan Aktif Rendah (C4 <= 3 bulan)
        //    (Omzet tinggi >= Rp 8jt atau peringkat <= 25 tetapi baru aktif <= 3 bulan dari 6 bulan)
        $lowContinuityRisks = [];
        foreach ($rankings as $row) {
            $isHighValue = ($row['rank'] <= 25) || ($row['C1'] >= 8000000);
            if ($isHighValue && $row['C4'] <= 3) {
                $severity = $row['C4'] <= 2 ? 'Tinggi' : 'Sedang';
                $action = $row['rank'] <= 5
                    ? 'Prioritas Kontrak Tier 1: Tawarkan kontrak penyewaan rutin bulanan + reward Rp100.000/hari agar aktif penuh 6 bulan.'
                    : ($row['C4'] <= 2
                        ? 'Aktivasi Retensi: Penyewa bernilai besar namun baru aktif ' . $row['C4'] . ' bulan; kirim promo penawaran berulang.'
                        : 'Jaga Kontinuitas: Jadwalkan follow-up bulanan untuk mengonversi dari penyewa musiman menjadi pelanggan loyal rutin.');

                $lowContinuityRisks[] = [
                    'penyewa_id' => $row['penyewa_id'],
                    'rank' => $row['rank'],
                    'kode_alternatif' => $row['kode_alternatif'],
                    'nama_penyewa' => $row['nama_penyewa'],
                    'kategori_penyewa' => $row['kategori_penyewa'],
                    'omzet' => $row['C1'],
                    'durasi' => $row['C2'],
                    'frekuensi' => $row['C3'],
                    'kontinuitas' => $row['C4'],
                    'tgl_order_terakhir' => $row['tgl_order_terakhir'],
                    'v_i' => $row['v_i'],
                    'severity' => $severity,
                    'rekomendasi' => $action,
                ];
            }
        }
        usort($lowContinuityRisks, fn ($a, $b) => $b['omzet'] <=> $a['omzet']);

        // 3. Peluang Upselling Kelas Armada (Durasi >= 15 hari / Omzet >= 8jt tetapi C5 <= 2.35)
        $upsellOpportunities = [];
        foreach ($rankings as $row) {
            if (($row['C2'] >= 15 || $row['C1'] >= 8000000) && $row['C5'] <= 2.35) {
                $targetKelas = $row['C5'] < 1.8 ? 'Innova Reborn / Zenix G' : 'Innova Zenix G / Zenix Q';
                $avgTarifSaatIni = $row['C2'] > 0 ? round($row['C1'] / $row['C2']) : 0;
                $estimasiKenaikan = (int) round($row['C2'] * 125000);

                $upsellOpportunities[] = [
                    'penyewa_id' => $row['penyewa_id'],
                    'rank' => $row['rank'],
                    'kode_alternatif' => $row['kode_alternatif'],
                    'nama_penyewa' => $row['nama_penyewa'],
                    'kategori_penyewa' => $row['kategori_penyewa'],
                    'omzet' => $row['C1'],
                    'durasi' => $row['C2'],
                    'frekuensi' => $row['C3'],
                    'indeks_c5' => $row['C5'],
                    'avg_tarif_harian' => $avgTarifSaatIni,
                    'target_upgrade' => $targetKelas,
                    'potensi_tambahan' => $estimasiKenaikan,
                ];
            }
        }
        usort($upsellOpportunities, fn ($a, $b) => $b['durasi'] <=> $a['durasi']);

        // 4. Performa & Utilisasi Armada (13 Unit)
        $totalDaysInPeriod = max(1, (int) Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $unitStats = Kendaraan::query()
            ->leftJoin('transaksis', function ($join) use ($startDate, $endDate) {
                $join->on('kendaraans.id', '=', 'transaksis.kendaraan_id')
                     ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);
            })
            ->leftJoin('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->when($kategori !== 'Semua' && $kategori !== '', function ($q) use ($kategori) {
                $q->where(function ($sub) use ($kategori) {
                    $sub->where('penyewas.kategori_penyewa', $kategori)
                        ->orWhereNull('transaksis.id');
                });
            })
            ->selectRaw('
                kendaraans.id,
                kendaraans.unit_clean,
                kendaraans.kelas_armada,
                kendaraans.skor_unit,
                kendaraans.status,
                COUNT(transaksis.id) as total_order,
                COALESCE(SUM(transaksis.durasi_hari), 0) as total_hari,
                COALESCE(SUM(transaksis.total_harga), 0) as total_omzet
            ')
            ->groupBy('kendaraans.id', 'kendaraans.unit_clean', 'kendaraans.kelas_armada', 'kendaraans.skor_unit', 'kendaraans.status')
            ->orderByDesc('total_omzet')
            ->get()
            ->map(function ($u) use ($totalDaysInPeriod) {
                $utilisasiPct = min(100, round(($u->total_hari / $totalDaysInPeriod) * 100, 1));
                $revPerDay = $u->total_hari > 0 ? round($u->total_omzet / $u->total_hari) : 0;

                return [
                    'id' => $u->id,
                    'unit_clean' => $u->unit_clean,
                    'kelas_armada' => $u->kelas_armada,
                    'skor_unit' => $u->skor_unit,
                    'status' => $u->status,
                    'total_order' => (int) $u->total_order,
                    'total_hari' => (int) $u->total_hari,
                    'total_omzet' => (float) $u->total_omzet,
                    'utilisasi_pct' => $utilisasiPct,
                    'rev_per_day' => $revPerDay,
                ];
            })
            ->values()
            ->all();

        $avgUtilisasi = count($unitStats) > 0
            ? round(array_sum(array_column($unitStats, 'utilisasi_pct')) / count($unitStats), 1)
            : 0.0;

        $topUnit = $unitStats[0] ?? null;
        $underutilizedUnits = array_values(array_filter($unitStats, fn ($u) => $u['utilisasi_pct'] < $avgUtilisasi));
        usort($underutilizedUnits, fn ($a, $b) => $a['utilisasi_pct'] <=> $b['utilisasi_pct']);

        // 5. Perbandingan Segmen B2B vs B2C (dari seluruh transaksi periode)
        $segRows = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->selectRaw('penyewas.kategori_penyewa, COUNT(DISTINCT penyewas.id) as jumlah_penyewa, COUNT(transaksis.id) as orders, COALESCE(SUM(transaksis.durasi_hari), 0) as durasi, COALESCE(SUM(transaksis.total_harga), 0) as omzet')
            ->groupBy('penyewas.kategori_penyewa')
            ->get()
            ->keyBy('kategori_penyewa');

        $b2b = $segRows->get('Perusahaan / Instansi / Agen');
        $b2c = $segRows->get('Perorangan');

        $omzetB2B = (float) ($b2b->omzet ?? 0);
        $omzetB2C = (float) ($b2c->omzet ?? 0);
        $countB2B = (int) ($b2b->jumlah_penyewa ?? 0);
        $countB2C = (int) ($b2c->jumlah_penyewa ?? 0);
        $totalSegOmzet = max(1, $omzetB2B + $omzetB2C);

        $segmentComparison = [
            'b2b' => [
                'count' => $countB2B,
                'omzet' => $omzetB2B,
                'share_pct' => round(($omzetB2B / $totalSegOmzet) * 100, 2),
                'avg_omzet' => $countB2B > 0 ? round($omzetB2B / $countB2B) : 0,
            ],
            'b2c' => [
                'count' => $countB2C,
                'omzet' => $omzetB2C,
                'share_pct' => round(($omzetB2C / $totalSegOmzet) * 100, 2),
                'avg_omzet' => $countB2C > 0 ? round($omzetB2C / $countB2C) : 0,
            ],
        ];

        // 6. Tren Bulanan & Pertumbuhan MoM
        $monthlyQuery = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);

        if ($kategori !== 'Semua' && $kategori !== '') {
            $monthlyQuery->where('penyewas.kategori_penyewa', $kategori);
        }

        $monthlyRows = $monthlyQuery
            ->selectRaw('transaksis.periode_bulan, COUNT(transaksis.id) as orders, COALESCE(SUM(transaksis.durasi_hari), 0) as durasi, COALESCE(SUM(transaksis.total_harga), 0) as omzet')
            ->groupBy('transaksis.periode_bulan')
            ->orderBy('transaksis.periode_bulan')
            ->get();

        $monthlyInsights = [];
        $prevOmzet = null;
        $peakMonth = null;
        $lowestMonth = null;

        foreach ($monthlyRows as $m) {
            $omzet = (float) $m->omzet;
            $momPct = ($prevOmzet !== null && $prevOmzet > 0)
                ? round((($omzet - $prevOmzet) / $prevOmzet) * 100, 1)
                : null;

            $item = [
                'periode' => $m->periode_bulan,
                'orders' => (int) $m->orders,
                'durasi' => (int) $m->durasi,
                'omzet' => $omzet,
                'mom_pct' => $momPct,
            ];

            if ($peakMonth === null || $omzet > $peakMonth['omzet']) {
                $peakMonth = $item;
            }
            if ($lowestMonth === null || $omzet < $lowestMonth['omzet']) {
                $lowestMonth = $item;
            }

            $monthlyInsights[] = $item;
            $prevOmzet = $omzet;
        }

        // 7. Key Takeaways (Ringkasan Poin Otomatis Tanpa AI)
        $autoHighlights = [];

        if ($totalPenyewaEvaluasi > 0 && isset($top5[0])) {
            $autoHighlights[] = [
                'tag' => 'Konsentrasi Pareto & Reward',
                'tone' => 'crimson',
                'judul' => "Top 5 Tier 1 VIP Menyumbang {$paretoTop5Pct}% Total Omzet",
                'deskripsi' => "Lima penerima reward Tier 1 (potongan Rp100.000/hr maks. 2 order & kontrak, dipimpin {$top5[0]['nama_penyewa']} dengan skor " . number_format($top5[0]['v_i'], 6) . ") menghasilkan Rp " . number_format($omzetTop5, 0, ',', '.') . ". Gabungan Tier 1 & Tier 2 (Top 15) menyumbang {$paretoTop15Pct}% omzet.",
            ];
        }

        if (count($lowContinuityRisks) > 0) {
            $topRisk = $lowContinuityRisks[0];
            $autoHighlights[] = [
                'tag' => 'Target Kontrak & Kontinuitas',
                'tone' => 'amber',
                'judul' => count($lowContinuityRisks) . ' Penyewa Omzet Tinggi Baru Aktif <= 3 Bulan',
                'deskripsi' => "Contoh utama: {$topRisk['nama_penyewa']} (Peringkat #{$topRisk['rank']}, omzet Rp " . number_format($topRisk['omzet'], 0, ',', '.') . ") baru aktif {$topRisk['kontinuitas']} dari 6 bulan. Sangat potensial ditawari kontrak jangka panjang agar kontinuitas sewa meningkat ke 6 bulan penuh.",
            ];
        }

        if (count($upsellOpportunities) > 0) {
            $topUpsell = $upsellOpportunities[0];
            $autoHighlights[] = [
                'tag' => 'Peluang Upselling Armada',
                'tone' => 'emerald',
                'judul' => "Potensi Upgrade Kelas Unit pada {$topUpsell['nama_penyewa']}",
                'deskripsi' => "{$topUpsell['nama_penyewa']} mencatat durasi {$topUpsell['durasi']} hari dengan indeks kelas unit " . number_format($topUpsell['indeks_c5'], 2) . ". Penawaran upgrade ke {$topUpsell['target_upgrade']} dengan insentif potongan reward berpotensi meningkatkan margin sewa.",
            ];
        }

        if ($peakMonth !== null) {
            $autoHighlights[] = [
                'tag' => 'Puncak Permintaan',
                'tone' => 'blue',
                'judul' => "Bulan {$peakMonth['periode']} Menjadi Puncak Transaksi",
                'deskripsi' => "Mencatat omzet Rp " . number_format($peakMonth['omzet'], 0, ',', '.') . " ({$peakMonth['orders']} order, {$peakMonth['durasi']} hari sewa). Utilisasi rata-rata 13 unit armada sepanjang periode mencapai {$avgUtilisasi}%.",
            ];
        }

        // Hitung jumlah penyewa yang aktif penuh 6 bulan (C4 = 6)
        $full6MonthsCount = count(array_filter($rankings, fn ($r) => $r['C4'] >= 6));

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'kategori' => $kategori,
                'total_days' => $totalDaysInPeriod,
            ],
            'summary' => [
                'total_penyewa' => $totalPenyewaEvaluasi,
                'total_penyewa_unik' => $totalPenyewaUnik,
                'total_omzet' => $totalOmzet,
                'total_hari' => $totalHari,
                'total_order' => $totalOrder,
                'omzet_top5' => $omzetTop5,
                'omzet_top15' => $omzetTop15,
                'pareto_top5_pct' => $paretoTop5Pct,
                'pareto_top15_pct' => $paretoTop15Pct,
                'full_6_months_count' => $full6MonthsCount,
                'avg_utilisasi' => $avgUtilisasi,
                'cr_ahp' => $ahp['cr'],
                'ahp_consistent' => $ahp['is_consistent'],
            ],
            'highlights' => $autoHighlights,
            'low_continuity_risks' => $lowContinuityRisks,
            'upsell_opportunities' => $upsellOpportunities,
            'unit_stats' => $unitStats,
            'top_unit' => $topUnit,
            'underutilized_units' => $underutilizedUnits,
            'segment_comparison' => $segmentComparison,
            'monthly_insights' => $monthlyInsights,
            'peak_month' => $peakMonth,
            'lowest_month' => $lowestMonth,
            'top5' => $top5,
            'ahp' => $ahp,
        ];
    }

    /**
     * Memeriksa apakah API Key AI sudah terpasang di konfigurasi (.env)
     */
    public function isGeminiConfigured(): bool
    {
        return trim((string) config('services.gemini.api_key', '')) !== '';
    }

    /**
     * Mengirim pertanyaan + konteks data riil PT DID Grup ke AI API (Groq / Google AI Studio / Vertex AI).
     * Jika API key belum diisi atau gagal, mengembalikan fallback analisis lokal agar tetap berjalan lancar.
     */
    public function askGemini(
        string $question,
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        $analytics = $this->generateAnalytics($startDate, $endDate, $kategori);
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash'));

        if ($apiKey === '') {
            return [
                'mode' => 'local_fallback',
                'model' => 'Rule-Based Engine Lokal',
                'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
                'notice' => 'GEMINI_API_KEY belum diisi di file .env. Jawaban di atas dihasilkan oleh mesin analitik lokal dari database PT DID Grup Indonesia.',
            ];
        }

        $contextText = $this->buildAiContext($analytics);

        $systemPrompt = "Anda adalah Konsultan Analitik Bisnis & Manajemen Armada senior untuk PT DID Grup Indonesia (rental mobil 13 unit: 6 Zenix Q, 1 Zenix G, 4 Innova Reborn, 2 Avanza Veloz).\n"
            . "Sistem SPK menggunakan 5 kriteria 100% BENEFIT (C1 Omzet, C2 Durasi Sewa dalam hari, C3 Frekuensi, C4 Kontinuitas Bulan Aktif 1-6 bulan, C5 Indeks Kelas Armada) pada 50 alternatif utama (A1-A50) untuk menetapkan reward potongan harga Tier 1 (Rp100.000 per hari untuk maksimal 2 order terbaru + penawaran kontrak jangka panjang) dan Tier 2 (Rp50.000 per hari untuk maksimal 2 order terbaru).\n"
            . "Jawab pertanyaan dalam Bahasa Indonesia yang ringkas, terstruktur, dan 100% berdasar data riil berikut. Tulis dalam teks biasa yang bersih (gunakan poin bernomor 1, 2, 3 atau strip '-'). DILARANG mengarang angka di luar data, DILARANG memakai tabel markdown (|---|), tanda bintang (**), atau sintaks LaTeX.\n\n"
            . "DATA RIIL SPK AHP-TOPSIS PT DID GRUP INDONESIA:\n"
            . $contextText;

        return $this->dispatchAiPrompt(
            $systemPrompt,
            $question,
            fn () => $this->generateLocalFallbackAnswer($question, $analytics),
            $apiKey,
            $model
        );
    }

    /**
     * Menghasilkan insight keputusan khusus berbasis hasil pemeringkatan TOPSIS
     * (dekomposisi kontribusi #1, radar kenaikan Tier, evaluasi dampak kuota diskon, dan target kontrak).
     */
    public function generateRankingInsights(
        array $topsis,
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        $rankings = $topsis['rankings'] ?? [];
        $kriterias = $topsis['kriterias'] ?? collect();
        $ahp = $topsis['ahp'] ?? [];
        $weights = $ahp['weights'] ?? [];
        $idealPos = $topsis['ideal_positive'] ?? [];

        $count = count($rankings);
        if ($count === 0) {
            return [
                'has_data' => false,
                'period' => ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori],
                'summary' => [],
                'champion_contributions' => [],
                'top_driver' => null,
                'weakest_gap' => null,
                'tier_clusters' => [],
                'reward_impact' => [],
                'promotion_watch' => ['to_tier1' => [], 'to_tier2' => []],
                'contract_targets' => [],
                'decision_cards' => [],
            ];
        }

        $champion = $rankings[0];
        $runnerUp = $rankings[1] ?? null;
        $lowest = $rankings[$count - 1];
        $tier1Cutoff = $rankings[min(4, $count - 1)];
        $tier1Next = $rankings[5] ?? null;
        $tier2Cutoff = $rankings[min(14, $count - 1)];
        $tier2Next = $rankings[15] ?? null;

        $totalOmzetAll = (float) array_sum(array_column($rankings, 'C1'));
        $avgVi = array_sum(array_column($rankings, 'v_i')) / $count;

        $summary = [
            'total_alternatif' => $count,
            'champion' => $champion,
            'lowest' => $lowest,
            'vi_spread' => round($champion['v_i'] - $lowest['v_i'], 6),
            'avg_vi' => round($avgVi, 6),
            'margin_top1_vs_top2' => $runnerUp ? round($champion['v_i'] - $runnerUp['v_i'], 6) : 0.0,
            'tier1_cutoff_vi' => round($tier1Cutoff['v_i'], 6),
            'tier1_cutoff_name' => $tier1Cutoff['nama_penyewa'],
            'margin_tier1_boundary' => $tier1Next ? round($tier1Cutoff['v_i'] - $tier1Next['v_i'], 6) : 0.0,
            'tier2_cutoff_vi' => round($tier2Cutoff['v_i'], 6),
            'tier2_cutoff_name' => $tier2Cutoff['nama_penyewa'],
            'margin_tier2_boundary' => $tier2Next ? round($tier2Cutoff['v_i'] - $tier2Next['v_i'], 6) : 0.0,
            'total_omzet' => $totalOmzetAll,
            'cr_ahp' => (float) ($ahp['cr'] ?? 0.0),
            'is_consistent' => (bool) ($ahp['is_consistent'] ?? true),
        ];

        // 1. Dekomposisi Kontribusi Kriteria Juara #1 (y1,j vs rata-rata seluruh alternatif & A+)
        $championContributions = [];
        $topDriver = null;
        $weakestGap = null;

        foreach ($kriterias as $k) {
            $kode = $k->kode;
            $weight = (float) ($weights[$kode] ?? $k->bobot_ahp);
            $yBest = (float) ($champion['values_y'][$kode] ?? 0.0);
            $sumY = 0.0;
            foreach ($rankings as $r) {
                $sumY += (float) ($r['values_y'][$kode] ?? 0.0);
            }
            $yAvg = $sumY / $count;
            $aPos = (float) ($idealPos[$kode] ?? 0.0);
            $ratioVsAvg = $yAvg > 0 ? round($yBest / $yAvg, 2) : 0.0;
            $gapIdeal = abs($aPos - $yBest);
            $achievementPct = $aPos > 0 ? round(($yBest / $aPos) * 100, 1) : 100.0;

            $item = [
                'kode' => $kode,
                'nama' => $k->nama_kriteria,
                'atribut' => $k->atribut,
                'weight' => $weight,
                'weight_pct' => round($weight * 100, 2),
                'y_best' => $yBest,
                'y_avg' => $yAvg,
                'ideal_pos' => $aPos,
                'ratio_vs_avg' => $ratioVsAvg,
                'gap_ideal' => $gapIdeal,
                'achievement_pct' => $achievementPct,
            ];
            $championContributions[] = $item;

            if ($topDriver === null || $yBest > $topDriver['y_best']) {
                $topDriver = $item;
            }
            if ($weakestGap === null || $gapIdeal > $weakestGap['gap_ideal']) {
                $weakestGap = $item;
            }
        }

        // 2. Profil Klaster Tier 1 (#1-#5), Tier 2 (#6-#15), Tier 3 (#16+) + Proyeksi Beban Diskon Maks 2 Order
        $tierBuckets = [
            'Tier 1' => [
                'label' => 'Tier 1 — VIP Utama (#1–#5)',
                'reward' => 'Diskon Rp100.000/hr (maks. 2 order) + Kontrak',
                'discount_rate' => 100000,
                'rows' => array_filter($rankings, fn ($r) => $r['rank'] <= 5),
            ],
            'Tier 2' => [
                'label' => 'Tier 2 — Penyewa Loyal (#6–#15)',
                'reward' => 'Diskon Rp50.000/hr (maks. 2 order)',
                'discount_rate' => 50000,
                'rows' => array_filter($rankings, fn ($r) => $r['rank'] >= 6 && $r['rank'] <= 15),
            ],
            'Tier 3' => [
                'label' => 'Tier 3 — Reguler (#16+)',
                'reward' => 'Tarif Standar Normal (Rp0)',
                'discount_rate' => 0,
                'rows' => array_filter($rankings, fn ($r) => $r['rank'] >= 16),
            ],
        ];

        $tierClusters = [];
        $estSubsidiTier1 = 0.0;
        $estSubsidiTier2 = 0.0;
        $omzetTier1 = 0.0;
        $omzetTier2 = 0.0;

        foreach ($tierBuckets as $slug => $bucket) {
            $rows = array_values($bucket['rows']);
            $nBucket = count($rows);
            $sumOmzet = (float) array_sum(array_column($rows, 'C1'));
            $sharePct = $totalOmzetAll > 0 ? round(($sumOmzet / $totalOmzetAll) * 100, 1) : 0.0;
            $avgBucketVi = $nBucket > 0 ? round(array_sum(array_column($rows, 'v_i')) / $nBucket, 6) : 0.0;
            $avgDurasi = $nBucket > 0 ? round(array_sum(array_column($rows, 'C2')) / $nBucket, 1) : 0.0;
            $avgFrek = $nBucket > 0 ? round(array_sum(array_column($rows, 'C3')) / $nBucket, 1) : 0.0;
            $avgKont = $nBucket > 0 ? round(array_sum(array_column($rows, 'C4')) / $nBucket, 1) : 0.0;
            $avgIndeks = $nBucket > 0 ? round(array_sum(array_column($rows, 'C5')) / $nBucket, 2) : 0.0;

            $estSubsidi = 0.0;
            if ($bucket['discount_rate'] > 0) {
                foreach ($rows as $r) {
                    $avgDaysPerOrder = $r['C3'] > 0 ? ($r['C2'] / $r['C3']) : 0.0;
                    $eligibleOrders = min(2, max(1, (int) $r['C3']));
                    $estSubsidi += $avgDaysPerOrder * $eligibleOrders * $bucket['discount_rate'];
                }
            }

            if ($slug === 'Tier 1') {
                $estSubsidiTier1 = $estSubsidi;
                $omzetTier1 = $sumOmzet;
            } elseif ($slug === 'Tier 2') {
                $estSubsidiTier2 = $estSubsidi;
                $omzetTier2 = $sumOmzet;
            }

            $tierClusters[] = [
                'slug' => $slug,
                'label' => $bucket['label'],
                'reward' => $bucket['reward'],
                'count' => $nBucket,
                'omzet' => $sumOmzet,
                'share_pct' => $sharePct,
                'avg_vi' => $avgBucketVi,
                'avg_durasi' => $avgDurasi,
                'avg_frek' => $avgFrek,
                'avg_kontinuitas' => $avgKont,
                'avg_indeks' => $avgIndeks,
                'est_subsidi' => round($estSubsidi),
            ];
        }

        $totalEstSubsidi = round($estSubsidiTier1 + $estSubsidiTier2);
        $omzetPenerimaReward = $omzetTier1 + $omzetTier2;
        $rewardImpact = [
            'omzet_tier1' => $omzetTier1,
            'omzet_tier2' => $omzetTier2,
            'omzet_reward_combined' => $omzetPenerimaReward,
            'share_reward_pct' => $totalOmzetAll > 0 ? round(($omzetPenerimaReward / $totalOmzetAll) * 100, 1) : 0.0,
            'est_subsidi_tier1' => round($estSubsidiTier1),
            'est_subsidi_tier2' => round($estSubsidiTier2),
            'total_est_subsidi' => $totalEstSubsidi,
            'subsidi_vs_reward_omzet_pct' => $omzetPenerimaReward > 0 ? round(($totalEstSubsidi / $omzetPenerimaReward) * 100, 2) : 0.0,
            'subsidi_vs_total_omzet_pct' => $totalOmzetAll > 0 ? round(($totalEstSubsidi / $totalOmzetAll) * 100, 2) : 0.0,
        ];

        // 3. Radar Kenaikan Tier (Kandidat Perbatasan #6-#8 menuju Tier 1, dan #16-#18 menuju Tier 2)
        $tier1AvgY = [];
        $tier2AvgY = [];
        foreach ($kriterias as $k) {
            $kode = $k->kode;
            $t1Rows = array_slice($rankings, 0, min(5, $count));
            $t2Rows = array_slice($rankings, 5, min(10, max(0, $count - 5)));
            $tier1AvgY[$kode] = count($t1Rows) > 0
                ? array_sum(array_map(fn ($r) => (float) ($r['values_y'][$kode] ?? 0.0), $t1Rows)) / count($t1Rows)
                : 0.0;
            $tier2AvgY[$kode] = count($t2Rows) > 0
                ? array_sum(array_map(fn ($r) => (float) ($r['values_y'][$kode] ?? 0.0), $t2Rows)) / count($t2Rows)
                : 0.0;
        }

        $buildPromotionCandidate = function (array $row, array $benchmarkRow, array $targetAvgY, string $targetTierLabel) use ($kriterias): array {
            $gapVi = max(0.0, round($benchmarkRow['v_i'] - $row['v_i'], 6));
            $bestLever = null;
            $maxDeficit = -1.0;

            foreach ($kriterias as $k) {
                $kode = $k->kode;
                $yCand = (float) ($row['values_y'][$kode] ?? 0.0);
                $yTarget = (float) ($targetAvgY[$kode] ?? 0.0);
                $deficit = max(0.0, $yTarget - $yCand);
                if ($bestLever === null || $deficit > $maxDeficit) {
                    $maxDeficit = $deficit;
                    $bestLever = [
                        'kode' => $kode,
                        'nama' => $k->nama_kriteria,
                        'deficit_y' => round($deficit, 6),
                    ];
                }
            }

            $leverCode = $bestLever['kode'] ?? 'C1';
            $actionText = match ($leverCode) {
                'C1' => 'Dorong penambahan transaksi paket/durasi bernilai omzet tinggi agar jarak skor Vi tertutup.',
                'C2' => 'Tawarkan paket perpanjangan hari sewa mingguan/bulanan untuk mendongkrak total durasi (C2).',
                'C3' => 'Berikan pengingat repeat order rutin setiap bulan untuk meningkatkan frekuensi order (C3).',
                'C4' => 'Jaga agar aktif menyewa tiap bulan (C4 menuju 6 bulan) melalui follow-up berkala Marketing.',
                'C5' => 'Arahkan sewa ke unit kelas atas (Innova Zenix G / Q) guna mendongkrak indeks C5.',
                default => 'Tingkatkan kontribusi pada kriteria prioritas utama agar naik ke ' . $targetTierLabel . '.',
            };

            return [
                'penyewa_id' => $row['penyewa_id'],
                'rank' => $row['rank'],
                'kode_alternatif' => $row['kode_alternatif'],
                'nama_penyewa' => $row['nama_penyewa'],
                'kategori_penyewa' => $row['kategori_penyewa'],
                'v_i' => round($row['v_i'], 6),
                'omzet' => $row['C1'],
                'durasi' => $row['C2'],
                'frekuensi' => $row['C3'],
                'kontinuitas' => $row['C4'],
                'indeks_c5' => $row['C5'],
                'gap_vi' => $gapVi,
                'target_tier' => $targetTierLabel,
                'benchmark_rank' => $benchmarkRow['rank'],
                'benchmark_name' => $benchmarkRow['nama_penyewa'],
                'lever_kode' => $leverCode,
                'lever_nama' => $bestLever['nama'] ?? 'Total Pendapatan',
                'rekomendasi' => $actionText,
            ];
        };

        $toTier1 = [];
        if ($count > 5) {
            foreach (array_slice($rankings, 5, 3) as $cand) {
                $toTier1[] = $buildPromotionCandidate($cand, $tier1Cutoff, $tier1AvgY, 'Tier 1 VIP (#1–#5)');
            }
        }

        $toTier2 = [];
        if ($count > 15) {
            foreach (array_slice($rankings, 15, 3) as $cand) {
                $toTier2[] = $buildPromotionCandidate($cand, $tier2Cutoff, $tier2AvgY, 'Tier 2 Loyal (#6–#15)');
            }
        }

        // 4. Prioritas Penawaran Kontrak Jangka Panjang berbasis Peringkat (Tier 1 & Tier 2/Borderline dengan C4 rendah atau B2B)
        $contractTargets = [];
        foreach (array_slice($rankings, 0, min(20, $count)) as $r) {
            $isPriorityContract = ($r['rank'] <= 5) || ($r['C4'] <= 3 && $r['C1'] >= 13000000) || ($r['kategori_penyewa'] !== 'Perorangan' && $r['rank'] <= 15);
            if ($isPriorityContract) {
                $alasan = $r['rank'] <= 5
                    ? ($r['C4'] < 6
                        ? "Tier 1 VIP dengan kontinuitas {$r['C4']}/6 bln — kontrak rutin akan mengunci retensi 6 bulan penuh."
                        : 'Tier 1 VIP aktif penuh — layak dikunci dengan kontrak jangka panjang prioritas.')
                    : ($r['C4'] <= 3
                        ? "Omzet besar (Rp " . number_format($r['C1'], 0, ',', '.') . ") namun baru aktif {$r['C4']}/6 bln — target konversi kontrak bulanan."
                        : 'Mitra B2B di Tier 2 — potensial ditingkatkan menjadi kontrak korporat berkala.');

                $contractTargets[] = [
                    'penyewa_id' => $r['penyewa_id'],
                    'rank' => $r['rank'],
                    'kode_alternatif' => $r['kode_alternatif'],
                    'nama_penyewa' => $r['nama_penyewa'],
                    'kategori_penyewa' => $r['kategori_penyewa'],
                    'v_i' => round($r['v_i'], 6),
                    'omzet' => $r['C1'],
                    'durasi' => $r['C2'],
                    'kontinuitas' => $r['C4'],
                    'alasan' => $alasan,
                ];
            }
        }

        // 5. Kartu Keputusan Otomatis Khusus Ranking TOPSIS
        $decisionCards = [];
        if ($topDriver !== null) {
            $decisionCards[] = [
                'tag' => 'Penentu Juara #1',
                'tone' => 'crimson',
                'judul' => "{$champion['kode_alternatif']} {$champion['nama_penyewa']} Unggul ({$topDriver['kode']}: {$topDriver['ratio_vs_avg']}× Rata-rata)",
                'deskripsi' => "Skor Vi " . number_format($champion['v_i'], 6) . " (selisih +" . number_format($summary['margin_top1_vs_top2'], 6) . " dari #2). Kontribusi terbobot terbesar berasal dari {$topDriver['nama']} (y = " . number_format($topDriver['y_best'], 6) . ", {$topDriver['achievement_pct']}% dari ideal A+).",
            ];
        }

        if (! empty($toTier2) || ! empty($toTier1)) {
            $nearest = $toTier2[0] ?? $toTier1[0];
            if (! empty($toTier1) && ! empty($toTier2)) {
                $nearest = $toTier2[0]['gap_vi'] <= $toTier1[0]['gap_vi'] ? $toTier2[0] : $toTier1[0];
            }
            $decisionCards[] = [
                'tag' => 'Radar Kenaikan Tier',
                'tone' => 'amber',
                'judul' => "#{$nearest['rank']} {$nearest['nama_penyewa']} Hanya Terpaut " . number_format($nearest['gap_vi'], 6) . " ke {$nearest['target_tier']}",
                'deskripsi' => "Kandidat perbatasan paling dekat naik kelas. Pengungkit terbesarnya adalah {$nearest['lever_kode']} ({$nearest['lever_nama']}): {$nearest['rekomendasi']}",
            ];
        }

        $decisionCards[] = [
            'tag' => 'Kelayakan Anggaran Reward',
            'tone' => 'emerald',
            'judul' => "Estimasi Subsidi Maks. 2 Order Hanya {$rewardImpact['subsidi_vs_reward_omzet_pct']}% dari Omzet Tier 1–2",
            'deskripsi' => "Penerima reward Tier 1 & 2 menyumbang {$rewardImpact['share_reward_pct']}% omzet (Rp " . number_format($rewardImpact['omzet_reward_combined'], 0, ',', '.') . "), sementara estimasi total diskon kuota 2 order terbaru hanya Rp " . number_format($rewardImpact['total_est_subsidi'], 0, ',', '.') . " ({$rewardImpact['subsidi_vs_total_omzet_pct']}% total omzet).",
        ];

        $lowContContract = collect($contractTargets)->firstWhere('kontinuitas', '<=', 3);
        if ($lowContContract) {
            $decisionCards[] = [
                'tag' => 'Prioritas Penawaran Kontrak',
                'tone' => 'blue',
                'judul' => "Bidik Kontrak Rutin ke #{$lowContContract['rank']} {$lowContContract['nama_penyewa']} (Aktif {$lowContContract['kontinuitas']}/6 Bln)",
                'deskripsi' => $lowContContract['alasan'],
            ];
        } else {
            $decisionCards[] = [
                'tag' => 'Pemisahan Tier Tegas',
                'tone' => 'blue',
                'judul' => "Rentang Skor Vi " . number_format($lowest['v_i'], 6) . " – " . number_format($champion['v_i'], 6),
                'deskripsi' => "Batas Tier 1 (#5) di Vi " . number_format($summary['tier1_cutoff_vi'], 6) . " dan Tier 2 (#15) di Vi " . number_format($summary['tier2_cutoff_vi'], 6) . " memisahkan penyewa VIP dari reguler ({$lowest['nama_penyewa']} #{$lowest['rank']}) secara objektif.",
            ];
        }

        return [
            'has_data' => true,
            'period' => ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori],
            'summary' => $summary,
            'champion_contributions' => $championContributions,
            'top_driver' => $topDriver,
            'weakest_gap' => $weakestGap,
            'tier_clusters' => $tierClusters,
            'reward_impact' => $rewardImpact,
            'promotion_watch' => [
                'to_tier1' => $toTier1,
                'to_tier2' => $toTier2,
            ],
            'contract_targets' => $contractTargets,
            'decision_cards' => $decisionCards,
        ];
    }

    /**
     * Tanya AI khusus keputusan berbasis hasil ranking TOPSIS (Groq / Gemini / Fallback Lokal).
     */
    public function askRankingAi(
        string $question,
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua',
        ?int $limit = 50
    ): array {
        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, $kategori, $limit);
        $rankingInsight = $this->generateRankingInsights($topsis, $startDate, $endDate, $kategori);

        $apiKey = trim((string) config('services.gemini.api_key', ''));
        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash'));

        if ($apiKey === '') {
            return [
                'mode' => 'local_fallback',
                'model' => 'Mesin Analitik Ranking Lokal',
                'answer' => $this->generateLocalRankingFallbackAnswer($question, $rankingInsight, $topsis),
                'notice' => 'API Key AI belum diisi di .env. Jawaban di atas dihitung langsung oleh mesin analisis ranking lokal dari matriks TOPSIS.',
            ];
        }

        $contextText = $this->buildRankingAiContext($rankingInsight, $topsis);

        $systemPrompt = "Anda adalah Pakar Pengambilan Keputusan MADM (AHP-TOPSIS) untuk PT DID Grup Indonesia.\n"
            . "Tugas Anda adalah menganalisis hasil pemeringkatan TOPSIS berikut untuk membantu Direktur Utama (Ida Fitriyah), Direktur Pemasaran (Moh. Ambali), Admin (Fitri), dan Marketing (Dodi Purnama) mengambil keputusan strategis terkait:\n"
            . "- Penetapan Tier 1 VIP (#1-#5: diskon Rp100.000/hari maks 2 order + kontrak jangka panjang), Tier 2 Loyal (#6-#15: diskon Rp50.000/hari maks 2 order), dan Tier 3 Reguler (#16+).\n"
            . "- Penjelasan mengapa alternatif menang/kalah berdasarkan kontribusi terbobot y_ij dan jarak D+/D-.\n"
            . "- Identifikasi kandidat perbatasan yang hampir naik Tier dan strategi konkret penawarannya.\n"
            . "Jawab dalam Bahasa Indonesia yang padat, akurat, bernomor rapi (1, 2, 3 atau '-'), 100% berdasar angka di bawah. DILARANG mengarang angka di luar data, DILARANG memakai tabel markdown (|---|), tanda bintang (**), atau LaTeX.\n\n"
            . "DATA LENGKAP PERANKINGAN TOPSIS SAAT INI:\n"
            . $contextText;

        return $this->dispatchAiPrompt(
            $systemPrompt,
            $question,
            fn () => $this->generateLocalRankingFallbackAnswer($question, $rankingInsight, $topsis),
            $apiKey,
            $model
        );
    }

    /**
     * Helper tunggal untuk memanggil Groq / Gemini / Vertex Express dengan fallback lokal otomatis.
     */
    protected function dispatchAiPrompt(
        string $systemPrompt,
        string $question,
        callable $localFallback,
        string $apiKey,
        string $model
    ): array {
        $isGroq = str_starts_with($apiKey, 'gsk_');
        $isVertexExpress = str_starts_with($apiKey, 'AQ.');
        $endpoint = $isGroq
            ? 'https://api.groq.com/openai/v1/chat/completions'
            : ($isVertexExpress
                ? "https://aiplatform.googleapis.com/v1/publishers/google/models/{$model}:generateContent?key={$apiKey}"
                : "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}");

        try {
            $httpClient = Http::timeout(25);

            $gitCaBundle = 'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt';
            if (PHP_OS_FAMILY === 'Windows' && empty(ini_get('curl.cainfo')) && file_exists($gitCaBundle)) {
                $httpClient = $httpClient->withOptions(['verify' => $gitCaBundle]);
            }

            if ($isGroq) {
                $groqModel = ($model !== '' && ! str_starts_with($model, 'gemini-'))
                    ? $model
                    : 'openai/gpt-oss-120b';
                $response = $httpClient->withToken($apiKey)->post($endpoint, [
                    'model' => $groqModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $question],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 1500,
                ]);

                if ($response->failed()) {
                    $errorMsg = $response->json('error.message') ?? ('HTTP ' . $response->status());

                    return [
                        'mode' => 'error_fallback',
                        'model' => $groqModel,
                        'answer' => $localFallback(),
                        'notice' => "Koneksi Groq API gagal ({$errorMsg}). Menampilkan jawaban fallback dari mesin analitik lokal.",
                    ];
                }

                $text = $response->json('choices.0.message.content');
                if (! $text) {
                    return [
                        'mode' => 'error_fallback',
                        'model' => $groqModel,
                        'answer' => $localFallback(),
                        'notice' => 'Respon AI kosong. Menampilkan jawaban fallback lokal.',
                    ];
                }

                return [
                    'mode' => 'gemini_live',
                    'model' => 'Groq ' . $groqModel,
                    'answer' => trim($text),
                    'notice' => null,
                ];
            }

            $response = $httpClient->post($endpoint, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $systemPrompt . "\n\nPERTANYAAN MANAJEMEN:\n" . $question],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 1024,
                ],
            ]);

            if ($response->failed()) {
                $errorMsg = $response->json('error.message') ?? ('HTTP ' . $response->status());

                return [
                    'mode' => 'error_fallback',
                    'model' => $model,
                    'answer' => $localFallback(),
                    'notice' => "Koneksi Gemini API gagal ({$errorMsg}). Menampilkan jawaban fallback dari mesin analitik lokal.",
                ];
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            if (! $text) {
                return [
                    'mode' => 'error_fallback',
                    'model' => $model,
                    'answer' => $localFallback(),
                    'notice' => 'Respon Gemini kosong. Menampilkan jawaban fallback lokal.',
                ];
            }

            return [
                'mode' => 'gemini_live',
                'model' => $model,
                'answer' => trim($text),
                'notice' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'mode' => 'error_fallback',
                'model' => $model,
                'answer' => $localFallback(),
                'notice' => 'Tidak dapat menjangkau server AI API (' . $e->getMessage() . '). Menampilkan jawaban fallback lokal.',
            ];
        }
    }

    /**
     * Menyusun konteks terstruktur dari hasil TOPSIS (Kontribusi #1, Perbatasan Tier, Klaster & Ranking)
     */
    protected function buildRankingAiContext(array $insight, array $topsis): string
    {
        if (empty($insight['has_data'])) {
            return 'Belum ada data transaksi pada periode yang dipilih.';
        }

        $s = $insight['summary'];
        $ri = $insight['reward_impact'];
        $rankings = $topsis['rankings'];

        $lines = [
            "Periode: {$insight['period']['start_date']} s/d {$insight['period']['end_date']} | Segmen: {$insight['period']['kategori']} | Total Alternatif: {$s['total_alternatif']}",
            "Uji Konsistensi AHP: CR = " . number_format($s['cr_ahp'], 6) . ($s['is_consistent'] ? ' (KONSISTEN <= 0.10)' : ' (TIDAK KONSISTEN)'),
            "Ringkasan Skor Vi: Puncak #1 = " . number_format($s['champion']['v_i'], 6) . ", Terendah #{$s['lowest']['rank']} = " . number_format($s['lowest']['v_i'], 6) . ", Rata-rata Vi = " . number_format($s['avg_vi'], 6) . ", Batas Tier 1 (#5) = " . number_format($s['tier1_cutoff_vi'], 6) . ", Batas Tier 2 (#15) = " . number_format($s['tier2_cutoff_vi'], 6),
            "Dampak Anggaran Diskon Maks 2 Order: Omzet Tier 1+2 = Rp " . number_format($ri['omzet_reward_combined'], 0, ',', '.') . " ({$ri['share_reward_pct']}% total omzet); Estimasi Maks Diskon = Rp " . number_format($ri['total_est_subsidi'], 0, ',', '.') . " ({$ri['subsidi_vs_reward_omzet_pct']}% omzet Tier 1-2).",
            "",
            "KONTRIBUSI KRITERIA PADA PERINGKAT #1 ({$s['champion']['kode_alternatif']} {$s['champion']['nama_penyewa']}):",
        ];

        foreach ($insight['champion_contributions'] as $c) {
            $lines[] = "- {$c['kode']} {$c['nama']} (bobot {$c['weight_pct']}%): y1,j = " . number_format($c['y_best'], 6)
                . " | rata-rata = " . number_format($c['y_avg'], 6)
                . " | A+ = " . number_format($c['ideal_pos'], 6)
                . " | rasio = {$c['ratio_vs_avg']}x rata-rata ({$c['achievement_pct']}% dari ideal)";
        }

        $lines[] = "";
        $lines[] = "KANDIDAT PERBATASAN NAIK TIER:";
        foreach ($insight['promotion_watch']['to_tier1'] as $p) {
            $lines[] = "- Ke Tier 1: #{$p['rank']} {$p['nama_penyewa']} (Vi " . number_format($p['v_i'], 6) . ", gap " . number_format($p['gap_vi'], 6) . " ke #5, pengungkit {$p['lever_kode']} {$p['lever_nama']})";
        }
        foreach ($insight['promotion_watch']['to_tier2'] as $p) {
            $lines[] = "- Ke Tier 2: #{$p['rank']} {$p['nama_penyewa']} (Vi " . number_format($p['v_i'], 6) . ", gap " . number_format($p['gap_vi'], 6) . " ke #15, pengungkit {$p['lever_kode']} {$p['lever_nama']})";
        }

        $lines[] = "";
        $lines[] = "DAFTAR PERINGKAT TOP 18 & 3 TERBAWAH:";
        foreach (array_slice($rankings, 0, 18) as $r) {
            $lines[] = "- #{$r['rank']} {$r['kode_alternatif']} {$r['nama_penyewa']} ({$r['kategori_penyewa']}): Vi " . number_format($r['v_i'], 6)
                . " | D+ " . number_format($r['d_plus'], 6) . " | D- " . number_format($r['d_minus'], 6)
                . " | C1 Rp " . number_format($r['C1'], 0, ',', '.') . " | C2 {$r['C2']}hr | C3 {$r['C3']}x | C4 {$r['C4']}bln | C5 " . number_format($r['C5'], 2);
        }
        if ($s['total_alternatif'] > 18) {
            foreach (array_slice($rankings, -3) as $r) {
                $lines[] = "- #{$r['rank']} {$r['kode_alternatif']} {$r['nama_penyewa']}: Vi " . number_format($r['v_i'], 6) . " | C1 Rp " . number_format($r['C1'], 0, ',', '.') . " | C2 {$r['C2']}hr | C4 {$r['C4']}bln";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Fallback jawaban analitik ranking lokal (deterministik dan responsif terhadap topik pertanyaan)
     */
    protected function generateLocalRankingFallbackAnswer(string $question, array $insight, array $topsis): string
    {
        if (empty($insight['has_data'])) {
            return 'Belum ada data pemeringkatan pada filter periode dan segmen yang dipilih.';
        }

        $s = $insight['summary'];
        $ri = $insight['reward_impact'];
        $champ = $s['champion'];
        $q = mb_strtolower($question);

        $out = [];
        $out[] = "Analisis Keputusan Peringkat TOPSIS PT DID Grup Indonesia ({$insight['period']['start_date']} s/d {$insight['period']['end_date']}):";
        $out[] = "";

        if (str_contains($q, 'batas') || str_contains($q, 'naik') || str_contains($q, 'tier') || str_contains($q, 'kandidat')) {
            $out[] = "1. Kandidat Perbatasan Paling Dekat Naik ke Tier 1 VIP (Ambang #5 Vi = " . number_format($s['tier1_cutoff_vi'], 6) . "):";
            foreach ($insight['promotion_watch']['to_tier1'] as $p) {
                $out[] = "   - #{$p['rank']} {$p['nama_penyewa']} (Vi " . number_format($p['v_i'], 6) . ", selisih " . number_format($p['gap_vi'], 6) . "): fokus tingkatkan {$p['lever_kode']} ({$p['lever_nama']}). {$p['rekomendasi']}";
            }
            if (! empty($insight['promotion_watch']['to_tier2'])) {
                $out[] = "";
                $out[] = "2. Kandidat Perbatasan Paling Dekat Naik ke Tier 2 Loyal (Ambang #15 Vi = " . number_format($s['tier2_cutoff_vi'], 6) . "):";
                foreach ($insight['promotion_watch']['to_tier2'] as $p) {
                    $out[] = "   - #{$p['rank']} {$p['nama_penyewa']} (Vi " . number_format($p['v_i'], 6) . ", selisih " . number_format($p['gap_vi'], 6) . "): fokus tingkatkan {$p['lever_kode']} ({$p['lever_nama']}). {$p['rekomendasi']}";
                }
            }

            return implode("\n", $out);
        }

        if (str_contains($q, 'diskon') || str_contains($q, 'anggaran') || str_contains($q, 'margin') || str_contains($q, 'aman') || str_contains($q, 'biaya')) {
            $out[] = "1. Kelayakan Finansial Skema Diskon Reward (Maks. 2 Order Terbaru):";
            $out[] = "   - Omzet gabungan penerima reward Tier 1 & Tier 2 (#1-#15) mencapai Rp " . number_format($ri['omzet_reward_combined'], 0, ',', '.') . " ({$ri['share_reward_pct']}% dari total omzet evaluasi).";
            $out[] = "   - Estimasi maksimal potongan Tier 1 (Rp100.000/hr): Rp " . number_format($ri['est_subsidi_tier1'], 0, ',', '.') . ".";
            $out[] = "   - Estimasi maksimal potongan Tier 2 (Rp50.000/hr): Rp " . number_format($ri['est_subsidi_tier2'], 0, ',', '.') . ".";
            $out[] = "   - Total estimasi subsidi (Rp " . number_format($ri['total_est_subsidi'], 0, ',', '.') . ") hanya setara {$ri['subsidi_vs_reward_omzet_pct']}% dari omzet kelompok penerima reward, sehingga sangat aman menjaga margin perusahaan.";

            return implode("\n", $out);
        }

        $out[] = "1. Analisis Keunggulan Peringkat #1 ({$champ['kode_alternatif']} {$champ['nama_penyewa']}, Vi = " . number_format($champ['v_i'], 6) . "):";
        $out[] = "   - Jarak ke Solusi Ideal Positif D+ = " . number_format($champ['d_plus'], 6) . " dan jarak dari Solusi Ideal Negatif D- = " . number_format($champ['d_minus'], 6) . ".";
        foreach ($insight['champion_contributions'] as $c) {
            $out[] = "   - {$c['kode']} {$c['nama']} (bobot {$c['weight_pct']}%): y1,j = " . number_format($c['y_best'], 6) . " vs rata-rata " . number_format($c['y_avg'], 6) . " ({$c['ratio_vs_avg']}x rata-rata).";
        }

        if (! empty($insight['contract_targets'])) {
            $out[] = "";
            $out[] = "2. Rekomendasi Prioritas Penawaran Kontrak Jangka Panjang:";
            foreach (array_slice($insight['contract_targets'], 0, 4) as $ct) {
                $out[] = "   - #{$ct['rank']} {$ct['nama_penyewa']} (Vi " . number_format($ct['v_i'], 6) . "): {$ct['alasan']}";
            }
        }

        $out[] = "";
        $out[] = "3. Ringkasan Batas Tier & Dampak Subsidi:";
        $out[] = "   - Cutoff Tier 1 (#5): Vi " . number_format($s['tier1_cutoff_vi'], 6) . " | Cutoff Tier 2 (#15): Vi " . number_format($s['tier2_cutoff_vi'], 6) . " | Estimasi total diskon maks 2 order: Rp " . number_format($ri['total_est_subsidi'], 0, ',', '.') . " ({$ri['subsidi_vs_reward_omzet_pct']}% omzet Tier 1-2).";

        return implode("\n", $out);
    }

    /**
     * Menyusun teks konteks ringkas berisi data akurat untuk dikirim ke LLM
     */
    protected function buildAiContext(array $analytics): string
    {
        $s = $analytics['summary'];
        $p = $analytics['period'];
        $seg = $analytics['segment_comparison'];

        $lines = [
            "Periode Evaluasi: {$p['start_date']} s/d {$p['end_date']} | Filter Segmen: {$p['kategori']}",
            "Ringkasan KPI: {$s['total_penyewa']} alternatif utama (dari {$s['total_penyewa_unik']} penyewa unik), {$s['total_order']} order, {$s['total_hari']} hari sewa, Total Omzet Rp " . number_format($s['total_omzet'], 0, ',', '.'),
            "Konsistensi AHP (100% Benefit): CR = " . number_format($s['cr_ahp'], 6) . ($s['ahp_consistent'] ? ' (KONSISTEN <= 0.10)' : ' (TIDAK KONSISTEN)'),
            "Pareto: Top 5 (Tier 1 VIP — Potongan Rp100.000 per hari maks 2 order & kontrak) menyumbang {$s['pareto_top5_pct']}% omzet (Rp " . number_format($s['omzet_top5'], 0, ',', '.') . "); Top 15 (Tier 1 + Tier 2) menyumbang {$s['pareto_top15_pct']}% omzet.",
            "Segmen B2B (Perusahaan/Instansi/Agen): {$seg['b2b']['count']} penyewa, omzet Rp " . number_format($seg['b2b']['omzet'], 0, ',', '.') . " ({$seg['b2b']['share_pct']}%).",
            "Segmen B2C (Perorangan): {$seg['b2c']['count']} penyewa, omzet Rp " . number_format($seg['b2c']['omzet'], 0, ',', '.') . " ({$seg['b2c']['share_pct']}%).",
            "Utilisasi Rata-rata 13 Unit Armada: {$s['avg_utilisasi']}%.",
            "",
            "TOP 5 PENYEWA LOYAL (TIER 1 VIP — POTONGAN Rp100.000 PER HARI MAKS 2 ORDER & PENAWARAN KONTRAK):",
        ];

        foreach ($analytics['top5'] as $row) {
            $lines[] = "- #{$row['rank']} {$row['kode_alternatif']} {$row['nama_penyewa']} ({$row['kategori_penyewa']}): Omzet Rp "
                . number_format($row['C1'], 0, ',', '.') . ", Durasi {$row['C2']} hari, Frek {$row['C3']}x, Kontinuitas {$row['C4']} bln, Indeks C5 "
                . number_format($row['C5'], 2) . ", Skor Vi " . number_format($row['v_i'], 6);
        }

        $lines[] = "";
        $lines[] = "TOP 5 PENYEWA OMZET TINGGI DENGAN KONTINUITAS RENDAH (C4 <= 3 BULAN — TARGET KONTRAK):";
        foreach (array_slice($analytics['low_continuity_risks'], 0, 5) as $c) {
            $lines[] = "- #{$c['rank']} {$c['nama_penyewa']}: Omzet Rp " . number_format($c['omzet'], 0, ',', '.') . ", Aktif {$c['kontinuitas']}/6 bulan";
        }

        $lines[] = "";
        $lines[] = "TOP 5 PELUANG UPSELLING KELAS ARMADA:";
        foreach (array_slice($analytics['upsell_opportunities'], 0, 5) as $u) {
            $lines[] = "- #{$u['rank']} {$u['nama_penyewa']}: Durasi {$u['durasi']} hr, Indeks C5 " . number_format($u['indeks_c5'], 2) . ", Target {$u['target_upgrade']}";
        }

        return implode("\n", $lines);
    }

    /**
     * Fallback jawaban analitik lokal jika API Key belum dipasang
     */
    protected function generateLocalFallbackAnswer(string $question, array $analytics): string
    {
        $s = $analytics['summary'];
        $top5 = $analytics['top5'];
        $lowCont = array_slice($analytics['low_continuity_risks'], 0, 3);
        $upsell = array_slice($analytics['upsell_opportunities'], 0, 3);
        $seg = $analytics['segment_comparison'];

        $out = [];
        $out[] = "Ringkasan Analitik Pemeringkatan Penyewa Loyal PT DID Grup Indonesia ({$analytics['period']['start_date']} s/d {$analytics['period']['end_date']}):";
        $out[] = "";
        $out[] = "1. Penerima Reward Tier 1 VIP (Potongan Rp100.000/hari maks. 2 order terbaru & Penawaran Kontrak):";
        $out[] = "   - Total omzet keseluruhan mencapai Rp " . number_format($s['total_omzet'], 0, ',', '.') . " dari {$s['total_order']} transaksi ({$s['total_hari']} hari sewa).";
        $out[] = "   - Lima penyewa teratas (Tier 1) menyumbang {$s['pareto_top5_pct']}% total omzet, dipimpin oleh " . ($top5[0]['nama_penyewa'] ?? '-') . " (Skor Vi " . number_format($top5[0]['v_i'] ?? 0, 6) . ").";
        $out[] = "   - Gabungan penerima reward Tier 1 (#1-#5) dan Tier 2 (#6-#15, potongan Rp50.000/hari maks. 2 order) menyumbang {$s['pareto_top15_pct']}% omzet.";

        if (! empty($lowCont)) {
            $out[] = "";
            $out[] = "2. Penyewa Omzet Tinggi dengan Kontinuitas Bulanan Rendah (Target Penawaran Kontrak):";
            foreach ($lowCont as $c) {
                $out[] = "   - {$c['nama_penyewa']} (Rank #{$c['rank']}, Omzet Rp " . number_format($c['omzet'], 0, ',', '.') . ") baru aktif {$c['kontinuitas']} dari 6 bulan.";
            }
        }

        if (! empty($upsell)) {
            $out[] = "";
            $out[] = "3. Peluang Upselling Kelas Armada:";
            foreach ($upsell as $u) {
                $out[] = "   - {$u['nama_penyewa']} (Durasi {$u['durasi']} hari, Indeks C5 " . number_format($u['indeks_c5'], 2) . ") berpotensi ditawarkan upgrade ke {$u['target_upgrade']}.";
            }
        }

        $out[] = "";
        $out[] = "4. Komposisi Segmen & Utilisasi Armada:";
        $out[] = "   - Perorangan/B2C ({$seg['b2c']['count']} penyewa): Rp " . number_format($seg['b2c']['omzet'], 0, ',', '.') . " ({$seg['b2c']['share_pct']}%).";
        $out[] = "   - Perusahaan/Instansi/Agen ({$seg['b2b']['count']} penyewa): Rp " . number_format($seg['b2b']['omzet'], 0, ',', '.') . " ({$seg['b2b']['share_pct']}%).";
        $out[] = "   - Rata-rata utilisasi 13 unit armada mencapai {$s['avg_utilisasi']}%.";

        return implode("\n", $out);
    }
}
