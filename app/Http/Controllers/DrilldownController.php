<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Penyewa;
use App\Models\Transaksi;
use App\Services\AhpTopsisService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DrilldownController extends Controller
{
    public function __construct(
        protected AhpTopsisService $spkService
    ) {}

    /**
     * LEVEL 2: Detail Kelompok Tier Prioritas (tier1, tier2, tier3, atau all)
     */
    public function tier(Request $request, string $tier = 'all'): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, $kategori, 50);
        $allRankings = $topsis['rankings'];
        $totalAllOmzet = array_sum(array_column($allRankings, 'C1'));

        $tierMeta = [
            'tier1' => [
                'title' => 'Tier 1 — VIP Utama (Potongan Rp100.000/hr & Penawaran Kontrak)',
                'subtitle' => 'Penyewa Peringkat #1 sampai #5 yang berhak menerima reward potongan Rp100.000/hari (maks. 2 order terbaru) dan prioritas kontrak jangka panjang',
                'filter' => fn ($r) => $r['rank'] <= 5,
            ],
            'tier2' => [
                'title' => 'Tier 2 — Penyewa Loyal (Potongan Rp50.000/hr)',
                'subtitle' => 'Penyewa Peringkat #6 sampai #15 yang berhak menerima reward potongan Rp50.000/hari untuk maksimal 2 kali order terbaru',
                'filter' => fn ($r) => $r['rank'] >= 6 && $r['rank'] <= 15,
            ],
            'tier3' => [
                'title' => 'Tier 3 — Reguler (Tarif Standar Normal)',
                'subtitle' => 'Penyewa Peringkat #16 sampai #50 dengan penerapan tarif standar normal (Reborn Rp450rb, Zenix G Rp600rb, Zenix Q Rp800rb)',
                'filter' => fn ($r) => $r['rank'] > 15,
            ],
            'all' => [
                'title' => 'Seluruh 50 Alternatif Utama (Tier 1, 2 & 3)',
                'subtitle' => 'Daftar lengkap 50 penyewa utama (A1–A50) pada periode evaluasi beserta peringkat TOPSIS dan hak reward',
                'filter' => fn ($r) => true,
            ],
        ];

        $selectedKey = array_key_exists($tier, $tierMeta) ? $tier : 'all';
        $meta = $tierMeta[$selectedKey];
        $filtered = array_values(array_filter($allRankings, $meta['filter']));

        $tierOmzet = array_sum(array_column($filtered, 'C1'));
        $tierHari = array_sum(array_column($filtered, 'C2'));
        $tierOrder = array_sum(array_column($filtered, 'C3'));
        $avgVi = count($filtered) > 0 ? array_sum(array_column($filtered, 'v_i')) / count($filtered) : 0;
        $omzetSharePct = $totalAllOmzet > 0 ? round(($tierOmzet / $totalAllOmzet) * 100, 1) : 0;

        return view('drilldown.tier', [
            'tierKey' => $selectedKey,
            'tierTitle' => $meta['title'],
            'tierSubtitle' => $meta['subtitle'],
            'rankings' => $filtered,
            'totalCount' => count($filtered),
            'tierOmzet' => $tierOmzet,
            'tierHari' => $tierHari,
            'tierOrder' => $tierOrder,
            'avgVi' => $avgVi,
            'omzetSharePct' => $omzetSharePct,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }

    /**
     * LEVEL 2: Detail Kelas Armada & Daftar Unit di Dalamnya
     */
    public function kelas(Request $request, ?string $kelas = null): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $selectedKelas = ($kelas && $kelas !== 'all') ? urldecode($kelas) : 'Semua Kelas';
        $totalDays = max(1, (int) Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $allClasses = Kendaraan::select('kelas_armada', 'skor_unit', DB::raw('COUNT(*) as jumlah_unit'))
            ->groupBy('kelas_armada', 'skor_unit')
            ->orderByDesc('skor_unit')
            ->get();

        $unitsQuery = Kendaraan::query()
            ->leftJoin('transaksis', function ($join) use ($startDate, $endDate) {
                $join->on('kendaraans.id', '=', 'transaksis.kendaraan_id')
                     ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate]);
            })
            ->leftJoin('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->when($selectedKelas !== 'Semua Kelas', fn ($q) => $q->where('kendaraans.kelas_armada', $selectedKelas))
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
            ->map(function ($u) use ($totalDays) {
                $u->utilisasi_pct = min(100, round(($u->total_hari / $totalDays) * 100, 1));
                $u->avg_tarif_harian = $u->total_hari > 0 ? round($u->total_omzet / $u->total_hari) : 0;

                return $u;
            });

        $totalOmzet = $unitsQuery->sum('total_omzet');
        $totalHari = $unitsQuery->sum('total_hari');
        $totalOrder = $unitsQuery->sum('total_order');
        $avgUtilisasi = $unitsQuery->count() > 0 ? round($unitsQuery->avg('utilisasi_pct'), 1) : 0;

        return view('drilldown.kelas', [
            'selectedKelas' => $selectedKelas,
            'allClasses' => $allClasses,
            'units' => $unitsQuery,
            'totalOmzet' => $totalOmzet,
            'totalHari' => $totalHari,
            'totalOrder' => $totalOrder,
            'avgUtilisasi' => $avgUtilisasi,
            'totalDays' => $totalDays,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }

    /**
     * LEVEL 2: Detail Performa per Periode Bulan
     */
    public function bulan(Request $request, ?string $periode = null): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $monthNames = [
            '2026-04' => 'April 2026',
            '2026-05' => 'Mei 2026',
            '2026-06' => 'Juni 2026',
            '2026-07' => 'Juli 2026',
            '2026-08' => 'Agustus 2026',
            '2026-09' => 'September 2026',
        ];

        // Ringkasan semua bulan pada periode filter
        $monthlySummary = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->when($kategori !== 'Semua' && $kategori !== '', fn ($q) => $q->where('penyewas.kategori_penyewa', $kategori))
            ->selectRaw('
                transaksis.periode_bulan,
                COUNT(transaksis.id) as total_order,
                COUNT(DISTINCT transaksis.penyewa_id) as total_penyewa,
                COALESCE(SUM(transaksis.durasi_hari), 0) as total_hari,
                COALESCE(SUM(transaksis.total_harga), 0) as total_omzet
            ')
            ->groupBy('transaksis.periode_bulan')
            ->orderBy('transaksis.periode_bulan')
            ->get();

        $selectedPeriode = ($periode && $periode !== 'all')
            ? $periode
            : ($monthlySummary->last()->periode_bulan ?? '2026-09');

        // Top penyewa pada bulan terpilih
        $topPenyewaBulan = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->join('kendaraans', 'transaksis.kendaraan_id', '=', 'kendaraans.id')
            ->where('transaksis.periode_bulan', $selectedPeriode)
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->when($kategori !== 'Semua' && $kategori !== '', fn ($q) => $q->where('penyewas.kategori_penyewa', $kategori))
            ->selectRaw('
                penyewas.id as penyewa_id,
                penyewas.kode_alternatif,
                penyewas.nama_penyewa,
                penyewas.kategori_penyewa,
                COUNT(transaksis.id) as total_order,
                SUM(transaksis.durasi_hari) as total_hari,
                SUM(transaksis.total_harga) as total_omzet,
                AVG(kendaraans.skor_unit) as avg_skor_unit
            ')
            ->groupBy('penyewas.id', 'penyewas.kode_alternatif', 'penyewas.nama_penyewa', 'penyewas.kategori_penyewa')
            ->orderByDesc('total_omzet')
            ->get();

        // Daftar transaksi bulan terpilih (klik -> Level 4)
        $transaksiBulan = Transaksi::with(['penyewa', 'kendaraan'])
            ->where('periode_bulan', $selectedPeriode)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->when($kategori !== 'Semua' && $kategori !== '', function ($q) use ($kategori) {
                $q->whereHas('penyewa', fn ($pq) => $pq->where('kategori_penyewa', $kategori));
            })
            ->orderByDesc('total_harga')
            ->get();

        $currentMonthStats = $monthlySummary->firstWhere('periode_bulan', $selectedPeriode);

        return view('drilldown.bulan', [
            'monthNames' => $monthNames,
            'monthlySummary' => $monthlySummary,
            'selectedPeriode' => $selectedPeriode,
            'selectedPeriodeLabel' => $monthNames[$selectedPeriode] ?? $selectedPeriode,
            'currentMonthStats' => $currentMonthStats,
            'topPenyewaBulan' => $topPenyewaBulan,
            'transaksiBulan' => $transaksiBulan,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }

    /**
     * LEVEL 3: Profil Detail Penyewa (Breakdown C1-C5, Skor TOPSIS, Armada Favorit & Daftar Transaksi)
     */
    public function penyewa(Request $request, Penyewa $penyewa): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, 'Semua', 50);
        $allRankings = $topsis['rankings'];

        $rankingRow = collect($allRankings)->firstWhere('penyewa_id', $penyewa->id);
        if (! $rankingRow) {
            // Jika penyewa berada di luar Top 50, ambil skor dari evaluasi keseluruhan 99 penyewa
            $fullTopsis = $this->spkService->calculateTopsis($startDate, $endDate, 'Semua', null);
            $rankingRow = collect($fullTopsis['rankings'])->firstWhere('penyewa_id', $penyewa->id);
        }

        // Rata-rata kriteria seluruh penyewa untuk perbandingan
        $countAll = max(1, count($allRankings));
        $avgMetrics = [
            'C1' => array_sum(array_column($allRankings, 'C1')) / $countAll,
            'C2' => array_sum(array_column($allRankings, 'C2')) / $countAll,
            'C3' => array_sum(array_column($allRankings, 'C3')) / $countAll,
            'C4' => array_sum(array_column($allRankings, 'C4')) / $countAll,
            'C5' => array_sum(array_column($allRankings, 'C5')) / $countAll,
        ];

        // Daftar seluruh transaksi penyewa pada periode ini (klik -> Level 4)
        $transaksis = Transaksi::with('kendaraan')
            ->where('penyewa_id', $penyewa->id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->orderByDesc('tanggal_start')
            ->orderByDesc('id')
            ->get();

        // Tren omzet bulanan khusus penyewa ini
        $monthlyTrend = Transaksi::where('penyewa_id', $penyewa->id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->selectRaw('periode_bulan, COUNT(*) as orders, SUM(durasi_hari) as hari, SUM(total_harga) as omzet')
            ->groupBy('periode_bulan')
            ->orderBy('periode_bulan')
            ->get();

        // Armada favorit yang paling sering disewa penyewa ini (klik -> Unit Level 3)
        $armadaFavorit = Transaksi::query()
            ->join('kendaraans', 'transaksis.kendaraan_id', '=', 'kendaraans.id')
            ->where('transaksis.penyewa_id', $penyewa->id)
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->selectRaw('
                kendaraans.id,
                kendaraans.unit_clean,
                kendaraans.kelas_armada,
                kendaraans.skor_unit,
                COUNT(transaksis.id) as total_order,
                SUM(transaksis.durasi_hari) as total_hari,
                SUM(transaksis.total_harga) as total_omzet
            ')
            ->groupBy('kendaraans.id', 'kendaraans.unit_clean', 'kendaraans.kelas_armada', 'kendaraans.skor_unit')
            ->orderByDesc('total_omzet')
            ->get();

        // Tentukan Tier asal untuk Breadcrumb Level 2 (Tier 1: #1-#5, Tier 2: #6-#15, Tier 3: >15)
        $rank = $rankingRow['rank'] ?? 99;
        $tierSlug = $rank <= 5 ? 'tier1' : ($rank <= 15 ? 'tier2' : 'tier3');
        $tierLabel = $rank <= 5 ? 'Tier 1 (VIP Utama)' : ($rank <= 15 ? 'Tier 2 (Penyewa Loyal)' : 'Tier 3 (Reguler)');

        return view('drilldown.penyewa', [
            'penyewa' => $penyewa,
            'rankingRow' => $rankingRow,
            'totalAlternatif' => count($allRankings),
            'avgMetrics' => $avgMetrics,
            'transaksis' => $transaksis,
            'monthlyTrend' => $monthlyTrend,
            'armadaFavorit' => $armadaFavorit,
            'tierSlug' => $tierSlug,
            'tierLabel' => $tierLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }

    /**
     * LEVEL 3: Profil Detail Unit Armada (Utilisasi, Tren Bulanan, Penyewa Teratas & Daftar Transaksi)
     */
    public function unit(Request $request, Kendaraan $kendaraan): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $totalDays = max(1, (int) Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1);

        $transaksis = Transaksi::with('penyewa')
            ->where('kendaraan_id', $kendaraan->id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->when($kategori !== 'Semua' && $kategori !== '', function ($q) use ($kategori) {
                $q->whereHas('penyewa', fn ($pq) => $pq->where('kategori_penyewa', $kategori));
            })
            ->orderByDesc('tanggal_start')
            ->orderByDesc('id')
            ->get();

        $totalOrder = $transaksis->count();
        $totalHari = (int) $transaksis->sum('durasi_hari');
        $totalOmzet = (float) $transaksis->sum('total_harga');
        $utilisasiPct = min(100, round(($totalHari / $totalDays) * 100, 1));
        $avgTarif = $totalHari > 0 ? round($totalOmzet / $totalHari) : 0;

        // Tren bulanan unit
        $monthlyTrend = Transaksi::where('kendaraan_id', $kendaraan->id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->selectRaw('periode_bulan, COUNT(*) as orders, SUM(durasi_hari) as hari, SUM(total_harga) as omzet')
            ->groupBy('periode_bulan')
            ->orderBy('periode_bulan')
            ->get();

        // Penyewa teratas unit ini (klik -> Penyewa Level 3)
        $topPenyewas = Transaksi::query()
            ->join('penyewas', 'transaksis.penyewa_id', '=', 'penyewas.id')
            ->where('transaksis.kendaraan_id', $kendaraan->id)
            ->whereBetween('transaksis.tanggal_start', [$startDate, $endDate])
            ->selectRaw('
                penyewas.id,
                penyewas.kode_alternatif,
                penyewas.nama_penyewa,
                penyewas.kategori_penyewa,
                COUNT(transaksis.id) as total_order,
                SUM(transaksis.durasi_hari) as total_hari,
                SUM(transaksis.total_harga) as total_omzet
            ')
            ->groupBy('penyewas.id', 'penyewas.kode_alternatif', 'penyewas.nama_penyewa', 'penyewas.kategori_penyewa')
            ->orderByDesc('total_omzet')
            ->limit(10)
            ->get();

        return view('drilldown.unit', [
            'kendaraan' => $kendaraan,
            'transaksis' => $transaksis,
            'totalOrder' => $totalOrder,
            'totalHari' => $totalHari,
            'totalOmzet' => $totalOmzet,
            'utilisasiPct' => $utilisasiPct,
            'avgTarif' => $avgTarif,
            'totalDays' => $totalDays,
            'monthlyTrend' => $monthlyTrend,
            'topPenyewas' => $topPenyewas,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }

    /**
     * LEVEL 4: Detail Lembar Transaksi / Invoice Individu
     */
    public function transaksi(Request $request, Transaksi $transaksi): View
    {
        $transaksi->load(['penyewa', 'kendaraan']);

        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $tarifHarian = $transaksi->durasi_hari > 0
            ? round($transaksi->total_harga / $transaksi->durasi_hari)
            : $transaksi->total_harga;

        // Kontribusi transaksi terhadap total omzet penyewa & total omzet unit pada periode
        $penyewaTotalOmzet = (float) Transaksi::where('penyewa_id', $transaksi->penyewa_id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->sum('total_harga');

        $unitTotalOmzet = (float) Transaksi::where('kendaraan_id', $transaksi->kendaraan_id)
            ->whereBetween('tanggal_start', [$startDate, $endDate])
            ->sum('total_harga');

        $sharePenyewaPct = $penyewaTotalOmzet > 0 ? round(($transaksi->total_harga / $penyewaTotalOmzet) * 100, 2) : 0;
        $shareUnitPct = $unitTotalOmzet > 0 ? round(($transaksi->total_harga / $unitTotalOmzet) * 100, 2) : 0;

        // Peringkat TOPSIS penyewa saat ini untuk Breadcrumb Level 2 & 3
        $topsis = $this->spkService->calculateTopsis($startDate, $endDate, 'Semua', 50);
        $rankingRow = collect($topsis['rankings'])->firstWhere('penyewa_id', $transaksi->penyewa_id);
        $rank = $rankingRow['rank'] ?? 99;
        $tierSlug = $rank <= 5 ? 'tier1' : ($rank <= 15 ? 'tier2' : 'tier3');
        $tierLabel = $rank <= 5 ? 'Tier 1 (VIP Utama)' : ($rank <= 15 ? 'Tier 2 (Penyewa Loyal)' : 'Tier 3 (Reguler)');

        // Transaksi lain oleh penyewa yang sama di bulan yang sama (konteks)
        $relatedTransaksis = Transaksi::with('kendaraan')
            ->where('penyewa_id', $transaksi->penyewa_id)
            ->where('id', '!=', $transaksi->id)
            ->orderByDesc('tanggal_start')
            ->limit(5)
            ->get();

        return view('drilldown.transaksi', [
            'transaksi' => $transaksi,
            'tarifHarian' => $tarifHarian,
            'penyewaTotalOmzet' => $penyewaTotalOmzet,
            'unitTotalOmzet' => $unitTotalOmzet,
            'sharePenyewaPct' => $sharePenyewaPct,
            'shareUnitPct' => $shareUnitPct,
            'rankingRow' => $rankingRow,
            'tierSlug' => $tierSlug,
            'tierLabel' => $tierLabel,
            'relatedTransaksis' => $relatedTransaksis,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
        ]);
    }
}
