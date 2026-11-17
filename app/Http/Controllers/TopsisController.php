<?php

namespace App\Http\Controllers;

use App\Services\AhpTopsisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopsisController extends Controller
{
    /**
     * Menampilkan halaman Perhitungan Transparan Step-by-Step TOPSIS & Simulasi Sensitivitas
     */
    public function index(Request $request, AhpTopsisService $service): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori);

        // Siapkan payload ringan untuk Simulasi Sensitivitas Real-time (Alpine.js)
        $simKriterias = [];
        foreach ($topsis['kriterias'] as $k) {
            $kode = $k->kode;
            $simKriterias[] = [
                'kode' => $kode,
                'nama' => $k->nama_kriteria,
                'atribut' => $k->atribut,
                'weight' => round($topsis['ahp']['weights'][$kode] ?? (float) $k->bobot_ahp, 6),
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
            'topsis' => $topsis,
            'ahp' => $topsis['ahp'],
            'kriterias' => $topsis['kriterias'],
            'simKriterias' => $simKriterias,
            'simAlternatives' => $simAlternatives,
        ]);
    }

    /**
     * Menampilkan halaman Laporan Formal Siap Cetak / Export PDF
     */
    public function print(Request $request, AhpTopsisService $service): View
    {
        $startDate = (string) $request->query('start_date', '2026-04-01');
        $endDate = (string) $request->query('end_date', '2026-09-30');
        $kategori = (string) $request->query('kategori', 'Semua');

        $topsis = $service->calculateTopsis($startDate, $endDate, $kategori);

        return view('topsis.print', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'kategori' => $kategori,
            'topsis' => $topsis,
            'ahp' => $topsis['ahp'],
            'kriterias' => $topsis['kriterias'],
            'rankings' => $topsis['rankings'],
        ]);
    }
}
