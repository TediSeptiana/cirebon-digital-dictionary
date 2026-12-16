<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\KamusController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PencarianController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KosakataController;
use App\Http\Controllers\Admin\ImportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\TemaController;
use App\Http\Controllers\Admin\ContohController;


// --- RUTE PUBLIK ---
Route::get('/',           [HomeController::class,     'index'])->name('home');
Route::get('/kategori',   [KategoriController::class, 'index'])->name('kategori');
Route::get('/pencarian',  [PencarianController::class, 'index'])->name('pencarian');
Route::get('/kamus',      [KamusController::class,    'index'])->name('kamus.index');
Route::get('/kamus/{id}', [KamusController::class,    'show'])->name('kamus.show');

// --- RUTE ADMIN ---
Route::prefix('admin')->name('admin.')->group(function () {

    // 1. Rute untuk yang BELUM login (Hanya untuk halaman Login)
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.submit');
        
        // Forgot Password Routes
        Route::get('forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('password.email');
        Route::get('reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
    });

    // 2. Rute untuk yang SUDAH login
    Route::middleware('auth:admin')->group(function () {
        // Logout
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Kelola Kosakata
        Route::get('/kosakata', [KosakataController::class, 'index'])->name('kosakata');
        Route::get('/kosakata/export', [KosakataController::class, 'export'])->name('kosakata.export');
        Route::get('/kosakata/{id}', [KosakataController::class, 'detail'])->name('kosakata.detail');
        Route::post('/kosakata/create', [KosakataController::class, 'store'])->name('kosakata.store');
        Route::post('/kosakata/update', [KosakataController::class, 'update'])->name('kosakata.update');
        Route::post('/kosakata/detail/update', [KosakataController::class, 'updateDetail'])->name('kosakata.detail.update');
        Route::post('/kosakata/delete', [KosakataController::class, 'destroy'])->name('kosakata.destroy');

        // Rute Import CSV
        Route::get('/import', [ImportController::class, 'index'])->name('import');
        Route::post('/import/upload', [ImportController::class, 'upload'])->name('import.upload');
        Route::post('/import/clear', [ImportController::class, 'clear'])->name('import.clear');
        Route::post('/import/promote', [ImportController::class, 'promote'])->name('import.promote');

        Route::get('/tema', [TemaController::class, 'index'])->name('tema');
        Route::post('/tema/create', [TemaController::class, 'store'])->name('tema.store');
        Route::post('/tema/update', [TemaController::class, 'update'])->name('tema.update');
        Route::post('/tema/delete', [TemaController::class, 'destroy'])->name('tema.destroy');

        Route::get('/contoh/{id}', [ContohController::class, 'index'])->name('contoh');
        Route::post('/contoh/create', [ContohController::class, 'store'])->name('contoh.store');
        Route::post('/contoh/update', [ContohController::class, 'update'])->name('contoh.update');
        Route::post('/contoh/delete', [ContohController::class, 'destroy'])->name('contoh.destroy');


    });
});
