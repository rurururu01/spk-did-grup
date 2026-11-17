@extends('layouts.app')

@section('title', 'Master Armada & Penyewa')
@section('page_title', 'Master Armada & Penyewa')

@section('content')
<div x-data="{
        tab: '{{ $activeTab }}',
        openAddArmada: false,
        openEditArmada: false,
        editArmadaData: { id: null, unit_clean: '', kelas_armada: 'Innova Reborn', skor_unit: 2, status: 'aktif' },
        openAddPenyewa: false,
        openEditPenyewa: false,
        openMergeModal: false,
        editPenyewaData: { id: null, kode_alternatif: '', nama_penyewa: '', kategori_penyewa: 'Perorangan' },
        autoSkor(kelas, targetObj) {
            const map = { 'Zenix Q': 4, 'Zenix G': 3, 'Innova Reborn': 2, 'Avanza Veloz': 1 };
            if (map[kelas]) targetObj.skor_unit = map[kelas];
        }
    }" class="space-y-6">

    <!-- Navigasi Tab Utama (Adlytics Crimson Pill Style) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button"
                    @click="tab = 'armada'"
                    :class="tab === 'armada' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition">
                <span>Master Armada ({{ $kendaraans->count() }} Unit)</span>
            </button>

            <button type="button"
                    @click="tab = 'penyewa'"
                    :class="tab === 'penyewa' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition">
                <span>Master Penyewa ({{ $allPenyewas->count() }} Alternatif)</span>
            </button>
        </div>

        <div class="flex items-center gap-2 pr-1">
            <template x-if="tab === 'armada'">
                <button type="button" @click="openAddArmada = true"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                    <span>+ Tambah Unit Armada</span>
                </button>
            </template>

            <template x-if="tab === 'penyewa'">
                <div class="flex items-center gap-2">
                    <button type="button" @click="openMergeModal = true"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] hover:border-[#E5192E] text-zinc-800 dark:text-zinc-200 text-xs font-semibold transition">
                        <span>Merge Duplikat Penyewa</span>
                    </button>

                    <button type="button" @click="openAddPenyewa = true"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                        <span>+ Tambah Penyewa</span>
                    </button>
                </div>
            </template>
        </div>
    </div>

    <!-- ==========================================
         TAB 1: MASTER ARMADA (13 UNIT KENDARAAN)
         ========================================== -->
    <div x-show="tab === 'armada'" x-cloak class="space-y-5">
        <!-- 4 Kartu Kelas Armada -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-xs text-zinc-400">Kelas Flagship</div>
                <div class="text-base font-bold text-zinc-900 dark:text-white mt-0.5">Innova Zenix Q</div>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-2xl font-bold font-mono text-zinc-900 dark:text-white">4</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Skor C5</span>
                </div>
            </div>
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-xs text-zinc-400">Kelas Menengah Atas</div>
                <div class="text-base font-bold text-zinc-900 dark:text-white mt-0.5">Innova Zenix G</div>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-2xl font-bold font-mono text-zinc-900 dark:text-white">3</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Skor C5</span>
                </div>
            </div>
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-xs text-zinc-400">Kelas Menengah Operasional</div>
                <div class="text-base font-bold text-zinc-900 dark:text-white mt-0.5">Innova Reborn</div>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-2xl font-bold font-mono text-zinc-900 dark:text-white">2</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Skor C5</span>
                </div>
            </div>
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                <div class="text-xs text-zinc-400">Kelas Ekonomis</div>
                <div class="text-base font-bold text-zinc-900 dark:text-white mt-0.5">Avanza Veloz</div>
                <div class="mt-4 flex items-center justify-between">
                    <span class="text-2xl font-bold font-mono text-zinc-900 dark:text-white">1</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Skor C5</span>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar 13 Unit Armada -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
            <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Daftar Unit Armada PT DID Grup Indonesia</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Total {{ $kendaraans->count() }} unit kendaraan terdaftar beserta performa frekuensi dan kontribusi omzet</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            <th class="py-3.5 px-5 text-center">No</th>
                            <th class="py-3.5 px-5">Identitas Unit & Nopol</th>
                            <th class="py-3.5 px-5">Kelas Armada</th>
                            <th class="py-3.5 px-5 text-center">Skor C5</th>
                            <th class="py-3.5 px-5 text-center">Total Order</th>
                            <th class="py-3.5 px-5 text-center">Total Hari Sewa</th>
                            <th class="py-3.5 px-5 text-right">Akumulasi Omzet</th>
                            <th class="py-3.5 px-5 text-center">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                        @foreach ($kendaraans as $index => $unit)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                                <td class="py-3.5 px-5 text-center font-mono text-xs text-zinc-400">{{ $index + 1 }}</td>
                                <td class="py-3.5 px-5 font-bold text-zinc-900 dark:text-white font-mono">{{ $unit->unit_clean }}</td>
                                <td class="py-3.5 px-5">
                                    <span class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-xs font-medium text-zinc-700 dark:text-zinc-200">
                                        {{ $unit->kelas_armada }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#E5192E]/15 text-[#E5192E] font-mono text-xs font-bold">
                                        {{ $unit->skor_unit }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-center font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-300 tabular-nums">
                                    {{ $unit->transaksis_count }}x
                                </td>
                                <td class="py-3.5 px-5 text-center font-mono text-xs text-zinc-600 dark:text-zinc-400 tabular-nums">
                                    {{ number_format($unit->transaksis_sum_durasi_hari ?? 0, 0, ',', '.') }} hari
                                </td>
                                <td class="py-3.5 px-5 text-right font-mono text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">
                                    Rp {{ number_format($unit->transaksis_sum_total_harga ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-5 text-center">
                                    <form method="POST" action="{{ route('kendaraan.toggle-status', $unit) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-bold transition {{ $unit->status === 'aktif' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/15 text-rose-500 border border-rose-500/20' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $unit->status === 'aktif' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                            {{ strtoupper($unit->status) }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editArmadaData = {
                                                    id: {{ $unit->id }},
                                                    unit_clean: '{{ addslashes($unit->unit_clean) }}',
                                                    kelas_armada: '{{ addslashes($unit->kelas_armada) }}',
                                                    skor_unit: {{ $unit->skor_unit }},
                                                    status: '{{ $unit->status }}'
                                                }; openEditArmada = true"
                                                class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] hover:border-[#E5192E] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-200 text-xs font-medium transition">
                                            Edit
                                        </button>

                                        <form method="POST" action="{{ route('kendaraan.destroy', $unit) }}"
                                              onsubmit="return confirm('Hapus unit {{ $unit->unit_clean }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 text-xs font-medium transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 2: MASTER PENYEWA (99 PENYEWA UNIK)
         ========================================== -->
    <div x-show="tab === 'penyewa'" x-cloak class="space-y-5">
        <!-- Filter & Pencarian Penyewa -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <form method="GET" action="{{ route('master.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-4">
                <input type="hidden" name="tab" value="penyewa">

                <div class="flex-1">
                    <label class="block text-xs font-medium text-zinc-400 mb-1.5">Cari Kode / Nama Penyewa</label>
                    <input type="text" name="search_penyewa" value="{{ $searchPenyewa }}"
                           placeholder="Contoh: A1, HERMAN CAKRA BETON, TRANS MONANG..."
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-zinc-100 focus:border-[#E5192E] outline-none">
                </div>

                <div class="w-full sm:w-72">
                    <label class="block text-xs font-medium text-zinc-400 mb-1.5">Filter Segmen Kategori</label>
                    <select name="kategori"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-zinc-100 focus:border-[#E5192E] outline-none">
                        <option value="Semua" {{ $kategoriFilter === 'Semua' ? 'selected' : '' }}>Semua Kategori ({{ $allPenyewas->count() }})</option>
                        <option value="Perorangan" {{ $kategoriFilter === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)</option>
                        <option value="Perusahaan / Instansi / Agen" {{ $kategoriFilter === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition">
                        Cari
                    </button>
                    <a href="{{ route('master.index', ['tab' => 'penyewa']) }}"
                       class="px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-zinc-500 text-xs font-medium">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Penyewa -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
            <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Daftar Alternatif Penyewa Armada ({{ $penyewas->count() }} Ditampilkan)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Kode alternatif A1–A99 beserta akumulasi frekuensi sewa dan kontribusi pendapatan</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            <th class="py-3.5 px-5 text-center">Kode</th>
                            <th class="py-3.5 px-5">Nama Penyewa / Instansi</th>
                            <th class="py-3.5 px-5">Kategori Segmen</th>
                            <th class="py-3.5 px-5 text-center">Frekuensi Order</th>
                            <th class="py-3.5 px-5 text-center">Total Durasi</th>
                            <th class="py-3.5 px-5 text-right">Total Omzet</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                        @forelse ($penyewas as $p)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                                <td class="py-3 px-5 text-center">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $p->kode_alternatif }}</span>
                                </td>
                                <td class="py-3 px-5 font-semibold text-zinc-900 dark:text-white">{{ $p->nama_penyewa }}</td>
                                <td class="py-3 px-5">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-xs text-zinc-600 dark:text-zinc-300">
                                        {{ $p->kategori_penyewa }}
                                    </span>
                                </td>
                                <td class="py-3 px-5 text-center font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-300 tabular-nums">{{ $p->transaksis_count }}x</td>
                                <td class="py-3 px-5 text-center font-mono text-xs text-zinc-600 dark:text-zinc-400 tabular-nums">{{ number_format($p->transaksis_sum_durasi_hari ?? 0, 0, ',', '.') }} hari</td>
                                <td class="py-3 px-5 text-right font-mono text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">
                                    Rp {{ number_format($p->transaksis_sum_total_harga ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editPenyewaData = {
                                                    id: {{ $p->id }},
                                                    kode_alternatif: '{{ addslashes($p->kode_alternatif) }}',
                                                    nama_penyewa: '{{ addslashes($p->nama_penyewa) }}',
                                                    kategori_penyewa: '{{ addslashes($p->kategori_penyewa) }}'
                                                }; openEditPenyewa = true"
                                                class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-200 text-xs font-medium">
                                            Edit
                                        </button>

                                        <form method="POST" action="{{ route('penyewa.destroy', $p) }}"
                                              onsubmit="return confirm('Hapus penyewa {{ $p->kode_alternatif }} - {{ $p->nama_penyewa }}?')">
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
                                <td colspan="7" class="py-8 text-center text-zinc-400">Tidak ada data penyewa yang sesuai pencarian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- MODAL 1: TAMBAH UNIT ARMADA -->
    <div x-show="openAddArmada" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openAddArmada = false"
             x-data="{ newKelas: 'Innova Reborn', newSkor: 2 }"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Tambah Unit Armada Baru</h3>
                <button @click="openAddArmada = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" action="{{ route('kendaraan.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Identitas Unit & Nomor Polisi</label>
                    <input type="text" name="unit_clean" required placeholder="Contoh: ZENIX Q L 1999 DID"
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm uppercase font-mono text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kelas Armada</label>
                    <select name="kelas_armada" x-model="newKelas"
                            @change="newSkor = ({'Zenix Q':4, 'Zenix G':3, 'Innova Reborn':2, 'Avanza Veloz':1})[newKelas] || 2"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Zenix Q">Zenix Q (Skor 4)</option>
                        <option value="Zenix G">Zenix G (Skor 3)</option>
                        <option value="Innova Reborn">Innova Reborn (Skor 2)</option>
                        <option value="Avanza Veloz">Avanza Veloz (Skor 1)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Skor Unit (1–4)</label>
                        <input type="number" name="skor_unit" x-model="newSkor" min="1" max="4" required
                               class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Status</label>
                        <select name="status" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openAddArmada = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Unit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT UNIT ARMADA -->
    <div x-show="openEditArmada" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openEditArmada = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Edit Unit Armada</h3>
                <button @click="openEditArmada = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" :action="'{{ url('/master/kendaraan') }}/' + editArmadaData.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Identitas Unit & Nomor Polisi</label>
                    <input type="text" name="unit_clean" x-model="editArmadaData.unit_clean" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm uppercase font-mono text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kelas Armada</label>
                    <select name="kelas_armada" x-model="editArmadaData.kelas_armada"
                            @change="autoSkor(editArmadaData.kelas_armada, editArmadaData)"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Zenix Q">Zenix Q (Skor 4)</option>
                        <option value="Zenix G">Zenix G (Skor 3)</option>
                        <option value="Innova Reborn">Innova Reborn (Skor 2)</option>
                        <option value="Avanza Veloz">Avanza Veloz (Skor 1)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Skor Unit (1–4)</label>
                        <input type="number" name="skor_unit" x-model="editArmadaData.skor_unit" min="1" max="4" required
                               class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Status</label>
                        <select name="status" x-model="editArmadaData.status" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openEditArmada = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: TAMBAH PENYEWA BARU -->
    <div x-show="openAddPenyewa" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openAddPenyewa = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Tambah Alternatif Penyewa Baru</h3>
                <button @click="openAddPenyewa = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" action="{{ route('penyewa.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kode Alternatif</label>
                    <input type="text" name="kode_alternatif" value="{{ $nextKodeAlternatif }}" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Penyewa / Perusahaan</label>
                    <input type="text" name="nama_penyewa" required placeholder="Contoh: PT MITRA MANDIRI"
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kategori Segmen</label>
                    <select name="kategori_penyewa" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Perorangan">Perorangan (B2C)</option>
                        <option value="Perusahaan / Instansi / Agen">Perusahaan / Instansi / Agen (B2B)</option>
                    </select>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openAddPenyewa = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Penyewa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: EDIT PENYEWA -->
    <div x-show="openEditPenyewa" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openEditPenyewa = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Edit Data Penyewa</h3>
                <button @click="openEditPenyewa = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" :action="'{{ url('/master/penyewa') }}/' + editPenyewaData.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kode Alternatif</label>
                    <input type="text" name="kode_alternatif" x-model="editPenyewaData.kode_alternatif" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Penyewa / Perusahaan</label>
                    <input type="text" name="nama_penyewa" x-model="editPenyewaData.nama_penyewa" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kategori Segmen</label>
                    <select name="kategori_penyewa" x-model="editPenyewaData.kategori_penyewa"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="Perorangan">Perorangan (B2C)</option>
                        <option value="Perusahaan / Instansi / Agen">Perusahaan / Instansi / Agen (B2B)</option>
                    </select>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openEditPenyewa = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: MERGE / GABUNG DUPLIKAT PENYEWA -->
    <div x-show="openMergeModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openMergeModal = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-lg w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Merge / Gabung Duplikat Penyewa</h3>
                <button @click="openMergeModal = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" action="{{ route('penyewa.merge') }}"
                  onsubmit="return confirm('Gabungkan kedua penyewa ini? Seluruh transaksi penyewa duplikat akan dipindahkan ke penyewa utama.')"
                  class="p-6 space-y-4">
                @csrf
                <div class="p-3.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed">
                    Seluruh transaksi milik <strong>Penyewa Asal (Duplikat)</strong> akan dipindahkan ke <strong>Penyewa Tujuan (Utama)</strong> di dalam transaksi database (`DB::transaction()`), lalu record duplikat dihapus.
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1.5">1. Pilih Penyewa Asal (Duplikat — Akan Dihapus)</label>
                    <select name="source_penyewa_id" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2.5 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="">-- Pilih Penyewa Duplikat --</option>
                        @foreach ($allPenyewas as $p)
                            <option value="{{ $p->id }}">{{ $p->kode_alternatif }} — {{ $p->nama_penyewa }} ({{ $p->transaksis_count }} transaksi)</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-400 mb-1.5">2. Pilih Penyewa Tujuan (Utama — Penerima Transaksi)</label>
                    <select name="target_penyewa_id" required
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2.5 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="">-- Pilih Penyewa Utama --</option>
                        @foreach ($allPenyewas as $p)
                            <option value="{{ $p->id }}">{{ $p->kode_alternatif }} — {{ $p->nama_penyewa }} ({{ $p->transaksis_count }} transaksi)</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openMergeModal = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Gabungkan Sekarang</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
