@extends('layouts.app')

@section('title', 'Profil Penyewa ' . $penyewa->kode_alternatif)
@section('page_title', 'Profil Detail Penyewa (Level 3)')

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
            <a href="{{ route('drilldown.tier', array_merge(['tier' => $tierSlug], $filterParams)) }}" class="text-zinc-400 hover:text-[#E5192E] transition">
                Level 2: {{ $tierLabel }}
            </a>
            <span class="text-zinc-500">/</span>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E]/10 text-[#E5192E] font-bold">
                Level 3: {{ $penyewa->kode_alternatif }} — {{ $penyewa->nama_penyewa }}
            </span>
        </nav>

        <a href="{{ route('drilldown.tier', array_merge(['tier' => $tierSlug], $filterParams)) }}"
           class="px-3.5 py-1.5 rounded-xl bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E] text-xs font-semibold text-zinc-600 dark:text-zinc-300 transition">
            &larr; Kembali ke Level 2
        </a>
    </div>

    <!-- Header Profil & Skor TOPSIS -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#E5192E] text-white flex flex-col items-center justify-center shrink-0 shadow-lg shadow-[#E5192E]/25">
                <span class="text-[10px] font-semibold uppercase opacity-80">Rank</span>
                <span class="text-xl font-extrabold font-mono leading-none">#{{ $rankingRow['rank'] ?? '-' }}</span>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-[#22222A] text-[#E5192E]">
                        {{ $penyewa->kode_alternatif }}
                    </span>
                    <h2 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $penyewa->nama_penyewa }}</h2>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-zinc-400">
                    <span>Segmen: <strong class="text-zinc-700 dark:text-zinc-200">{{ $penyewa->kategori_penyewa }}</strong></span>
                    <span>•</span>
                    <span>Peringkat <strong class="text-zinc-700 dark:text-zinc-200">{{ $rankingRow['rank'] ?? '-' }}</strong> dari {{ $totalAlternatif }} penyewa</span>
                    @if ($rankingRow)
                        <span>•</span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-semibold">
                            {{ $rankingRow['tier']['label'] }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if ($rankingRow)
            <div class="grid grid-cols-3 gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/80 dark:border-[#24242C]">
                    <div class="text-[11px] text-zinc-400">Jarak Ideal D+</div>
                    <div class="font-mono text-sm font-bold text-zinc-900 dark:text-white">{{ number_format($rankingRow['d_plus'], 5) }}</div>
                </div>
                <div class="px-4 py-2.5 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/80 dark:border-[#24242C]">
                    <div class="text-[11px] text-zinc-400">Jarak Ideal D-</div>
                    <div class="font-mono text-sm font-bold text-zinc-900 dark:text-white">{{ number_format($rankingRow['d_minus'], 5) }}</div>
                </div>
                <div class="px-4 py-2.5 rounded-xl bg-[#E5192E]/10 border border-[#E5192E]/25">
                    <div class="text-[11px] text-[#E5192E] font-semibold">Skor Preferensi</div>
                    <div class="font-mono text-sm font-extrabold text-[#E5192E]">{{ number_format($rankingRow['v_i'], 6) }}</div>
                </div>
            </div>
        @endif
    </div>

    <!-- 5 Kartu Perbandingan Kriteria C1-C5 vs Rata-Rata -->
    @if ($rankingRow)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
                <div class="text-xs font-semibold text-zinc-400">C1 — Total Omzet</div>
                <div class="mt-2 text-lg font-bold font-mono text-zinc-900 dark:text-white tabular-nums">
                    Rp {{ number_format($rankingRow['C1'], 0, ',', '.') }}
                </div>
                <div class="mt-2 text-[11px] text-zinc-400">Rata-rata: Rp {{ number_format($avgMetrics['C1'], 0, ',', '.') }}</div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
                <div class="text-xs font-semibold text-zinc-400">C2 — Total Durasi</div>
                <div class="mt-2 text-lg font-bold font-mono text-zinc-900 dark:text-white tabular-nums">
                    {{ $rankingRow['C2'] }} Hari
                </div>
                <div class="mt-2 text-[11px] text-zinc-400">Rata-rata: {{ number_format($avgMetrics['C2'], 1) }} Hari</div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
                <div class="text-xs font-semibold text-zinc-400">C3 — Frekuensi Order</div>
                <div class="mt-2 text-lg font-bold font-mono text-zinc-900 dark:text-white tabular-nums">
                    {{ $rankingRow['C3'] }} Kali
                </div>
                <div class="mt-2 text-[11px] text-zinc-400">Rata-rata: {{ number_format($avgMetrics['C3'], 1) }} Kali</div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
                <div class="text-xs font-semibold text-emerald-500">C4 — Kontinuitas (Benefit)</div>
                <div class="mt-2 text-lg font-bold font-mono text-emerald-500 tabular-nums">
                    {{ $rankingRow['C4'] }} / 6 Bulan
                </div>
                <div class="mt-2 text-[11px] text-zinc-400">Rata-rata: {{ number_format($avgMetrics['C4'], 1) }} Bulan</div>
            </div>

            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
                <div class="text-xs font-semibold text-zinc-400">C5 — Indeks Armada</div>
                <div class="mt-2 text-lg font-bold font-mono text-zinc-900 dark:text-white tabular-nums">
                    {{ number_format($rankingRow['C5'], 2) }} / 4.00
                </div>
                <div class="mt-2 text-[11px] text-zinc-400">Rata-rata: {{ number_format($avgMetrics['C5'], 2) }}</div>
            </div>
        </div>

        <!-- Kartu Rincian Program Reward & Tarif Khusus Penyewa -->
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-[#E5192E]">Hak Reward Periode Berikutnya ({{ $rankingRow['tier']['kode'] }} — {{ $rankingRow['tier']['nama'] }})</div>
                <div class="text-sm font-semibold text-zinc-900 dark:text-white mt-1">{{ $rankingRow['tier']['reward_summary'] }}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 text-xs font-mono">
                <span class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A20] border border-zinc-200 dark:border-[#26262E]">
                    Reborn: <strong class="text-zinc-900 dark:text-white">Rp {{ number_format($rankingRow['tier']['rates']['Innova Reborn'], 0, ',', '.') }}/hr</strong>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A20] border border-zinc-200 dark:border-[#26262E]">
                    Zenix G: <strong class="text-zinc-900 dark:text-white">Rp {{ number_format($rankingRow['tier']['rates']['Zenix G'], 0, ',', '.') }}/hr</strong>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A20] border border-zinc-200 dark:border-[#26262E]">
                    Zenix Q: <strong class="text-zinc-900 dark:text-white">Rp {{ number_format($rankingRow['tier']['rates']['Zenix Q'], 0, ',', '.') }}/hr</strong>
                </span>
            </div>
        </div>
    @endif

    <!-- Grafik Tren Bulanan & Armada Favorit Penyewa -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Grafik Tren Bulanan Penyewa -->
        <div class="lg:col-span-7 bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Riwayat Omzet Bulanan Penyewa</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Pola transaksi bulanan khusus {{ $penyewa->nama_penyewa }}</p>
            <div class="relative h-60 w-full mt-4">
                <canvas id="penyewaMonthlyChart"></canvas>
            </div>
        </div>

        <!-- Armada Favorit (Klik Unit -> Level 3 Profil Unit) -->
        <div class="lg:col-span-5 bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Unit Armada yang Sering Disewa</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Klik unit kendaraan untuk melihat profil unit tersebut</p>

            <div class="mt-4 space-y-2.5 max-h-60 overflow-y-auto pr-1">
                @foreach ($armadaFavorit as $u)
                    <a href="{{ route('drilldown.unit', array_merge(['kendaraan' => $u->id], $filterParams)) }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/70 dark:border-[#24242C] hover:border-[#E5192E] transition group">
                        <div>
                            <div class="font-mono text-xs font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">{{ $u->unit_clean }}</div>
                            <div class="text-[11px] text-zinc-400">{{ $u->kelas_armada }} (Skor {{ $u->skor_unit }}) • {{ $u->total_order }}x • {{ $u->total_hari }} hr</div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono text-xs font-bold text-zinc-900 dark:text-white">Rp {{ number_format($u->total_omzet, 0, ',', '.') }}</div>
                            <div class="text-[10px] text-zinc-400 group-hover:text-[#E5192E]">Detail Unit &rarr;</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Daftar Seluruh Transaksi Penyewa (Klik Baris -> Level 4 Detail Invoice) -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227]">
            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Riwayat Transaksi & Invoice ({{ $transaksis->count() }} Order)</h3>
            <p class="text-xs text-zinc-400 mt-0.5">Klik salah satu baris transaksi untuk membuka Level 4 (Detail Lembar Invoice & Tarif Efektif)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">No. Invoice</th>
                        <th class="py-3.5 px-5">Unit Armada</th>
                        <th class="py-3.5 px-5 text-center">Tanggal Sewa</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                        <th class="py-3.5 px-5 text-right">Total Harga</th>
                        <th class="py-3.5 px-5">Keterangan</th>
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
                                <div class="font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200">{{ $trx->kendaraan->unit_clean ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-400">{{ $trx->kendaraan->kelas_armada ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-5 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums whitespace-nowrap">
                                {{ $trx->tanggal_start?->format('Y-m-d') }} &rarr; {{ $trx->tanggal_finish?->format('Y-m-d') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-mono text-xs font-bold">{{ $trx->durasi_hari }} hr</span>
                            </td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums whitespace-nowrap">
                                Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-5 text-xs text-zinc-400 max-w-xs truncate">{{ $trx->keterangan ?: '-' }}</td>
                            <td class="py-3 px-5 text-right whitespace-nowrap">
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
        const ctx = document.getElementById('penyewaMonthlyChart');
        if (!ctx) return;

        const labels = @json($monthlyTrend->pluck('periode_bulan'));
        const omzet = @json($monthlyTrend->pluck('omzet')->map(fn ($v) => (float) $v));

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Omzet Bulanan (Rp)',
                    data: omzet,
                    backgroundColor: '#E5192E',
                    borderRadius: 8,
                    barThickness: 28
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
