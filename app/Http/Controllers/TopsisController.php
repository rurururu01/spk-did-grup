<?php

namespace App\Http\Controllers;

use App\Services\AhpTopsisService;
use App\Services\InsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TopsisController extends Controller
{
    /**
     * Menampilkan halaman Perhitungan Transparan Step-by-Step TOPSIS, Insight Keputusan Ranking, & Simulasi Sensitivitas
     */
    public function index(Request $request, AhpTopsisService $service, InsightService $insightService): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');
        $scope = (string) $request->query('scope', '50');
        $limit = $scope === 'all' ? null : 50;

        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori, $limit);
        $rankingInsight = $insightService->generateRankingInsights($topsis, $startDate, $endDate, $kategori);

        $apiKey = trim((string) config('services.gemini.api_key', ''));
        $rawModel = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $aiModel = str_starts_with($apiKey, 'gsk_')
            ? 'Groq ' . (! str_starts_with($rawModel, 'gemini-') ? $rawModel : 'openai/gpt-oss-120b')
            : $rawModel;

        // Siapkan payload ringan untuk Simulasi Sensitivitas Real-time (Alpine.js + Korelasi Spearman)
        $simKriterias = [];
        foreach ($topsis['kriterias'] as $k) {
            $kode = $k->kode;
            $simKriterias[] = [
                'kode' => $kode,
                'nama' => $k->nama_kriteria,
                'atribut' => $k->atribut,
                'weight' => $topsis['ahp']['weights'][$kode] ?? (float) $k->bobot_ahp,
            ];
        }

        $simAlternatives = [];
        foreach ($topsis['rankings'] as $row) {
            $simAlternatives[] = [
                'kode_alternatif' => $row['kode_alternatif'],
                'nama_penyewa' => $row['nama_penyewa'],
                'kategori_penyewa' => $row['kategori_penyewa'],
                'original_rank' => $row['rank'],
                'original_vi' => round($row['v_i'], 6),
                'values_r' => $row['values_r'],
            ];
        }

        return view('topsis.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
            'scope' => $scope,
            'topsis' => $topsis,
            'ahp' => $topsis['ahp'],
            'kriterias' => $topsis['kriterias'],
            'simKriterias' => $simKriterias,
            'simAlternatives' => $simAlternatives,
            'rankingInsight' => $rankingInsight,
            'aiConfigured' => $insightService->isGeminiConfigured(),
            'aiModel' => $aiModel,
        ]);
    }

    /**
     * Endpoint AJAX untuk Tanya AI khusus Analisis & Keputusan Ranking TOPSIS
     */
    public function askInsightAi(Request $request, InsightService $insightService): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
            'start_date' => ['nullable', 'string'],
            'end_date' => ['nullable', 'string'],
            'kategori' => ['nullable', 'string'],
            'scope' => ['nullable', 'string'],
        ]);

        $startDate = (string) ($validated['start_date'] ?? '2026-04-01');
        $endDate = (string) ($validated['end_date'] ?? '2026-09-30');
        $kategori = (string) ($validated['kategori'] ?? 'Semua');
        $scope = (string) ($validated['scope'] ?? '50');
        $limit = $scope === 'all' ? null : 50;

        $result = $insightService->askRankingAi(
            $validated['question'],
            $startDate,
            $endDate,
            $kategori,
            $limit
        );

        return response()->json($result);
    }

    /**
     * Menampilkan halaman Laporan Formal Siap Cetak / Export PDF
     */
    public function print(Request $request, AhpTopsisService $service): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');
        $scope = (string) $request->query('scope', '50');
        $limit = $scope === 'all' ? null : 50;

        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori, $limit);

        return view('topsis.print', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
            'scope' => $scope,
            'topsis' => $topsis,
            'ahp' => $topsis['ahp'],
            'kriterias' => $topsis['kriterias'],
            'rankings' => $topsis['rankings'],
        ]);
    }

    /**
     * Export Laporan Pemeringkatan TOPSIS ke format Excel-ready CSV (UTF-8 BOM)
     */
    public function exportExcel(Request $request, AhpTopsisService $service): StreamedResponse
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');
        $scope = (string) $request->query('scope', '50');
        $limit = $scope === 'all' ? null : 50;

        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori, $limit);
        $filename = 'Laporan_SPK_AHP_TOPSIS_PT_DID_Grup_' . $startDate . '_sd_' . $endDate . '.csv';

        $printedBy = auth()->user()
            ? auth()->user()->name . ' (' . auth()->user()->jabatan . ' — ' . auth()->user()->roleBadge() . ')'
            : 'Sistem SPK';
        $printedAt = now()->format('d/m/Y H:i') . ' WIB';

        return response()->streamDownload(function () use ($topsis, $startDate, $endDate, $kategori, $printedBy, $printedAt) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel langsung membaca karakter & kolom dengan rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN PEMERINGKATAN PENYEWA LOYAL UNTUK PEMBERIAN REWARD & PENAWARAN KONTRAK — PT DID GRUP INDONESIA']);
            fputcsv($out, ['Organisasi', 'PT DID Grup Indonesia', 'Tanggal Cetak', $printedAt, 'Dicetak Oleh', $printedBy]);
            fputcsv($out, ['Periode Evaluasi', "{$startDate} s/d {$endDate}", 'Segmen', $kategori, 'CR AHP', number_format($topsis['ahp']['cr'], 6) . ($topsis['ahp']['is_consistent'] ? ' (KONSISTEN)' : ' (TIDAK KONSISTEN)')]);
            fputcsv($out, []);

            // Header Tabel Ranking
            fputcsv($out, [
                'Peringkat',
                'Kode Alternatif',
                'Nama Penyewa',
                'Kategori Segmen',
                'C1 Omzet (Rp)',
                'C2 Durasi (Hari)',
                'C3 Frekuensi (Kali)',
                'C4 Kontinuitas (Bulan)',
                'C5 Indeks Armada',
                'Jarak Ideal Positif (D+)',
                'Jarak Ideal Negatif (D-)',
                'Skor Preferensi (Vi)',
                'Tier Reward',
                'Kebijakan Potongan & Kontrak',
            ]);

            foreach ($topsis['rankings'] as $row) {
                fputcsv($out, [
                    $row['rank'],
                    $row['kode_alternatif'],
                    $row['nama_penyewa'],
                    $row['kategori_penyewa'],
                    $row['C1'],
                    $row['C2'],
                    $row['C3'],
                    $row['C4'],
                    number_format($row['C5'], 2, '.', ''),
                    number_format($row['d_plus'], 6, '.', ''),
                    number_format($row['d_minus'], 6, '.', ''),
                    number_format($row['v_i'], 6, '.', ''),
                    $row['tier']['kode'] . ' — ' . $row['tier']['nama'],
                    $row['tier']['reward_summary'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
