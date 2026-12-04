<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Transaksi;
use App\Services\AhpTopsisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AhpTopsisService $service): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        // Perhitungan AHP & TOPSIS sesuai filter (50 Alternatif Utama sesuai Laporan Akhir Kelompok 8)
        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori, 50);
        $ahp = $topsis['ahp'];
        $rankings = $topsis['rankings'];

        // KPI 1: Total Armada Aktif & Rincian per Kelas Armada
        $totalArmadaAktif = Kendaraan::where('status', 'aktif')->count();
        $totalArmadaAll = Kendaraan::count();
        $armadaPerKelas = Kendaraan::where('status', 'aktif')
            ->select('kelas_armada', 'skor_unit', DB::raw('COUNT(*) as total'))
            ->groupBy('kelas_armada', 'skor_unit')
            ->orderByDesc('skor_unit')
            ->get();

        // Query transaksi terfilter untuk KPI 2, KPI 3, KPI 4, dan Grafik Tren Bulanan
        $transaksiQuery = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);

        if ($kategori !== 'Semua' && $kategori !== '') {
            $transaksiQuery->where('penyewas.kategori_penyewa', $kategori);
        }

        // KPI 2: Jumlah Alternatif Utama (50) & Total Penyewa Unik Bersih (99)
        $totalAlternatifUtama = count($rankings);
        $totalPenyewaUnik = (int) (clone $transaksiQuery)->distinct('transaksis.penyewa_id')->count('transaksis.penyewa_id');

        // KPI 3 & 4: Total Order, Total Durasi Sewa, dan Total Pendapatan (Omzet)
        $kpiTransaksi = (clone $transaksiQuery)
            ->selectRaw('COUNT(transaksis.id) as total_order, COALESCE(SUM(transaksis.durasi_hari), 0) as total_hari, COALESCE(SUM(transaksis.total_harga), 0) as total_omzet')
            ->first();

        $totalOrder = (int) ($kpiTransaksi->total_order ?? 0);
        $totalHari = (int) ($kpiTransaksi->total_hari ?? 0);
        $totalOmzet = (float) ($kpiTransaksi->total_omzet ?? 0);

        // Grafik 1: Tren Omzet Pendapatan Bulanan
        $monthlyTrend = (clone $transaksiQuery)
            ->selectRaw('transaksis.periode_bulan, COALESCE(SUM(transaksis.total_harga), 0) as omzet, COUNT(transaksis.id) as jumlah_order, COALESCE(SUM(transaksis.durasi_hari), 0) as total_durasi')
            ->groupBy('transaksis.periode_bulan')
            ->orderBy('transaksis.periode_bulan')
            ->get();

        $monthNames = [
            '2026-04' => 'April 2026',
            '2026-05' => 'Mei 2026',
            '2026-06' => 'Juni 2026',
            '2026-07' => 'Juli 2026',
            '2026-08' => 'Agustus 2026',
            '2026-09' => 'September 2026',
        ];

        $chartMonthlyLabels = [];
        $chartMonthlyPeriodes = [];
        $chartMonthlyOmzet = [];
        $chartMonthlyOrders = [];

        foreach ($monthlyTrend as $m) {
            $chartMonthlyLabels[] = $monthNames[$m->periode_bulan] ?? $m->periode_bulan;
            $chartMonthlyPeriodes[] = $m->periode_bulan;
            $chartMonthlyOmzet[] = (float) $m->omzet;
            $chartMonthlyOrders[] = (int) $m->jumlah_order;
        }

        // Grafik 2: Top 10 Penyewa Prioritas berdasarkan Skor V_i
        $top10 = array_slice($rankings, 0, 10);
        $chartTop10Labels = array_map(fn ($r) => $r['kode_alternatif'] . ' - ' . $r['nama_penyewa'], $top10);
        $chartTop10Ids = array_map(fn ($r) => $r['penyewa_id'], $top10);
        $chartTop10Scores = array_map(fn ($r) => round($r['v_i'], 6), $top10);

        // Tabel Ringkasan Top 5 Penyewa Prioritas
        $top5 = array_slice($rankings, 0, 5);

        // Hitung distribusi Tier Reward (Tier 1: #1-#5, Tier 2: #6-#15, Tier 3: #16-#50)
        $tierCounts = [
            'tier1' => count(array_filter($rankings, fn ($r) => $r['rank'] <= 5)),
            'tier2' => count(array_filter($rankings, fn ($r) => $r['rank'] >= 6 && $r['rank'] <= 15)),
            'tier3' => count(array_filter($rankings, fn ($r) => $r['rank'] > 15)),
        ];

        return view('dashboard', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
            'totalArmadaAktif' => $totalArmadaAktif,
            'totalArmadaAll' => $totalArmadaAll,
            'armadaPerKelas' => $armadaPerKelas,
            'totalAlternatifUtama' => $totalAlternatifUtama,
            'totalPenyewaUnik' => $totalPenyewaUnik,
            'totalOrder' => $totalOrder,
            'totalHari' => $totalHari,
            'totalOmzet' => $totalOmzet,
            'ahp' => $ahp,
            'top5' => $top5,
            'top10' => $top10,
            'tierCounts' => $tierCounts,
            'chartMonthlyLabels' => $chartMonthlyLabels,
            'chartMonthlyPeriodes' => $chartMonthlyPeriodes,
            'chartMonthlyOmzet' => $chartMonthlyOmzet,
            'chartMonthlyOrders' => $chartMonthlyOrders,
            'chartTop10Labels' => $chartTop10Labels,
            'chartTop10Ids' => $chartTop10Ids,
            'chartTop10Scores' => $chartTop10Scores,
        ]);
    }
}
