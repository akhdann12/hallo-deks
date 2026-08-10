<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Siswa\AbsenController;
use App\Http\Controllers\Siswa\HomeController;
use App\Http\Controllers\Siswa\LeaderboardController;
use App\Http\Controllers\Siswa\ProfileController as SiswaProfileController;
use App\Http\Controllers\Tu\DashboardController as TuDashboardController;
use App\Http\Controllers\Tu\LeaderboardController as TuLeaderboardController;
use App\Http\Controllers\Tu\SiswaController as TuSiswaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/home', [HomeController::class, 'index'])->name('home');

        Route::get('/absen', [AbsenController::class, 'index'])->name('absen');
        Route::post('/absen/check-in', [AbsenController::class, 'checkIn'])->name('absen.checkin');
        Route::post('/absen/check-out', [AbsenController::class, 'checkOut'])->name('absen.checkout');
        Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
        Route::post('/profile/foto', [SiswaProfileController::class, 'updatePhoto'])->name('profile.updatePhoto');
        Route::get('/profile', [SiswaProfileController::class, 'index'])->name('profile');
    });

Route::middleware(['auth', 'role:tu'])
    ->prefix('tu')
    ->name('tu.')
    ->group(function () {
        Route::get('/home', [TuDashboardController::class, 'index'])->name('home');

        Route::get('/siswa', [TuSiswaController::class, 'index'])->name('siswa.index');
        Route::get('/siswa/create', [TuSiswaController::class, 'create'])->name('siswa.create');
        Route::post('/siswa', [TuSiswaController::class, 'store'])->name('siswa.store');
        Route::get('/siswa/{siswa}/edit', [TuSiswaController::class, 'edit'])->name('siswa.edit');
        Route::put('/siswa/{siswa}', [TuSiswaController::class, 'update'])->name('siswa.update');
        Route::delete('/siswa/{siswa}', [TuSiswaController::class, 'destroy'])->name('siswa.destroy');

        Route::get('/leaderboard', [TuLeaderboardController::class, 'index'])->name('leaderboard');
    });

require __DIR__.'/auth.php';