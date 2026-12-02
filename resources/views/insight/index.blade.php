@extends('layouts.app')

@section('title', 'Insight & Analisis Bisnis')
@section('page_title', 'Insight Analitik & Asisten AI Hybrid')

@php
    $filterParams = ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori];
    $s = $analytics['summary'];
    $seg = $analytics['segment_comparison'];
@endphp

@section('content')
<div x-data="insightPageApp()" class="space-y-6">

    <!-- Filter Bar Periode & Segmen -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-4">
        <form method="GET" action="{{ route('insight.index') }}" class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div>
                    <div class="text-sm font-bold text-zinc-900 dark:text-white">Mesin Insight Analitik PT DID Grup Indonesia</div>
                    <div class="text-xs text-zinc-400">Kombinasi Rule-Based Analytics (100% Akurat dari Database) + Opsional Asisten AI Google Gemini</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <input type="date" name="start_date" value="{{ $startDate }}"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 outline-none">
                <span class="text-xs text-zinc-400">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}"
                       class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-mono text-zinc-800 dark:text-zinc-200 outline-none">
                <select name="kategori"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] text-xs font-medium text-zinc-800 dark:text-zinc-200 outline-none">
                    <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua Segmen</option>
                    <option value="Perorangan" {{ $kategori === 'Perorangan' ? 'selected' : '' }}>Perorangan (B2C)</option>
                    <option value="Perusahaan / Instansi / Agen" {{ $kategori === 'Perusahaan / Instansi / Agen' ? 'selected' : '' }}>Perusahaan / Instansi / Agen (B2B)</option>
                </select>
                <button type="submit"
                        class="px-4 py-1.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition">
                    Analisis Ulang
                </button>
            </div>
        </form>
    </div>

    <!-- 4 Kartu KPI Insight Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Konsentrasi Pareto Top 5</div>
            <div class="text-xs text-zinc-400 mt-0.5">Porsi omzet 5 penyewa Tier 1</div>
            <div class="mt-5 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ $s['pareto_top5_pct'] }}%</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Top 20: {{ $s['pareto_top20_pct'] }}%</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">VIP Berisiko Churn</div>
            <div class="text-xs text-zinc-400 mt-0.5">Penyewa bernilai tinggi jeda &ge; 30 hari</div>
            <div class="mt-5 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold font-mono text-[#E5192E] tabular-nums">{{ count($analytics['churn_risks']) }}</span>
                <span class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-500 text-[11px] font-bold">Perlu Follow-Up</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Peluang Upselling Armada</div>
            <div class="text-xs text-zinc-400 mt-0.5">Durasi tinggi namun indeks C5 rendah</div>
            <div class="mt-5 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ count($analytics['upsell_opportunities']) }}</span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Target Upgrade</span>
            </div>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Rata-Rata Utilisasi Armada</div>
            <div class="text-xs text-zinc-400 mt-0.5">Okupansi 13 unit sepanjang periode</div>
            <div class="mt-5 flex items-baseline gap-2.5">
                <span class="text-3xl font-bold font-mono text-zinc-900 dark:text-white tabular-nums">{{ $s['avg_utilisasi'] }}%</span>
                <span class="px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-[#22222A] text-zinc-500 text-[11px] font-bold">{{ $analytics['period']['total_days'] }} Hr</span>
            </div>
        </div>
    </div>

    <!-- ==========================================
         RINGKASAN TEMUAN OTOMATIS (RULE-BASED ENGINE)
         ========================================== -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($analytics['highlights'] as $h)
            <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold
                            {{ $h['tone'] === 'crimson' ? 'bg-[#E5192E]/15 text-[#E5192E]' :
                               ($h['tone'] === 'amber' ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' :
                               ($h['tone'] === 'emerald' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' :
                               'bg-blue-500/15 text-blue-500')) }}">
                            {{ $h['tag'] }}
                        </span>
                        <span class="text-[11px] text-zinc-400 font-mono">Otomatis dari DB</span>
                    </div>
                    <h3 class="text-sm font-bold text-zinc-900 dark:text-white">{{ $h['judul'] }}</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 leading-relaxed">{{ $h['deskripsi'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <!-- ==========================================
         PANEL ASISTEN AI HYBRID (GOOGLE GEMINI API GRATIS + FALLBACK LOKAL)
         ========================================== -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-base font-bold text-zinc-900 dark:text-white">Asisten AI Strategi Armada (Hybrid Gemini)</h2>
                    @if ($geminiConfigured)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[11px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Gemini API Aktif ({{ $geminiModel }})
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20 text-[11px] font-bold">
                            Mode Analitik Lokal (GEMINI_API_KEY Opsional)
                        </span>
                    @endif
                </div>
                <p class="text-xs text-zinc-400 mt-1">
                    Ajukan pertanyaan bisnis atau klik prompt cepat di bawah untuk menghasilkan narasi rekomendasi berbasis data riil PT DID Grup Indonesia.
                </p>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <!-- Tombol Prompt Cepat -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-zinc-400 mr-1">Prompt Cepat:</span>
                <button type="button" @click="askPrompt('Buatkan ringkasan eksekutif performa rental PT DID Grup Indonesia untuk presentasi manajemen.')"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                    Ringkasan Eksekutif Manajemen
                </button>
                <button type="button" @click="askPrompt('Siapa 3 pelanggan VIP dengan risiko churn tertinggi dan bagaimana langkah follow-up yang paling tepat?')"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                    Prioritas Follow-Up Risiko Churn
                </button>
                <button type="button" @click="askPrompt('Berikan strategi alokasi 13 unit armada saat peak season agar omzet dan kepuasan pelanggan VIP maksimal.')"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                    Strategi Alokasi Peak Season
                </button>
                <button type="button" @click="askPrompt('Bandingkan potensi segmen Perusahaan/B2B vs Perorangan/B2C serta rekomendasi peluang upselling kelas armada.')"
                        class="px-3 py-1.5 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] hover:border-[#E5192E] text-xs font-medium text-zinc-700 dark:text-zinc-200 transition">
                    Analisis B2B vs B2C & Upselling
                </button>
            </div>

            <!-- Form Input Tanya AI -->
            <form @submit.prevent="submitQuestion()" class="flex flex-col sm:flex-row gap-2.5">
                <input type="text" x-model="question" required
                       placeholder="Tulis pertanyaan Anda tentang data penyewa, omzet, atau rekomendasi kebijakan armada..."
                       class="flex-1 rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-4 py-2.5 text-sm text-zinc-900 dark:text-white focus:border-[#E5192E] outline-none">
                <button type="submit" :disabled="loading"
                        class="px-6 py-2.5 rounded-xl bg-[#E5192E] hover:bg-[#c91427] disabled:opacity-50 text-white text-xs font-bold transition shadow-md shadow-[#E5192E]/25 shrink-0">
                    <span x-show="!loading">Tanya Asisten AI</span>
                    <span x-show="loading" x-cloak>Menganalisis...</span>
                </button>
            </form>

            <!-- Area Output Jawaban AI -->
            <div x-show="answer || loading" x-cloak class="rounded-2xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200 dark:border-[#26262E] p-5 space-y-3">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-[#E5192E]" x-text="responseMeta || 'Memproses data PT DID Grup...'"></span>
                    <button type="button" @click="answer = ''; notice = ''" class="text-zinc-400 hover:text-zinc-900 dark:hover:text-white">Bersihkan</button>
                </div>

                <div x-show="loading" class="text-xs text-zinc-400 animate-pulse">
                    Sedang menyusun analisis berdasarkan data transaksi dan hasil perankingan AHP-TOPSIS...
                </div>

                <div x-show="!loading && answer" class="text-sm text-zinc-800 dark:text-zinc-200 whitespace-pre-line leading-relaxed font-sans" x-text="answer"></div>

                <div x-show="!loading && notice" class="pt-3 border-t border-zinc-200 dark:border-[#26262E] text-[11px] text-amber-600 dark:text-amber-400" x-text="notice"></div>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB DETAIL ANALITIK (CHURN RISK, UPSELLING, UTILISASI ARMADA, B2B vs B2C)
         ========================================== -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-4 border-b border-zinc-200/70 dark:border-[#222227] flex flex-wrap items-center gap-2">
            <button type="button" @click="activeTab = 'churn'"
                    :class="activeTab === 'churn' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Risiko Churn VIP ({{ count($analytics['churn_risks']) }})
            </button>
            <button type="button" @click="activeTab = 'upsell'"
                    :class="activeTab === 'upsell' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Peluang Upselling ({{ count($analytics['upsell_opportunities']) }})
            </button>
            <button type="button" @click="activeTab = 'armada'"
                    :class="activeTab === 'armada' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Utilisasi 13 Unit Armada
            </button>
            <button type="button" @click="activeTab = 'segmen'"
                    :class="activeTab === 'segmen' ? 'bg-[#E5192E] text-white' : 'bg-zinc-100 dark:bg-[#1A1A1F] text-zinc-500'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Segmen B2B vs B2C & Tren MoM
            </button>
        </div>

        <!-- TAB 1: RISIKO CHURN -->
        <div x-show="activeTab === 'churn'" class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5 text-center">Rank</th>
                        <th class="py-3.5 px-5">Penyewa</th>
                        <th class="py-3.5 px-5 text-right">Omzet</th>
                        <th class="py-3.5 px-4 text-center">Jeda (C4)</th>
                        <th class="py-3.5 px-4 text-center">Tingkat Risiko</th>
                        <th class="py-3.5 px-5">Rekomendasi Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @forelse ($analytics['churn_risks'] as $c)
                        <tr onclick="window.location='{{ route('drilldown.penyewa', array_merge(['penyewa' => $c['penyewa_id']], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3.5 px-5 text-center font-mono text-xs font-bold text-zinc-700 dark:text-zinc-200">#{{ $c['rank'] }}</td>
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">
                                    <span class="font-mono text-xs text-[#E5192E] mr-1">{{ $c['kode_alternatif'] }}</span>
                                    {{ $c['nama_penyewa'] }}
                                </div>
                                <div class="text-[11px] text-zinc-400">Order terakhir: {{ $c['tgl_order_terakhir'] }} ({{ $c['frekuensi'] }}x sewa)</div>
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums whitespace-nowrap">
                                Rp {{ number_format($c['omzet'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs font-bold text-rose-500">{{ $c['recency'] }} hr</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold {{ $c['severity'] === 'Tinggi' ? 'bg-rose-500/15 text-rose-500' : 'bg-amber-500/15 text-amber-500' }}">
                                    {{ $c['severity'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-xs text-zinc-500 dark:text-zinc-400">{{ $c['rekomendasi'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-zinc-400">Tidak ditemukan pelanggan VIP dengan risiko churn pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 2: PELUANG UPSELLING -->
        <div x-show="activeTab === 'upsell'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5 text-center">Rank</th>
                        <th class="py-3.5 px-5">Penyewa</th>
                        <th class="py-3.5 px-4 text-center">Durasi (C2)</th>
                        <th class="py-3.5 px-4 text-center">Indeks C5</th>
                        <th class="py-3.5 px-5 text-right">Tarif Rata-rata/Hr</th>
                        <th class="py-3.5 px-5">Target Upgrade Armada</th>
                        <th class="py-3.5 px-5 text-right">Estimasi Tambahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @forelse ($analytics['upsell_opportunities'] as $u)
                        <tr onclick="window.location='{{ route('drilldown.penyewa', array_merge(['penyewa' => $u['penyewa_id']], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3.5 px-5 text-center font-mono text-xs font-bold">#{{ $u['rank'] }}</td>
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">
                                    <span class="font-mono text-xs text-[#E5192E] mr-1">{{ $u['kode_alternatif'] }}</span>
                                    {{ $u['nama_penyewa'] }}
                                </div>
                                <div class="text-[11px] text-zinc-400">{{ $u['kategori_penyewa'] }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs font-bold text-zinc-800 dark:text-zinc-200">{{ $u['durasi'] }} hr</td>
                            <td class="py-3.5 px-4 text-center font-mono text-xs font-bold text-amber-500">{{ number_format($u['indeks_c5'], 2) }}</td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs text-zinc-500 tabular-nums">Rp {{ number_format($u['avg_tarif_harian'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-5">
                                <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xs font-bold">
                                    {{ $u['target_upgrade'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-5 text-right font-mono text-xs font-bold text-emerald-500 tabular-nums">
                                +Rp {{ number_format($u['potensi_tambahan'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-zinc-400">Tidak ada kandidat upselling pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TAB 3: UTILISASI 13 UNIT ARMADA -->
        <div x-show="activeTab === 'armada'" x-cloak class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">Unit Armada</th>
                        <th class="py-3.5 px-5">Kelas</th>
                        <th class="py-3.5 px-4 text-center">Order</th>
                        <th class="py-3.5 px-4 text-center">Hari Terpakai</th>
                        <th class="py-3.5 px-5">Tingkat Utilisasi</th>
                        <th class="py-3.5 px-5 text-right">Omzet Unit</th>
                        <th class="py-3.5 px-5 text-center">Status Performa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($analytics['unit_stats'] as $u)
                        <tr onclick="window.location='{{ route('drilldown.unit', array_merge(['kendaraan' => $u['id']], $filterParams)) }}'"
                            class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition group">
                            <td class="py-3 px-5 font-mono text-xs font-bold text-zinc-900 dark:text-white group-hover:text-[#E5192E]">{{ $u['unit_clean'] }}</td>
                            <td class="py-3 px-5 text-xs text-zinc-400">{{ $u['kelas_armada'] }} (Skor {{ $u['skor_unit'] }})</td>
                            <td class="py-3 px-4 text-center font-mono text-xs">{{ $u['total_order'] }}x</td>
                            <td class="py-3 px-4 text-center font-mono text-xs">{{ $u['total_hari'] }} hr</td>
                            <td class="py-3 px-5 w-48">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-1.5 rounded-full bg-zinc-100 dark:bg-[#22222A] overflow-hidden">
                                        <div class="h-full rounded-full {{ $u['utilisasi_pct'] >= $s['avg_utilisasi'] ? 'bg-emerald-500' : 'bg-[#E5192E]' }}"
                                             style="width: {{ min(100, $u['utilisasi_pct']) }}%"></div>
                                    </div>
                                    <span class="font-mono text-xs font-bold w-11 text-right">{{ $u['utilisasi_pct'] }}%</span>
                                </div>
                            </td>
                            <td class="py-3 px-5 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                Rp {{ number_format($u['total_omzet'], 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-5 text-center">
                                @if ($u['utilisasi_pct'] >= $s['avg_utilisasi'])
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[11px] font-bold">Optimal</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-500 text-[11px] font-bold">Di Bawah Rata-rata</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- TAB 4: PERBANDINGAN SEGMEN B2B vs B2C & PERTUMBUHAN BULANAN -->
        <div x-show="activeTab === 'segmen'" x-cloak class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-5 rounded-2xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200 dark:border-[#26262E]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-zinc-400">Segmen B2B (Perusahaan / Instansi / Agen)</span>
                        <span class="font-mono text-xs font-bold text-[#E5192E]">{{ $seg['b2b']['share_pct'] }}% Omzet</span>
                    </div>
                    <div class="mt-3 text-2xl font-bold font-mono text-zinc-900 dark:text-white">
                        Rp {{ number_format($seg['b2b']['omzet'], 0, ',', '.') }}
                    </div>
                    <div class="mt-1 text-xs text-zinc-400">
                        {{ $seg['b2b']['count'] }} penyewa • Rata-rata <strong>Rp {{ number_format($seg['b2b']['avg_omzet'], 0, ',', '.') }}</strong> / penyewa
                    </div>
                </div>

                <div class="p-5 rounded-2xl bg-zinc-50 dark:bg-[#18181D] border border-zinc-200 dark:border-[#26262E]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-zinc-400">Segmen B2C (Perorangan)</span>
                        <span class="font-mono text-xs font-bold text-emerald-500">{{ $seg['b2c']['share_pct'] }}% Omzet</span>
                    </div>
                    <div class="mt-3 text-2xl font-bold font-mono text-zinc-900 dark:text-white">
                        Rp {{ number_format($seg['b2c']['omzet'], 0, ',', '.') }}
                    </div>
                    <div class="mt-1 text-xs text-zinc-400">
                        {{ $seg['b2c']['count'] }} penyewa • Rata-rata <strong>Rp {{ number_format($seg['b2c']['avg_omzet'], 0, ',', '.') }}</strong> / penyewa
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                            <th class="py-3 px-4">Periode Bulan</th>
                            <th class="py-3 px-4 text-center">Order</th>
                            <th class="py-3 px-4 text-center">Durasi Sewa</th>
                            <th class="py-3 px-4 text-right">Omzet Bulanan</th>
                            <th class="py-3 px-4 text-right">Pertumbuhan (MoM)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26]">
                        @foreach ($analytics['monthly_insights'] as $m)
                            <tr onclick="window.location='{{ route('drilldown.bulan', array_merge(['periode' => $m['periode']], $filterParams)) }}'"
                                class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                                <td class="py-3 px-4 font-mono text-xs font-bold text-zinc-900 dark:text-white">{{ $m['periode'] }}</td>
                                <td class="py-3 px-4 text-center font-mono text-xs">{{ $m['orders'] }}x</td>
                                <td class="py-3 px-4 text-center font-mono text-xs">{{ $m['durasi'] }} hr</td>
                                <td class="py-3 px-4 text-right font-mono text-xs font-bold text-zinc-900 dark:text-white tabular-nums">
                                    Rp {{ number_format($m['omzet'], 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs font-bold">
                                    @if ($m['mom_pct'] === null)
                                        <span class="text-zinc-400">Baseline</span>
                                    @elseif ($m['mom_pct'] >= 0)
                                        <span class="text-emerald-500">+{{ $m['mom_pct'] }}%</span>
                                    @else
                                        <span class="text-rose-500">{{ $m['mom_pct'] }}%</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    function insightPageApp() {
        return {
            activeTab: 'churn',
            question: '',
            answer: '',
            notice: '',
            responseMeta: '',
            loading: false,

            askPrompt(text) {
                this.question = text;
                this.submitQuestion();
            },

            async submitQuestion() {
                if (!this.question.trim() || this.loading) return;

                this.loading = true;
                this.answer = '';
                this.notice = '';
                this.responseMeta = 'Sedang menganalisis data...';

                try {
                    const res = await fetch('{{ route('insight.ask-ai') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            question: this.question,
                            start_date: '{{ $startDate }}',
                            end_date: '{{ $endDate }}',
                            kategori: '{{ $kategori }}'
                        })
                    });

                    const data = await res.json();
                    this.answer = data.answer || 'Tidak ada jawaban yang dikembalikan.';
                    this.notice = data.notice || '';
                    this.responseMeta = data.mode === 'gemini_live'
                        ? 'Dijawab oleh Google Gemini (' + data.model + ')'
                        : 'Dijawab oleh Mesin Analitik Lokal (' + (data.model || 'Rule-Based') + ')';
                } catch (err) {
                    this.answer = 'Terjadi kendala jaringan saat memproses pertanyaan.';
                    this.responseMeta = 'Error';
                } finally {
                    this.loading = false;
                }
            }
        };
    }
</script>
@endpush
