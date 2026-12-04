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
            . "Sistem SPK menggunakan 5 kriteria 100% BENEFIT (C1 Omzet, C2 Durasi, C3 Frekuensi, C4 Kontinuitas Bulan Aktif 1-6 bulan, C5 Indeks Kelas Armada) pada 50 alternatif utama (A1-A50) untuk menetapkan reward potongan harga Tier 1 (Rp100.000/hr maks 2 order terbaru + kontrak) dan Tier 2 (Rp50.000/hr maks 2 order terbaru).\n"
            . "Jawab pertanyaan dalam Bahasa Indonesia yang ringkas, terstruktur, dan 100% berdasar data riil berikut. DILARANG mengarang angka di luar data dan DILARANG memakai sintaks LaTeX.\n\n"
            . "DATA RIIL SPK AHP-TOPSIS PT DID GRUP INDONESIA:\n"
            . $contextText;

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
                $groqModel = 'llama-3.3-70b-versatile';
                $response = $httpClient->withToken($apiKey)->post($endpoint, [
                    'model' => $groqModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $question],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 1024,
                ]);

                if ($response->failed()) {
                    $errorMsg = $response->json('error.message') ?? ('HTTP ' . $response->status());

                    return [
                        'mode' => 'error_fallback',
                        'model' => $groqModel,
                        'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
                        'notice' => "Koneksi Groq API gagal ({$errorMsg}). Menampilkan jawaban fallback dari mesin analitik lokal.",
                    ];
                }

                $text = $response->json('choices.0.message.content');
                if (! $text) {
                    return [
                        'mode' => 'error_fallback',
                        'model' => $groqModel,
                        'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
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
                    'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
                    'notice' => "Koneksi Gemini API gagal ({$errorMsg}). Menampilkan jawaban fallback dari mesin analitik lokal.",
                ];
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            if (! $text) {
                return [
                    'mode' => 'error_fallback',
                    'model' => $model,
                    'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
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
                'answer' => $this->generateLocalFallbackAnswer($question, $analytics),
                'notice' => 'Tidak dapat menjangkau server AI API (' . $e->getMessage() . '). Menampilkan jawaban fallback lokal.',
            ];
        }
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
            "Pareto: Top 5 (Tier 1 VIP — Potongan Rp100.000/hr maks 2 order & kontrak) menyumbang {$s['pareto_top5_pct']}% omzet (Rp " . number_format($s['omzet_top5'], 0, ',', '.') . "); Top 15 (Tier 1 + Tier 2) menyumbang {$s['pareto_top15_pct']}% omzet.",
            "Segmen B2B (Perusahaan/Instansi/Agen): {$seg['b2b']['count']} penyewa, omzet Rp " . number_format($seg['b2b']['omzet'], 0, ',', '.') . " ({$seg['b2b']['share_pct']}%).",
            "Segmen B2C (Perorangan): {$seg['b2c']['count']} penyewa, omzet Rp " . number_format($seg['b2c']['omzet'], 0, ',', '.') . " ({$seg['b2c']['share_pct']}%).",
            "Utilisasi Rata-rata 13 Unit Armada: {$s['avg_utilisasi']}%.",
            "",
            "TOP 5 PENYEWA LOYAL (TIER 1 VIP — POTONGAN Rp100.000/HR MAKS 2 ORDER & PENAWARAN KONTRAK):",
        ];

        foreach ($analytics['top5'] as $row) {
            $lines[] = "- #{$row['rank']} {$row['kode_alternatif']} {$row['nama_penyewa']} ({$row['kategori_penyewa']}): Omzet Rp "
                . number_format($row['C1'], 0, ',', '.') . ", Durasi {$row['C2']} hr, Frek {$row['C3']}x, Kontinuitas {$row['C4']} bln, Indeks C5 "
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
