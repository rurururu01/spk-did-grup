<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Penyewa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KendaraanController extends Controller
{
    /**
     * Menampilkan halaman Master Data (Tab Armada & Tab Penyewa)
     */
    public function index(Request $request): View
    {
        $activeTab = (string) $request->query('tab', 'armada');
        $searchPenyewa = trim((string) $request->query('search_penyewa', ''));
        $kategoriFilter = (string) $request->query('kategori', 'Semua');

        // Data Master Armada (13 Unit)
        $kendaraans = Kendaraan::withCount('transaksis')
            ->withSum('transaksis', 'total_harga')
            ->withSum('transaksis', 'durasi_hari')
            ->orderByDesc('skor_unit')
            ->orderBy('unit_clean')
            ->get();

        // Data Master Penyewa (difilter)
        $penyewaQuery = Penyewa::withCount('transaksis')
            ->withSum('transaksis', 'total_harga')
            ->withSum('transaksis', 'durasi_hari');

        if ($searchPenyewa !== '') {
            $penyewaQuery->where(function ($q) use ($searchPenyewa) {
                $q->where('nama_penyewa', 'like', "%{$searchPenyewa}%")
                  ->orWhere('kode_alternatif', 'like', "%{$searchPenyewa}%");
            });
            $activeTab = 'penyewa';
        }

        if ($kategoriFilter !== 'Semua' && $kategoriFilter !== '') {
            $penyewaQuery->where('kategori_penyewa', $kategoriFilter);
            $activeTab = 'penyewa';
        }

        $penyewas = $penyewaQuery
            ->orderByRaw('CAST(SUBSTRING(kode_alternatif, 2) AS UNSIGNED) ASC')
            ->get();

        // Semua penyewa untuk pilihan Merge Duplikat & kode alternatif otomatis berikutnya
        $allPenyewas = Penyewa::withCount('transaksis')
            ->orderByRaw('CAST(SUBSTRING(kode_alternatif, 2) AS UNSIGNED) ASC')
            ->get();

        $maxKodeNum = 0;
        foreach ($allPenyewas as $p) {
            $num = (int) preg_replace('/[^0-9]/', '', $p->kode_alternatif);
            if ($num > $maxKodeNum) {
                $maxKodeNum = $num;
            }
        }
        $nextKodeAlternatif = 'A' . ($maxKodeNum + 1);

        return view('master.index', [
            'activeTab' => $activeTab,
            'kendaraans' => $kendaraans,
            'penyewas' => $penyewas,
            'allPenyewas' => $allPenyewas,
            'searchPenyewa' => $searchPenyewa,
            'kategoriFilter' => $kategoriFilter,
            'nextKodeAlternatif' => $nextKodeAlternatif,
        ]);
    }

    /**
     * Menyimpan unit armada baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_clean' => ['required', 'string', 'max:100', 'unique:kendaraans,unit_clean'],
            'kelas_armada' => ['required', 'string', Rule::in(['Zenix Q', 'Zenix G', 'Innova Reborn', 'Avanza Veloz'])],
            'skor_unit' => ['required', 'integer', 'min:1', 'max:4'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $validated['unit_clean'] = strtoupper(trim($validated['unit_clean']));
        Kendaraan::create($validated);

        return redirect()
            ->route('master.index', ['tab' => 'armada'])
            ->with('success', "Unit armada {$validated['unit_clean']} berhasil ditambahkan.");
    }

    /**
     * Memperbarui data unit armada
     */
    public function update(Request $request, Kendaraan $kendaraan): RedirectResponse
    {
        $validated = $request->validate([
            'unit_clean' => ['required', 'string', 'max:100', Rule::unique('kendaraans', 'unit_clean')->ignore($kendaraan->id)],
            'kelas_armada' => ['required', 'string', Rule::in(['Zenix Q', 'Zenix G', 'Innova Reborn', 'Avanza Veloz'])],
            'skor_unit' => ['required', 'integer', 'min:1', 'max:4'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $validated['unit_clean'] = strtoupper(trim($validated['unit_clean']));
        $kendaraan->update($validated);

        return redirect()
            ->route('master.index', ['tab' => 'armada'])
            ->with('success', "Unit armada {$kendaraan->unit_clean} berhasil diperbarui.");
    }

    /**
     * Mengubah status aktif / nonaktif unit armada secara cepat
     */
    public function toggleStatus(Kendaraan $kendaraan): RedirectResponse
    {
        $newStatus = $kendaraan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $kendaraan->update(['status' => $newStatus]);

        return redirect()
            ->route('master.index', ['tab' => 'armada'])
            ->with('success', "Status unit {$kendaraan->unit_clean} berhasil diubah menjadi " . strtoupper($newStatus) . ".");
    }

    /**
     * Menghapus unit armada
     */
    public function destroy(Kendaraan $kendaraan): RedirectResponse
    {
        $nama = $kendaraan->unit_clean;
        $kendaraan->delete();

        return redirect()
            ->route('master.index', ['tab' => 'armada'])
            ->with('success', "Unit armada {$nama} berhasil dihapus.");
    }
}
