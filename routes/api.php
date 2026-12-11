<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\PendaftaranKelasController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Auth Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Protected Endpoints (Wajib Token Valid & Status Akun Aktif)
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        // Profil & Logout
        Route::prefix('auth')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });

        // Admin User Management
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::get('/users/{user}', [AdminUserController::class, 'show']);
            Route::put('/users/{user}', [AdminUserController::class, 'update']);
            Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
        });

        // Fase 2: Manajemen Kelas (Semua Role Aktif untuk baca; Pengajar/Admin untuk tulis)
        Route::prefix('kelas')->group(function () {
            Route::get('/', [KelasController::class, 'index']);
            Route::get('/{kelas}', [KelasController::class, 'show']);

            Route::middleware('role:pengajar,admin')->group(function () {
                Route::post('/', [KelasController::class, 'store']);
                Route::put('/{kelas}', [KelasController::class, 'update']);
                Route::patch('/{kelas}/regenerate-kode', [KelasController::class, 'regenerateKode']);
                Route::delete('/{kelas}', [KelasController::class, 'destroy']);
                Route::get('/{kelas}/members', [KelasController::class, 'members']);
                Route::delete('/{kelas}/members/{idMurid}', [KelasController::class, 'removeMember']);
            });
        });

        // Fase 2: Pendaftaran & Progres Kelas oleh Murid
        Route::middleware('role:murid')->prefix('pendaftaran-kelas')->group(function () {
            Route::get('/', [PendaftaranKelasController::class, 'kelasSaya']);
            Route::post('/gabung', [PendaftaranKelasController::class, 'gabung']);
            Route::patch('/{kelas}/status-belajar', [PendaftaranKelasController::class, 'updateStatusBelajar']);
            Route::delete('/{kelas}/keluar', [PendaftaranKelasController::class, 'keluar']);
        });
    });
});
