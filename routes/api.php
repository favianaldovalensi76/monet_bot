<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LosReportController; // <-- Pastikan ini ada
use App\Http\Controllers\MonnetDataController; // Jika Anda punya API update alasan di MonnetDataController

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Middleware 'auth:sanctum' biasanya untuk SPA/Mobile API. Untuk web biasa, cukup 'auth'.
// Jika Anda tidak menggunakan Sanctum di frontend, Anda bisa ganti 'auth:sanctum' menjadi 'auth'.
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API Routes for AJAX (ini juga harus dilindungi autentikasi)
// Pastikan middleware 'auth' terdaftar di Kernel.php
Route::middleware(['auth'])->group(function () {
    Route::get('/laporan-los/unreported', [LosReportController::class, 'getUnreportedReportsApi'])->name('api.laporan_los.get_unreported');
    Route::post('/laporan-los/{id}/update-alasan', [LosReportController::class, 'updateAlasanApi'])->name('api.laporan_los.update_alasan');
    Route::post('/laporan-los/kirim-bot', [LosReportController::class, 'kirimBotApi'])->name('api.laporan_los.kirim_bot');
    
    // API untuk Dashboard Charts
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])->name('api.dashboard.chart_data'); // <-- PERBAIKAN: Nama metode di controller harus 'getChartData'
});