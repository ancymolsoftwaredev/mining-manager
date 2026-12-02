<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\MinerPoolController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::get('/miners/create', [MinerController::class, 'create'])->name('miners.create');
    Route::post('/miners', [MinerController::class, 'store'])->middleware('throttle:miner-create')->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'show'])->name('miners.show');
    Route::put('/miners/{miner}', [MinerController::class, 'update'])->middleware('throttle:miner-create')->name('miners.update');
    Route::delete('/miners/{miner}', [MinerController::class, 'destroy'])->name('miners.destroy');
    Route::patch('/miners/{miner}/pool', [MinerPoolController::class, 'update'])
        ->middleware('throttle:pool-update')
        ->name('miners.pool.update');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('not-demo')
        ->middleware('throttle:login')
        ->name('profile.password');
    Route::get('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:avatar-upload')
        ->name('profile.avatar.update');

    Route::get('/security/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/security/two-factor', [TwoFactorController::class, 'store'])->middleware('not-demo')->name('two-factor.enable');
    Route::post('/security/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('not-demo')
        ->middleware('throttle:two-factor')
        ->name('two-factor.confirm');
    Route::delete('/security/two-factor', [TwoFactorController::class, 'destroy'])->middleware('not-demo')->name('two-factor.disable');
});
