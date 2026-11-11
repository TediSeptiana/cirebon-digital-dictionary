<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\KamusController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PencarianController;
use App\Http\Controllers\Admin\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/',           [HomeController::class,     'index'])->name('home');
Route::get('/kategori',   [KategoriController::class, 'index'])->name('kategori');
Route::get('/pencarian',  [PencarianController::class, 'index'])->name('pencarian');
Route::get('/kamus/{id}', [KamusController::class,    'show'])->name('kamus.show');

Route::prefix('admin')->name('admin.')->group(function () {
    // Jika belum login, hanya bisa akses halaman login
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.submit');
    });

    // Jika sudah login, bisa akses dashboard
    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        
        // Ini sementara, nanti kita ganti dengan view dashboard asli kamu
        Route::get('/', function () {
            return "Halo " . Auth::guard('admin')->user()->username . ", kamu berhasil masuk ke area admin!";
        })->name('dashboard');
    });
});