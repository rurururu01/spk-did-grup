@extends('layouts.app')

@section('title', 'Data Transaksi Sewa')
@section('page_title', 'Manajemen Data Transaksi Sewa')

@section('content')
    <div x-data="{
                openAddModal: false,
                openEditModal: false,
                openImportModal: false,
                addForm: {
                    tanggal_start: '2026-09-30',
                    tanggal_finish: '2026-09-30',
                    durasi_hari: 1,
                    total_harga: 500000
                },
                editForm: {
                    id: null,
                    no_invoice: '',
                    penyewa_id: '',
                    kendaraan_id: '',
                    tanggal_start: '',
                    tanggal_finish: '',
                    durasi_hari: 1,
                    total_harga: 0,
                    keterangan: ''
                },
                calcDuration(formObj) {
                    if (formObj.tanggal_start && formObj.tanggal_finish) {
                        const d1 = new Date(formObj.tanggal_start);
                        const d2 = new Date(formObj.tanggal_finish);
                        const diff = Math.round((d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
                        formObj.durasi_hari = diff > 0 ? diff : 1;
                    }
                }
            }" class="space-y-6">

        <!-- 4 Kartu Ringkasan & Aksi (Adlytics Minimalist Style) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Transaksi Terfilter</div>
                <div class="text-xs text-zinc-400 mt-0.5">Jumlah kontrak sewa tercatat</div>
                <div class="mt-5 flex items-baseline gap-2">
                    <span
                        class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ number_format($summary->total_transaksi ?? 0, 0, ',', '.') }}</span>
                    <span
                        class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Order</span>
                </div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Akumulasi Durasi</div>
                <div class="text-xs text-zinc-400 mt-0.5">Total hari pemakaian armada</div>
                <div class="mt-5 flex items-baseline gap-2">
                    <span
                        class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ number_format($summary->total_durasi ?? 0, 0, ',', '.') }}</span>
                    <span
                        class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Hari</span>
                </div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Total Omzet Terfilter</div>
                <div class="text-xs text-zinc-400 mt-0.5">Nilai transaksi periode terpilih</div>
                <div class="mt-5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">Rp
                        {{ number_format($summary->total_omzet ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <div
                class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5 flex flex-col justify-center gap-2.5">
                <button type="button" @click="openAddModal = true"
                    class="w-full py-2.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-md shadow-[#E5192E]/25">
                    + Input Transaksi Baru
                </button>
                <button type="button" @click="openImportModal = true"
                    class="w-full py-2.5 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] hover:border-[#E5192E] text-zinc-800 dark:text-zinc-200 text-xs font-semibold transition">
                    Import CSV Bulanan
                </button>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <form method="GET" action="{{ route('transaksi.index') }}"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-5">
                    <label class="block text-xs font-medium text-zinc-400 mb-1.5">Pencarian (No. Invoice / Penyewa / Nopol
                        Unit)</label>
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Ketik SI.2026, HERMAN, ZENIX Q, L 1369..."
                        class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-medium text-zinc-400 mb-1.5">Periode Bulan</label>
                    <select name="periode_bulan"
                        class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Semua" {{ $periodeBulan === 'Semua' ? 'selected' : '' }}>Semua Bulan</option>
                        @foreach ($periodeList as $pb)
                            <option value="{{ $pb }}" {{ $periodeBulan === $pb ? 'selected' : '' }}>{{ $pb }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-xs font-medium text-zinc-400 mb-1.5">Segmen Penyewa</label>
                    <select name="kategori"
                        class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua Segmen</option>
                        <option value="Perorangan" {{ $kategori === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)
                        </option>
                        <option value="Perusahaan / Instansi / Agen" {{ $kategori === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition">
                        Filter
                    </button>
                    <a href="{{ route('transaksi.index') }}"
                        class="px-3 py-2 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-zinc-500 text-xs font-medium">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Riwayat Transaksi -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
            <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Riwayat Transaksi Sewa Armada</h2>
                <p class="text-xs text-zinc-400 mt-0.5">
                    Menampilkan {{ $transaksis->firstItem() ?? 0 }} – {{ $transaksis->lastItem() ?? 0 }} dari total
                    {{ $transaksis->total() }} transaksi
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            <th class="py-3.5 px-5">Invoice & Periode</th>
                            <th class="py-3.5 px-5">Penyewa</th>
                            <th class="py-3.5 px-5">Unit Armada</th>
                            <th class="py-3.5 px-5 text-center">Tanggal Sewa</th>
                            <th class="py-3.5 px-4 text-center">Durasi</th>
                            <th class="py-3.5 px-5 text-right">Total Harga</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                        @forelse ($transaksis as $trx)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                                <td class="py-3 px-5 whitespace-nowrap">
                                    <div class="font-mono text-xs font-bold text-zinc-900 dark:text-white">
                                        {{ $trx->no_invoice ?: '-' }}
                                    </div>
                                    <div class="text-[11px] text-zinc-400">{{ $trx->periode_bulan }}</div>
                                </td>
                                <td class="py-3 px-5">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-mono text-xs font-bold text-[#E5192E]">{{ $trx->penyewa->kode_alternatif ?? '-' }}</span>
                                        <span
                                            class="font-semibold text-zinc-900 dark:text-white">{{ $trx->penyewa->nama_penyewa ?? '-' }}</span>
                                    </div>
                                    <div class="text-[11px] text-zinc-400">{{ $trx->penyewa->kategori_penyewa ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-5">
                                    <div class="font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200">
                                        {{ $trx->kendaraan->unit_clean ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-zinc-400">{{ $trx->kendaraan->kelas_armada ?? '-' }} (Skor
                                        {{ $trx->kendaraan->skor_unit ?? '-' }})
                                    </div>
                                </td>
                                <td
                                    class="py-3 px-5 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 whitespace-nowrap tabular-nums">
                                    {{ $trx->tanggal_start?->format('Y-m-d') }} &rarr;
                                    {{ $trx->tanggal_finish?->format('Y-m-d') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-mono text-xs font-bold">
                                        {{ $trx->durasi_hari }} hr
                                    </span>
                                </td>
                                <td
                                    class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white whitespace-nowrap tabular-nums">
                                    Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="editForm = {
                                                                id: {{ $trx->id }},
                                                                no_invoice: '{{ addslashes($trx->no_invoice ?? '') }}',
                                                                penyewa_id: {{ $trx->penyewa_id }},
                                                                kendaraan_id: {{ $trx->kendaraan_id }},
                                                                tanggal_start: '{{ $trx->tanggal_start?->format('Y-m-d') }}',
                                                                tanggal_finish: '{{ $trx->tanggal_finish?->format('Y-m-d') }}',
                                                                durasi_hari: {{ $trx->durasi_hari }},
                                                                total_harga: {{ $trx->total_harga }},
                                                                keterangan: '{{ addslashes($trx->keterangan ?? '') }}'
                                                            }; openEditModal = true"
                                            class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-200 text-xs font-medium">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('transaksi.destroy', $trx) }}"
                                            onsubmit="return confirm('Hapus transaksi ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 rounded-lg bg-rose-500/10 text-rose-500 text-xs font-medium">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-zinc-400">Tidak ada transaksi ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transaksis->hasPages())
                <div class="px-6 py-4 border-t border-zinc-200/70 dark:border-[#222227]">
                    {{ $transaksis->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL 1: TAMBAH TRANSAKSI -->
        <div x-show="openAddModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
            <div @click.away="openAddModal = false"
                class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Tambah Transaksi Sewa Manual</h3>
                    <button @click="openAddModal = false" class="text-zinc-400 hover:text-white">&times;</button>
                </div>
                <form method="POST" action="{{ route('transaksi.store') }}" class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Nomor Invoice</label>
                            <input type="text" name="no_invoice" placeholder="SI.2026.09.00999"
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Pilih Penyewa</label>
                            <select name="penyewa_id" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                                <option value="">-- Pilih Penyewa --</option>
                                @foreach ($penyewas as $p)
                                    <option value="{{ $p->id }}">{{ $p->kode_alternatif }} - {{ $p->nama_penyewa }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Pilih Unit Armada</label>
                        <select name="kendaraan_id" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            <option value="">-- Pilih Unit Kendaraan --</option>
                            @foreach ($kendaraans as $k)
                                <option value="{{ $k->id }}">{{ $k->unit_clean }} — {{ $k->kelas_armada }} (Skor
                                    {{ $k->skor_unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Tgl Mulai</label>
                            <input type="date" name="tanggal_start" x-model="addForm.tanggal_start"
                                @change="calcDuration(addForm)" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-xs font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Tgl Selesai</label>
                            <input type="date" name="tanggal_finish" x-model="addForm.tanggal_finish"
                                @change="calcDuration(addForm)" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-xs font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Durasi (Hr)</label>
                            <input type="number" name="durasi_hari" x-model="addForm.durasi_hari" min="1" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Total Harga Sewa (Rp)</label>
                        <input type="number" name="total_harga" x-model="addForm.total_harga" min="0" step="1000" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan</label>
                        <input type="text" name="keterangan"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                        <button type="button" @click="openAddModal = false"
                            class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan
                            Transaksi</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: EDIT TRANSAKSI -->
        <div x-show="openEditModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
            <div @click.away="openEditModal = false"
                class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Edit Data Transaksi</h3>
                    <button @click="openEditModal = false" class="text-zinc-400 hover:text-white">&times;</button>
                </div>
                <form method="POST" :action="'{{ url('/transaksi') }}/' + editForm.id" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Nomor Invoice</label>
                            <input type="text" name="no_invoice" x-model="editForm.no_invoice"
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Penyewa</label>
                            <select name="penyewa_id" x-model="editForm.penyewa_id" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                                @foreach ($penyewas as $p)
                                    <option value="{{ $p->id }}">{{ $p->kode_alternatif }} - {{ $p->nama_penyewa }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Unit Armada</label>
                        <select name="kendaraan_id" x-model="editForm.kendaraan_id" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            @foreach ($kendaraans as $k)
                                <option value="{{ $k->id }}">{{ $k->unit_clean }} — {{ $k->kelas_armada }} (Skor
                                    {{ $k->skor_unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Tgl Mulai</label>
                            <input type="date" name="tanggal_start" x-model="editForm.tanggal_start"
                                @change="calcDuration(editForm)" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-xs font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Tgl Selesai</label>
                            <input type="date" name="tanggal_finish" x-model="editForm.tanggal_finish"
                                @change="calcDuration(editForm)" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-xs font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-400 mb-1">Durasi (Hr)</label>
                            <input type="number" name="durasi_hari" x-model="editForm.durasi_hari" min="1" required
                                class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Total Harga Sewa (Rp)</label>
                        <input type="number" name="total_harga" x-model="editForm.total_harga" min="0" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" x-model="editForm.keterangan"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                        <button type="button" @click="openEditModal = false"
                            class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 3: IMPORT CSV BULANAN -->
        <div x-show="openImportModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
            <div @click.away="openImportModal = false"
                class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-lg w-full overflow-hidden">
                <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Import CSV Transaksi Bulanan</h3>
                    <button @click="openImportModal = false" class="text-zinc-400 hover:text-white">&times;</button>
                </div>
                <form method="POST" action="{{ route('transaksi.import-csv') }}" enctype="multipart/form-data"
                    class="p-6 space-y-4">
                    @csrf
                    <div
                        class="p-3.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs text-zinc-500 space-y-1.5">
                        <div class="font-bold text-zinc-900 dark:text-white">Format Header CSV (13 Kolom):</div>
                        <code class="block font-mono text-[11px] text-[#E5192E] break-all">
                                periode_bulan,no_invoice,kode_alternatif,nama_penyewa,kategori_penyewa,kelas_armada,skor_unit,unit_clean,tanggal_start,tanggal_finish,durasi_hari,total_harga,keterangan
                            </code>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-zinc-400 mb-1.5">Pilih File CSV (.csv UTF-8)</label>
                        <input type="file" name="csv_file" accept=".csv,.txt" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-xs text-zinc-700 dark:text-zinc-300">
                    </div>
                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                        <button type="button" @click="openImportModal = false"
                            class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Upload
                            & Proses CSV</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection