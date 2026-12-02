@extends('layouts.app')

@section('title', 'Detail Invoice ' . ($transaksi->no_invoice ?: '#' . $transaksi->id))
@section('page_title', 'Detail Lembar Transaksi / Invoice (Level 4)')

@php
    $filterParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori];
@endphp

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb Lengkap 4 Tingkatan -->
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
            <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $transaksi->penyewa_id], $filterParams)) }}" class="text-zinc-400 hover:text-[#E5192E] transition">
                Level 3: {{ $transaksi->penyewa->kode_alternatif }} — {{ $transaksi->penyewa->nama_penyewa }}
            </a>
            <span class="text-zinc-500">/</span>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E]/10 text-[#E5192E] font-bold font-mono">
                Level 4: {{ $transaksi->no_invoice ?: 'TRX-' . $transaksi->id }}
            </span>
        </nav>

        <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $transaksi->penyewa_id], $filterParams)) }}"
           class="px-3.5 py-1.5 rounded-xl bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#24242C] hover:border-[#E5192E] text-xs font-semibold text-zinc-600 dark:text-zinc-300 transition">
            &larr; Kembali ke Level 3
        </a>
    </div>

    <!-- Kartu Utama Detail Lembar Invoice -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
            <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white p-1.5 border border-zinc-200 flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/logo-did.png') }}" alt="PT DID Grup" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Rincian Transaksi Sewa Armada</div>
                        <h2 class="text-lg font-bold font-mono text-zinc-900 dark:text-white">{{ $transaksi->no_invoice ?: 'Transaksi #' . $transaksi->id }}</h2>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold">
                    Periode {{ $transaksi->periode_bulan }}
                </span>
            </div>

            <div class="p-6 space-y-6">
                <!-- Grid Detail Kontrak -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/70 dark:border-[#24242C]">
                        <div class="text-[11px] font-semibold uppercase text-zinc-400">Identitas Penyewa</div>
                        <div class="mt-1.5 font-bold text-sm text-zinc-900 dark:text-white">
                            <span class="font-mono text-[#E5192E] mr-1">{{ $transaksi->penyewa->kode_alternatif ?? '-' }}</span>
                            {{ $transaksi->penyewa->nama_penyewa ?? '-' }}
                        </div>
                        <div class="text-xs text-zinc-400 mt-0.5">{{ $transaksi->penyewa->kategori_penyewa ?? '-' }}</div>
                        <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $transaksi->penyewa_id], $filterParams)) }}"
                           class="inline-block mt-2.5 text-xs font-semibold text-[#E5192E] hover:underline">
                            Lihat Profil Penyewa (Level 3) &rarr;
                        </a>
                    </div>

                    <div class="p-4 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/70 dark:border-[#24242C]">
                        <div class="text-[11px] font-semibold uppercase text-zinc-400">Unit Armada yang Digunakan</div>
                        <div class="mt-1.5 font-mono font-bold text-sm text-zinc-900 dark:text-white">
                            {{ $transaksi->kendaraan->unit_clean ?? '-' }}
                        </div>
                        <div class="text-xs text-zinc-400 mt-0.5">
                            Kelas {{ $transaksi->kendaraan->kelas_armada ?? '-' }} • Skor Indeks C5: {{ $transaksi->kendaraan->skor_unit ?? '-' }}
                        </div>
                        <a href="{{ route('drilldown.unit', array_merge(['kendaraan' => $transaksi->kendaraan_id], $filterParams)) }}"
                           class="inline-block mt-2.5 text-xs font-semibold text-[#E5192E] hover:underline">
                            Lihat Profil Unit Armada (Level 3) &rarr;
                        </a>
                    </div>
                </div>

                <!-- Rincian Jadwal & Nominal -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="p-3.5 rounded-xl border border-zinc-200/80 dark:border-[#24242C]">
                        <div class="text-[11px] text-zinc-400">Tanggal Mulai</div>
                        <div class="mt-1 font-mono text-sm font-bold text-zinc-900 dark:text-white">{{ $transaksi->tanggal_start?->format('d M Y') }}</div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-zinc-200/80 dark:border-[#24242C]">
                        <div class="text-[11px] text-zinc-400">Tanggal Selesai</div>
                        <div class="mt-1 font-mono text-sm font-bold text-zinc-900 dark:text-white">{{ $transaksi->tanggal_finish?->format('d M Y') }}</div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-zinc-200/80 dark:border-[#24242C]">
                        <div class="text-[11px] text-zinc-400">Durasi Sewa</div>
                        <div class="mt-1 font-mono text-sm font-bold text-emerald-500">{{ $transaksi->durasi_hari }} Hari</div>
                    </div>
                    <div class="p-3.5 rounded-xl border border-zinc-200/80 dark:border-[#24242C]">
                        <div class="text-[11px] text-zinc-400">Tarif Efektif / Hari</div>
                        <div class="mt-1 font-mono text-sm font-bold text-zinc-900 dark:text-white">Rp {{ number_format($tarifHarian, 0, ',', '.') }}</div>
                    </div>
                </div>

                <!-- Total Nilai Kontrak -->
                <div class="p-5 rounded-2xl bg-[#E5192E]/5 border border-[#E5192E]/25 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-zinc-500 dark:text-zinc-400">Total Nilai Kontrak Invoice</div>
                        <div class="text-xs text-zinc-400 mt-0.5">Keterangan: {{ $transaksi->keterangan ?: 'Tidak ada catatan tambahan' }}</div>
                    </div>
                    <div class="text-3xl font-extrabold font-mono text-[#E5192E] tabular-nums">
                        Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Kanan: Dampak Kontribusi & Transaksi Terkait -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6 space-y-4">
                <h3 class="text-base font-bold text-zinc-900 dark:text-white">Kontribusi Transaksi</h3>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-zinc-400">Porsi terhadap Omzet Penyewa</span>
                        <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ $sharePenyewaPct }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden">
                        <div class="h-full bg-[#E5192E] rounded-full" style="width: {{ min(100, max(4, $sharePenyewaPct)) }}%"></div>
                    </div>
                    <div class="text-[11px] text-zinc-400">Dari total Rp {{ number_format($penyewaTotalOmzet, 0, ',', '.') }}</div>
                </div>

                <div class="space-y-1.5 pt-2 border-t border-zinc-200/60 dark:border-[#222227]">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-zinc-400">Porsi terhadap Omzet Unit</span>
                        <span class="font-mono font-bold text-zinc-900 dark:text-white">{{ $shareUnitPct }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, max(4, $shareUnitPct)) }}%"></div>
                    </div>
                    <div class="text-[11px] text-zinc-400">Dari total Rp {{ number_format($unitTotalOmzet, 0, ',', '.') }}</div>
                </div>
            </div>

            <!-- Transaksi Lain Penyewa yang Sama -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
                <h3 class="text-sm font-bold text-zinc-900 dark:text-white mb-3">Transaksi Lain oleh {{ $transaksi->penyewa->nama_penyewa }}</h3>
                <div class="space-y-2">
                    @forelse ($relatedTransaksis as $rel)
                        <a href="{{ route('drilldown.transaksi', array_merge(['transaksi' => $rel->id], $filterParams)) }}"
                           class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-[#1A1A20] border border-zinc-200/70 dark:border-[#24242C] hover:border-[#E5192E] transition">
                            <div>
                                <div class="font-mono text-xs font-bold text-zinc-900 dark:text-white">{{ $rel->no_invoice ?: '#' . $rel->id }}</div>
                                <div class="text-[11px] text-zinc-400">{{ $rel->tanggal_start?->format('Y-m-d') }} • {{ $rel->durasi_hari }} hr</div>
                            </div>
                            <div class="font-mono text-xs font-bold text-[#E5192E]">Rp {{ number_format($rel->total_harga, 0, ',', '.') }}</div>
                        </a>
                    @empty
                        <p class="text-xs text-zinc-400">Ini merupakan satu-satunya transaksi penyewa ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
