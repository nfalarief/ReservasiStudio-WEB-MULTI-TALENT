<?php

use App\Http\Controllers\StudioController as Studio;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::controller(Studio::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/studio/{id}', 'detail')->name('studio');
    Route::middleware('guest')->group(function () {
        Route::view('/masuk', 'auth')->name('login');
        Route::view('/daftar', 'auth')->name('register');
        Route::post('/akun/{action}', 'account')->whereIn('action', ['masuk', 'daftar'])->middleware('throttle:10,1');
    });
    Route::post('/keluar', 'logout')->middleware('auth');
    Route::middleware(['auth', ActiveAccount::class])->group(function () {
        Route::get('/panel', 'panel')->name('panel');
        Route::get('/bukti/{id}', 'proof');
        Route::post('/baca', 'read');
        Route::post('/pesan/{id}', 'book')->name('book')->middleware(ActiveAccount::class.':customer,staff,owner');
        Route::post('/reservasi/{id}/{action}', 'change')->whereIn('action', ['bukti', 'lunas', 'tolak', 'kembali', 'masuk', 'keluar', 'batal', 'ulasan']);
        Route::get('/laporan', 'report')->middleware(ActiveAccount::class.':owner');
        Route::post('/kelola/{action}/{id?}', 'manage')->whereIn('action', ['profil', 'ruang', 'alat', 'hapus-ruang', 'hapus-alat', 'staf', 'akses-staf'])->middleware(ActiveAccount::class.':owner');
        Route::post('/admin/{action}/{id}', 'admin')->whereIn('action', ['verifikasi', 'akses'])->middleware(ActiveAccount::class.':admin');
    });
});
