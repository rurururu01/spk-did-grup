<?php

namespace App\Http\Controllers;

use App\Models\Penyewa;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenyewaController extends Controller
{
    /**
     * Menyimpan data penyewa baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_alternatif' => ['required', 'string', 'max:20', 'unique:penyewas,kode_alternatif'],
            'nama_penyewa' => ['required', 'string', 'max:150', 'unique:penyewas,nama_penyewa'],
            'kategori_penyewa' => ['required', Rule::in(['Perorangan', 'Perusahaan / Instansi / Agen'])],
        ]);

        $validated['kode_alternatif'] = strtoupper(trim($validated['kode_alternatif']));
        $validated['nama_penyewa'] = strtoupper(trim($validated['nama_penyewa']));

        Penyewa::create($validated);

        return redirect()
            ->route('master.index', ['tab' => 'penyewa'])
            ->with('success', "Penyewa {$validated['kode_alternatif']} - {$validated['nama_penyewa']} berhasil ditambahkan.");
    }

    /**
     * Memperbarui data penyewa
     */
    public function update(Request $request, Penyewa $penyewa): RedirectResponse
    {
        $validated = $request->validate([
            'kode_alternatif' => ['required', 'string', 'max:20', Rule::unique('penyewas', 'kode_alternatif')->ignore($penyewa->id)],
            'nama_penyewa' => ['required', 'string', 'max:150', Rule::unique('penyewas', 'nama_penyewa')->ignore($penyewa->id)],
            'kategori_penyewa' => ['required', Rule::in(['Perorangan', 'Perusahaan / Instansi / Agen'])],
        ]);

        $validated['kode_alternatif'] = strtoupper(trim($validated['kode_alternatif']));
        $validated['nama_penyewa'] = strtoupper(trim($validated['nama_penyewa']));

        $penyewa->update($validated);

        return redirect()
            ->route('master.index', ['tab' => 'penyewa'])
            ->with('success', "Data penyewa {$penyewa->kode_alternatif} - {$penyewa->nama_penyewa} berhasil diperbarui.");
    }

    /**
     * Menghapus data penyewa
     */
    public function destroy(Penyewa $penyewa): RedirectResponse
    {
        $label = "{$penyewa->kode_alternatif} - {$penyewa->nama_penyewa}";
        $penyewa->delete();

        return redirect()
            ->route('master.index', ['tab' => 'penyewa'])
            ->with('success', "Penyewa {$label} beserta riwayat transaksinya berhasil dihapus.");
    }

    /**
     * Fitur Merge / Gabung Duplikat Penyewa:
     * Memindahkan seluruh transaksi dari Penyewa Asal (Duplikat) ke Penyewa Tujuan (Utama)
     * lalu menghapus record Penyewa Asal secara aman di dalam DB::transaction().
     */
    public function merge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_penyewa_id' => ['required', 'integer', 'exists:penyewas,id'],
            'target_penyewa_id' => ['required', 'integer', 'exists:penyewas,id', 'different:source_penyewa_id'],
        ], [
            'target_penyewa_id.different' => 'Penyewa Tujuan (Utama) tidak boleh sama dengan Penyewa Asal (Duplikat).',
        ]);

        $source = Penyewa::findOrFail($validated['source_penyewa_id']);
        $target = Penyewa::findOrFail($validated['target_penyewa_id']);

        $movedCount = 0;

        DB::transaction(function () use ($source, $target, &$movedCount) {
            $movedCount = Transaksi::where('penyewa_id', $source->id)
                ->update(['penyewa_id' => $target->id]);

            $source->delete();
        });

        return redirect()
            ->route('master.index', ['tab' => 'penyewa'])
            ->with(
                'success',
                "Merge berhasil! Sebanyak {$movedCount} transaksi dari [{$source->kode_alternatif} - {$source->nama_penyewa}] telah digabungkan ke [{$target->kode_alternatif} - {$target->nama_penyewa}]."
            );
    }
}
