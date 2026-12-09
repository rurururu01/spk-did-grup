@extends('layouts.app')

@section('title', 'Dashboard Pemeringkatan Penyewa Loyal')
@section('page_title', 'Pemeringkatan Penyewa Loyal & Pemberian Reward')

@php
    $filterParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori];
    $topKriteria = null;
    $topKriteriaWeight = -1;
    foreach ($ahp['kriterias'] as $kItem) {
        $wVal = (float) ($ahp['weights'][$kItem->kode] ?? $kItem->bobot_ahp);
        if ($wVal > $topKriteriaWeight) {
            $topKriteriaWeight = $wVal;
            $topKriteria = $kItem;
        }
    }
    $bestAlt = $top5[0] ?? null;
@endphp

@section('content')
    <!-- Filter Bar -->
    <div x-data="{
            startDate: '{{ $startDate }}',
            endDate: '{{ $endDate }}',
            setPreset(start, end) {
                this.startDate = start;
                this.endDate = end;
                this.$nextTick(() => this.$refs.filterForm.submit());
            }
         }"
         class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4 shadow-xs">
        <form x-ref="filterForm" method="GET" action="{{ route('dashboard') }}"
              class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">

            <!-- Preset Cepat -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-zinc-400 mr-1">Periode Evaluasi:</span>
                <button type="button" @click="setPreset('2026-04-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition border {{ $startDate === '2026-04-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E] shadow-sm shadow-[#E5192E]/25' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830] hover:border-[#E5192E]' }}">
                    6 Bulan (Apr–Sep 2026)
                </button>
                <button type="button" @click="setPreset('2026-07-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition border {{ $startDate === '2026-07-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E] shadow-sm shadow-[#E5192E]/25' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830] hover:border-[#E5192E]' }}">
                    Triwulan III (Jul–Sep)
                </button>
                <button type="button" @click="setPreset('2026-09-01', '2026-09-30')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition border {{ $startDate === '2026-09-01' && $endDate === '2026-09-30' ? 'bg-[#E5192E] text-white border-[#E5192E] shadow-sm shadow-[#E5192E]/25' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-600 dark:text-zinc-300 border-zinc-200 dark:border-[#282830] hover:border-[#E5192E]' }}">
                    September 2026
                </button>
            </div>

            <!-- Input Rentang Tanggal & Segmen -->
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="start_date" x-model="startDate"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 focus:border-[#E5192E] outline-none">
                <span class="text-xs text-zinc-400">s/d</span>
                <input type="date" name="end_date" x-model="endDate"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 focus:border-[#E5192E] outline-none">

                <select name="kategori"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-medium text-zinc-800 dark:text-zinc-200 focus:border-[#E5192E] outline-none">
                    <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua Segmen</option>
                    <option value="Perorangan" {{ $kategori === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)</option>
                    <option value="Perusahaan / Instansi / Agen" {{ $kategori === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                </select>

                <button type="submit"
                        class="px-4 py-1.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-semibold transition shadow-sm shadow-[#E5192E]/25">
                    Terapkan
                </button>
                @if ($startDate !== '2026-04-01' || $endDate !== '2026-09-30' || $kategori !== 'Semua')
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500 dark:text-zinc-400 text-xs font-medium hover:text-zinc-900 dark:hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- ==========================================
         4 KARTU KPI INTERAKTIF (KLIK -> DRILL-DOWN LEVEL 2)
         ========================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- KPI 1: Total Armada Aktif -> Drill-down Kelas & 13 Unit -->
        <a href="{{ route('drilldown.kelas', array_merge(['kelas' => 'all'], $filterParams)) }}"
           class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] dark:hover:border-[#E5192E] p-5 flex flex-col justify-between transition">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Armada Operasional</div>
                    <div class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">Total unit kendaraan siap sewa</div>
                </div>
                <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-[#E5192E] transition">Detail &rarr;</span>
            </div>
            <div class="mt-6 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white tabular-nums">
                    {{ $totalArmadaAktif }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                    100% Aktif
                </span>
                <span class="text-xs text-zinc-400 ml-auto">4 Kelas Unit</span>
            </div>
        </a>

        <!-- KPI 2: 50 Alternatif Utama dari 99 Penyewa Unik -> Drill-down Semua Tier -->
        <a href="{{ route('drilldown.tier', array_merge(['tier' => 'all'], $filterParams)) }}"
           class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] dark:hover:border-[#E5192E] p-5 flex flex-col justify-between transition">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Alternatif Evaluasi</div>
                    <div class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">Disaring dari {{ $totalPenyewaUnik }} penyewa unik bersih</div>
                </div>
                <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-[#E5192E] transition">Detail &rarr;</span>
            </div>
            <div class="mt-6 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white tabular-nums">
                    {{ $totalAlternatifUtama }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                    {{ $tierCounts['tier1'] + $tierCounts['tier2'] }} Reward
                </span>
                <span class="text-xs text-zinc-400 ml-auto truncate max-w-[110px]">{{ $kategori }}</span>
            </div>
        </a>

        <!-- KPI 3: Volume Transaksi & Hari Sewa -> Drill-down Bulanan -->
        <a href="{{ route('drilldown.bulan', array_merge(['periode' => 'all'], $filterParams)) }}"
           class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] dark:hover:border-[#E5192E] p-5 flex flex-col justify-between transition">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Volume Order & Durasi</div>
                    <div class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">Akumulasi kontrak & hari pemakaian</div>
                </div>
                <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-[#E5192E] transition">Detail &rarr;</span>
            </div>
            <div class="mt-6 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white tabular-nums">
                    {{ number_format($totalOrder, 0, ',', '.') }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                    {{ number_format($totalHari, 0, ',', '.') }} Hari
                </span>
                <span class="text-xs text-zinc-400 ml-auto">Transaksi</span>
            </div>
        </a>

        <!-- KPI 4: Total Pendapatan -> Drill-down Bulanan / Insight -->
        <a href="{{ route('drilldown.bulan', array_merge(['periode' => 'all'], $filterParams)) }}"
           class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] dark:hover:border-[#E5192E] p-5 flex flex-col justify-between transition">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Total Pendapatan Sewa</div>
                    <div class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
                </div>
                <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-[#E5192E] transition">Detail &rarr;</span>
            </div>
            <div class="mt-6 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold tracking-tight text-zinc-900 dark:text-white tabular-nums">
                    Rp {{ number_format($totalOmzet / 1000000, 1, ',', '.') }}M
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                    CR {{ number_format($ahp['cr'], 4) }}
                </span>
            </div>
        </a>
    </div>

    <!-- ==========================================
         RINGKASAN STATUS MODEL SPK AHP-TOPSIS (SUBBAB 5.5)
         (Jumlah Kriteria, Status & Nilai CR, Kriteria Tertinggi, Alternatif Terbaik)
         ========================================== -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] px-4 py-3.5 flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Jumlah Kriteria SPK</div>
                <div class="text-sm font-bold text-zinc-900 dark:text-white mt-0.5">{{ $ahp['n'] }} Kriteria Aktif</div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">100% Benefit</span>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] px-4 py-3.5 flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Status Konsistensi AHP</div>
                <div class="text-sm font-bold font-mono text-zinc-900 dark:text-white mt-0.5">CR = {{ number_format($ahp['cr'], 4) }} (&le; 0,10)</div>
            </div>
            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $ahp['is_consistent'] ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-500' }}">
                {{ $ahp['is_consistent'] ? 'KONSISTEN' : 'TIDAK KONSISTEN' }}
            </span>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] px-4 py-3.5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Kriteria Bobot Tertinggi</div>
                <div class="text-sm font-bold text-zinc-900 dark:text-white mt-0.5 truncate">
                    {{ $topKriteria ? $topKriteria->kode . ' — ' . $topKriteria->nama_kriteria : '-' }}
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E]/15 text-[#E5192E] font-mono text-[11px] font-bold shrink-0">
                {{ $topKriteria ? number_format($topKriteriaWeight * 100, 2) . '%' : '-' }}
            </span>
        </div>

        <a href="{{ $bestAlt ? route('drilldown.penyewa', array_merge(['penyewa' => $bestAlt['penyewa_id']], $filterParams)) : route('topsis.index') }}"
           class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] px-4 py-3.5 flex items-center justify-between gap-3 transition">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Alternatif Terbaik (Rank #1)</div>
                <div class="text-sm font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E] mt-0.5 truncate transition">
                    {{ $bestAlt ? $bestAlt['kode_alternatif'] . ' — ' . $bestAlt['nama_penyewa'] : '-' }}
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-[#E5192E] text-white font-mono text-[11px] font-bold shrink-0">
                {{ $bestAlt ? 'Vi ' . number_format($bestAlt['v_i'], 4) : '-' }}
            </span>
        </a>
    </div>

    <!-- ==========================================
         BENTO GRID TENGAH
         ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- Kolom Kiri (8 Kolom): Line Chart Utama + 2 Grafik Bawah -->
        <div class="lg:col-span-8 space-y-5">

            <!-- 1. Grafik Utama: Tren Aktivitas Pendapatan Bulanan (Klik titik bulan -> Drill-down Bulan) -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                    <div>
                        <h2 class="text-base font-bold text-zinc-900 dark:text-white">Tren Aktivitas Pendapatan Armada</h2>
                        <p class="text-xs text-zinc-400 dark:text-zinc-500">Klik titik bulan pada grafik untuk melihat rincian penyewa dan invoice bulan tersebut</p>
                    </div>
                    <a href="{{ route('drilldown.bulan', array_merge(['periode' => 'all'], $filterParams)) }}"
                       class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1C1C22] border border-zinc-200 dark:border-[#2A2A32] hover:border-[#E5192E] text-xs font-medium text-zinc-600 dark:text-zinc-300 transition">
                        <span class="w-2 h-2 rounded-full bg-[#E5192E]"></span>
                        <span>Rincian Bulanan &rarr;</span>
                    </a>
                </div>

                <div class="relative h-72 w-full">
                    <canvas id="monthlyOmzetChart" class="cursor-pointer"></canvas>
                </div>
            </div>

            <!-- Baris Bawah Kiri: 2 Kartu Berdampingan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- 2A. Komposisi Bobot Kriteria AHP -->
                <a href="{{ auth()->user()?->canManageData() ? route('ahp.index') : route('topsis.index', $filterParams) }}"
                   class="group bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] hover:border-[#E5192E] p-6 flex flex-col justify-between transition">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E] transition">Komposisi Bobot AHP</h3>
                            <p class="text-xs text-zinc-400 dark:text-zinc-500">Distribusi bobot prioritas kriteria</p>
                        </div>
                        <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-[#E5192E]">Detail &rarr;</span>
                    </div>

                    <div class="my-4 grid grid-cols-12 items-center gap-4">
                        <div class="col-span-6 relative h-44 flex items-center justify-center">
                            <canvas id="ahpDonutChart"></canvas>
                        </div>
                        <div class="col-span-6 space-y-2.5 text-xs">
                            @php
                                $crimsonDots = ['bg-[#E5192E]', 'bg-[#F43F5E]', 'bg-[#FB7185]', 'bg-[#FDA4AF]', 'bg-zinc-500'];
                            @endphp
                            @foreach ($ahp['kriterias'] as $idx => $k)
                                @php
                                    $wPct = round(($ahp['weights'][$k->kode] ?? $k->bobot_ahp) * 100, 1);
                                @endphp
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $crimsonDots[$idx] ?? 'bg-zinc-400' }}"></span>
                                        <span class="text-zinc-600 dark:text-zinc-300 truncate">{{ $k->kode }} {{ explode(' ', $k->nama_kriteria)[0] }}</span>
                                    </div>
                                    <span class="font-mono font-bold text-zinc-900 dark:text-white tabular-nums">{{ $wPct }}%</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </a>

                <!-- 2B. Top Penyewa Performer (Klik Bar -> Profil Penyewa Level 3) -->
                <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6 flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-zinc-900 dark:text-white">Top Penyewa Performer</h3>
                            <p class="text-xs text-zinc-400 dark:text-zinc-500">Klik batang penyewa untuk membuka profil & riwayatnya</p>
                        </div>
                        <a href="{{ route('drilldown.tier', array_merge(['tier' => 'tier1'], $filterParams)) }}"
                           class="text-[11px] font-semibold text-zinc-400 hover:text-[#E5192E]">VIP &rarr;</a>
                    </div>

                    <div class="relative h-44 w-full mt-4">
                        <canvas id="top10TopsisChart" class="cursor-pointer"></canvas>
                    </div>
                </div>

            </div>
        </div>

        <!-- Kolom Kanan (4 Kolom): Distribusi Kelas Armada + Rekomendasi Alokasi -->
        <div class="lg:col-span-4 space-y-5">

            <!-- 3A. Distribusi Kelas Armada (Klik Kelas -> Level 2 Daftar Unit -> Level 3 Detail Unit -> Level 4 Invoice) -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6">
                <div class="flex items-start justify-between gap-2 mb-5">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900 dark:text-white">Distribusi Kelas Armada</h3>
                        <p class="text-xs text-zinc-400 dark:text-zinc-500">Klik kelas armada untuk melihat daftar unitnya</p>
                    </div>
                    <a href="{{ route('drilldown.kelas', array_merge(['kelas' => 'all'], $filterParams)) }}"
                       class="text-[11px] font-semibold text-zinc-400 hover:text-[#E5192E]">Semua &rarr;</a>
                </div>

                <div class="space-y-3">
                    @foreach ($armadaPerKelas as $idx => $kelas)
                        @php
                            $pctUnit = $totalArmadaAktif > 0 ? round(($kelas->total / $totalArmadaAktif) * 100) : 0;
                        @endphp
                        <a href="{{ route('drilldown.kelas', array_merge(['kelas' => $kelas->kelas_armada], $filterParams)) }}"
                           class="block p-2.5 -mx-2.5 rounded-xl hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-zinc-700 dark:text-zinc-200 group-hover:text-[#E5192E] transition">
                                    {{ $kelas->kelas_armada }}
                                    <span class="text-zinc-400 text-[11px]">(Skor {{ $kelas->skor_unit }})</span>
                                </span>
                                <span class="font-mono font-bold text-zinc-900 dark:text-white tabular-nums">{{ $kelas->total }} Unit &rarr;</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-zinc-100 dark:bg-[#222228] overflow-hidden">
                                <div class="h-full rounded-full {{ $idx === 0 ? 'bg-[#E5192E]' : ($idx === 1 ? 'bg-rose-500' : 'bg-zinc-500') }}"
                                     style="width: {{ max(15, $pctUnit) }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- 3B. Kebijakan Reward & Penawaran Kontrak (Klik Tier -> Level 2 Daftar Penyewa Tier) -->
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-zinc-900 dark:text-white">Skema Reward & Kontrak</h3>
                        <a href="{{ route('insight.index', $filterParams) }}"
                           class="px-2.5 py-0.5 rounded-full bg-[#E5192E]/10 text-[#E5192E] text-[11px] font-semibold hover:bg-[#E5192E]/20 transition">
                            Buka Insight
                        </a>
                    </div>

                    <div class="space-y-2">
                        <!-- Tier 1 -->
                        <a href="{{ route('drilldown.tier', array_merge(['tier' => 'tier1'], $filterParams)) }}"
                           class="flex items-start gap-3.5 p-2.5 -mx-2.5 rounded-xl hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <div class="w-8 h-8 rounded-full bg-[#E5192E]/15 text-[#E5192E] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Potongan Rp100.000/hr + Kontrak</span>
                                    <span class="text-xs text-zinc-400 group-hover:text-[#E5192E]">&rarr;</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-zinc-400">
                                    <span>Rank #1–#5 (Maks 2 Order)</span>
                                    <span>•</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-300 font-medium">
                                        {{ $tierCounts['tier1'] }} VIP Utama
                                    </span>
                                </div>
                            </div>
                        </a>

                        <!-- Tier 2 -->
                        <a href="{{ route('drilldown.tier', array_merge(['tier' => 'tier2'], $filterParams)) }}"
                           class="flex items-start gap-3.5 p-2.5 -mx-2.5 rounded-xl hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <div class="w-8 h-8 rounded-full bg-blue-500/15 text-blue-500 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Potongan Rp50.000/hr (Maks 2 Order)</span>
                                    <span class="text-xs text-zinc-400 group-hover:text-[#E5192E]">&rarr;</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-zinc-400">
                                    <span>Rank #6–#15</span>
                                    <span>•</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-300 font-medium">
                                        {{ $tierCounts['tier2'] }} Penyewa Loyal
                                    </span>
                                </div>
                            </div>
                        </a>

                        <!-- Tier 3 -->
                        <a href="{{ route('drilldown.tier', array_merge(['tier' => 'tier3'], $filterParams)) }}"
                           class="flex items-start gap-3.5 p-2.5 -mx-2.5 rounded-xl hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <div class="w-8 h-8 rounded-full bg-emerald-500/15 text-emerald-500 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-[#E5192E] transition">Tarif Standar Normal</span>
                                    <span class="text-xs text-zinc-400 group-hover:text-[#E5192E]">&rarr;</span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-zinc-400">
                                    <span>Rank #16–#50</span>
                                    <span>•</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-300 font-medium">
                                        {{ $tierCounts['tier3'] }} Reguler
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <a href="{{ route('topsis.index', $filterParams) }}"
                   class="mt-5 block w-full py-2.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-center text-xs font-bold transition shadow-lg shadow-[#E5192E]/25">
                    Lihat Seluruh 50 Perankingan TOPSIS
                </a>
            </div>

        </div>
    </div>

    <!-- ==========================================
         TABEL RINGKASAN TOP 5 PENYEWA PRIORITAS (KLIK BARIS -> LEVEL 3 PROFIL PENYEWA)
         ========================================== -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Top 5 Penyewa Loyal — Penerima Reward Tier 1 VIP</h2>
                <p class="text-xs text-zinc-400 dark:text-zinc-500">Berhak atas potongan Rp100.000/hari (maks. 2 order terbaru) & penawaran kontrak jangka panjang — klik baris untuk detail 4 tingkat</p>
            </div>
            <a href="{{ route('drilldown.tier', array_merge(['tier' => 'all'], $filterParams)) }}"
               class="text-xs font-semibold text-[#E5192E] hover:underline">
                Jelajahi Seluruh {{ $totalAlternatifUtama }} Alternatif &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                        <th class="py-3.5 px-5 text-center">Rank</th>
                        <th class="py-3.5 px-5">Alternatif & Nama Penyewa</th>
                        <th class="py-3.5 px-5 text-right">C1 (Omzet)</th>
                        <th class="py-3.5 px-4 text-center">C2 (Durasi)</th>
                        <th class="py-3.5 px-4 text-center">C3 (Frek)</th>
                        <th class="py-3.5 px-4 text-center">C4 (Bln Aktif)</th>
                        <th class="py-3.5 px-4 text-center">C5 (Indeks)</th>
                        <th class="py-3.5 px-5 text-right">Skor Preferensi (V<sub>i</sub>)</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @forelse ($top5 as $row)
                        <tr onclick="window.location='{{ route('drilldown.penyewa', array_merge(['penyewa' => $row['penyewa_id']], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3.5 px-5 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg font-mono text-xs font-bold {{ $row['rank'] === 1 ? 'bg-[#E5192E] text-white shadow-sm shadow-[#E5192E]/30' : 'bg-zinc-100 dark:bg-[#22222A] text-zinc-800 dark:text-zinc-200' }}">
                                    #{{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $row['kode_alternatif'] }}</span>
                                    <span class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E] transition">{{ $row['nama_penyewa'] }}</span>
                                </div>
                                <div class="text-xs text-zinc-400 mt-0.5">{{ $row['kategori_penyewa'] }}</div>
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs font-semibold text-zinc-800 dark:text-zinc-200 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($row['C1'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C2'] }} hr</td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ $row['C3'] }}x</td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs text-emerald-500 font-semibold tabular-nums">{{ $row['C4'] }} bln</td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs text-zinc-600 dark:text-zinc-300 tabular-nums">{{ number_format($row['C5'], 2) }}</td>
                            <td class="py-3.5 px-5 text-right">
                                <div class="inline-flex items-center gap-2.5">
                                    <div class="w-16 h-1.5 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden hidden sm:block">
                                        <div class="h-full bg-[#E5192E] rounded-full" style="width: {{ round($row['v_i'] * 100) }}%"></div>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                        {{ number_format($row['v_i'], 6) }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <a href="{{ route('drilldown.penyewa', array_merge(['penyewa' => $row['penyewa_id']], $filterParams)) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] group-hover:bg-[#E5192E] text-zinc-700 dark:text-zinc-200 group-hover:text-white text-xs font-semibold transition">
                                    <span>Detail</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-zinc-400">Tidak ada data transaksi pada rentang filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const isDark = () => document.documentElement.classList.contains('dark');
        const gridColor = () => isDark() ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.05)';
        const tickColor = () => isDark() ? '#71717a' : '#71717a';

        const filterQuery = new URLSearchParams({
            start_date: '{{ $startDate }}',
            end_date: '{{ $endDate }}',
            kategori: '{{ $kategori }}'
        }).toString();

        // 1. Main Area Line Chart (Klik titik -> Drill-down Bulan)
        const ctxMonthly = document.getElementById('monthlyOmzetChart');
        let monthlyChart = null;
        if (ctxMonthly) {
            const ctx2d = ctxMonthly.getContext('2d');
            const gradRed = ctx2d.createLinearGradient(0, 0, 0, 280);
            gradRed.addColorStop(0, 'rgba(229, 25, 46, 0.34)');
            gradRed.addColorStop(1, 'rgba(229, 25, 46, 0.0)');

            const labelsMonthly = @json($chartMonthlyLabels);
            const periodesMonthly = @json($chartMonthlyPeriodes);
            const dataOmzet = @json($chartMonthlyOmzet);
            const dataOrders = @json($chartMonthlyOrders);

            monthlyChart = new Chart(ctxMonthly, {
                type: 'line',
                data: {
                    labels: labelsMonthly,
                    datasets: [
                        {
                            label: 'Total Omzet (Rp)',
                            data: dataOmzet,
                            borderColor: '#E5192E',
                            backgroundColor: gradRed,
                            borderWidth: 2.5,
                            pointBackgroundColor: '#E5192E',
                            pointBorderColor: '#ffffff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 8,
                            fill: true,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: function (evt, elements) {
                        if (elements && elements.length > 0) {
                            const idx = elements[0].index;
                            const periode = periodesMonthly[idx];
                            if (periode) {
                                window.location.href = '{{ url('/drilldown/bulan') }}/' + encodeURIComponent(periode) + '?' + filterQuery;
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#18181b',
                            borderColor: '#27272a',
                            borderWidth: 1,
                            titleColor: '#a1a1aa',
                            bodyColor: '#ffffff',
                            padding: 12,
                            callbacks: {
                                label: function (ctx) {
                                    const val = ctx.parsed.y || 0;
                                    const ord = dataOrders[ctx.dataIndex] || 0;
                                    return ' Rp ' + val.toLocaleString('id-ID') + ' (' + ord + ' Order) — Klik detail';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: tickColor(),
                                font: { size: 11 },
                                callback: function (val) {
                                    return 'Rp ' + (val / 1000000).toLocaleString('id-ID') + 'M';
                                }
                            },
                            grid: { color: gridColor() }
                        },
                        x: {
                            ticks: { color: tickColor(), font: { size: 11 } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Donut Chart Komposisi Bobot AHP
        const ctxDonut = document.getElementById('ahpDonutChart');
        if (ctxDonut) {
            const ahpWeights = @json(array_values($ahp['weights']));
            const ahpLabels = @json($ahp['kriterias']->pluck('kode'));

            new Chart(ctxDonut, {
                type: 'doughnut',
                data: {
                    labels: ahpLabels,
                    datasets: [{
                        data: ahpWeights,
                        backgroundColor: ['#E5192E', '#F43F5E', '#FB7185', '#FDA4AF', '#52525B'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    return ' Bobot: ' + (ctx.parsed * 100).toFixed(2) + '%';
                                }
                            }
                        }
                    }
                }
            });
        }

        // 3. Vertical Bar Chart Top Penyewa Performer (Klik Bar -> Profil Penyewa Level 3)
        const ctxTop10 = document.getElementById('top10TopsisChart');
        let topChart = null;
        if (ctxTop10) {
            const labelsTop8 = (@json($chartTop10Labels)).slice(0, 8).map(l => l.split(' - ')[0]);
            const fullNamesTop8 = (@json($chartTop10Labels)).slice(0, 8);
            const idsTop8 = (@json($chartTop10Ids)).slice(0, 8);
            const scoresTop8 = (@json($chartTop10Scores)).slice(0, 8);

            const getBarColors = () => scoresTop8.map((_, idx) => idx === 0 ? '#E5192E' : (isDark() ? '#3f3f46' : '#d4d4d8'));

            topChart = new Chart(ctxTop10, {
                type: 'bar',
                data: {
                    labels: labelsTop8,
                    datasets: [{
                        label: 'Skor Preferensi (Vi)',
                        data: scoresTop8,
                        backgroundColor: getBarColors(),
                        borderRadius: 6,
                        barThickness: 12
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    onClick: function (evt, elements) {
                        if (elements && elements.length > 0) {
                            const idx = elements[0].index;
                            const penyewaId = idsTop8[idx];
                            if (penyewaId) {
                                window.location.href = '{{ url('/drilldown/penyewa') }}/' + penyewaId + '?' + filterQuery;
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#18181b',
                            callbacks: {
                                title: function (items) {
                                    return fullNamesTop8[items[0].dataIndex] || '';
                                },
                                label: function (ctx) {
                                    return ' Skor Vi: ' + Number(ctx.parsed.y).toFixed(6) + ' — Klik profil';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 1.0,
                            ticks: { display: false },
                            grid: { color: gridColor() }
                        },
                        x: {
                            ticks: { color: tickColor(), font: { size: 11, weight: '600' } },
                            grid: { display: false }
                        }
                    }
                }
            });

            window.addEventListener('theme-changed', () => {
                if (monthlyChart) {
                    monthlyChart.options.scales.y.grid.color = gridColor();
                    monthlyChart.update();
                }
                if (topChart) {
                    topChart.data.datasets[0].backgroundColor = getBarColors();
                    topChart.options.scales.y.grid.color = gridColor();
                    topChart.update();
                }
            });
        }
    });
</script>
@endpush
