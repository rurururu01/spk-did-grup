<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Penyewa;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    /**
     * Menampilkan daftar transaksi dengan pencarian, filter periode, dan pagination (25 per halaman)
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $periodeBulan = (string) $request->query('periode_bulan', 'Semua');
        $kategori = (string) $request->query('kategori', 'Semua');

        $query = Transaksi::with(['penyewa', 'kendaraan']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('no_invoice', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%")
                  ->orWhereHas('penyewa', function ($pq) use ($search) {
                      $pq->where('nama_penyewa', 'like', "%{$search}%")
                         ->orWhere('kode_alternatif', 'like', "%{$search}%");
                  })
                  ->orWhereHas('kendaraan', function ($kq) use ($search) {
                      $kq->where('unit_clean', 'like', "%{$search}%")
                         ->orWhere('kelas_armada', 'like', "%{$search}%");
                  });
            });
        }

        if ($periodeBulan !== 'Semua' && $periodeBulan !== '') {
            $query->where('periode_bulan', $periodeBulan);
        }

        if ($kategori !== 'Semua' && $kategori !== '') {
            $query->whereHas('penyewa', function ($pq) use ($kategori) {
                $pq->where('kategori_penyewa', $kategori);
            });
        }

        // Ringkasan filter saat ini
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(durasi_hari), 0) as total_durasi, COALESCE(SUM(total_harga), 0) as total_omzet')
            ->first();

        $transaksis = $query
            ->orderByDesc('tanggal_start')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $periodeList = Transaksi::select('periode_bulan')
            ->distinct()
            ->orderBy('periode_bulan')
            ->pluck('periode_bulan');

        $penyewas = Penyewa::orderByRaw('CAST(SUBSTRING(kode_alternatif, 2) AS UNSIGNED) ASC')->get();
        $kendaraans = Kendaraan::orderByDesc('skor_unit')->orderBy('unit_clean')->get();

        return view('transaksi.index', [
            'transaksis' => $transaksis,
            'search' => $search,
            'periodeBulan' => $periodeBulan,
            'kategori' => $kategori,
            'periodeList' => $periodeList,
            'penyewas' => $penyewas,
            'kendaraans' => $kendaraans,
            'summary' => $summary,
        ]);
    }

    /**
     * Menyimpan transaksi baru secara manual
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_invoice' => ['nullable', 'string', 'max:50'],
            'penyewa_id' => ['required', 'integer', 'exists:penyewas,id'],
            'kendaraan_id' => ['required', 'integer', 'exists:kendaraans,id'],
            'tanggal_start' => ['required', 'date'],
            'tanggal_finish' => ['required', 'date', 'after_or_equal:tanggal_start'],
            'durasi_hari' => ['required', 'integer', 'min:1'],
            'total_harga' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['periode_bulan'] = Carbon::parse($validated['tanggal_start'])->format('Y-m');
        $validated['total_harga'] = (int) $validated['total_harga'];

        Transaksi::create($validated);

        return redirect()
            ->route('transaksi.index')
            ->with('success', 'Data transaksi baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui data transaksi
     */
    public function update(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'no_invoice' => ['nullable', 'string', 'max:50'],
            'penyewa_id' => ['required', 'integer', 'exists:penyewas,id'],
            'kendaraan_id' => ['required', 'integer', 'exists:kendaraans,id'],
            'tanggal_start' => ['required', 'date'],
            'tanggal_finish' => ['required', 'date', 'after_or_equal:tanggal_start'],
            'durasi_hari' => ['required', 'integer', 'min:1'],
            'total_harga' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['periode_bulan'] = Carbon::parse($validated['tanggal_start'])->format('Y-m');
        $validated['total_harga'] = (int) $validated['total_harga'];

        $transaksi->update($validated);

        return redirect()
            ->route('transaksi.index')
            ->with('success', 'Data transaksi berhasil diperbarui.');
    }

    /**
     * Menghapus data transaksi
     */
    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        $inv = $transaksi->no_invoice ?: '#' . $transaksi->id;
        $transaksi->delete();

        return redirect()
            ->route('transaksi.index')
            ->with('success', "Transaksi {$inv} berhasil dihapus.");
    }

    /**
     * Import CSV Transaksi Bulanan secara otomatis
     */
    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $file = $request->file('csv_file');
        $path = $file->getRealPath();

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return back()->with('error', 'Gagal membaca file CSV yang diunggah.');
        }

        $header = fgetcsv($handle);
        if ($header !== false && isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $importedCount = 0;

        DB::transaction(function () use ($handle, &$importedCount) {
            while (($row = fgetcsv($handle)) !== false) {
                if (empty($row) || count($row) < 12) {
                    continue;
                }

                $periodeBulan    = trim($row[0]);
                $noInvoice       = trim($row[1]) !== '' ? trim($row[1]) : null;
                $kodeAlternatif  = strtoupper(trim($row[2]));
                $namaPenyewa     = strtoupper(trim($row[3]));
                $kategoriPenyewa = trim($row[4]);
                $kelasArmada     = trim($row[5]);
                $skorUnit        = (int) trim($row[6]);
                $unitClean       = strtoupper(trim($row[7]));
                $tanggalStart    = trim($row[8]);
                $tanggalFinish   = trim($row[9]);
                $durasiHari      = (int) trim($row[10]);
                $totalHarga      = (int) trim($row[11]);
                $keterangan      = isset($row[12]) && trim($row[12]) !== '' ? trim($row[12]) : null;

                if ($unitClean === '' || $namaPenyewa === '') {
                    continue;
                }

                $kendaraan = Kendaraan::firstOrCreate(
                    ['unit_clean' => $unitClean],
                    [
                        'kelas_armada' => $kelasArmada ?: 'Innova Reborn',
                        'skor_unit' => $skorUnit > 0 ? $skorUnit : 2,
                        'status' => 'aktif',
                    ]
                );

                // Cari penyewa berdasarkan kode_alternatif atau nama_penyewa
                $penyewa = Penyewa::where('kode_alternatif', $kodeAlternatif)
                    ->orWhere('nama_penyewa', $namaPenyewa)
                    ->first();

                if (! $penyewa) {
                    $penyewa = Penyewa::create([
                        'kode_alternatif' => $kodeAlternatif,
                        'nama_penyewa' => $namaPenyewa,
                        'kategori_penyewa' => in_array($kategoriPenyewa, ['Perorangan', 'Perusahaan / Instansi / Agen'])
                            ? $kategoriPenyewa
                            : 'Perorangan',
                    ]);
                }

                Transaksi::create([
                    'periode_bulan' => $periodeBulan ?: Carbon::parse($tanggalStart)->format('Y-m'),
                    'no_invoice' => $noInvoice,
                    'penyewa_id' => $penyewa->id,
                    'kendaraan_id' => $kendaraan->id,
                    'tanggal_start' => $tanggalStart,
                    'tanggal_finish' => $tanggalFinish,
                    'durasi_hari' => max(1, $durasiHari),
                    'total_harga' => max(0, $totalHarga),
                    'keterangan' => $keterangan,
                ]);

                $importedCount++;
            }
        });

        fclose($handle);

        return redirect()
            ->route('transaksi.index')
            ->with('success', "Import CSV berhasil! Sebanyak {$importedCount} baris transaksi telah ditambahkan ke database.");
    }
}
