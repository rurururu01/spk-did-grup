<?php

namespace App\Console\Commands;

use App\Models\Kendaraan;
use App\Models\Kriteria;
use App\Models\Penyewa;
use App\Models\Transaksi;
use App\Services\AhpTopsisService;
use Illuminate\Console\Command;

class VerifySpkCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'spk:verify';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menjalankan migrate:fresh --seed dan memverifikasi hasil perhitungan AHP & TOPSIS (CR & Top 5 Penyewa Prioritas)';

    /**
     * Execute the console command.
     */
    public function handle(AhpTopsisService $service): int
    {
        $this->info('=========================================================================');
        $this->info(' VERIFIKASI SISTEM PENDUKUNG KEPUTUSAN AHP-TOPSIS — PT DID GRUP INDONESIA');
        $this->info('=========================================================================');

        $this->comment('1. Menjalankan migrate:fresh --seed ...');
        $this->call('migrate:fresh', [
            '--seed' => true,
            '--force' => true,
        ]);

        $this->newLine();
        $this->comment('2. Ringkasan Data Hasil Seeding:');
        $this->table(
            ['Entitas Tabel', 'Jumlah Record'],
            [
                ['Kendaraan (kendaraans)', Kendaraan::count() . ' unit'],
                ['Penyewa (penyewas)', Penyewa::count() . ' alternatif'],
                ['Transaksi (transaksis)', Transaksi::count() . ' transaksi'],
                ['Kriteria (kriterias)', Kriteria::count() . ' kriteria'],
            ]
        );

        $this->newLine();
        $this->comment('3. Hasil Perhitungan Bobot & Uji Konsistensi AHP:');
        $ahp = $service->calculateAhp();

        $ahpRows = [];
        foreach ($ahp['kriterias'] as $k) {
            $kode = $k->kode;
            $ahpRows[] = [
                $kode,
                $k->nama_kriteria,
                strtoupper($k->atribut),
                number_format($ahp['weights'][$kode], 6),
                number_format($ahp['weights'][$kode] * 100, 2) . '%',
            ];
        }

        $this->table(
            ['Kode', 'Nama Kriteria', 'Atribut', 'Bobot Prioritas (W)', 'Persentase'],
            $ahpRows
        );

        $statusKonsistensi = $ahp['is_consistent'] ? 'KONSISTEN (CR <= 0.10)' : 'TIDAK KONSISTEN (CR > 0.10)';
        $this->line(sprintf('   - Lambda Max (λ_max) : %.6f', $ahp['lambda_max']));
        $this->line(sprintf('   - Consistency Index  : %.6f', $ahp['ci']));
        $this->line(sprintf('   - Random Index (n=%d) : %.2f', $ahp['n'], $ahp['ri']));
        $this->info(sprintf('   - Consistency Ratio  : %.6f -> %s', $ahp['cr'], $statusKonsistensi));

        $this->newLine();
        $this->comment('4. Hasil Perankingan TOPSIS — TOP 5 TIER 1 VIP (50 Alternatif Utama, 100% Benefit):');
        $topsis = $service->calculateTopsis('2026-04-01', '2026-09-30', 'Semua', 50);
        $top5 = array_slice($topsis['rankings'], 0, 5);
        $lastRank = end($topsis['rankings']);

        $topRows = [];
        foreach ($top5 as $row) {
            $topRows[] = [
                '#' . $row['rank'],
                $row['kode_alternatif'],
                $row['nama_penyewa'],
                $row['kategori_penyewa'],
                'Rp ' . number_format($row['C1'], 0, ',', '.'),
                $row['C2'] . ' hr',
                $row['C3'] . 'x',
                $row['C4'] . ' bln',
                number_format($row['C5'], 2),
                number_format($row['d_plus'], 6),
                number_format($row['d_minus'], 6),
                number_format($row['v_i'], 6),
            ];
        }

        if ($lastRank) {
            $topRows[] = [
                '#' . $lastRank['rank'],
                $lastRank['kode_alternatif'],
                $lastRank['nama_penyewa'],
                $lastRank['kategori_penyewa'],
                'Rp ' . number_format($lastRank['C1'], 0, ',', '.'),
                $lastRank['C2'] . ' hr',
                $lastRank['C3'] . 'x',
                $lastRank['C4'] . ' bln',
                number_format($lastRank['C5'], 2),
                number_format($lastRank['d_plus'], 6),
                number_format($lastRank['d_minus'], 6),
                number_format($lastRank['v_i'], 6),
            ];
        }

        $this->table(
            ['Rank', 'Kode', 'Nama Penyewa', 'Kategori', 'C1 (Omzet)', 'C2 (Durasi)', 'C3 (Frek)', 'C4 (Bln Aktif)', 'C5 (Indeks)', 'D+', 'D-', 'Skor V_i'],
            $topRows
        );

        $this->newLine();
        $this->comment('5. Verifikasi Autentikasi & Render Halaman Web (HTTP Status Check):');
        $routeChecks = [];

        // Cek akses guest ke / harus redirect (HTTP 302) ke /login
        \Illuminate\Support\Facades\Auth::logout();
        $guestRes = app()->handle(\Illuminate\Http\Request::create('/', 'GET'));
        $routeChecks[] = [
            '/ (Guest)',
            'HTTP ' . $guestRes->getStatusCode(),
            '-',
            $guestRes->getStatusCode() === 302 ? 'OK (Redirect Login)' : 'ERROR',
        ];

        // Cek halaman /login
        $loginRes = app()->handle(\Illuminate\Http\Request::create('/login', 'GET'));
        $routeChecks[] = [
            '/login',
            'HTTP ' . $loginRes->getStatusCode(),
            number_format(strlen($loginRes->getContent()), 0, ',', '.') . ' bytes',
            $loginRes->getStatusCode() === 200 ? 'OK' : 'ERROR',
        ];

        // Autentikasi sebagai Direktur Utama (Full Access) untuk cek seluruh halaman
        $direktur = \App\Models\User::where('email', 'direkturdid@gmail.com')->first();
        if ($direktur) {
            \Illuminate\Support\Facades\Auth::login($direktur);
        }

        $firstPenyewaId = Penyewa::value('id') ?? 1;
        $firstKendaraanId = Kendaraan::value('id') ?? 1;
        $firstTransaksiId = Transaksi::value('id') ?? 1;

        $endpoints = [
            '/',
            '/insight',
            '/drilldown/tier/tier1',
            '/drilldown/kelas/Zenix%20Q',
            '/drilldown/bulan/2026-09',
            "/drilldown/penyewa/{$firstPenyewaId}",
            "/drilldown/unit/{$firstKendaraanId}",
            "/drilldown/transaksi/{$firstTransaksiId}",
            '/master',
            '/transaksi',
            '/ahp',
            '/topsis',
            '/topsis/print',
            '/users',
        ];

        foreach ($endpoints as $uri) {
            $request = \Illuminate\Http\Request::create($uri, 'GET');
            $response = app()->handle($request);
            $routeChecks[] = [
                "[Direktur] {$uri}",
                'HTTP ' . $response->getStatusCode(),
                number_format(strlen($response->getContent()), 0, ',', '.') . ' bytes',
                $response->getStatusCode() === 200 ? 'OK' : 'ERROR',
            ];
        }

        // Cek RBAC Admin (boleh /master, /transaksi, /ahp; ditolak /users -> 403)
        $admin = \App\Models\User::where('email', 'admindid@gmail.com')->first();
        if ($admin) {
            \Illuminate\Support\Facades\Auth::login($admin);
            foreach (['/master' => 200, '/ahp' => 200, '/users' => 403] as $uri => $expected) {
                $res = app()->handle(\Illuminate\Http\Request::create($uri, 'GET'));
                $routeChecks[] = [
                    "[Admin] {$uri}",
                    'HTTP ' . $res->getStatusCode(),
                    number_format(strlen($res->getContent()), 0, ',', '.') . ' bytes',
                    $res->getStatusCode() === $expected ? ($expected === 403 ? 'OK (403 Blocked)' : 'OK') : 'ERROR',
                ];
            }
        }

        // Cek RBAC Marketing (boleh /, /topsis, /topsis/print; ditolak /master, /transaksi, /ahp, /users -> 403)
        $marketing = \App\Models\User::where('email', 'marketingdid@gmail.com')->first();
        if ($marketing) {
            \Illuminate\Support\Facades\Auth::login($marketing);
            foreach (['/' => 200, '/topsis' => 200, '/topsis/print' => 200, '/master' => 403, '/transaksi' => 403, '/ahp' => 403, '/users' => 403] as $uri => $expected) {
                $res = app()->handle(\Illuminate\Http\Request::create($uri, 'GET'));
                $routeChecks[] = [
                    "[Marketing] {$uri}",
                    'HTTP ' . $res->getStatusCode(),
                    number_format(strlen($res->getContent()), 0, ',', '.') . ' bytes',
                    $res->getStatusCode() === $expected ? ($expected === 403 ? 'OK (403 Blocked)' : 'OK') : 'ERROR',
                ];
            }
        }

        $this->table(['Endpoint URL', 'Status Code', 'Ukuran HTML', 'Verifikasi'], $routeChecks);

        return self::SUCCESS;
    }
}
