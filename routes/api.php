<?php

use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\MateriController;
use App\Http\Controllers\Api\PendaftaranKelasController;
use App\Http\Controllers\Api\PengumpulanTugasController;
use App\Http\Controllers\Api\TugasController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // =========================================================
    // PUBLIC AUTH ENDPOINTS (Fase 1)
    // =========================================================
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // =========================================================
    // PROTECTED ENDPOINTS (Wajib Token Sanctum & Status Aktif)
    // =========================================================
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        // Profil & Logout (Fase 1)
        Route::prefix('auth')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });

        // Ringkasan dashboard (Fase 4 - integrasi frontend)
        Route::prefix('dashboard')->group(function () {
            Route::get('/murid', [DashboardController::class, 'murid'])->middleware('role:murid');
            Route::get('/pengajar', [DashboardController::class, 'pengajar'])->middleware('role:pengajar,admin');
        });

        // Admin User Management (Fase 1)
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::get('/users/{user}', [AdminUserController::class, 'show']);
            Route::put('/users/{user}', [AdminUserController::class, 'update']);
            Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
        });

        // Katalog kelas untuk murid (Fase 4 - integrasi frontend)
        Route::get('/kelas-katalog', [KelasController::class, 'katalog'])->middleware('role:murid');

        // Manajemen Kelas, Materi per Kelas, & Tugas per Kelas (Fase 2 & 3)
        Route::prefix('kelas')->group(function () {
            Route::get('/', [KelasController::class, 'index']);
            Route::get('/{kelas}', [KelasController::class, 'show']);
            Route::get('/{kelas}/materi', [MateriController::class, 'index']);
            Route::get('/{kelas}/tugas', [TugasController::class, 'index']);

            Route::middleware('role:pengajar,admin')->group(function () {
                Route::post('/', [KelasController::class, 'store']);
                Route::put('/{kelas}', [KelasController::class, 'update']);
                Route::patch('/{kelas}/regenerate-kode', [KelasController::class, 'regenerateKode']);
                Route::delete('/{kelas}', [KelasController::class, 'destroy']);
                Route::get('/{kelas}/members', [KelasController::class, 'members']);
                Route::delete('/{kelas}/members/{idMurid}', [KelasController::class, 'removeMember']);

                // Tambah Materi & Tugas di dalam Kelas (Fase 3)
                Route::post('/{kelas}/materi', [MateriController::class, 'store']);
                Route::post('/{kelas}/tugas', [TugasController::class, 'store']);
            });
        });

        // Pendaftaran & Progres Kelas oleh Murid (Fase 2)
        Route::middleware('role:murid')->prefix('pendaftaran-kelas')->group(function () {
            Route::get('/', [PendaftaranKelasController::class, 'kelasSaya']);
            Route::post('/gabung', [PendaftaranKelasController::class, 'gabung']);
            Route::patch('/{kelas}/status-belajar', [PendaftaranKelasController::class, 'updateStatusBelajar']);
            Route::delete('/{kelas}/keluar', [PendaftaranKelasController::class, 'keluar']);
        });

        // Detail, Update, & Hapus Materi (Fase 3)
        Route::prefix('materi')->group(function () {
            Route::get('/{materi}', [MateriController::class, 'show']);

            Route::middleware('role:pengajar,admin')->group(function () {
                // Mendukung PUT/PATCH maupun POST (_method=PUT) untuk upload PDF multipart/form-data
                Route::match(['put', 'patch', 'post'], '/{materi}', [MateriController::class, 'update']);
                Route::delete('/{materi}', [MateriController::class, 'destroy']);
            });

            // Tandai selesai materi oleh murid (Fase 4 - progres belajar)
            Route::middleware('role:murid')->group(function () {
                Route::patch('/{materi}/selesai', [MateriController::class, 'setSelesai']);
            });
        });

        // Detail, Update, Hapus Tugas, & Pengumpulan Tugas (Fase 3)
        Route::prefix('tugas')->group(function () {
            Route::get('/{tugas}', [TugasController::class, 'show']);

            Route::middleware('role:pengajar,admin')->group(function () {
                Route::put('/{tugas}', [TugasController::class, 'update']);
                Route::delete('/{tugas}', [TugasController::class, 'destroy']);
                Route::get('/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'indexByTugas']);
            });

            Route::middleware('role:murid')->group(function () {
                Route::post('/{tugas}/kumpulkan', [PengumpulanTugasController::class, 'submit']);
                Route::get('/{tugas}/pengumpulan-saya', [PengumpulanTugasController::class, 'mySubmission']);
            });
        });

        // Penilaian Tugas oleh Pengajar / Admin (Fase 3)
        Route::middleware('role:pengajar,admin')
            ->patch('/pengumpulan-tugas/{pengumpulan}/nilai', [PengumpulanTugasController::class, 'grade']);
    });
});
