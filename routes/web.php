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
use Illuminate\Support\Facades\Route;

// ==========================================
// AUTENTIKASI ADMIN (GUEST ONLY)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// ==========================================
// SELURUH HALAMAN SPK DILINDUNGI AUTH + ANTI-CACHE BACK
// ==========================================
Route::middleware(['auth', 'prevent.back'])->group(function () {
    // Logout Aman (POST + CSRF)
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Dashboard Utama
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 1B. Dashboard Multi-Level Drill-Down (Level 2 -> Level 3 -> Level 4)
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

    // 4. Manajemen Kriteria & Pembobotan AHP
    Route::get('/ahp', [AhpController::class, 'index'])->name('ahp.index');
    Route::post('/ahp/kriteria', [AhpController::class, 'storeKriteria'])->name('ahp.kriteria.store');
    Route::put('/ahp/kriteria/{kriteria}', [AhpController::class, 'updateKriteria'])->name('ahp.kriteria.update');
    Route::delete('/ahp/kriteria/{kriteria}', [AhpController::class, 'destroyKriteria'])->name('ahp.kriteria.destroy');
    Route::post('/ahp/matrix', [AhpController::class, 'updateMatrix'])->name('ahp.matrix.update');
    Route::post('/ahp/reset-default', [AhpController::class, 'resetDefault'])->name('ahp.reset-default');

    // 5. Perhitungan & Laporan Perankingan TOPSIS
    Route::get('/topsis', [TopsisController::class, 'index'])->name('topsis.index');
    Route::get('/topsis/print', [TopsisController::class, 'print'])->name('topsis.print');
    Route::get('/topsis/export-excel', [TopsisController::class, 'exportExcel'])->name('topsis.export-excel');
});
