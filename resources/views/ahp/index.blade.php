@extends('layouts.app')

@section('title', 'Pembobotan Kriteria AHP')
@section('page_title', 'Manajemen Kriteria & Pembobotan AHP')

@section('header_actions')
    @if (auth()->user()?->canEditAhpMatrix())
        <form method="POST" action="{{ route('ahp.reset-default') }}"
              onsubmit="return confirm('Kembalikan kriteria dan matriks perbandingan berpasangan ke nilai default studi kasus PT DID Grup Indonesia?')">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-[#16161B] border border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E] text-zinc-700 dark:text-zinc-200 text-xs font-semibold transition">
                <span>Reset Default Studi Kasus</span>
            </button>
        </form>
    @endif
@endsection

@php
    $activeKriterias = $ahp['kriterias'];
    $initialMatrix = [];
    foreach ($activeKriterias as $k1) {
        $initialMatrix[$k1->id] = [];
        foreach ($activeKriterias as $k2) {
            $val = $ahp['pairwise_matrix'][$k1->kode][$k2->kode] ?? 1.0;
            $initialMatrix[$k1->id][$k2->id] = round($val, 6);
        }
    }
@endphp

@section('content')
<div x-data="{
        openAddKriteria: false,
        openEditKriteria: false,
        editKriteriaData: { id: null, kode: '', nama_kriteria: '', atribut: 'benefit', is_active: true },
        matrix: {{ json_encode($initialMatrix) }},
        updateReciprocal(id1, id2) {
            const val = parseFloat(this.matrix[id1][id2]);
            if (val && val > 0) {
                this.matrix[id2][id1] = Number((1 / val).toFixed(4));
            }
        },
        formatReciprocal(id1, id2) {
            const val = parseFloat(this.matrix[id1][id2]);
            if (!val) return '1.0000';
            if (Math.abs(val - 1/3) < 0.005) return '0.3333 (1/3)';
            if (Math.abs(val - 0.5) < 0.005) return '0.5000 (1/2)';
            if (Math.abs(val - 0.25) < 0.005) return '0.2500 (1/4)';
            if (Math.abs(val - 0.2) < 0.005) return '0.2000 (1/5)';
            return val.toFixed(4);
        }
    }" class="space-y-6">

    <!-- 4 Kartu Metrik Konsistensi AHP (Adlytics KPI Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Eigen Value Maksimum</div>
            <div class="text-xs text-zinc-400 mt-0.5">Nilai &lambda;<sub>max</sub> matriks ({{ $ahp['n'] }}x{{ $ahp['n'] }})</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ number_format($ahp['lambda_max'], 4) }}</span>
                <span class="px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-[#22222A] text-zinc-500 text-[11px] font-bold">n = {{ $ahp['n'] }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Consistency Index (CI)</div>
            <div class="text-xs text-zinc-400 mt-0.5">Rumus: (&lambda;<sub>max</sub> - n) / (n - 1)</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ number_format($ahp['ci'], 6) }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Random Index (RI Saaty)</div>
            <div class="text-xs text-zinc-400 mt-0.5">Ketetapan tabel Saaty untuk n = {{ $ahp['n'] }}</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ number_format($ahp['ri'], 2) }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Consistency Ratio (CR)</div>
            <div class="text-xs text-zinc-400 mt-0.5">Batas toleransi validitas CR &le; 0.10</div>
            <div class="mt-5 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ number_format($ahp['cr'], 4) }}</span>
                @if ($ahp['is_consistent'])
                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                        KONSISTEN
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-md bg-rose-500/15 text-rose-500 border border-rose-500/20 text-[11px] font-bold">
                        TIDAK KONSISTEN
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- ==========================================
         BAGIAN A: MANAJEMEN KRITERIA DINAMIS
         ========================================== -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Daftar Kriteria Evaluasi & Bobot Prioritas</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Kelola kriteria penilaian, jenis atribut (Benefit / Cost), dan hasil eigen vector AHP</p>
            </div>
            <button type="button" @click="openAddKriteria = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                <span>+ Tambah Kriteria</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5 text-center">Kode</th>
                        <th class="py-3.5 px-5">Nama Kriteria Evaluasi</th>
                        <th class="py-3.5 px-5 text-center">Atribut TOPSIS</th>
                        <th class="py-3.5 px-5 text-right">Bobot Prioritas (W<sub>j</sub>)</th>
                        <th class="py-3.5 px-5">Distribusi Bobot</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($allKriterias as $k)
                        @php
                            $w = $ahp['weights'][$k->kode] ?? $k->bobot_ahp;
                            $pct = round($w * 100, 2);
                        @endphp
                        <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                            <td class="py-3.5 px-5 text-center">
                                <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $k->kode }}</span>
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-zinc-900 dark:text-white">{{ $k->nama_kriteria }}</td>
                            <td class="py-3.5 px-5 text-center">
                                @if ($k->atribut === 'benefit')
                                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold uppercase">
                                        Benefit
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-md bg-rose-500/15 text-rose-500 border border-rose-500/20 text-xs font-bold uppercase">
                                        Cost
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono font-bold text-zinc-900 dark:text-white tabular-nums">
                                {{ number_format($w, 6) }}
                            </td>
                            <td class="py-3.5 px-5 w-64">
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 h-1.5 bg-zinc-100 dark:bg-[#22222A] rounded-full overflow-hidden">
                                        <div class="h-full bg-[#E5192E] rounded-full" style="width: {{ min(100, $pct) }}%"></div>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-zinc-700 dark:text-zinc-300 w-14 text-right tabular-nums">{{ number_format($pct, 2) }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-5 text-center">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold {{ $k->is_active ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-[#22222A] text-zinc-400' }}">
                                    {{ $k->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editKriteriaData = {
                                                id: {{ $k->id }},
                                                kode: '{{ addslashes($k->kode) }}',
                                                nama_kriteria: '{{ addslashes($k->nama_kriteria) }}',
                                                atribut: '{{ $k->atribut }}',
                                                is_active: {{ $k->is_active ? 'true' : 'false' }}
                                            }; openEditKriteria = true"
                                            class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-200 text-xs font-medium">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('ahp.kriteria.destroy', $k) }}"
                                          onsubmit="return confirm('Hapus kriteria {{ $k->kode }}?')">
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================
         BAGIAN B: MATRIKS PAIRWISE COMPARISON INTERAKTIF
         (Hanya Penilai Pakar / Direktur yang dapat mengubah nilai)
         ========================================== -->
    @php
        $canEditMatrix = auth()->user()?->canEditAhpMatrix() ?? false;
    @endphp
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Matriks Perbandingan Berpasangan (Pairwise Comparison)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">
                    @if ($canEditMatrix)
                        Ubah nilai pada sel segitiga atas; sel segitiga bawah otomatis menghitung nilai kebalikannya secara real-time.
                    @else
                        Mode Baca (Administrator Sistem): penilaian perbandingan berpasangan hanya dapat diubah oleh Penilai Pakar (Direktur Utama / Direktur Pemasaran).
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if (! $canEditMatrix)
                    <span class="px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-500/25 text-xs font-bold text-amber-600 dark:text-amber-400">
                        Read-Only (Khusus Direksi)
                    </span>
                @endif
                <span class="px-3 py-1 rounded-xl bg-zinc-100 dark:bg-[#1C1C22] border border-zinc-200 dark:border-[#2A2A32] text-xs font-semibold text-zinc-600 dark:text-zinc-300">
                    Skala Saaty 1 – 9
                </span>
            </div>
        </div>

        <form method="POST" action="{{ route('ahp.matrix.update') }}" class="p-6 space-y-5">
            @csrf

            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-zinc-200 dark:border-[#24242C] text-sm">
                    <thead>
                        <tr class="bg-zinc-50 dark:bg-[#1A1A20] text-zinc-500 dark:text-zinc-400 text-xs font-semibold uppercase">
                            <th class="py-3 px-4 text-left border border-zinc-200 dark:border-[#24242C]">Kriteria</th>
                            @foreach ($activeKriterias as $kCol)
                                <th class="py-3 px-4 text-center border border-zinc-200 dark:border-[#24242C]">
                                    <div class="text-zinc-900 dark:text-white font-bold">{{ $kCol->kode }}</div>
                                    <div class="text-[10px] font-normal text-zinc-400 truncate max-w-[130px] mx-auto">{{ $kCol->nama_kriteria }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeKriterias as $i => $kRow)
                            <tr>
                                <td class="py-3 px-4 bg-zinc-50/70 dark:bg-[#18181E] font-semibold text-zinc-900 dark:text-white border border-zinc-200 dark:border-[#24242C] whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold text-[#E5192E] mr-1.5">{{ $kRow->kode }}</span>
                                    <span>{{ $kRow->nama_kriteria }}</span>
                                </td>

                                @foreach ($activeKriterias as $j => $kCol)
                                    @if ($i === $j)
                                        <td class="py-3 px-3 text-center bg-zinc-100/80 dark:bg-[#1F1F27] font-mono font-bold text-zinc-500 dark:text-zinc-400 border border-zinc-200 dark:border-[#24242C]">
                                            1.0000
                                            @if ($canEditMatrix)
                                                <input type="hidden" name="matrix[{{ $kRow->id }}][{{ $kCol->id }}]" value="1">
                                            @endif
                                        </td>
                                    @elseif ($i < $j)
                                        <td class="py-2.5 px-2.5 bg-[#E5192E]/5 border border-zinc-200 dark:border-[#24242C] text-center">
                                            @php
                                                $currentVal = $ahp['pairwise_matrix'][$kRow->kode][$kCol->kode] ?? 1.0;
                                                $saatyOptions = [
                                                    '9' => '9 - Mutlak Lebih Penting',
                                                    '8' => '8 - Antara 7 dan 9',
                                                    '7' => '7 - Sangat Lebih Penting',
                                                    '6' => '6 - Antara 5 dan 7',
                                                    '5' => '5 - Lebih Penting',
                                                    '4' => '4 - Antara 3 dan 5 (4)',
                                                    '3' => '3 - Cukup Lebih Penting (3)',
                                                    '2' => '2 - Antara 1 dan 3 (2)',
                                                    '1' => '1 - Sama Penting (1)',
                                                    '0.5' => '1/2 (0.5000)',
                                                    '0.333333' => '1/3 (0.3333)',
                                                    '0.25' => '1/4 (0.2500)',
                                                    '0.2' => '1/5 (0.2000)',
                                                    '0.166667' => '1/6 (0.1667)',
                                                    '0.142857' => '1/7 (0.1429)',
                                                    '0.125' => '1/8 (0.1250)',
                                                    '0.111111' => '1/9 (0.1111)',
                                                ];
                                            @endphp
                                            @if ($canEditMatrix)
                                                <select name="matrix[{{ $kRow->id }}][{{ $kCol->id }}]"
                                                        x-model="matrix[{{ $kRow->id }}][{{ $kCol->id }}]"
                                                        @change="updateReciprocal({{ $kRow->id }}, {{ $kCol->id }})"
                                                        class="w-full rounded-xl bg-white dark:bg-[#141417] border border-zinc-300 dark:border-[#32323D] px-2.5 py-1.5 font-mono text-xs font-bold text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
                                                    @foreach ($saatyOptions as $optVal => $optLabel)
                                                        <option value="{{ $optVal }}"
                                                            {{ abs((float) $currentVal - (float) $optVal) < 0.005 ? 'selected' : '' }}>
                                                            {{ $optLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                                    {{ number_format((float) $currentVal, 4) }}
                                                </span>
                                            @endif
                                        </td>
                                    @else
                                        <td class="py-3 px-3 text-center font-mono text-xs text-zinc-500 dark:text-zinc-400 border border-zinc-200 dark:border-[#24242C]">
                                            <span x-text="formatReciprocal({{ $kRow->id }}, {{ $kCol->id }})"></span>
                                            @if ($canEditMatrix)
                                                <input type="hidden" name="matrix[{{ $kRow->id }}][{{ $kCol->id }}]" :value="matrix[{{ $kRow->id }}][{{ $kCol->id }}]">
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach

                        <tr class="bg-zinc-50 dark:bg-[#1A1A20] font-bold">
                            <td class="py-3 px-4 text-xs uppercase tracking-wider text-zinc-500 border border-zinc-200 dark:border-[#24242C]">Jumlah Kolom (&Sigma;)</td>
                            @foreach ($activeKriterias as $kCol)
                                <td class="py-3 px-4 text-center font-mono text-xs font-bold text-[#E5192E] border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                    {{ number_format($ahp['column_sums'][$kCol->kode] ?? 0, 4) }}
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                <div class="text-xs text-zinc-400">
                    Skala Saaty: 1 = Sama penting • 3 = Cukup lebih penting • 5 = Lebih penting • 7 = Sangat penting • 9 = Mutlak paling penting.
                </div>
                @if ($canEditMatrix)
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold shadow-lg shadow-[#E5192E]/25 transition">
                        Hitung & Simpan Bobot AHP
                    </button>
                @else
                    <span class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1C1C22] border border-zinc-200 dark:border-[#2A2A32] text-xs font-medium text-zinc-500 dark:text-zinc-400">
                        Login sebagai Direktur Utama / Direktur Pemasaran untuk mengubah matriks
                    </span>
                @endif
            </div>
        </form>
    </div>

    <!-- ==========================================
         BAGIAN C: MATRIKS NORMALISASI & EIGEN VECTOR
         ========================================== -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Matriks Ternormalisasi & Perhitungan Eigen Vector Prioritas</h2>
            <p class="text-xs text-zinc-400 mt-0.5">Normalisasi kolom matriks perbandingan berpasangan untuk menghasilkan bobot prioritas kriteria</p>
        </div>

        <div class="p-6 overflow-x-auto">
            <table class="w-full border-collapse border border-zinc-200 dark:border-[#24242C] text-sm">
                <thead>
                    <tr class="bg-zinc-50 dark:bg-[#1A1A20] text-zinc-400 text-xs font-semibold uppercase">
                        <th class="py-3 px-4 text-left border border-zinc-200 dark:border-[#24242C]">Kriteria</th>
                        @foreach ($activeKriterias as $kCol)
                            <th class="py-3 px-3 text-center border border-zinc-200 dark:border-[#24242C]">{{ $kCol->kode }}</th>
                        @endforeach
                        <th class="py-3 px-4 text-right border border-zinc-200 dark:border-[#24242C]">Jumlah Baris</th>
                        <th class="py-3 px-4 text-right border border-zinc-200 dark:border-[#24242C] text-[#E5192E]">Bobot (W<sub>j</sub>)</th>
                        <th class="py-3 px-4 text-right border border-zinc-200 dark:border-[#24242C]">WSV (A &times; W)</th>
                        <th class="py-3 px-4 text-right border border-zinc-200 dark:border-[#24242C]">CV (&lambda;<sub>i</sub>)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeKriterias as $kRow)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                            <td class="py-2.5 px-4 font-semibold text-zinc-900 dark:text-white border border-zinc-200 dark:border-[#24242C]">
                                <span class="font-mono text-xs font-bold text-[#E5192E] mr-1">{{ $kRow->kode }}</span> {{ $kRow->nama_kriteria }}
                            </td>
                            @foreach ($activeKriterias as $kCol)
                                <td class="py-2.5 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                    {{ number_format($ahp['normalized_matrix'][$kRow->kode][$kCol->kode] ?? 0, 4) }}
                                </td>
                            @endforeach
                            <td class="py-2.5 px-4 text-right font-mono text-xs font-bold text-zinc-800 dark:text-zinc-200 border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                {{ number_format($ahp['row_sums_normalized'][$kRow->kode] ?? 0, 4) }}
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono text-xs font-bold text-[#E5192E] border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                {{ number_format($ahp['weights'][$kRow->kode] ?? 0, 6) }}
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono text-xs font-semibold text-blue-500 border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                {{ number_format($ahp['weighted_sums'][$kRow->kode] ?? 0, 6) }}
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono text-xs font-semibold text-emerald-500 border border-zinc-200 dark:border-[#24242C] tabular-nums">
                                {{ number_format($ahp['consistency_vector'][$kRow->kode] ?? 0, 6) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL 1: TAMBAH KRITERIA -->
    <div x-show="openAddKriteria" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openAddKriteria = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Tambah Kriteria Baru</h3>
                <button @click="openAddKriteria = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" action="{{ route('ahp.kriteria.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kode Kriteria</label>
                    <input type="text" name="kode" value="{{ $nextKode }}" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Atribut (Benefit / Cost)</label>
                    <select name="atribut" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="benefit">Benefit</option>
                        <option value="cost">Cost</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="add_is_active" name="is_active" value="1" checked class="rounded accent-[#E5192E]">
                    <label for="add_is_active" class="text-xs text-zinc-500">Aktifkan kriteria dalam perhitungan</label>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openAddKriteria = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Kriteria</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT KRITERIA -->
    <div x-show="openEditKriteria" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openEditKriteria = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Edit Kriteria</h3>
                <button @click="openEditKriteria = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" :action="'{{ url('/ahp/kriteria') }}/' + editKriteriaData.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Kode Kriteria</label>
                    <input type="text" name="kode" x-model="editKriteriaData.kode" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono uppercase text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" x-model="editKriteriaData.nama_kriteria" required
                           class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Atribut (Benefit / Cost)</label>
                    <select name="atribut" x-model="editKriteriaData.atribut"
                            class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                        <option value="benefit">Benefit</option>
                        <option value="cost">Cost</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" id="edit_is_active" name="is_active" value="1" x-model="editKriteriaData.is_active" class="rounded accent-[#E5192E]">
                    <label for="edit_is_active" class="text-xs text-zinc-500">Aktifkan kriteria dalam perhitungan</label>
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openEditKriteria = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
