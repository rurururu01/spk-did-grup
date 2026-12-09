@extends('layouts.app')

@section('title', 'Perhitungan & Pemeringkatan TOPSIS')
@section('page_title', 'Perhitungan Matematis & Pemeringkatan TOPSIS (100% Benefit)')

@php
    $exportParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori, 'scope' => $scope];
@endphp

@section('content')
<div x-data="topsisPageData()" class="space-y-6">

    <!-- Filter Bar & Tombol Simulasi Sensitivitas -->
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
                    <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua Segmen</option>
                    <option value="Perorangan" {{ $kategori === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)</option>
                    <option value="Perusahaan / Instansi / Agen" {{ $kategori === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                </select>

                <select name="scope"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-semibold text-zinc-800 dark:text-zinc-200 outline-none">
                    <option value="50" {{ $scope !== 'all' ? 'selected' : '' }}>50 Alternatif Utama (A1–A50)</option>
                    <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>Semua Penyewa Aktif (99)</option>
                </select>

                <button type="submit"
                        class="px-4 py-1.5 rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 text-xs font-bold transition">
                    Terapkan
                </button>

                @if (auth()->user()?->canManageData())
                    <button type="button" @click="openSensitivity = true"
                            class="px-4 py-1.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-md shadow-[#E5192E]/25">
                        Simulasi Sensitivitas (Spearman)
                    </button>
                @else
                    <span class="px-3.5 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 text-xs font-bold">
                        Mode Referensi Penawaran (Read-Only • Maks. 2 Order)
                    </span>
                @endif
            </div>
        </form>
    </div>

    <!-- Navigasi Step Perhitungan Transparan -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" @click="activeStep = 'step4'"
                    :class="activeStep === 'step4' ? 'bg-[#E5192E] text-white shadow-md shadow-[#E5192E]/25' : 'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-[#1C1C22]'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Step 4: Hasil Akhir & Reward (V<sub>i</sub>)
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
            <button type="button" @click="activeStep = 'insight'"
                    :class="activeStep === 'insight' ? 'bg-amber-500 text-white shadow-md shadow-amber-500/25' : 'text-amber-600 dark:text-amber-400 bg-amber-500/10 hover:bg-amber-500/20'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                Insight Keputusan Ranking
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
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 1 — Matriks Keputusan Awal & Pembagi Normalisasi</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Nilai agregasi 5 kriteria (100% Benefit) pada {{ count($topsis['matrix_x']) }} alternatif periode {{ $startDate }} s/d {{ $endDate }}</p>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-zinc-50 dark:bg-[#18181D] border-b border-zinc-200/70 dark:border-[#222227] flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Pembagi Normalisasi Euclidean:</span>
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
                        <th class="py-3 px-4 text-center">C2 (Durasi Hr)</th>
                        <th class="py-3 px-4 text-center">C3 (Frek)</th>
                        <th class="py-3 px-4 text-center text-emerald-500">C4 (Bln Aktif — Benefit)</th>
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
                            <td class="py-2.5 px-4 text-center font-mono text-xs font-bold text-emerald-500 tabular-nums">{{ $row['C4'] }}</td>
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
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 2 — Matriks Ternormalisasi</h2>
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
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Step 3 — Matriks Ternormalisasi Terbobot & Solusi Ideal</h2>
            <p class="text-xs text-zinc-400 mt-0.5">
                Karena seluruh 5 kriteria (C1–C5) bertipe <strong>Benefit</strong>, Solusi Ideal Positif (A+) mengambil nilai <strong>MAX</strong> dan Solusi Ideal Negatif (A-) mengambil nilai <strong>MIN</strong> pada setiap kolom.
            </p>
        </div>

        <div class="p-6 bg-zinc-50 dark:bg-[#18181D] border-b border-zinc-200/70 dark:border-[#222227] overflow-x-auto">
            <table class="w-full border-collapse border border-zinc-200 dark:border-[#282830] text-xs">
                <thead>
                    <tr class="bg-white dark:bg-[#141417] text-zinc-400 uppercase font-bold">
                        <th class="py-2.5 px-4 text-left border border-zinc-200 dark:border-[#282830]">Solusi Ideal</th>
                        @foreach ($kriterias as $k)
                            <th class="py-2.5 px-4 text-right border border-zinc-200 dark:border-[#282830] {{ $k->atribut === 'cost' ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ $k->kode }} ({{ strtoupper($k->atribut) }})
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="font-mono">
                    <tr class="bg-emerald-500/10">
                        <td class="py-2.5 px-4 font-sans font-bold text-emerald-600 dark:text-emerald-400 border border-zinc-200 dark:border-[#282830]">
                            Ideal Positif (A+)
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
                            Ideal Negatif (A-)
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
         STEP 4: HASIL AKHIR PERANKINGAN TOPSIS & PEMBERIAN REWARD
         ========================================== -->
    <div x-show="activeStep === 'step4' || activeStep === 'all'" x-cloak
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Hasil Akhir Pemeringkatan Penyewa Loyal & Hak Reward</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Tier 1 (#1–#5): Potongan Rp100.000/hr maks. 2 order + Kontrak • Tier 2 (#6–#15): Potongan Rp50.000/hr maks. 2 order • Tier 3 (#16+): Standar</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="activeStep = 'insight'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500/15 hover:bg-amber-500/25 text-amber-600 dark:text-amber-400 border border-amber-500/25 text-xs font-bold transition">
                    <span>Insight Keputusan Ranking</span>
                </button>
                <a href="{{ route('topsis.export-excel', $exportParams) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition shadow-xs">
                    <span>Export Excel (CSV)</span>
                </a>
                <a href="{{ route('topsis.print', $exportParams) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                    <span>Cetak / Export PDF</span>
                </a>
            </div>
        </div>

        @if (! empty($rankingInsight['has_data']))
            @php
                $riSummary = $rankingInsight['summary'];
                $riTopDriver = $rankingInsight['top_driver'];
                $riNearest = $rankingInsight['promotion_watch']['to_tier2'][0] ?? ($rankingInsight['promotion_watch']['to_tier1'][0] ?? null);
            @endphp
            <div class="px-6 py-3 bg-amber-500/5 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col lg:flex-row lg:items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-zinc-600 dark:text-zinc-300">
                    <span>
                        <strong class="text-zinc-900 dark:text-white">Penentu Juara #1:</strong>
                        {{ $riSummary['champion']['kode_alternatif'] }} {{ $riSummary['champion']['nama_penyewa'] }}
                        (V<sub>1</sub> = <strong class="font-mono text-[#E5192E]">{{ number_format($riSummary['champion']['v_i'], 6) }}</strong>
                        @if ($riTopDriver)
                            • {{ $riTopDriver['kode'] }} {{ $riTopDriver['ratio_vs_avg'] }}&times; rata-rata
                        @endif)
                    </span>
                    @if ($riNearest)
                        <span>
                            <strong class="text-zinc-900 dark:text-white">Perbatasan Terdekat:</strong>
                            #{{ $riNearest['rank'] }} {{ $riNearest['nama_penyewa'] }} (selisih <strong class="font-mono text-amber-600 dark:text-amber-400">{{ number_format($riNearest['gap_vi'], 6) }}</strong> ke {{ $riNearest['target_tier'] }})
                        </span>
                    @endif
                </div>
                <button type="button" @click="activeStep = 'insight'"
                        class="text-amber-600 dark:text-amber-400 hover:underline font-bold shrink-0 text-left lg:text-right">
                    Lihat Dekomposisi, Radar Naik Tier &amp; Tanya AI &rarr;
                </button>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-4 text-center">Rank</th>
                        <th class="py-3.5 px-5">Alternatif & Penyewa</th>
                        <th class="py-3.5 px-4 text-right">C1 (Omzet)</th>
                        <th class="py-3.5 px-3 text-center">C2 (Hr)</th>
                        <th class="py-3.5 px-3 text-center">C3 (Frek)</th>
                        <th class="py-3.5 px-3 text-center text-emerald-500">C4 (Bln)</th>
                        <th class="py-3.5 px-3 text-center">C5</th>
                        <th class="py-3.5 px-4 text-right">D<sub>i</sub><sup>+</sup></th>
                        <th class="py-3.5 px-4 text-right">D<sub>i</sub><sup>-</sup></th>
                        <th class="py-3.5 px-5 text-right">Skor V<sub>i</sub></th>
                        <th class="py-3.5 px-5">Program Reward & Tier</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @forelse ($topsis['rankings'] as $row)
                        <tr x-show="matchesSearch('{{ addslashes($row['kode_alternatif']) }}', '{{ addslashes($row['nama_penyewa']) }}')"
                            onclick="window.location='{{ route('drilldown.penyewa', ['penyewa' => $row['penyewa_id'], 'start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori]) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg font-mono text-xs font-bold
                                    {{ $row['rank'] <= 5 ? 'bg-[#E5192E] text-white shadow-sm shadow-[#E5192E]/30' : ($row['rank'] <= 15 ? 'bg-zinc-200 dark:bg-[#262630] text-zinc-900 dark:text-white' : 'bg-zinc-100 dark:bg-[#1C1C22] text-zinc-500') }}">
                                    #{{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="py-3 px-5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</span>
                                    <span class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E] transition">{{ $row['nama_penyewa'] }}</span>
                                </div>
                                <div class="text-[11px] text-zinc-400">{{ $row['kategori_penyewa'] }}</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200 whitespace-nowrap tabular-nums">
                                Rp {{ number_format($row['C1'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C2'] }}</td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C3'] }}</td>
                            <td class="py-3 px-3 text-center font-mono text-xs font-bold text-emerald-500 tabular-nums">{{ $row['C4'] }} bln</td>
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
                            <td class="py-3 px-5 whitespace-nowrap">
                                @if ($row['rank'] <= 5)
                                    <span class="px-2.5 py-1 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold">
                                        Tier 1 — Diskon Rp100rb/hr + Kontrak
                                    </span>
                                @elseif ($row['rank'] <= 15)
                                    <span class="px-2.5 py-1 rounded-md bg-blue-500/15 text-blue-500 border border-blue-500/20 text-xs font-bold">
                                        Tier 2 — Diskon Rp50rb/hr (Maks 2 Order)
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md bg-zinc-100 dark:bg-[#1E1E24] text-zinc-500 text-xs font-medium">
                                        Tier 3 — Tarif Standar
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

    <!-- ==========================================
         INSIGHT KEPUTUSAN BERBASIS RANKING TOPSIS
         ========================================== -->
    <div x-show="activeStep === 'insight' || activeStep === 'all'" x-cloak class="space-y-6">
        @if (empty($rankingInsight['has_data']))
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-8 text-center text-sm text-zinc-400">
                Belum ada data transaksi pada periode ini untuk menghasilkan insight ranking.
            </div>
        @else
            @php
                $ris = $rankingInsight['summary'];
                $rii = $rankingInsight['reward_impact'];
            @endphp

            <!-- 4 KPI Keputusan Ranking -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                    <div class="text-xs font-semibold text-zinc-400">Keunggulan Puncak (#1 vs #2)</div>
                    <div class="mt-2 text-2xl font-extrabold font-mono text-[#E5192E] tabular-nums">
                        +{{ number_format($ris['margin_top1_vs_top2'], 6) }}
                    </div>
                    <div class="mt-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                        V<sub>1</sub> {{ number_format($ris['champion']['v_i'], 6) }} ({{ $ris['champion']['nama_penyewa'] }}) • Spread: {{ number_format($ris['vi_spread'], 6) }}
                    </div>
                </div>

                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                    <div class="text-xs font-semibold text-zinc-400">Batas Cutoff Tier Reward</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-xl font-extrabold font-mono text-zinc-900 dark:text-white tabular-nums">{{ number_format($ris['tier1_cutoff_vi'], 6) }}</span>
                        <span class="text-[11px] font-bold text-emerald-500">Tier 1 (#5)</span>
                    </div>
                    <div class="mt-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                        Tier 2 (#15): <span class="font-mono font-semibold">{{ number_format($ris['tier2_cutoff_vi'], 6) }}</span> ({{ $ris['tier2_cutoff_name'] }})
                    </div>
                </div>

                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                    <div class="text-xs font-semibold text-zinc-400">Kontribusi Omzet Penerima Reward</div>
                    <div class="mt-2 text-2xl font-extrabold font-mono text-zinc-900 dark:text-white tabular-nums">
                        {{ $rii['share_reward_pct'] }}%
                    </div>
                    <div class="mt-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                        Rp {{ number_format($rii['omzet_reward_combined'], 0, ',', '.') }} dari Tier 1 &amp; Tier 2 (#1–#15)
                    </div>
                </div>

                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                    <div class="text-xs font-semibold text-zinc-400">Estimasi Beban Diskon (Maks. 2 Order)</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-xl font-extrabold font-mono text-emerald-500 tabular-nums">{{ $rii['subsidi_vs_reward_omzet_pct'] }}%</span>
                        <span class="text-[11px] text-zinc-400">dr omzet Tier 1–2</span>
                    </div>
                    <div class="mt-1.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                        Estimasi total: <span class="font-mono font-semibold">Rp {{ number_format($rii['total_est_subsidi'], 0, ',', '.') }}</span> (Margin aman)
                    </div>
                </div>
            </div>

            <!-- 4 Kartu Rekomendasi Keputusan Otomatis -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($rankingInsight['decision_cards'] as $card)
                    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold
                                {{ $card['tone'] === 'crimson' ? 'bg-[#E5192E]/15 text-[#E5192E]' :
                                   ($card['tone'] === 'amber' ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' :
                                   ($card['tone'] === 'emerald' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' :
                                   'bg-blue-500/15 text-blue-500')) }}">
                                {{ $card['tag'] }}
                            </span>
                            <span class="text-[11px] text-zinc-400 font-mono">Otomatis dari Matriks TOPSIS</span>
                        </div>
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-white">{{ $card['judul'] }}</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 leading-relaxed">{{ $card['deskripsi'] }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Dekomposisi Kontribusi Kriteria Juara #1 (Selaras Bab 6.2) -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
                <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
                    <h2 class="text-base font-bold text-zinc-900 dark:text-white">
                        Mengapa {{ $ris['champion']['kode_alternatif'] }} {{ $ris['champion']['nama_penyewa'] }} Menjadi Peringkat #1?
                    </h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                        Perbandingan kontribusi matriks terbobot (y<sub>1,j</sub>) peringkat #1 terhadap rata-rata {{ $ris['total_alternatif'] }} alternatif dan titik ideal positif (A<sup>+</sup>)
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400 bg-zinc-50 dark:bg-[#18181D]">
                                <th class="py-3 px-5">Kriteria</th>
                                <th class="py-3 px-4 text-right">Bobot AHP</th>
                                <th class="py-3 px-4 text-right">Kontribusi #1 (y<sub>1,j</sub>)</th>
                                <th class="py-3 px-4 text-right">Rata-rata Alternatif</th>
                                <th class="py-3 px-4 text-right">Ideal Positif (A<sup>+</sup>)</th>
                                <th class="py-3 px-4 text-center">Rasio vs Rata-rata</th>
                                <th class="py-3 px-5 text-right">Capaian ke Ideal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-xs">
                            @foreach ($rankingInsight['champion_contributions'] as $cc)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                                    <td class="py-3 px-5">
                                        <span class="font-mono font-bold text-[#E5192E] mr-1.5">{{ $cc['kode'] }}</span>
                                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $cc['nama'] }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-zinc-600 dark:text-zinc-300 tabular-nums">
                                        {{ number_format($cc['weight'], 6) }} ({{ $cc['weight_pct'] }}%)
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-bold text-zinc-900 dark:text-white tabular-nums">
                                        {{ number_format($cc['y_best'], 6) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-zinc-500 tabular-nums">
                                        {{ number_format($cc['y_avg'], 6) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-emerald-600 dark:text-emerald-400 tabular-nums">
                                        {{ number_format($cc['ideal_pos'], 6) }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded-md font-mono font-bold {{ $cc['ratio_vs_avg'] >= 2 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-[#22222A] text-zinc-700 dark:text-zinc-300' }}">
                                            {{ number_format($cc['ratio_vs_avg'], 2) }}&times;
                                        </span>
                                    </td>
                                    <td class="py-3 px-5 text-right font-mono font-bold {{ $cc['achievement_pct'] >= 99.9 ? 'text-emerald-500' : 'text-zinc-700 dark:text-zinc-300' }}">
                                        {{ $cc['achievement_pct'] }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Grid: Radar Kenaikan Tier & Profil Klaster Tier / Kontrak -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Kiri: Radar Kandidat Perbatasan Naik Tier -->
                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
                    <div class="p-5 border-b border-zinc-200/70 dark:border-[#222227]">
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Radar Kenaikan Tier (Kandidat Perbatasan)</h3>
                        <p class="text-xs text-zinc-400 mt-0.5">Penyewa terdekat ke ambang Tier 1 (#5) dan Tier 2 (#15) beserta kriteria pengungkitnya</p>
                    </div>
                    <div class="p-5 space-y-4">
                        @if (! empty($rankingInsight['promotion_watch']['to_tier1']))
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-500 mb-2">
                                    Kandidat Menuju Tier 1 VIP (Ambang #5 V<sub>i</sub> = {{ number_format($ris['tier1_cutoff_vi'], 6) }})
                                </div>
                                <div class="space-y-2.5">
                                    @foreach ($rankingInsight['promotion_watch']['to_tier1'] as $cand)
                                        <a href="{{ route('drilldown.penyewa', ['penyewa' => $cand['penyewa_id'], 'start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori]) }}"
                                           class="block p-3.5 rounded-xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200/80 dark:border-[#26262E] hover:border-[#E5192E] transition">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="font-semibold text-xs text-zinc-900 dark:text-white">
                                                    <span class="font-mono text-[#E5192E] mr-1">#{{ $cand['rank'] }} {{ $cand['kode_alternatif'] }}</span>
                                                    {{ $cand['nama_penyewa'] }}
                                                </div>
                                                <span class="font-mono text-[11px] font-bold text-amber-600 dark:text-amber-400">
                                                    Gap V<sub>i</sub>: -{{ number_format($cand['gap_vi'], 6) }}
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1">
                                                Fokus Pengungkit: <strong class="text-zinc-800 dark:text-zinc-200">{{ $cand['lever_kode'] }} ({{ $cand['lever_nama'] }})</strong> — {{ $cand['rekomendasi'] }}
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (! empty($rankingInsight['promotion_watch']['to_tier2']))
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-500 mb-2">
                                    Kandidat Menuju Tier 2 Loyal (Ambang #15 V<sub>i</sub> = {{ number_format($ris['tier2_cutoff_vi'], 6) }})
                                </div>
                                <div class="space-y-2.5">
                                    @foreach ($rankingInsight['promotion_watch']['to_tier2'] as $cand)
                                        <a href="{{ route('drilldown.penyewa', ['penyewa' => $cand['penyewa_id'], 'start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori]) }}"
                                           class="block p-3.5 rounded-xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200/80 dark:border-[#26262E] hover:border-[#E5192E] transition">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="font-semibold text-xs text-zinc-900 dark:text-white">
                                                    <span class="font-mono text-[#E5192E] mr-1">#{{ $cand['rank'] }} {{ $cand['kode_alternatif'] }}</span>
                                                    {{ $cand['nama_penyewa'] }}
                                                </div>
                                                <span class="font-mono text-[11px] font-bold text-amber-600 dark:text-amber-400">
                                                    Gap V<sub>i</sub>: -{{ number_format($cand['gap_vi'], 6) }}
                                                </span>
                                            </div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1">
                                                Fokus Pengungkit: <strong class="text-zinc-800 dark:text-zinc-200">{{ $cand['lever_kode'] }} ({{ $cand['lever_nama'] }})</strong> — {{ $cand['rekomendasi'] }}
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Kanan: Ringkasan Klaster Tier & Target Penawaran Kontrak -->
                <div class="space-y-6">
                    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
                        <div class="p-5 border-b border-zinc-200/70 dark:border-[#222227]">
                            <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Profil Klaster Tier 1–3 &amp; Proyeksi Diskon</h3>
                            <p class="text-xs text-zinc-400 mt-0.5">Perbandingan kontribusi omzet, rata-rata skor V<sub>i</sub>, dan estimasi potongan maksimal 2 order terbaru</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] uppercase text-zinc-400 bg-zinc-50 dark:bg-[#18181D]">
                                        <th class="py-2.5 px-4">Klaster</th>
                                        <th class="py-2.5 px-3 text-center">Jml</th>
                                        <th class="py-2.5 px-4 text-right">Omzet (Share)</th>
                                        <th class="py-2.5 px-3 text-right">Avg V<sub>i</sub></th>
                                        <th class="py-2.5 px-4 text-right">Est. Diskon 2 Order</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26]">
                                    @foreach ($rankingInsight['tier_clusters'] as $tc)
                                        <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20]">
                                            <td class="py-3 px-4">
                                                <div class="font-bold text-zinc-900 dark:text-white">{{ $tc['label'] }}</div>
                                                <div class="text-[11px] text-zinc-400">{{ $tc['reward'] }}</div>
                                            </td>
                                            <td class="py-3 px-3 text-center font-mono font-bold">{{ $tc['count'] }}</td>
                                            <td class="py-3 px-4 text-right font-mono tabular-nums">
                                                <div class="font-semibold text-zinc-900 dark:text-white">Rp {{ number_format($tc['omzet'], 0, ',', '.') }}</div>
                                                <div class="text-[11px] text-emerald-500 font-bold">{{ $tc['share_pct'] }}%</div>
                                            </td>
                                            <td class="py-3 px-3 text-right font-mono font-bold text-[#E5192E]">{{ number_format($tc['avg_vi'], 4) }}</td>
                                            <td class="py-3 px-4 text-right font-mono text-zinc-700 dark:text-zinc-300">
                                                {{ $tc['est_subsidi'] > 0 ? 'Rp ' . number_format($tc['est_subsidi'], 0, ',', '.') : 'Rp 0' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if (! empty($rankingInsight['contract_targets']))
                        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
                            <div class="p-5 border-b border-zinc-200/70 dark:border-[#222227]">
                                <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Prioritas Penawaran Kontrak Jangka Panjang</h3>
                                <p class="text-xs text-zinc-400 mt-0.5">Kandidat Tier 1, mitra B2B Tier 2, dan penyewa bernilai tinggi dengan kontinuitas belum 6 bulan</p>
                            </div>
                            <div class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] max-h-72 overflow-y-auto">
                                @foreach ($rankingInsight['contract_targets'] as $ct)
                                    <a href="{{ route('drilldown.penyewa', ['penyewa' => $ct['penyewa_id'], 'start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori]) }}"
                                       class="block px-5 py-3 hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-zinc-900 dark:text-white">
                                                <span class="font-mono text-[#E5192E] mr-1">#{{ $ct['rank'] }}</span> {{ $ct['nama_penyewa'] }}
                                            </span>
                                            <span class="font-mono text-[11px] text-zinc-400">Aktif {{ $ct['kontinuitas'] }}/6 bln • V<sub>i</sub> {{ number_format($ct['v_i'], 4) }}</span>
                                        </div>
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $ct['alasan'] }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Asisten AI Keputusan Ranking (Hybrid Groq / Gemini / Lokal) -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
                <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Asisten AI Keputusan Ranking TOPSIS</h3>
                            @if ($aiConfigured)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    API Aktif ({{ $aiModel }})
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20 text-[11px] font-bold">
                                    Mesin Analitik Ranking Lokal
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-zinc-400 mt-1">
                            Tanyakan alasan peringkat, peluang kandidat perbatasan naik Tier, kelayakan diskon, atau strategi kontrak berbasis hasil TOPSIS aktif.
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-zinc-400 mr-1">Prompt Ranking:</span>
                        <button type="button" @click="askRankingPrompt('Mengapa peringkat #1 unggul dan bagaimana kontribusi masing-masing kriteria C1-C5 terhadap nilai preferensi Vi?')"
                                class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                            Mengapa #1 Unggul?
                        </button>
                        <button type="button" @click="askRankingPrompt('Siapa kandidat di perbatasan (#6-#8 dan #16-#18) yang paling dekat naik Tier, dan kriteria apa yang paling menentukan?')"
                                class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                            Kandidat Dekat Naik Tier
                        </button>
                        <button type="button" @click="askRankingPrompt('Apakah skema potongan Rp100.000/hari untuk Tier 1 dan Rp50.000/hari untuk Tier 2 (maks. 2 order terbaru) aman terhadap margin omzet?')"
                                class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                            Evaluasi Anggaran Diskon
                        </button>
                        <button type="button" @click="askRankingPrompt('Penyewa mana dari hasil ranking yang paling layak diprioritaskan untuk penawaran kontrak jangka panjang dan mengapa?')"
                                class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                            Prioritas Penawaran Kontrak
                        </button>
                    </div>

                    <form @submit.prevent="submitRankingQuestion()" class="flex flex-col sm:flex-row gap-2.5">
                        <input type="text" x-model="rankingQuestion" required
                               placeholder="Tulis pertanyaan seputar hasil peringkat, selisih skor Vi, kandidat naik tier, atau keputusan reward..."
                               class="flex-1 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
                        <button type="submit" :disabled="rankingLoading"
                                class="px-6 py-2.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] disabled:opacity-50 text-white text-xs font-bold transition shadow-md shadow-[#E5192E]/25 shrink-0">
                            <span x-show="!rankingLoading">Analisis Ranking</span>
                            <span x-show="rankingLoading" x-cloak>Menganalisis...</span>
                        </button>
                    </form>

                    <div x-show="rankingAnswer || rankingLoading" x-cloak class="rounded-2xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200 dark:border-[#26262E] p-5 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-[#E5192E]" x-text="rankingMeta || 'Menganalisis matriks TOPSIS...'"></span>
                            <button type="button" @click="rankingAnswer = ''; rankingNotice = ''" class="text-zinc-400 hover:text-zinc-900 dark:hover:text-white">Bersihkan</button>
                        </div>

                        <div x-show="rankingLoading" class="text-xs text-zinc-400 animate-pulse">
                            Sedang menyusun rekomendasi keputusan dari matriks terbobot dan hasil ranking TOPSIS...
                        </div>

                        <div x-show="!rankingLoading && rankingAnswer" class="text-sm text-zinc-800 dark:text-zinc-200 whitespace-pre-line leading-relaxed font-sans" x-text="rankingAnswer"></div>
                        <div x-show="!rankingLoading && rankingNotice" class="pt-3 border-t border-zinc-200 dark:border-[#26262E] text-[11px] text-amber-600 dark:text-amber-400" x-text="rankingNotice"></div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- MODAL SIMULASI ANALISIS SENSITIVITAS + KORELASI SPEARMAN -->
    <div x-show="openSensitivity" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-xs p-4">
        <div @click.away="openSensitivity = false"
             class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-5xl w-full max-h-[90vh] flex flex-col overflow-hidden">

            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between gap-4">
                <div>
                    <h3 class="font-bold text-base text-zinc-900 dark:text-white">Simulasi Analisis Sensitivitas & Korelasi Peringkat Spearman</h3>
                    <p class="text-xs text-zinc-400">Uji kestabilan peringkat (Bab 6.3) dengan menggeser bobot kriteria atau memilih skenario pengujian resmi</p>
                </div>
                <button @click="openSensitivity = false" class="text-zinc-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>

            <div class="p-6 overflow-y-auto space-y-5 flex-1">
                <!-- Metrik Spearman & Preset Skenario Bab 6.3 -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                    <div class="lg:col-span-5 flex items-center gap-3 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Korelasi Spearman (&rho;)</div>
                            <div class="text-2xl font-extrabold font-mono text-zinc-900 dark:text-white tabular-nums" x-text="spearmanRho.toFixed(4)"></div>
                        </div>
                        <div class="ml-auto text-right text-xs">
                            <div class="font-mono font-bold text-zinc-700 dark:text-zinc-200">&Sigma;d&sup2; = <span x-text="sumD2"></span></div>
                            <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold" x-text="spearmanRho >= 0.90 ? 'Sangat Stabil (Robust)' : 'Sensitif'"></div>
                        </div>
                    </div>

                    <div class="lg:col-span-7 flex flex-wrap items-center justify-end gap-2">
                        <button type="button" @click="applyScenario('C1', 0.10)"
                                class="px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] hover:border-[#E5192E] text-xs font-bold text-zinc-800 dark:text-zinc-200 transition">
                            Skenario 1: C1 +0,10
                        </button>
                        <button type="button" @click="applyScenario('C4', 0.10)"
                                class="px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] hover:border-[#E5192E] text-xs font-bold text-zinc-800 dark:text-zinc-200 transition">
                            Skenario 2: C4 (Kontinuitas) +0,10
                        </button>
                        <button type="button" @click="resetSimWeights()"
                                class="px-3.5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold transition">
                            Reset Bobot AHP Resmi
                        </button>
                    </div>
                </div>

                <!-- Slider Bobot -->
                <div class="bg-zinc-50 dark:bg-[#18181D] rounded-2xl border border-zinc-200 dark:border-[#24242C] p-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <template x-for="krit in simKriterias" :key="krit.kode">
                            <div class="bg-white dark:bg-[#141417] p-3.5 rounded-xl border border-zinc-200 dark:border-[#24242C]">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]" x-text="krit.kode"></span>
                                    <span class="font-mono text-xs font-bold text-zinc-900 dark:text-white" x-text="(normalizedSimWeights[krit.kode] * 100).toFixed(2) + '%'"></span>
                                </div>
                                <div class="text-xs text-zinc-400 truncate mb-2" x-text="krit.nama"></div>
                                <input type="range" min="0.01" max="0.90" step="0.01"
                                       x-model.number="krit.simWeight"
                                       @input="recalculateSimulation()"
                                       class="w-full accent-[#E5192E] cursor-pointer">
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Tabel Perbandingan Peringkat -->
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
            rankingQuestion: '',
            rankingAnswer: '',
            rankingNotice: '',
            rankingMeta: '',
            rankingLoading: false,
            simKriterias: rawKriterias.map(k => ({ ...k, simWeight: k.weight })),
            normalizedSimWeights: {},
            simulatedRankings: [],
            spearmanRho: 1.0,
            sumD2: 0,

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

            // Skenario proporsional persis Bab 6.3: Naikkan 1 kriteria sebesar +delta, sesuaikan kriteria lain secara proporsional agar total = 1.0
            applyScenario(targetKode, delta) {
                const target = this.simKriterias.find(k => k.kode === targetKode);
                if (!target) return;
                const newTargetW = Math.min(0.95, target.weight + delta);
                const remainingOriginal = 1.0 - target.weight;
                const remainingNew = 1.0 - newTargetW;

                this.simKriterias.forEach(k => {
                    if (k.kode === targetKode) {
                        k.simWeight = newTargetW;
                    } else {
                        k.simWeight = remainingOriginal > 0 ? (k.weight / remainingOriginal) * remainingNew : 0;
                    }
                });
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
                let d2Total = 0;
                results.forEach((r, idx) => {
                    r.sim_rank = idx + 1;
                    const diff = r.original_rank - r.sim_rank;
                    d2Total += diff * diff;
                });

                const n = results.length;
                this.sumD2 = d2Total;
                this.spearmanRho = n > 1 ? (1 - (6 * d2Total) / (n * (n * n - 1))) : 1.0;
                this.simulatedRankings = results;
            },

            askRankingPrompt(text) {
                this.rankingQuestion = text;
                this.submitRankingQuestion();
            },

            async submitRankingQuestion() {
                if (!this.rankingQuestion.trim() || this.rankingLoading) return;

                this.rankingLoading = true;
                this.rankingAnswer = '';
                this.rankingNotice = '';
                this.rankingMeta = 'Menganalisis matriks TOPSIS...';

                try {
                    const res = await fetch('{{ route('topsis.insight-ai') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            question: this.rankingQuestion,
                            start_date: '{{ $startDate }}',
                            end_date: '{{ $endDate }}',
                            kategori: '{{ $kategori }}',
                            scope: '{{ $scope }}'
                        })
                    });

                    const data = await res.json();
                    this.rankingAnswer = data.answer || 'Tidak ada jawaban yang dikembalikan.';
                    this.rankingNotice = data.notice || '';
                    this.rankingMeta = data.mode === 'gemini_live'
                        ? 'Dijawab oleh AI (' + data.model + ')'
                        : 'Dijawab oleh ' + (data.model || 'Mesin Analitik Ranking Lokal');
                } catch (err) {
                    this.rankingAnswer = 'Terjadi kendala jaringan saat menganalisis hasil ranking.';
                    this.rankingMeta = 'Error';
                } finally {
                    this.rankingLoading = false;
                }
            }
        };
    }
</script>
@endpush
