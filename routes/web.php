<?php

use App\Http\Controllers\AhpController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DrilldownController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\PenyewaController;
use App\Http\Controllers\TopsisController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ==========================================
// AUTENTIKASI PENGGUNA (GUEST ONLY)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// ==========================================
// HALAMAN SPK DILINDUNGI AUTH + ANTI-CACHE + RBAC 3 PERAN
// (Subbab 2.3 User Analysis PT DID Grup Indonesia)
//   - direktur  : Pengambil Keputusan & Penilai Pakar (Full Access)
//   - admin     : Administrator Sistem (CRUD Data & Kriteria, AHP Matrix Read-Only)
//   - marketing : Pengguna Operasional (Read-Only Dashboard, Peringkat & Laporan)
// ==========================================
Route::middleware(['auth', 'prevent.back'])->group(function () {
    // Logout Aman (POST + CSRF)
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ---------------------------------------------------------
    // A. AKSES SEMUA PERAN (direktur, admin, marketing)
    // ---------------------------------------------------------
    // 1. Dashboard Utama
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 1B. Dashboard Multi-Level Drill-Down (Read-Only Analitik)
    Route::prefix('drilldown')->name('drilldown.')->group(function () {
        Route::get('/tier/{tier?}', [DrilldownController::class, 'tier'])->name('tier');
        Route::get('/kelas/{kelas?}', [DrilldownController::class, 'kelas'])->name('kelas');
        Route::get('/bulan/{periode?}', [DrilldownController::class, 'bulan'])->name('bulan');

        Route::get('/penyewa/{penyewa}', [DrilldownController::class, 'penyewa'])->name('penyewa');
        Route::get('/unit/{kendaraan}', [DrilldownController::class, 'unit'])->name('unit');

        Route::get('/transaksi/{transaksi}', [DrilldownController::class, 'transaksi'])->name('transaksi');
    });

    // 1C. Fitur Insight Analitik & Asisten AI Hybrid
    Route::get('/insight', [InsightController::class, 'index'])->name('insight.index');
    Route::post('/insight/ask-ai', [InsightController::class, 'askAi'])->name('insight.ask-ai');

    // 5. Perhitungan & Laporan Resmi Perankingan TOPSIS (Read-Only bagi Marketing)
    Route::get('/topsis', [TopsisController::class, 'index'])->name('topsis.index');
    Route::post('/topsis/insight-ai', [TopsisController::class, 'askInsightAi'])->name('topsis.insight-ai');
    Route::get('/topsis/print', [TopsisController::class, 'print'])->name('topsis.print');
    Route::get('/topsis/export-excel', [TopsisController::class, 'exportExcel'])->name('topsis.export-excel');

    // ---------------------------------------------------------
    // B. AKSES OPERASIONAL & MANAJEMEN DATA (direktur, admin)
    // ---------------------------------------------------------
    Route::middleware('role:direktur,admin')->group(function () {
        // 2. Master Armada & Penyewa
        Route::get('/master', [KendaraanController::class, 'index'])->name('master.index');

        // CRUD Master Armada (Kendaraan)
        Route::post('/master/kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
        Route::put('/master/kendaraan/{kendaraan}', [KendaraanController::class, 'update'])->name('kendaraan.update');
        Route::patch('/master/kendaraan/{kendaraan}/toggle-status', [KendaraanController::class, 'toggleStatus'])->name('kendaraan.toggle-status');
        Route::delete('/master/kendaraan/{kendaraan}', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy');

        // CRUD & Merge Master Penyewa
        Route::post('/master/penyewa', [PenyewaController::class, 'store'])->name('penyewa.store');
        Route::post('/master/penyewa/merge', [PenyewaController::class, 'merge'])->name('penyewa.merge');
        Route::put('/master/penyewa/{penyewa}', [PenyewaController::class, 'update'])->name('penyewa.update');
        Route::delete('/master/penyewa/{penyewa}', [PenyewaController::class, 'destroy'])->name('penyewa.destroy');

        // 3. Data Transaksi & Import CSV Bulanan
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::post('/transaksi/import-csv', [TransaksiController::class, 'importCsv'])->name('transaksi.import-csv');
        Route::put('/transaksi/{transaksi}', [TransaksiController::class, 'update'])->name('transaksi.update');
        Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');

        // 4A. Halaman AHP & CRUD Master Kriteria (Admin melihat matriks AHP secara read-only)
        Route::get('/ahp', [AhpController::class, 'index'])->name('ahp.index');
        Route::post('/ahp/kriteria', [AhpController::class, 'storeKriteria'])->name('ahp.kriteria.store');
        Route::put('/ahp/kriteria/{kriteria}', [AhpController::class, 'updateKriteria'])->name('ahp.kriteria.update');
        Route::delete('/ahp/kriteria/{kriteria}', [AhpController::class, 'destroyKriteria'])->name('ahp.kriteria.destroy');
    });

    // ---------------------------------------------------------
    // C. AKSES PENILAI PAKAR & OTORITAS PENUH (khusus direktur)
    // ---------------------------------------------------------
    Route::middleware('role:direktur')->group(function () {
        // 4B. Ubah & Reset Matriks Perbandingan Berpasangan AHP (Penilai Pakar)
        Route::post('/ahp/matrix', [AhpController::class, 'updateMatrix'])->name('ahp.matrix.update');
        Route::post('/ahp/reset-default', [AhpController::class, 'resetDefault'])->name('ahp.reset-default');

        // 6. Manajemen Pengguna & Hak Akses RBAC
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
