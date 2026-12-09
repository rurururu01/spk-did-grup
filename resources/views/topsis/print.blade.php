<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemeringkatan Penyewa Loyal & Pemberian Reward — PT DID Grup Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-did.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; color: #0f172a; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .print-container { box-shadow: none !important; border: none !important; padding: 0 !important; margin: 0 !important; max-width: 100% !important; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 px-4">

    <!-- Toolbar Cetak -->
    <div class="no-print max-w-5xl mx-auto mb-6 bg-slate-900 text-white rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4 shadow-lg">
        <div>
            <div class="font-bold text-sm">Pratinjau Cetak Laporan Resmi SPK AHP-TOPSIS (100% Benefit)</div>
            <div class="text-xs text-slate-300">Gunakan tombol Cetak / Simpan PDF atau Export Excel (CSV) untuk dokumentasi resmi.</div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('topsis.index', ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori, 'scope' => $scope ?? '50']) }}"
               class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold">
                &larr; Kembali
            </a>
            <a href="{{ route('topsis.export-excel', ['start_date' => $startDate, 'end_date' => $endDate, 'kategori' => $kategori, 'scope' => $scope ?? '50']) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">
                Download Excel (CSV)
            </a>
            <button onclick="window.print()"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Dokumen Laporan Formal -->
    <div class="print-container max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-8 sm:p-10 space-y-6">

        <!-- Kop Surat PT DID GRUP INDONESIA -->
        <div class="border-b-4 border-double border-slate-900 pb-5 flex items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo-did.png') }}" alt="Logo PT DID Grup Indonesia" class="w-16 h-16 object-contain shrink-0">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900 uppercase">PT DID GRUP INDONESIA</h1>
                    <p class="text-xs font-semibold text-slate-600">Layanan Transportasi & Penyewaan Armada Kendaraan (13 Unit Aktif)</p>
                    <p class="text-[11px] text-slate-500">Gunung Anyar Emas XV Blok BB-6, Surabaya, Jawa Timur • didgrupindonesia.com</p>
                </div>
            </div>
            <div class="text-right text-xs text-slate-600 font-mono space-y-0.5">
                <div class="font-bold text-slate-900">DOKUMEN REWARD SPK</div>
                <div>Tanggal Cetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
                <div>Dicetak Oleh: <strong class="text-slate-900">{{ auth()->user()->name ?? 'Sistem' }}</strong> ({{ auth()->user()->jabatan ?? '-' }})</div>
            </div>
        </div>

        <!-- Judul & Parameter Evaluasi -->
        <div class="text-center space-y-1">
            <h2 class="text-base font-extrabold uppercase tracking-wide text-slate-900">
                LAPORAN PEMERINGKATAN PENYEWA LOYAL UNTUK PEMBERIAN REWARD DAN PENAWARAN KONTRAK
            </h2>
            <p class="text-xs text-slate-600">
                Periode Evaluasi Transaksi: <strong>{{ $startDate }}</strong> s/d <strong>{{ $endDate }}</strong> •
                Segmen: <strong>{{ $kategori }}</strong> •
                Total Alternatif: <strong>{{ count($rankings) }} Penyewa</strong> •
                Metode: <strong>AHP & TOPSIS (100% Benefit)</strong>
            </p>
        </div>

        <!-- Ringkasan Bobot Kriteria AHP & Konsistensi -->
        <div class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-800">
                <span>1. Bobot Prioritas Kriteria (Metode AHP — 100% Benefit)</span>
                <span class="font-mono">
                    &lambda;<sub>max</sub> = {{ number_format($ahp['lambda_max'], 6) }} |
                    CI = {{ number_format($ahp['ci'], 6) }} |
                    RI = {{ number_format($ahp['ri'], 2) }} |
                    CR = {{ number_format($ahp['cr'], 6) }} ({{ $ahp['is_consistent'] ? 'KONSISTEN <= 0.10' : 'TIDAK KONSISTEN' }})
                </span>
            </div>
            <table class="w-full border-collapse border border-slate-300 text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 font-bold">
                        @foreach ($kriterias as $k)
                            <th class="border border-slate-300 py-2 px-3 text-center">
                                {{ $k->kode }} — {{ $k->nama_kriteria }} ({{ strtoupper($k->atribut) }})
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr class="font-mono text-center font-bold">
                        @foreach ($kriterias as $k)
                            <td class="border border-slate-300 py-2 px-3">
                                {{ number_format($ahp['weights'][$k->kode] ?? $k->bobot_ahp, 6) }}
                                ({{ number_format(($ahp['weights'][$k->kode] ?? $k->bobot_ahp) * 100, 2) }}%)
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Tabel Hasil Perankingan TOPSIS -->
        <div class="space-y-2">
            <div class="text-xs font-bold text-slate-800">
                2. Tabel Hasil Akhir Pemeringkatan Penyewa Loyal & Hak Reward (Metode TOPSIS)
            </div>
            <table class="w-full border-collapse border border-slate-300 text-[11px]">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold uppercase">
                        <th class="border border-slate-700 py-2 px-2 text-center">Rank</th>
                        <th class="border border-slate-700 py-2 px-2 text-center">Kode</th>
                        <th class="border border-slate-700 py-2 px-2.5 text-left">Nama Penyewa</th>
                        <th class="border border-slate-700 py-2 px-2 text-left">Segmen</th>
                        <th class="border border-slate-700 py-2 px-2 text-right">C1 (Omzet)</th>
                        <th class="border border-slate-700 py-2 px-1.5 text-center">C2 (Hr)</th>
                        <th class="border border-slate-700 py-2 px-1.5 text-center">C3 (Frek)</th>
                        <th class="border border-slate-700 py-2 px-1.5 text-center">C4 (Bln)</th>
                        <th class="border border-slate-700 py-2 px-1.5 text-center">C5</th>
                        <th class="border border-slate-700 py-2 px-2 text-right">D<sub>i</sub><sup>+</sup></th>
                        <th class="border border-slate-700 py-2 px-2 text-right">D<sub>i</sub><sup>-</sup></th>
                        <th class="border border-slate-700 py-2 px-2 text-right">Skor V<sub>i</sub></th>
                        <th class="border border-slate-700 py-2 px-2.5 text-left">Hak Reward & Tier</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rankings as $row)
                        <tr class="{{ $row['rank'] <= 5 ? 'bg-emerald-50/70 font-semibold' : ($row['rank'] <= 15 ? 'bg-blue-50/40' : '') }}">
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono font-bold">#{{ $row['rank'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono font-bold">{{ $row['kode_alternatif'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-2.5 font-bold text-slate-900">{{ $row['nama_penyewa'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-slate-600">{{ $row['kategori_penyewa'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-right font-mono">Rp {{ number_format($row['C1'], 0, ',', '.') }}</td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center font-mono">{{ $row['C2'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center font-mono">{{ $row['C3'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center font-mono font-bold">{{ $row['C4'] }}</td>
                            <td class="border border-slate-300 py-1.5 px-1.5 text-center font-mono">{{ number_format($row['C5'], 2) }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-right font-mono">{{ number_format($row['d_plus'], 6) }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-right font-mono">{{ number_format($row['d_minus'], 6) }}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-right font-mono font-extrabold text-slate-900">{{ number_format($row['v_i'], 6) }}</td>
                            <td class="border border-slate-300 py-1.5 px-2.5 text-[10px] font-bold">{{ $row['tier']['kode'] }}: {{ $row['tier']['short'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Blok Skema Reward & Pengesahan Direksi -->
        <div class="pt-6 grid grid-cols-1 sm:grid-cols-2 gap-8 text-xs text-slate-700">
            <div class="space-y-1.5">
                <div class="font-bold text-slate-900">Ketentuan Program Reward & Tarif Standar Harian:</div>
                <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-600">
                    <li><strong>Tarif Standar Normal:</strong> Reborn Rp450.000 | Zenix G Rp600.000 | Zenix Q Rp800.000.</li>
                    <li><strong>Tier 1 — VIP Utama (Rank #1–#5):</strong> Potongan <strong>Rp100.000/hari</strong> (Reborn Rp350rb, Zenix G Rp500rb, Zenix Q Rp700rb) maks. 2 order terbaru + Prioritas Penawaran Kontrak Jangka Panjang.</li>
                    <li><strong>Tier 2 — Penyewa Loyal (Rank #6–#15):</strong> Potongan <strong>Rp50.000/hari</strong> (Reborn Rp400rb, Zenix G Rp550rb, Zenix Q Rp750rb) maks. 2 order terbaru.</li>
                    <li><strong>Tier 3 — Reguler (Rank #16–#50):</strong> Tarif standar normal tanpa potongan reward khusus.</li>
                </ul>
            </div>
            <div class="text-center space-y-14">
                <div>
                    Surabaya, {{ now()->translatedFormat('d F Y') }}<br>
                    <strong>Direksi PT DID Grup Indonesia</strong>
                </div>
                <div>
                    <div class="font-bold underline text-slate-900">Ida Fitriyah / Moh. Ambali</div>
                    <div class="text-[11px] text-slate-500">Direktur Utama / Direktur Pemasaran</div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
