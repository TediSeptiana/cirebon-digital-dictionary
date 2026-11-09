<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\KamusController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PencarianController;
use Illuminate\Support\Facades\Route;

Route::get('/',           [HomeController::class,     'index'])->name('home');
Route::get('/kategori',   [KategoriController::class, 'index'])->name('kategori');
Route::get('/pencarian',  [PencarianController::class, 'index'])->name('pencarian');
Route::get('/kamus/{id}', [KamusController::class,    'show'])->name('kamus.show');
