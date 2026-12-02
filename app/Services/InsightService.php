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
    ) {
    }

    /**
     * Menghasilkan insight analitik lengkap 100% lokal (deterministik dari database)
     * tanpa bergantung pada API eksternal.
     */
    public function generateAnalytics(
        string $startDate = '2026-04-01',
        string $endDate = '2026-09-30',
        string $kategori = 'Semua'
    ): array {
        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, $kategori);
        $rankings = $topsis['rankings'];
        $ahp = $topsis['ahp'];

        $totalPenyewa = count($rankings);
        $totalOmzet = array_sum(array_column($rankings, 'C1'));
        $totalHari = array_sum(array_column($rankings, 'C2'));
        $totalOrder = array_sum(array_column($rankings, 'C3'));

        // 1. Analisis Pareto (Konsentrasi Omzet Top 5 & Top 20)
        $top5 = array_slice($rankings, 0, 5);
        $top20 = array_slice($rankings, 0, 20);
        $omzetTop5 = array_sum(array_column($top5, 'C1'));
        $omzetTop20 = array_sum(array_column($top20, 'C1'));

        $paretoTop5Pct = $totalOmzet > 0 ? round(($omzetTop5 / $totalOmzet) * 100, 1) : 0.0;
        $paretoTop20Pct = $totalOmzet > 0 ? round(($omzetTop20 / $totalOmzet) * 100, 1) : 0.0;

        // 2. Deteksi Risiko Churn (Penyewa bernilai tinggi namun Recency C4 >= 30 hari)
        $churnRisks = [];
        foreach ($rankings as $row) {
            $isHighValue = ($row['rank'] <= 25) || ($row['C1'] >= 10000000);
            if ($isHighValue && $row['C4'] >= 30) {
                $severity = $row['C4'] >= 60 ? 'Tinggi' : 'Sedang';
                $action = $row['rank'] <= 5
                    ? 'Prioritas VIP: Hubungi langsung oleh manajer akun & tawarkan lock unit bebas DP untuk order berikutnya.'
                    : ($row['C4'] >= 60
                        ? 'Win-back Campaign: Kirim penawaran khusus pelanggan lama karena jeda sewa sudah melewati 2 bulan.'
                        : 'Follow-up Proaktif: Cek kebutuhan armada bulan depan sebelum berpindah ke kompetitor.');

                $churnRisks[] = [
                    'penyewa_id' => $row['penyewa_id'],
                    'rank' => $row['rank'],
                    'kode_alternatif' => $row['kode_alternatif'],
                    'nama_penyewa' => $row['nama_penyewa'],
                    'kategori_penyewa' => $row['kategori_penyewa'],
                    'omzet' => $row['C1'],
                    'durasi' => $row['C2'],
                    'frekuensi' => $row['C3'],
                    'recency' => $row['C4'],
                    'tgl_order_terakhir' => $row['tgl_order_terakhir'],
                    'v_i' => $row['v_i'],
                    'severity' => $severity,
                    'rekomendasi' => $action,
                ];
            }
        }
        usort($churnRisks, fn($a, $b) => $b['omzet'] <=> $a['omzet']);

        // 3. Peluang Upselling Kelas Armada (Durasi >= 15 hari / Omzet >= 8jt tetapi C5 <= 2.30)
        $upsellOpportunities = [];
        foreach ($rankings as $row) {
            if (($row['C2'] >= 15 || $row['C1'] >= 8000000) && $row['C5'] <= 2.35) {
                $targetKelas = $row['C5'] < 1.8 ? 'Innova Reborn / Zenix G' : 'Innova Zenix G / Zenix Q';
                $avgTarifSaatIni = $row['C2'] > 0 ? round($row['C1'] / $row['C2']) : 0;
                $estimasiKenaikan = (int) round($row['C2'] * 125000); // Estimasi selisih tarif upgrade ~Rp 125rb/hari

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
        usort($upsellOpportunities, fn($a, $b) => $b['durasi'] <=> $a['durasi']);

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
        $underutilizedUnits = array_values(array_filter($unitStats, fn($u) => $u['utilisasi_pct'] < $avgUtilisasi));
        usort($underutilizedUnits, fn($a, $b) => $a['utilisasi_pct'] <=> $b['utilisasi_pct']);

        // 5. Perbandingan Segmen B2B vs B2C
        $b2bRows = array_filter($rankings, fn($r) => $r['kategori_penyewa'] === 'Perusahaan / Instansi / Agen');
        $b2cRows = array_filter($rankings, fn($r) => $r['kategori_penyewa'] === 'Perorangan');

        $omzetB2B = array_sum(array_column($b2bRows, 'C1'));
        $omzetB2C = array_sum(array_column($b2cRows, 'C1'));
        $countB2B = count($b2bRows);
        $countB2C = count($b2cRows);

        $segmentComparison = [
            'b2b' => [
                'count' => $countB2B,
                'omzet' => $omzetB2B,
                'share_pct' => $totalOmzet > 0 ? round(($omzetB2B / $totalOmzet) * 100, 1) : 0,
                'avg_omzet' => $countB2B > 0 ? round($omzetB2B / $countB2B) : 0,
            ],
            'b2c' => [
                'count' => $countB2C,
                'omzet' => $omzetB2C,
                'share_pct' => $totalOmzet > 0 ? round(($omzetB2C / $totalOmzet) * 100, 1) : 0,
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

        if ($totalPenyewa > 0 && isset($top5[0])) {
            $autoHighlights[] = [
                'tag' => 'Konsentrasi Pareto',
                'tone' => 'crimson',
                'judul' => "Top 5 Penyewa Menyumbang {$paretoTop5Pct}% Total Omzet",
                'deskripsi' => "Hanya 5 penyewa Tier 1 (dipimpin {$top5[0]['nama_penyewa']} dengan skor Vi " . number_format($top5[0]['v_i'], 4) . ") menghasilkan Rp " . number_format($omzetTop5, 0, ',', '.') . " dari total Rp " . number_format($totalOmzet, 0, ',', '.') . ". Top 20 menyumbang {$paretoTop20Pct}% omzet.",
            ];
        }

        if (count($churnRisks) > 0) {
            $topRisk = $churnRisks[0];
            $autoHighlights[] = [
                'tag' => 'Peringatan Churn',
                'tone' => 'amber',
                'judul' => count($churnRisks) . ' Pelanggan Bernilai Tinggi Mulai Pasif (Jeda >= 30 Hari)',
                'deskripsi' => "Perhatian utama pada {$topRisk['nama_penyewa']} (Peringkat #{$topRisk['rank']}, omzet Rp " . number_format($topRisk['omzet'], 0, ',', '.') . ") yang tercatat belum bertransaksi lagi selama {$topRisk['recency']} hari sejak {$topRisk['tgl_order_terakhir']}.",
            ];
        }

        if (count($upsellOpportunities) > 0) {
            $topUpsell = $upsellOpportunities[0];
            $autoHighlights[] = [
                'tag' => 'Peluang Upselling',
                'tone' => 'emerald',
                'judul' => "Potensi Upgrade Kelas Armada pada {$topUpsell['nama_penyewa']}",
                'deskripsi' => "{$topUpsell['nama_penyewa']} mencatat durasi sewa {$topUpsell['durasi']} hari dengan rata-rata indeks unit " . number_format($topUpsell['indeks_c5'], 2) . ". Penawaran paket upgrade ke {$topUpsell['target_upgrade']} berpotensi meningkatkan margin sewa.",
            ];
        }

        if ($peakMonth !== null) {
            $autoHighlights[] = [
                'tag' => 'Puncak Permintaan',
                'tone' => 'blue',
                'judul' => "Bulan {$peakMonth['periode']} Menjadi Peak Season Tertinggi",
                'deskripsi' => "Mencatat omzet Rp " . number_format($peakMonth['omzet'], 0, ',', '.') . " ({$peakMonth['orders']} order, {$peakMonth['durasi']} hari sewa). Utilisasi rata-rata 13 unit armada sepanjang periode mencapai {$avgUtilisasi}%.",
            ];
        }

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'kategori' => $kategori,
                'total_days' => $totalDaysInPeriod,
            ],
            'summary' => [
                'total_penyewa' => $totalPenyewa,
                'total_omzet' => $totalOmzet,
                'total_hari' => $totalHari,
                'total_order' => $totalOrder,
                'omzet_top5' => $omzetTop5,
                'omzet_top20' => $omzetTop20,
                'pareto_top5_pct' => $paretoTop5Pct,
                'pareto_top20_pct' => $paretoTop20Pct,
                'avg_utilisasi' => $avgUtilisasi,
                'cr_ahp' => $ahp['cr'],
                'ahp_consistent' => $ahp['is_consistent'],
            ],
            'highlights' => $autoHighlights,
            'churn_risks' => $churnRisks,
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
     * Memeriksa apakah Gemini API Key sudah terpasang di konfigurasi (.env)
     */
    public function isGeminiConfigured(): bool
    {
        return trim((string) config('services.gemini.api_key', '')) !== '';
    }

    /**
     * Mengirim pertanyaan + konteks data riil PT DID Grup ke Google Gemini API (Free Tier).
     * Jika API key belum diisi, mengembalikan fallback analisis lokal agar aplikasi tetap berjalan lancar.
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

        $systemPrompt = "Anda adalah Konsultan Analitik Bisnis & Manajemen Armada senior untuk PT DID Grup Indonesia (perusahaan rental mobil 13 unit: Innova Zenix Q, Zenix G, Innova Reborn, Avanza Veloz).\n"
            . "Jawab pertanyaan pengguna dalam Bahasa Indonesia yang ringkas, terstruktur (gunakan poin bernomor/bullet yang bersih), tajam, dan 100% berdasar data riil berikut. DILARANG mengarang angka di luar data dan DILARANG menggunakan sintaks LaTeX seperti \$V_i\$.\n\n"
            . "DATA RIIL SISTEM SPK AHP-TOPSIS PT DID GRUP INDONESIA:\n"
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

            // Di Windows/XAMPP yang belum menyetel curl.cainfo, gunakan CA bundle Git jika tersedia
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
                if (!$text) {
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
            if (!$text) {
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
                'notice' => 'Tidak dapat menjangkau server Gemini API (' . $e->getMessage() . '). Menampilkan jawaban fallback lokal.',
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
            "Ringkasan KPI: {$s['total_penyewa']} penyewa unik, {$s['total_order']} order, {$s['total_hari']} hari sewa, Total Omzet Rp " . number_format($s['total_omzet'], 0, ',', '.'),
            "Konsistensi AHP: CR = " . number_format($s['cr_ahp'], 4) . ($s['ahp_consistent'] ? ' (KONSISTEN <= 0.10)' : ' (TIDAK KONSISTEN)'),
            "Pareto: Top 5 (Tier 1) menyumbang {$s['pareto_top5_pct']}% omzet (Rp " . number_format($s['omzet_top5'], 0, ',', '.') . "); Top 20 menyumbang {$s['pareto_top20_pct']}% omzet.",
            "Segmen B2B (Perusahaan/Instansi/Agen): {$seg['b2b']['count']} penyewa, omzet Rp " . number_format($seg['b2b']['omzet'], 0, ',', '.') . " ({$seg['b2b']['share_pct']}%), rata-rata Rp " . number_format($seg['b2b']['avg_omzet'], 0, ',', '.') . "/penyewa.",
            "Segmen B2C (Perorangan): {$seg['b2c']['count']} penyewa, omzet Rp " . number_format($seg['b2c']['omzet'], 0, ',', '.') . " ({$seg['b2c']['share_pct']}%), rata-rata Rp " . number_format($seg['b2c']['avg_omzet'], 0, ',', '.') . "/penyewa.",
            "Utilisasi Rata-rata 13 Unit Armada: {$s['avg_utilisasi']}%.",
            "",
            "TOP 5 PENYEWA PRIORITAS (TOPSIS):",
        ];

        foreach ($analytics['top5'] as $row) {
            $lines[] = "- #{$row['rank']} {$row['kode_alternatif']} {$row['nama_penyewa']} ({$row['kategori_penyewa']}): Omzet Rp "
                . number_format($row['C1'], 0, ',', '.') . ", Durasi {$row['C2']} hr, Frek {$row['C3']}x, Recency {$row['C4']} hr, Indeks C5 "
                . number_format($row['C5'], 2) . ", Skor Vi " . number_format($row['v_i'], 4);
        }

        $lines[] = "";
        $lines[] = "TOP 5 PELANGGAN VIP BERISIKO CHURN (Recency >= 30 hari):";
        foreach (array_slice($analytics['churn_risks'], 0, 5) as $c) {
            $lines[] = "- #{$c['rank']} {$c['nama_penyewa']}: Omzet Rp " . number_format($c['omzet'], 0, ',', '.') . ", Jeda {$c['recency']} hari (terakhir {$c['tgl_order_terakhir']}), Risiko {$c['severity']}";
        }

        $lines[] = "";
        $lines[] = "TOP 5 PELUANG UPSELLING KELAS ARMADA:";
        foreach (array_slice($analytics['upsell_opportunities'], 0, 5) as $u) {
            $lines[] = "- #{$u['rank']} {$u['nama_penyewa']}: Durasi {$u['durasi']} hr, Indeks C5 " . number_format($u['indeks_c5'], 2) . ", Target {$u['target_upgrade']}";
        }

        $lines[] = "";
        $lines[] = "TREN BULANAN:";
        foreach ($analytics['monthly_insights'] as $m) {
            $mom = $m['mom_pct'] !== null ? " (MoM {$m['mom_pct']}%)" : '';
            $lines[] = "- {$m['periode']}: Rp " . number_format($m['omzet'], 0, ',', '.') . " ({$m['orders']} order, {$m['durasi']} hr){$mom}";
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
        $churn = array_slice($analytics['churn_risks'], 0, 3);
        $upsell = array_slice($analytics['upsell_opportunities'], 0, 3);
        $seg = $analytics['segment_comparison'];

        $out = [];
        $out[] = "Ringkasan Analitik PT DID Grup Indonesia ({$analytics['period']['start_date']} s/d {$analytics['period']['end_date']}):";
        $out[] = "";
        $out[] = "1. Konsentrasi Pendapatan & Prioritas VIP:";
        $out[] = "   - Total omzet mencapai Rp " . number_format($s['total_omzet'], 0, ',', '.') . " dari {$s['total_order']} transaksi ({$s['total_hari']} hari sewa) oleh {$s['total_penyewa']} penyewa.";
        $out[] = "   - Sebanyak 5 penyewa teratas (Tier 1) menyumbang {$s['pareto_top5_pct']}% total omzet. Peringkat #1 ditempati oleh " . ($top5[0]['nama_penyewa'] ?? '-') . " dengan skor preferensi " . number_format($top5[0]['v_i'] ?? 0, 4) . ".";

        if (!empty($churn)) {
            $out[] = "";
            $out[] = "2. Pelanggan Bernilai Tinggi yang Perlu Segera Di-Follow Up (Risiko Churn):";
            foreach ($churn as $c) {
                $out[] = "   - {$c['nama_penyewa']} (Rank #{$c['rank']}, Omzet Rp " . number_format($c['omzet'], 0, ',', '.') . ") sudah jeda {$c['recency']} hari sejak {$c['tgl_order_terakhir']}.";
            }
        }

        if (!empty($upsell)) {
            $out[] = "";
            $out[] = "3. Peluang Upselling Kelas Armada:";
            foreach ($upsell as $u) {
                $out[] = "   - {$u['nama_penyewa']} (Durasi {$u['durasi']} hari, Indeks C5 " . number_format($u['indeks_c5'], 2) . ") direkomendasikan ditawari upgrade ke {$u['target_upgrade']}.";
            }
        }

        $out[] = "";
        $out[] = "4. Perbandingan Segmen & Utilisasi:";
        $out[] = "   - Segmen B2B ({$seg['b2b']['count']} penyewa) menyumbang {$seg['b2b']['share_pct']}% omzet dengan rata-rata Rp " . number_format($seg['b2b']['avg_omzet'], 0, ',', '.') . "/penyewa, sedangkan B2C ({$seg['b2c']['count']} penyewa) menyumbang {$seg['b2c']['share_pct']}% dengan rata-rata Rp " . number_format($seg['b2c']['avg_omzet'], 0, ',', '.') . "/penyewa.";
        $out[] = "   - Utilisasi rata-rata 13 unit armada berada di angka {$s['avg_utilisasi']}%.";

        return implode("\n", $out);
    }
}
