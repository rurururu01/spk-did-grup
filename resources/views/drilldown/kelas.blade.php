@extends('layouts.app')

@section('title', 'Drill-Down Kelas Armada')
@section('page_title', 'Detail Kelas & Unit Armada (Level 2)')

@php
    $filterParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori];
@endphp

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb 4-Level Navigation -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex items-center gap-2 text-xs font-medium">
            <a href="{{ route('dashboard', $filterParams) }}" class="text-zinc-400 hover:text-[#E5192E] transition">
                Level 1: Dashboard
            </a>
            <span class="text-zinc-500">/</span>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E]/10 text-[#E5192E] font-bold">
                Level 2: Kelas Armada ({{ $selectedKelas }})
            </span>
        </nav>

        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('drilldown.kelas', array_merge(['kelas' => 'all'], $filterParams)) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $selectedKelas === 'Semua Kelas' ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-white dark:bg-[#141417] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E]' }}">
                Semua 13 Unit
            </a>
            @foreach ($allClasses as $c)
                <a href="{{ route('drilldown.kelas', array_merge(['kelas' => $c->kelas_armada], $filterParams)) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $selectedKelas === $c->kelas_armada ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-white dark:bg-[#141417] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E]' }}">
                    {{ $c->kelas_armada }} ({{ $c->jumlah_unit }})
                </a>
            @endforeach
        </div>
    </div>

    <!-- 4 KPI Kelas Armada -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Jumlah Unit</div>
            <div class="text-xs text-zinc-400 mt-0.5">Kelompok {{ $selectedKelas }}</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $units->count() }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Unit</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Total Omzet Kelas</div>
            <div class="text-xs text-zinc-400 mt-0.5">Periode {{ $startDate }} s/d {{ $endDate }}</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Total Order & Hari Sewa</div>
            <div class="text-xs text-zinc-400 mt-0.5">Akumulasi kontrak seluruh unit</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ number_format($totalOrder, 0, ',', '.') }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">{{ number_format($totalHari, 0, ',', '.') }} Hari</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Rata-Rata Utilisasi</div>
            <div class="text-xs text-zinc-400 mt-0.5">Dari {{ $totalDays }} hari kalender periode</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-[#E5192E] tabular-nums">{{ $avgUtilisasi }}%</span>
            </div>
        </div>
    </div>

    <!-- Tabel Unit Armada (Klik -> Level 3 Profil Unit) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h2 class="text-base font-bold text-zinc-900 dark:text-white">Daftar Unit Kendaraan — {{ $selectedKelas }}</h2>
            <p class="text-xs text-zinc-400 mt-0.5">Klik baris unit kendaraan untuk masuk ke Level 3 (Profil Performa & Daftar Transaksi Unit)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">Identitas Unit & Nopol</th>
                        <th class="py-3.5 px-5">Kelas & Skor C5</th>
                        <th class="py-3.5 px-4 text-center">Order</th>
                        <th class="py-3.5 px-4 text-center">Total Hari</th>
                        <th class="py-3.5 px-5">Tingkat Utilisasi</th>
                        <th class="py-3.5 px-5 text-right">Rata-Rata / Hari</th>
                        <th class="py-3.5 px-5 text-right">Total Omzet</th>
                        <th class="py-3.5 px-5 text-right">Level 3</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($units as $unit)
                        <tr onclick="window.location='{{ route('drilldown.unit', array_merge(['kendaraan' => $unit->id], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3.5 px-5 font-mono font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E] transition">
                                {{ $unit->unit_clean }}
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="px-2.5 py-0.5 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-xs font-medium text-zinc-700 dark:text-zinc-200">
                                    {{ $unit->kelas_armada }} (Skor {{ $unit->skor_unit }})
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-300 tabular-nums">{{ $unit->total_order }}x</td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $unit->total_hari }} hr</td>
                            <td class="py-3.5 px-5 w-48">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 h-1.5 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden">
                                        <div class="h-full rounded-full {{ $unit->utilisasi_pct >= 70 ? 'bg-emerald-500' : ($unit->utilisasi_pct >= 50 ? 'bg-[#E5192E]' : 'bg-amber-500') }}"
                                             style="width: {{ min(100, $unit->utilisasi_pct) }}%"></div>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-zinc-700 dark:text-zinc-200 w-12 text-right tabular-nums">{{ $unit->utilisasi_pct }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs text-zinc-500 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($unit->avg_tarif_harian, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums whitespace-nowrap">
                                Rp {{ number_format($unit->total_omzet, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <a href="{{ route('drilldown.unit', array_merge(['kendaraan' => $unit->id], $filterParams)) }}"
                                   class="px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    Detail Unit &rarr;
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
