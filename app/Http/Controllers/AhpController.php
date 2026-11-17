<?php

namespace App\Http\Controllers;

use App\Models\AhpComparison;
use App\Models\Kriteria;
use App\Services\AhpTopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AhpController extends Controller
{
    /**
     * Menampilkan halaman Manajemen Kriteria & Matriks Perbandingan Berpasangan AHP
     */
    public function index(AhpTopsisService $service): View
    {
        $ahp = $service->syncMatrixAndWeights();
        $allKriterias = Kriteria::orderBy('id')->get();

        // Hitung kode kriteria otomatis berikutnya (misal C6)
        $maxNum = 0;
        foreach ($allKriterias as $k) {
            $num = (int) preg_replace('/[^0-9]/', '', $k->kode);
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
        $nextKode = 'C' . ($maxNum + 1);

        return view('ahp.index', [
            'allKriterias' => $allKriterias,
            'ahp' => $ahp,
            'nextKode' => $nextKode,
        ]);
    }

    /**
     * Menambahkan kriteria baru secara dinamis
     */
    public function storeKriteria(Request $request, AhpTopsisService $service): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'unique:kriterias,kode'],
            'nama_kriteria' => ['required', 'string', 'max:150'],
            'atribut' => ['required', Rule::in(['benefit', 'cost'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $service) {
            Kriteria::create([
                'kode' => strtoupper(trim($validated['kode'])),
                'nama_kriteria' => trim($validated['nama_kriteria']),
                'atribut' => $validated['atribut'],
                'bobot_ahp' => 0,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $service->syncMatrixAndWeights();
        });

        return redirect()
            ->route('ahp.index')
            ->with('success', "Kriteria {$validated['kode']} ({$validated['nama_kriteria']}) berhasil ditambahkan dan matriks AHP telah disesuaikan.");
    }

    /**
     * Memperbarui data kriteria
     */
    public function updateKriteria(Request $request, Kriteria $kriteria, AhpTopsisService $service): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('kriterias', 'kode')->ignore($kriteria->id)],
            'nama_kriteria' => ['required', 'string', 'max:150'],
            'atribut' => ['required', Rule::in(['benefit', 'cost'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($kriteria, $validated, $request, $service) {
            $kriteria->update([
                'kode' => strtoupper(trim($validated['kode'])),
                'nama_kriteria' => trim($validated['nama_kriteria']),
                'atribut' => $validated['atribut'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            $service->syncMatrixAndWeights();
        });

        return redirect()
            ->route('ahp.index')
            ->with('success', "Kriteria {$kriteria->kode} berhasil diperbarui.");
    }

    /**
     * Menghapus kriteria secara dinamis
     */
    public function destroyKriteria(Kriteria $kriteria, AhpTopsisService $service): RedirectResponse
    {
        if (Kriteria::count() <= 2) {
            return redirect()
                ->route('ahp.index')
                ->with('error', 'Minimal harus terdapat 2 kriteria untuk perhitungan AHP.');
        }

        $label = "{$kriteria->kode} - {$kriteria->nama_kriteria}";

        DB::transaction(function () use ($kriteria, $service) {
            $kriteria->delete();
            $service->syncMatrixAndWeights();
        });

        return redirect()
            ->route('ahp.index')
            ->with('success', "Kriteria {$label} berhasil dihapus dan bobot AHP telah dihitung ulang.");
    }

    /**
     * Menyimpan matriks perbandingan berpasangan (Pairwise Comparison) & menghitung ulang bobot AHP
     */
    public function updateMatrix(Request $request, AhpTopsisService $service): RedirectResponse
    {
        $matrixInput = $request->input('matrix', []);
        $kriterias = Kriteria::where('is_active', true)->orderBy('id')->get();

        DB::transaction(function () use ($kriterias, $matrixInput) {
            foreach ($kriterias as $i => $k1) {
                foreach ($kriterias as $j => $k2) {
                    if ($i === $j) {
                        $nilai = 1.0;
                    } elseif ($i < $j) {
                        $rawVal = (float) ($matrixInput[$k1->id][$k2->id] ?? 1.0);
                        $nilai = $rawVal > 0 ? $rawVal : 1.0;
                    } else {
                        // Segitiga bawah otomatis kebalikan (1 / nilai segitiga atas)
                        $upperVal = (float) ($matrixInput[$k2->id][$k1->id] ?? 1.0);
                        $nilai = $upperVal > 0 ? (1.0 / $upperVal) : 1.0;
                    }

                    AhpComparison::updateOrCreate(
                        [
                            'kriteria_1_id' => $k1->id,
                            'kriteria_2_id' => $k2->id,
                        ],
                        [
                            'nilai' => round($nilai, 6),
                        ]
                    );
                }
            }
        });

        $ahp = $service->syncMatrixAndWeights();
        $crFormatted = number_format($ahp['cr'], 4);

        if ($ahp['is_consistent']) {
            return redirect()
                ->route('ahp.index')
                ->with('success', "Matriks AHP berhasil disimpan! Rasio Konsistensi CR = {$crFormatted} (KONSISTEN <= 0.10).");
        }

        return redirect()
            ->route('ahp.index')
            ->with('error', "Matriks disimpan namun TIDAK KONSISTEN (CR = {$crFormatted} > 0.10). Mohon tinjau ulang perbandingan berpasangan.");
    }

    /**
     * Mengembalikan Matriks Perbandingan Berpasangan ke Default Studi Kasus PT DID Grup Indonesia
     */
    public function resetDefault(AhpTopsisService $service): RedirectResponse
    {
        DB::transaction(function () use ($service) {
            $defaults = [
                ['kode' => 'C1', 'nama_kriteria' => 'Total Pendapatan (Omzet)', 'atribut' => 'benefit', 'bobot_ahp' => 0.401730],
                ['kode' => 'C2', 'nama_kriteria' => 'Total Durasi Sewa', 'atribut' => 'benefit', 'bobot_ahp' => 0.244233],
                ['kode' => 'C3', 'nama_kriteria' => 'Frekuensi Order', 'atribut' => 'benefit', 'bobot_ahp' => 0.137317],
                ['kode' => 'C4', 'nama_kriteria' => 'Recency (Jeda Order Terakhir)', 'atribut' => 'cost', 'bobot_ahp' => 0.137317],
                ['kode' => 'C5', 'nama_kriteria' => 'Indeks Kelas Armada', 'atribut' => 'benefit', 'bobot_ahp' => 0.079403],
            ];

            // Hapus kriteria tambahan di luar C1..C5 jika ada
            Kriteria::whereNotIn('kode', ['C1', 'C2', 'C3', 'C4', 'C5'])->delete();

            $models = [];
            foreach ($defaults as $item) {
                $models[] = Kriteria::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'nama_kriteria' => $item['nama_kriteria'],
                        'atribut' => $item['atribut'],
                        'bobot_ahp' => $item['bobot_ahp'],
                        'is_active' => true,
                    ]
                );
            }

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
                            'kriteria_1_id' => $models[$i]->id,
                            'kriteria_2_id' => $models[$j]->id,
                        ],
                        [
                            'nilai' => round($nilai, 6),
                        ]
                    );
                }
            }

            $service->syncMatrixAndWeights();
        });

        return redirect()
            ->route('ahp.index')
            ->with('success', 'Matriks perbandingan berpasangan & kriteria berhasil dikembalikan ke konfigurasi default PT DID Grup Indonesia (CR = 0.0074).');
    }
}
