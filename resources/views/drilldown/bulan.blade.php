@extends('layouts.app')

@section('title', 'Drill-Down Performa Bulanan')
@section('page_title', 'Detail Performa Bulanan (Level 2)')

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
                Level 2: Performa Bulan {{ $selectedPeriodeLabel }}
            </span>
        </nav>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($monthlySummary as $m)
                <a href="{{ route('drilldown.bulan', array_merge(['periode' => $m->periode_bulan], $filterParams)) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $selectedPeriode === $m->periode_bulan ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-white dark:bg-[#141417] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E]' }}">
                    {{ $monthNames[$m->periode_bulan] ?? $m->periode_bulan }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- 4 KPI Bulan Terpilih -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Omzet {{ $selectedPeriodeLabel }}</div>
            <div class="text-xs text-zinc-400 mt-0.5">Total nilai kontrak bulan terpilih</div>
            <div class="mt-5">
                <span class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">
                    Rp {{ number_format($currentMonthStats->total_omzet ?? 0, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Jumlah Transaksi</div>
            <div class="text-xs text-zinc-400 mt-0.5">Order yang mulai pada bulan ini</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $currentMonthStats->total_order ?? 0 }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Order</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Total Hari Sewa</div>
            <div class="text-xs text-zinc-400 mt-0.5">Akumulasi durasi seluruh armada</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ number_format($currentMonthStats->total_hari ?? 0, 0, ',', '.') }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Hari</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Penyewa Aktif</div>
            <div class="text-xs text-zinc-400 mt-0.5">Pelanggan unik di bulan ini</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-[#E5192E] tabular-nums">{{ $currentMonthStats->total_penyewa ?? 0 }}</span>
                <span class="text-xs text-zinc-400">Penyewa</span>
            </div>
        </div>
    </div>

    <!-- 2 Tab: Penyewa Aktif Bulan Ini (Level 3) & Daftar Invoice Bulan Ini (Level 4) -->
    <div x-data="{ viewTab: 'penyewa' }" class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-5 border-b border-zinc-200/70 dark:border-[#222227] flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" @click="viewTab = 'penyewa'"
                        :class="viewTab === 'penyewa' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition">
                    Penyewa Aktif Bulan Ini ({{ $topPenyewaBulan->count() }}) &rarr; Level 3
                </button>
                <button type="button" @click="viewTab = 'transaksi'"
                        :class="viewTab === 'transaksi' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition">
                    Daftar Invoice Bulan Ini ({{ $transaksiBulan->count() }}) &rarr; Level 4
                </button>
            </div>
        </div>

        <!-- Tabel Penyewa Aktif (Klik -> Level 3 Profil Penyewa) -->
        <div x-show="viewTab === 'penyewa'" class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">Penyewa</th>
                        <th class="py-3.5 px-5">Segmen</th>
                        <th class="py-3.5 px-4 text-center">Order</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                        <th class="py-3.5 px-4 text-center">Rata-rata C5</th>
                        <th class="py-3.5 px-5 text-right">Omzet Bulan Ini</th>
                        <th class="py-3.5 px-5 text-right">Level 3</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($topPenyewaBulan as $p)
                        <tr onclick="window.location='{{ route('drilldown.penyewa', array_merge(['penyewa' => $p->penyewa_id], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-5">
                                <span class="font-mono text-xs font-bold text-[#E5192E] mr-2">{{ $p->kode_alternatif }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">{{ $p->nama_penyewa }}</span>
                            </td>
                            <td class="py-3 px-5 text-xs text-zinc-400">{{ $p->kategori_penyewa }}</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-700 dark:text-zinc-300">{{ $p->total_order }}x</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $p->total_hari }} hr</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ number_format($p->avg_skor_unit, 2) }}</td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                Rp {{ number_format($p->total_omzet, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-5 text-right">
                                <span class="px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    Profil &rarr;
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Tabel Invoice Bulan Ini (Klik -> Level 4 Detail Transaksi) -->
        <div x-show="viewTab === 'transaksi'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">No. Invoice</th>
                        <th class="py-3.5 px-5">Penyewa</th>
                        <th class="py-3.5 px-5">Unit Armada</th>
                        <th class="py-3.5 px-4 text-center">Tanggal Sewa</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                        <th class="py-3.5 px-5 text-right">Total Harga</th>
                        <th class="py-3.5 px-5 text-right">Level 4</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($transaksiBulan as $trx)
                        <tr onclick="window.location='{{ route('drilldown.transaksi', array_merge(['transaksi' => $trx->id], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-5 font-mono text-xs font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">
                                {{ $trx->no_invoice ?: '#' . $trx->id }}
                            </td>
                            <td class="py-3 px-5 text-xs font-semibold text-zinc-800 dark:text-zinc-200">
                                <span class="font-mono text-[#E5192E] mr-1">{{ $trx->penyewa->kode_alternatif ?? '' }}</span>
                                {{ $trx->penyewa->nama_penyewa ?? '-' }}
                            </td>
                            <td class="py-3 px-5 font-mono text-xs text-zinc-500">{{ $trx->kendaraan->unit_clean ?? '-' }}</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-500">{{ $trx->tanggal_start?->format('Y-m-d') }} &rarr; {{ $trx->tanggal_finish?->format('Y-m-d') }}</td>
                            <td class="py-3 px-4 text-center font-mono text-xs font-bold text-emerald-500">{{ $trx->durasi_hari }} hr</td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-5 text-right">
                                <span class="px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    Invoice &rarr;
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
