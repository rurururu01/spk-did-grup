@extends('layouts.app')

@section('title', 'Perhitungan & Perankingan TOPSIS')
@section('page_title', 'Perhitungan Matematis & Perankingan TOPSIS')

@section('content')
<div x-data="topsisPageData()" class="space-y-6">

    <!-- Filter Bar & Tombol Simulasi Sensitivitas (Adlytics Style) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4 space-y-4">
        <form x-ref="topsisFilterForm" method="GET" action="{{ route('topsis.index') }}"
              class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-zinc-400 mr-1">Preset Periode:</span>
                <button type="button" @click="setPreset('2026-04-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $startDate === '2026-04-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830]' }}">
                    6 Bulan (Apr–Sep 2026)
                </button>
                <button type="button" @click="setPreset('2026-07-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $startDate === '2026-07-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830]' }}">
                    Triwulan III (Jul–Sep)
                </button>
                <button type="button" @click="setPreset('2026-09-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $startDate === '2026-09-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830]' }}">
                    September 2026
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="start_date" x-model="startDate"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 outline-none">
                <span class="text-xs text-zinc-400">s/d</span>
                <input type="date" name="end_date" x-model="endDate"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 outline-none">

                <select name="kategori"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-medium text-zinc-800 dark:text-zinc-200 outline-none">
                    <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua Segmen ({{ count($topsis['rankings']) }})</option>
                    <option value="Perorangan" {{ $kategori === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)</option>
                    <option value="Perusahaan / Instansi / Agen" {{ $kategori === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                </select>

                <button type="submit"
                        class="px-4 py-1.5 rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 text-xs font-bold transition">
                    Terapkan
                </button>

                <button type="button" @click="openSensitivity = true"
                        class="px-4 py-1.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-md shadow-[#E5192E]/25">
                    Simulasi Sensitivitas Bobot
                </button>
            </div>
        </form>
    </div>

    <!-- Navigasi Step Perhitungan Transparan -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" @click="activeStep = 'step4'"
                    :class="activeStep === 'step4' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Step 4: Hasil Akhir Perankingan (V<sub>i</sub>)
            </button>
            <button type="button" @click="activeStep = 'step1'"
                    :class="activeStep === 'step1' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Step 1: Matriks Keputusan (X)
            </button>
            <button type="button" @click="activeStep = 'step2'"
                    :class="activeStep === 'step2' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Step 2: Matriks Normalisasi (R)
            </button>
            <button type="button" @click="activeStep = 'step3'"
                    :class="activeStep === 'step3' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Step 3: Matriks Terbobot (Y) & Solusi Ideal
            </button>
            <button type="button" @click="activeStep = 'all'"
                    :class="activeStep === 'all' ? 'bg-zinc-900 dark:bg-white text-white dark:text-zinc-900' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Tampilkan Semua Tahap
            </button>
        </div>

        <div class="w-full sm:w-64">
            <input type="text" x-model="searchQuery" placeholder="Cari penyewa (A1, HERMAN)..."
                   class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-1.5 text-xs text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
        </div>
    </div>

    <!-- ==========================================
         STEP 1: MATRIKS KEPUTUSAN AWAL (X) & PEMBAGI NORMALISASI
         ========================================== -->
    <div x-show="activeStep === 'step1' || activeStep === 'all'" x-cloak
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 1 — Matriks Keputusan Awal ($X_{ij}$) & Pembagi ($\sqrt{\sum X_{ij}^2}$)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Nilai agregasi transaksi tiap penyewa pada periode {{ $startDate }} s/d {{ $endDate }}</p>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-zinc-50 dark:bg-[#18181D] border-b border-zinc-200/70 dark:border-[#222227] flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Pembagi Normalisasi ($\sqrt{\sum X_{ij}^2}$):</span>
            <div class="flex flex-wrap items-center gap-2.5">
                @foreach ($kriterias as $k)
                    <span class="px-3 py-1 rounded-lg bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#282830] text-xs font-mono">
                        <strong class="text-[#E5192E]">{{ $k->kode }}:</strong>
                        <span class="text-zinc-900 dark:text-white font-bold tabular-nums">{{ number_format($topsis['divisors'][$k->kode] ?? 0, 4, ',', '.') }}</span>
                    </span>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto max-h-[540px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-[#18181D]">
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3 px-5">Kode</th>
                        <th class="py-3 px-5">Nama Penyewa</th>
                        <th class="py-3 px-5">Segmen</th>
                        <th class="py-3 px-5 text-right">C1 (Omzet Rp)</th>
                        <th class="py-3 px-4 text-center">C2 (Durasi)</th>
                        <th class="py-3 px-4 text-center">C3 (Frek)</th>
                        <th class="py-3 px-4 text-center text-rose-500">C4 (Recency - Cost)</th>
                        <th class="py-3 px-4 text-center">C5 (Indeks)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($topsis['matrix_x'] as $row)
                        <tr x-show="matchesSearch('{{ addslashes($row['kode_alternatif']) }}', '{{ addslashes($row['nama_penyewa']) }}')"
                            class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                            <td class="py-2.5 px-5 font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</td>
                            <td class="py-2.5 px-5 font-semibold text-zinc-900 dark:text-white">{{ $row['nama_penyewa'] }}</td>
                            <td class="py-2.5 px-5 text-xs text-zinc-400">{{ $row['kategori_penyewa'] }}</td>
                            <td class="py-2.5 px-5 text-right font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200 tabular-nums">
                                Rp {{ number_format($row['C1'], 0, ',', '.') }}
                            </td>
                            <td class="py-2.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C2'] }}</td>
                            <td class="py-2.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C3'] }}</td>
                            <td class="py-2.5 px-4 text-center font-mono text-xs font-bold text-rose-500 tabular-nums">{{ $row['C4'] }}</td>
                            <td class="py-2.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ number_format($row['C5'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================
         STEP 2: MATRIKS TERNORMALISASI (R)
         ========================================== -->
    <div x-show="activeStep === 'step2' || activeStep === 'all'" x-cloak
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 2 — Matriks Ternormalisasi ($R_{ij}$)</h2>
            <p class="text-xs text-zinc-400 mt-0.5">Normalisasi vektor Euclidean untuk menyamakan dimensi satuan seluruh kriteria</p>
        </div>

        <div class="overflow-x-auto max-h-[540px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-[#18181D]">
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3 px-5">Kode</th>
                        <th class="py-3 px-5">Nama Penyewa</th>
                        @foreach ($kriterias as $k)
                            <th class="py-3 px-5 text-right {{ $k->atribut === 'cost' ? 'text-rose-500' : '' }}">R ({{ $k->kode }})</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($topsis['matrix_r'] as $row)
                        <tr x-show="matchesSearch('{{ addslashes($row['kode_alternatif']) }}', '{{ addslashes($row['nama_penyewa']) }}')"
                            class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                            <td class="py-2.5 px-5 font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</td>
                            <td class="py-2.5 px-5 font-semibold text-zinc-900 dark:text-white">{{ $row['nama_penyewa'] }}</td>
                            @foreach ($kriterias as $k)
                                <td class="py-2.5 px-5 text-right font-mono text-xs tabular-nums {{ $k->atribut === 'cost' ? 'text-rose-500 font-semibold' : 'text-zinc-600 dark:text-zinc-300' }}">
                                    {{ number_format($row['values'][$k->kode] ?? 0, 6) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================
         STEP 3: MATRIKS NORMALISASI TERBOBOT (Y) & SOLUSI IDEAL (A+ / A-)
         ========================================== -->
    <div x-show="activeStep === 'step3' || activeStep === 'all'" x-cloak
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 3 — Matriks Terbobot ($Y_{ij} = R_{ij} \times W_j$) & Solusi Ideal ($A^+ / A^-$)</h2>
            <p class="text-xs text-zinc-400 mt-0.5">
                Pada kriteria <strong>Cost (C4)</strong>, Solusi Ideal Positif ($A^+$) adalah nilai <strong>MIN</strong> dan Solusi Ideal Negatif ($A^-$) adalah nilai <strong>MAX</strong>.
            </p>
        </div>

        <div class="p-6 bg-zinc-50 dark:bg-[#18181D] border-b border-zinc-200/70 dark:border-[#222227] overflow-x-auto">
            <table class="w-full border-collapse border border-zinc-200 dark:border-[#282830] text-xs">
                <thead>
                    <tr class="bg-white dark:bg-[#141417] text-zinc-400 uppercase font-bold">
                        <th class="py-2.5 px-4 text-left border border-zinc-200 dark:border-[#282830]">Solusi Ideal</th>
                        @foreach ($kriterias as $k)
                            <th class="py-2.5 px-4 text-right border border-zinc-200 dark:border-[#282830] {{ $k->atribut === 'cost' ? 'text-rose-500' : '' }}">
                                {{ $k->kode }} ({{ strtoupper($k->atribut) }})
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="font-mono">
                    <tr class="bg-emerald-500/10">
                        <td class="py-2.5 px-4 font-sans font-bold text-emerald-600 dark:text-emerald-400 border border-zinc-200 dark:border-[#282830]">
                            Ideal Positif ($A^+$)
                        </td>
                        @foreach ($kriterias as $k)
                            <td class="py-2.5 px-4 text-right font-bold text-zinc-900 dark:text-white border border-zinc-200 dark:border-[#282830] tabular-nums">
                                {{ number_format($topsis['ideal_positive'][$k->kode] ?? 0, 6) }}
                                <span class="block text-[10px] font-sans font-normal text-zinc-400">
                                    {{ $k->atribut === 'cost' ? 'MIN (Cost)' : 'MAX (Benefit)' }}
                                </span>
                            </td>
                        @endforeach
                    </tr>
                    <tr class="bg-rose-500/10">
                        <td class="py-2.5 px-4 font-sans font-bold text-rose-500 border border-zinc-200 dark:border-[#282830]">
                            Ideal Negatif ($A^-$)
                        </td>
                        @foreach ($kriterias as $k)
                            <td class="py-2.5 px-4 text-right font-bold text-zinc-900 dark:text-white border border-zinc-200 dark:border-[#282830] tabular-nums">
                                {{ number_format($topsis['ideal_negative'][$k->kode] ?? 0, 6) }}
                                <span class="block text-[10px] font-sans font-normal text-zinc-400">
                                    {{ $k->atribut === 'cost' ? 'MAX (Cost)' : 'MIN (Benefit)' }}
                                </span>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto max-h-[540px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 z-10 bg-zinc-50 dark:bg-[#18181D]">
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3 px-5">Kode</th>
                        <th class="py-3 px-5">Nama Penyewa</th>
                        @foreach ($kriterias as $k)
                            <th class="py-3 px-5 text-right {{ $k->atribut === 'cost' ? 'text-rose-500' : '' }}">Y ({{ $k->kode }})</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($topsis['matrix_y'] as $row)
                        <tr x-show="matchesSearch('{{ addslashes($row['kode_alternatif']) }}', '{{ addslashes($row['nama_penyewa']) }}')"
                            class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                            <td class="py-2.5 px-5 font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</td>
                            <td class="py-2.5 px-5 font-semibold text-zinc-900 dark:text-white">{{ $row['nama_penyewa'] }}</td>
                            @foreach ($kriterias as $k)
                                <td class="py-2.5 px-5 text-right font-mono text-xs tabular-nums {{ $k->atribut === 'cost' ? 'text-rose-500 font-semibold' : 'text-zinc-600 dark:text-zinc-300' }}">
                                    {{ number_format($row['values'][$k->kode] ?? 0, 6) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- ==========================================
         STEP 4: HASIL AKHIR PERANKINGAN TOPSIS
         ========================================== -->
    <div x-show="activeStep === 'step4' || activeStep === 'all'" x-cloak
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Hasil Akhir Perankingan TOPSIS ($D_i^+, D_i^-, V_i$)</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Diurutkan berdasarkan Skor Preferensi $V_i = \frac{D_i^-}{D_i^+ + D_i^-}$ tertinggi ke terendah</p>
            </div>
            <a href="{{ route('topsis.print', ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori]) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                <span>Cetak / Export PDF</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-4 text-center">Rank</th>
                        <th class="py-3.5 px-5">Alternatif & Penyewa</th>
                        <th class="py-3.5 px-4 text-right">C1 (Omzet)</th>
                        <th class="py-3.5 px-3 text-center">C2</th>
                        <th class="py-3.5 px-3 text-center">C3</th>
                        <th class="py-3.5 px-3 text-center text-rose-500">C4</th>
                        <th class="py-3.5 px-3 text-center">C5</th>
                        <th class="py-3.5 px-4 text-right">D<sub>i</sub><sup>+</sup></th>
                        <th class="py-3.5 px-4 text-right">D<sub>i</sub><sup>-</sup></th>
                        <th class="py-3.5 px-5 text-right">Skor V<sub>i</sub></th>
                        <th class="py-3.5 px-5">Rekomendasi Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @forelse ($topsis['rankings'] as $row)
                        <tr x-show="matchesSearch('{{ addslashes($row['kode_alternatif']) }}', '{{ addslashes($row['nama_penyewa']) }}')"
                            class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg font-mono text-xs font-bold
                                    {{ $row['rank'] <= 5 ? 'bg-[#E5192E] text-white shadow-sm shadow-[#E5192E]/30' : ($row['rank'] <= 20 ? 'bg-zinc-200 dark:bg-[#262630] text-zinc-900 dark:text-white' : 'bg-zinc-100 dark:bg-[#1C1C22] text-zinc-500') }}">
                                    #{{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="py-3 px-5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</span>
                                    <span class="font-semibold text-zinc-900 dark:text-white">{{ $row['nama_penyewa'] }}</span>
                                </div>
                                <div class="text-[11px] text-zinc-400">{{ $row['kategori_penyewa'] }} • Order Terakhir: {{ $row['tgl_order_terakhir'] }}</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200 whitespace-nowrap tabular-nums">
                                Rp {{ number_format($row['C1'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C2'] }}</td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C3'] }}</td>
                            <td class="py-3 px-3 text-center font-mono text-xs font-bold text-rose-500 tabular-nums">{{ $row['C4'] }}</td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ number_format($row['C5'], 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-zinc-500 tabular-nums">{{ number_format($row['d_plus'], 6) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-zinc-500 tabular-nums">{{ number_format($row['d_minus'], 6) }}</td>
                            <td class="py-3 px-5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <div class="w-14 h-1.5 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden hidden sm:block">
                                        <div class="h-full bg-[#E5192E] rounded-full" style="width: {{ round($row['v_i'] * 100) }}%"></div>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                        {{ number_format($row['v_i'], 6) }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-5">
                                @if ($row['rank'] <= 5)
                                    <span class="px-2.5 py-1 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold">
                                        Tier 1 — VIP Lock Unit
                                    </span>
                                @elseif ($row['rank'] <= 20)
                                    <span class="px-2.5 py-1 rounded-md bg-blue-500/15 text-blue-500 border border-blue-500/20 text-xs font-bold">
                                        Tier 2 — Prioritas Harian
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md bg-zinc-100 dark:bg-[#1E1E24] text-zinc-500 text-xs font-medium">
                                        Tier 3 — Reguler
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-8 text-center text-zinc-400">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL SIMULASI ANALISIS SENSITIVITAS -->
    <div x-show="openSensitivity" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-xs p-4">
        <div @click.away="openSensitivity = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-5xl w-full max-h-[90vh] flex flex-col overflow-hidden">

            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-base text-zinc-900 dark:text-white">Simulasi Analisis Sensitivitas Bobot Kriteria (What-If Analysis)</h3>
                    <p class="text-xs text-zinc-400">Geser slider bobot kriteria untuk menguji pergeseran peringkat TOPSIS secara real-time</p>
                </div>
                <button @click="openSensitivity = false" class="text-zinc-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>

            <div class="p-6 overflow-y-auto space-y-6 flex-1">
                <div class="bg-zinc-50 dark:bg-[#18181D] rounded-2xl border border-zinc-200 dark:border-[#24242C] p-4 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-zinc-400">Slider Bobot Simulasi</span>
                        <button type="button" @click="resetSimWeights()"
                                class="px-3 py-1 rounded-xl bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#282830] text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                            Reset ke Bobot AHP Resmi
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <template x-for="krit in simKriterias" :key="krit.kode">
                            <div class="bg-white dark:bg-[#141417] p-3.5 rounded-xl border border-zinc-200 dark:border-[#24242C]">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]" x-text="krit.kode"></span>
                                    <span class="font-mono text-xs font-bold text-zinc-900 dark:text-white" x-text="(normalizedSimWeights[krit.kode] * 100).toFixed(1) + '%'"></span>
                                </div>
                                <div class="text-xs text-zinc-400 truncate mb-2" x-text="krit.nama"></div>
                                <input type="range" min="0.01" max="1.00" step="0.01"
                                       x-model.number="krit.simWeight"
                                       @input="recalculateSimulation()"
                                       class="w-full accent-[#E5192E] cursor-pointer">
                            </div>
                        </template>
                    </div>
                </div>

                <div class="border border-zinc-200 dark:border-[#24242C] rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto max-h-80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-zinc-50 dark:bg-[#18181D] border-b border-zinc-200 dark:border-[#24242C] uppercase font-bold text-zinc-400">
                                <tr>
                                    <th class="py-2.5 px-4 text-center">Rank Simulasi</th>
                                    <th class="py-2.5 px-4 text-center">Rank Asli AHP</th>
                                    <th class="py-2.5 px-4 text-center">Pergeseran (&Delta;)</th>
                                    <th class="py-2.5 px-4">Alternatif & Nama Penyewa</th>
                                    <th class="py-2.5 px-4 text-right">V<sub>i</sub> Asli</th>
                                    <th class="py-2.5 px-4 text-right">V<sub>i</sub> Simulasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26]">
                                <template x-for="item in simulatedRankings.slice(0, 15)" :key="item.kode_alternatif">
                                    <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                                        <td class="py-2.5 px-4 text-center font-mono font-bold text-[#E5192E]" x-text="'#' + item.sim_rank"></td>
                                        <td class="py-2.5 px-4 text-center font-mono text-zinc-400" x-text="'#' + item.original_rank"></td>
                                        <td class="py-2.5 px-4 text-center font-mono font-bold">
                                            <template x-if="item.original_rank - item.sim_rank > 0">
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-500"
                                                      x-text="'▲ +' + (item.original_rank - item.sim_rank)"></span>
                                            </template>
                                            <template x-if="item.original_rank - item.sim_rank < 0">
                                                <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-500"
                                                      x-text="'▼ ' + (item.original_rank - item.sim_rank)"></span>
                                            </template>
                                            <template x-if="item.original_rank - item.sim_rank === 0">
                                                <span class="text-zinc-400">Tetap (0)</span>
                                            </template>
                                        </td>
                                        <td class="py-2.5 px-4 font-semibold text-zinc-900 dark:text-white">
                                            <span class="font-mono text-[#E5192E] mr-1" x-text="item.kode_alternatif"></span>
                                            <span x-text="item.nama_penyewa"></span>
                                        </td>
                                        <td class="py-2.5 px-4 text-right font-mono text-zinc-400" x-text="item.original_vi.toFixed(6)"></td>
                                        <td class="py-2.5 px-4 text-right font-mono font-bold text-zinc-900 dark:text-white" x-text="item.sim_vi.toFixed(6)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3.5 border-t border-zinc-200 dark:border-[#222227] flex items-center justify-end">
                <button type="button" @click="openSensitivity = false"
                        class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">
                    Tutup Simulasi
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function topsisPageData() {
        const rawKriterias = @json($simKriterias);
        const rawAlternatives = @json($simAlternatives);

        return {
            activeStep: 'step4',
            searchQuery: '',
            startDate: '{{ $startDate }}',
            endDate: '{{ $endDate }}',
            openSensitivity: false,
            simKriterias: rawKriterias.map(k => ({ ...k, simWeight: k.weight })),
            normalizedSimWeights: {},
            simulatedRankings: [],

            init() {
                this.recalculateSimulation();
            },

            setPreset(start, end) {
                this.startDate = start;
                this.endDate = end;
                this.$nextTick(() => this.$refs.topsisFilterForm.submit());
            },

            matchesSearch(kode, nama) {
                if (!this.searchQuery.trim()) return true;
                const q = this.searchQuery.toLowerCase();
                return kode.toLowerCase().includes(q) || nama.toLowerCase().includes(q);
            },

            resetSimWeights() {
                this.simKriterias.forEach(k => { k.simWeight = k.weight; });
                this.recalculateSimulation();
            },

            recalculateSimulation() {
                const totalW = this.simKriterias.reduce((acc, k) => acc + parseFloat(k.simWeight || 0), 0) || 1;
                const normW = {};
                this.simKriterias.forEach(k => {
                    normW[k.kode] = parseFloat(k.simWeight || 0) / totalW;
                });
                this.normalizedSimWeights = normW;

                const yMatrix = rawAlternatives.map(alt => {
                    const yVals = {};
                    this.simKriterias.forEach(k => {
                        yVals[k.kode] = (parseFloat(alt.values_r[k.kode] || 0)) * normW[k.kode];
                    });
                    return { ...alt, yVals };
                });

                const aPlus = {};
                const aMinus = {};
                this.simKriterias.forEach(k => {
                    const col = yMatrix.map(row => row.yVals[k.kode]);
                    if (k.atribut === 'cost') {
                        aPlus[k.kode] = Math.min(...col);
                        aMinus[k.kode] = Math.max(...col);
                    } else {
                        aPlus[k.kode] = Math.max(...col);
                        aMinus[k.kode] = Math.min(...col);
                    }
                });

                const results = yMatrix.map(row => {
                    let sumPlus = 0;
                    let sumMinus = 0;
                    this.simKriterias.forEach(k => {
                        const y = row.yVals[k.kode];
                        sumPlus += Math.pow(y - aPlus[k.kode], 2);
                        sumMinus += Math.pow(y - aMinus[k.kode], 2);
                    });
                    const dPlus = Math.sqrt(sumPlus);
                    const dMinus = Math.sqrt(sumMinus);
                    const vi = (dPlus + dMinus) > 0 ? (dMinus / (dPlus + dMinus)) : 0;
                    return {
                        ...row,
                        sim_vi: vi
                    };
                });

                results.sort((a, b) => b.sim_vi - a.sim_vi);
                results.forEach((r, idx) => { r.sim_rank = idx + 1; });
                this.simulatedRankings = results;
            }
        };
    }
</script>
@endpush
