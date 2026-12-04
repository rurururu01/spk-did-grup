@extends('layouts.app')

@section('title', 'Drill-Down Tier Penyewa')
@section('page_title', 'Detail Kelompok Tier Prioritas (Level 2)')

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
                Level 2: {{ $tierTitle }}
            </span>
        </nav>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach (['all' => 'Semua 50 Alternatif', 'tier1' => 'Tier 1 (VIP #1–#5)', 'tier2' => 'Tier 2 (Loyal #6–#15)', 'tier3' => 'Tier 3 (Reguler #16–#50)'] as $slug => $label)
                <a href="{{ route('drilldown.tier', array_merge(['tier' => $slug], $filterParams)) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $tierKey === $slug ? 'bg-[#E5192E] text-white border-[#E5192E]' : 'bg-white dark:bg-[#141417] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- 4 KPI Ringkasan Tier -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Jumlah Penyewa</div>
            <div class="text-xs text-zinc-400 mt-0.5">Anggota dalam kelompok ini</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $totalCount }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Penyewa</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Total Omzet Kelompok</div>
            <div class="text-xs text-zinc-400 mt-0.5">Kontribusi {{ $omzetSharePct }}% dari total omzet</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">Rp {{ number_format($tierOmzet, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Volume Order & Durasi</div>
            <div class="text-xs text-zinc-400 mt-0.5">Akumulasi pemakaian armada</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ number_format($tierOrder, 0, ',', '.') }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">{{ number_format($tierHari, 0, ',', '.') }} Hari</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Rata-Rata Skor TOPSIS</div>
            <div class="text-xs text-zinc-400 mt-0.5">Nilai preferensi rata-rata kelompok</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-[#E5192E] tabular-nums">{{ number_format($avgVi, 4) }}</span>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Penyewa (Klik Baris -> Level 3 Profil Penyewa) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden"
         x-data="{ q: '' }">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">{{ $tierTitle }}</h2>
                <p class="text-xs text-zinc-400 mt-0.5">{{ $tierSubtitle }} — Klik baris penyewa untuk masuk ke Level 3 (Profil Penyewa)</p>
            </div>
            <input type="text" x-model="q" placeholder="Filter nama atau kode penyewa..."
                   class="w-full sm:w-64 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-xs text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5 text-center">Rank</th>
                        <th class="py-3.5 px-5">Alternatif & Nama Penyewa</th>
                        <th class="py-3.5 px-5 text-right">C1 (Omzet)</th>
                        <th class="py-3.5 px-4 text-center">C2 (Durasi)</th>
                        <th class="py-3.5 px-4 text-center">C3 (Frek)</th>
                        <th class="py-3.5 px-4 text-center text-emerald-500">C4 (Bln Aktif)</th>
                        <th class="py-3.5 px-4 text-center">C5 (Indeks)</th>
                        <th class="py-3.5 px-5 text-right">Skor Preferensi</th>
                        <th class="py-3.5 px-5 text-right">Level 3</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($rankings as $row)
                        <tr x-show="!q.trim() || '{{ strtolower(addslashes($row['kode_alternatif'] . ' ' . $row['nama_penyewa'])) }}'.includes(q.toLowerCase())"
                            onclick="window.location='{{ route('drilldown.penyewa', array_merge(['penyewa' => $row['penyewa_id']], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-5 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg font-mono text-xs font-bold {{ $row['rank'] <= 5 ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#22222A] text-zinc-700 dark:text-zinc-200' }}">
                                    #{{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="py-3 px-5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</span>
                                    <span class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E] transition">{{ $row['nama_penyewa'] }}</span>
                                </div>
                                <div class="text-[11px] text-zinc-400">{{ $row['kategori_penyewa'] }} • Terakhir: {{ $row['tgl_order_terakhir'] }}</div>
                            </td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($row['C1'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C2'] }} hr</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C3'] }}x</td>
                            <td class="py-3 px-4 text-center font-mono text-xs font-bold text-emerald-500 tabular-nums">{{ $row['C4'] }} bln</td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ number_format($row['C5'], 2) }}</td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                {{ number_format($row['v_i'], 6) }}
                            </td>
                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $row['penyewa_id']], $filterParams)) }}"
                                   class="px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    Profil &rarr;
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
