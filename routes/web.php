<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth; // <--- TAMBAHKAN INI
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MonetController;
use App\Http\Controllers\LosReportController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\ProfileController; // Tambahkan jika menggunakan profile Breeze
use App\Http\Controllers\Auth\AuthenticatedSessionController; // Tambahkan ini jika Breeze tidak mengimpornya secara otomatis

// Rute untuk autentikasi (Login, Register, dll.) yang disediakan Breeze
require __DIR__.'/auth.php';

// Rute untuk menampilkan form login kustom Anda
// Ini penting agar /login memuat view Anda
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');

// --- PERBAIKAN: Redirect URL Root (/) secara eksplisit ---
// Rute ini akan dijalankan pertama kali.
// Jika user sudah login, arahkan ke dashboard. Jika belum, arahkan ke login.
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard'); // Jika sudah login, arahkan ke rute 'dashboard'
    }
    return redirect()->route('login'); // Jika belum login, arahkan ke rute 'login'
})->name('root.redirect'); // Beri nama rute ini jika perlu referensi di tempat lain
// --- AKHIR PERBAIKAN ---


// Rute yang memerlukan autentikasi (semua rute di sini hanya bisa diakses setelah login)
Route::middleware(['auth'])->group(function () {
    // Dashboard utama (sekarang rute ini adalah tujuan setelah login)
    // Pastikan nama rute ini adalah 'dashboard' agar konsisten dengan `Auth::check()` di atas
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Data Monnet
    Route::get('/monet-data', [MonetController::class, 'index'])->name('monet.index');
    Route::post('/monet-data/upload-csv', [MonetController::class, 'uploadCsv'])->name('monet.upload_csv');
    Route::get('/monet-data/filter', [MonetController::class, 'filterData'])->name('monet.filter');

    // Laporan Loss
    Route::get('/laporan-loss', [LosReportController::class, 'index'])->name('laporan_los.index');
    Route::get('/laporan-loss/export-excel', [LosReportController::class, 'exportExcel'])->name('laporan_los.export_excel');

    // Pengaturan Bot & Log Aktivitas
    Route::get('/pengaturan-bot', function () {
        return view('pages.pengaturan_bot');
    })->name('pengaturan_bot');
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log_aktivitas');

    // Profile dari Breeze (opsional, biarkan jika digunakan)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// API Routes for AJAX (ini juga harus dilindungi autentikasi)
Route::middleware(['auth'])->prefix('api')->group(function () {
    Route::get('/laporan-los/unreported', [LosReportController::class, 'getUnreportedReportsApi'])->name('api.laporan_los.get_unreported');
    Route::post('/laporan-los/{id}/update-alasan', [LosReportController::class, 'updateAlasanApi'])->name('api.laporan_los.update_alasan');
    Route::post('/laporan-los/kirim-bot', [LosReportController::class, 'kirimBotApi'])->name('api.laporan_los.kirim_bot');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartDataApi'])->name('api.dashboard.chart_data');
});