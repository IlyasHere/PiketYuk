<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuktiPiketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\TugasController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');

Route::get('/health', fn () => response()->json([
    'message' => 'Backend PiketYuk berjalan.',
    'data' => ['status' => 'ok'],
])->header('Cache-Control', 'no-store'));

Route::get('/csrf-token', [AuthController::class, 'csrfToken']);
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:piket-register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:piket-login');

Route::middleware('piket.session')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::post('/penghuni/{id}/kode-registrasi', [AuthController::class, 'issueRegistrationCode'])
        ->middleware(['piket.role:pengelola', 'throttle:piket-invite']);

    Route::get('/tugas', [TugasController::class, 'index']);
    Route::get('/tugas/{id}', [TugasController::class, 'show']);
    Route::get('/jadwal', [JadwalController::class, 'index']);
    Route::get('/jadwal/{id}', [JadwalController::class, 'show']);
    Route::patch('/jadwal/{id}/status', [JadwalController::class, 'updateStatus']);
    Route::get('/jadwal/{id}/bukti', [BuktiPiketController::class, 'show']);
    Route::post('/jadwal/{id}/bukti', [BuktiPiketController::class, 'store'])->middleware('piket.role:penghuni');

    Route::middleware('piket.role:pengelola')->group(function (): void {
        Route::patch('/jadwal/{id}/verifikasi', [BuktiPiketController::class, 'verify']);
        Route::get('/penghuni', [PenghuniController::class, 'index']);
        Route::get('/penghuni/{id}', [PenghuniController::class, 'show']);
        Route::post('/penghuni', [PenghuniController::class, 'store']);
        Route::put('/penghuni/{id}', [PenghuniController::class, 'update']);
        Route::delete('/penghuni/{id}', [PenghuniController::class, 'destroy']);

        Route::post('/tugas', [TugasController::class, 'store']);
        Route::put('/tugas/{id}', [TugasController::class, 'update']);
        Route::delete('/tugas/{id}', [TugasController::class, 'destroy']);

        Route::post('/jadwal', [JadwalController::class, 'store']);
        Route::put('/jadwal/{id}', [JadwalController::class, 'update']);
        Route::delete('/jadwal/{id}', [JadwalController::class, 'destroy']);
    });
});
