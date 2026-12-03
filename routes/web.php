<?php

use App\Http\Controllers\Mahasiswa\AttendanceResumeController;
use App\Http\Controllers\Mahasiswa\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'beranda'])
    ->name('mahasiswa.beranda');

Route::prefix('mahasiswa')->name('mahasiswa.')->group(function (): void {
    Route::get('/beranda', [DashboardController::class, 'beranda'])
        ->name('beranda.alias');

    Route::get('/jadwal-sidang', [DashboardController::class, 'jadwalSidang'])
        ->name('jadwal-sidang');

    Route::post('/resume-kehadiran', [AttendanceResumeController::class, 'store'])
        ->name('resume.store');

    Route::get('/resume-kehadiran/template', [AttendanceResumeController::class, 'downloadTemplate'])
        ->name('resume.template');
});
