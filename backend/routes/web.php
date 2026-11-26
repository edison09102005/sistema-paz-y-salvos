<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PazYSalvoController;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth.web')
    ->name('logout');

Route::middleware('auth.web')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/paz-y-salvos', [PazYSalvoController::class, 'index'])->name('paz.index');
    Route::get('/paz-y-salvos/create', [PazYSalvoController::class, 'create'])->name('paz.create');
    Route::post('/paz-y-salvos', [PazYSalvoController::class, 'store'])->name('paz.store');
    Route::get('/paz-y-salvos/{id}', [PazYSalvoController::class, 'show'])->name('paz.show');
    Route::post('/paz-y-salvos/{id}/submit', [PazYSalvoController::class, 'submit'])->name('paz.submit');
    Route::post('/paz-y-salvos/{id}/resolve', [PazYSalvoController::class, 'resolve'])->name('paz.resolve');
});
