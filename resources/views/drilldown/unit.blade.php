@extends('layouts.app')

@section('title', 'Profil Unit ' . $kendaraan->unit_clean)
@section('page_title', 'Profil Detail Unit Armada (Level 3)')

@php
    $filterParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori];
@endphp

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb 4-Level Navigation -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap items-center gap-2 text-xs font-medium">
            <a href="{{ route('dashboard', $filterParams) }}" class="text-zinc-400 hover:text-[#E5192E] transition">
                Level 1: Dashboard
            </a>
            <span class="text-zinc-500">/</span>
            <a href="{{ route('drilldown.kelas', array_merge(['kelas' => $kendaraan->kelas_armada], $filterParams)) }}" class="text-zinc-400 hover:text-[#E5192E] transition">
                Level 2: Kelas {{ $kendaraan->kelas_armada }}
            </a>
            <span class="text-zinc-500">/</span>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E]/10 text-[#E5192E] font-bold font-mono">
                Level 3: {{ $kendaraan->unit_clean }}
            </span>
        </nav>

        <a href="{{ route('drilldown.kelas', array_merge(['kelas' => $kendaraan->kelas_armada], $filterParams)) }}"
           class="px-3.5 py-1.5 rounded-xl bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E] text-xs font-semibold text-zinc-600 dark:text-zinc-300 transition">
            &larr; Kembali ke Level 2
        </a>
    </div>

    <!-- 4 KPI Unit Armada -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $kendaraan->kelas_armada }}</div>
            <div class="text-xs text-zinc-400 mt-0.5 font-mono">{{ $kendaraan->unit_clean }}</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-[#E5192E]">Skor {{ $kendaraan->skor_unit }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold uppercase">{{ $kendaraan->status }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Total Pendapatan Unit</div>
            <div class="text-xs text-zinc-400 mt-0.5">Rata-rata Rp {{ number_format($avgTarif, 0, ',', '.') }}/hari</div>
            <div class="mt-5">
                <span class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Volume Order & Hari</div>
            <div class="text-xs text-zinc-400 mt-0.5">Total pemakaian pada periode</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $totalOrder }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">{{ $totalHari }} Hari</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Tingkat Utilisasi</div>
            <div class="text-xs text-zinc-400 mt-0.5">{{ $totalHari }} dari {{ $totalDays }} hari kalender</div>
            <div class="mt-5 flex items-baseline gap-2">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ $utilisasiPct }}%</span>
            </div>
        </div>
    </div>

    <!-- Tren Bulanan Unit & Penyewa Teratas Unit -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Pendapatan Bulanan Unit {{ $kendaraan->unit_clean }}</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Performa omzet bulanan kendaraan ini</p>
            <div class="relative h-60 w-full mt-4">
                <canvas id="unitMonthlyChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Penyewa Utama Unit Ini</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Klik penyewa untuk melihat profil TOPSIS-nya</p>

            <div class="mt-4 space-y-2.5 max-h-60 overflow-y-auto pr-1">
                @foreach ($topPenyewas as $p)
                    <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $p->id], $filterParams)) }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/70 dark:border-[#24242C] hover:border-[#E5192E] transition group">
                        <div>
                            <div class="text-xs font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">
                                <span class="font-mono text-[#E5192E] mr-1">{{ $p->kode_alternatif }}</span>
                                {{ $p->nama_penyewa }}
                            </div>
                            <div class="text-[11px] text-zinc-400">{{ $p->total_order }}x order • {{ $p->total_hari }} hari</div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono text-xs font-bold text-zinc-900 dark:text-white">Rp {{ number_format($p->total_omzet, 0, ',', '.') }}</div>
                            <div class="text-[10px] text-zinc-400 group-hover:text-[#E5192E]">Profil &rarr;</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Daftar Transaksi Unit (Klik -> Level 4 Invoice) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Riwayat Kontrak & Invoice Unit ({{ $transaksis->count() }} Order)</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Klik baris transaksi untuk masuk ke Level 4 (Detail Lembar Invoice)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">No. Invoice</th>
                        <th class="py-3.5 px-5">Penyewa</th>
                        <th class="py-3.5 px-5 text-center">Tanggal Sewa</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                        <th class="py-3.5 px-5 text-right">Total Harga</th>
                        <th class="py-3.5 px-5 text-right">Level 4</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($transaksis as $trx)
                        <tr onclick="window.location='{{ route('drilldown.transaksi', array_merge(['transaksi' => $trx->id], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-5 font-mono text-xs font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">
                                {{ $trx->no_invoice ?: '#' . $trx->id }}
                            </td>
                            <td class="py-3 px-5">
                                <span class="font-mono text-xs font-bold text-[#E5192E] mr-1">{{ $trx->penyewa->kode_alternatif ?? '' }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $trx->penyewa->nama_penyewa ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-5 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 whitespace-nowrap">
                                {{ $trx->tanggal_start?->format('Y-m-d') }} &rarr; {{ $trx->tanggal_finish?->format('Y-m-d') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-mono text-xs font-bold">{{ $trx->durasi_hari }} hr</span>
                            </td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-5 text-right">
                                <a href="{{ route('drilldown.transaksi', array_merge(['transaksi' => $trx->id], $filterParams)) }}"
                                   class="px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    Invoice &rarr;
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('unitMonthlyChart');
        if (!ctx) return;

        const labels = @json($monthlyTrend->pluck('periode_bulan'));
        const omzet = @json($monthlyTrend->pluck('omzet')->map(fn ($v) => (float) $v));

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Omzet Bulanan (Rp)',
                    data: omzet,
                    borderColor: '#E5192E',
                    backgroundColor: 'rgba(229, 25, 46, 0.16)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (c) => ' Rp ' + Number(c.parsed.y).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#71717a',
                            callback: (v) => 'Rp ' + (v / 1000000).toLocaleString('id-ID') + 'M'
                        },
                        grid: { color: 'rgba(113,113,122,0.12)' }
                    },
                    x: {
                        ticks: { color: '#71717a' },
                        grid: { display: false }
                    }
                }
            }
        });
    });
</script>
@endpush
