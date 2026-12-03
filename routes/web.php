<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Manage\ActivityLogController;
use App\Http\Controllers\Manage\ClassificationController;
use App\Http\Controllers\Manage\UserController;
use App\Http\Controllers\UnitController;
use App\Http\Middleware\EnsureSuperadmin;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/captcha', [AuthController::class, 'captcha'])->middleware('throttle:30,1')->name('captcha');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/data-terbaru', [DashboardController::class, 'recent'])->name('documents.recent');   // semua dokumen terbaru, infinite scroll
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Ganti password sendiri
    Route::get('/akun/password', [AccountController::class, 'editPassword'])->name('account.password');
    Route::put('/akun/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    // Halaman bidang: daftar seksi di bidang tersebut
    Route::get('/bidang/{bidang}/{year}', [UnitController::class, 'bidang'])
        ->whereIn('bidang', array_keys(\App\Models\Unit::BIDANG))->whereNumber('year')->name('units.bidang');

    // Halaman unit: daftar jenis klasifikasi dokumen per tahun, lalu daftar dokumennya
    Route::get('/unit/{unit}/{year}', [UnitController::class, 'show'])->whereNumber('year')->name('units.show');
    Route::get('/unit/{unit}/{year}/{classification}', [UnitController::class, 'classification'])->whereNumber('year')->name('units.classification');

    // Dokumen
    Route::get('/dokumen/tambah', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/dokumen', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/dokumen/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::delete('/dokumen/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    // Hapus banyak dokumen sekaligus (satu endpoint, satu query; dokumen di luar bidang pengguna dilewati)
    Route::delete('/dokumen', [DocumentController::class, 'destroyMany'])->name('documents.destroyMany');

    // File dokumen disimpan di disk privat dan hanya bisa diakses setelah login
    Route::get('/documents/{document}/file', [DocumentController::class, 'file'])->name('documents.file');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
    Route::put('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');

    // Menu Kelola: khusus Superadmin
    Route::middleware(EnsureSuperadmin::class)->prefix('kelola')->name('manage.')->group(function () {
        Route::get('/akun', [UserController::class, 'index'])->name('users.index');
        Route::get('/akun/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/akun', [UserController::class, 'store'])->name('users.store');
        Route::get('/akun/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/akun/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/akun/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');
        Route::delete('/akun/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        // Hapus banyak akun sekaligus (satu query, akun sendiri selalu dikecualikan)
        Route::delete('/akun', [UserController::class, 'destroyMany'])->name('users.destroyMany');

        Route::get('/jenis-klasifikasi-dokumen', [ClassificationController::class, 'index'])->name('classifications.index');
        Route::post('/jenis-klasifikasi-dokumen', [ClassificationController::class, 'store'])->name('classifications.store');
        // Hapus banyak sekaligus (satu query); yang sudah dipakai dokumen dilewati
        Route::delete('/jenis-klasifikasi-dokumen', [ClassificationController::class, 'destroyMany'])->name('classifications.destroyMany');
        Route::put('/jenis-klasifikasi-dokumen/{jenis:id}', [ClassificationController::class, 'update'])->name('classifications.update');
        Route::delete('/jenis-klasifikasi-dokumen/{jenis:id}', [ClassificationController::class, 'destroy'])->name('classifications.destroy');

        // Alamat lama (sebelum istilahnya diganti), supaya bookmark lama tetap jalan
        Route::redirect('/jenis-data', '/kelola/jenis-klasifikasi-dokumen', 301);

        Route::get('/riwayat', [ActivityLogController::class, 'index'])->name('activity.index');
    });
});

Route::get('/favicon.svg', function () {
    return response(
        view('partials.logo')->render(),
        200,
        ['Content-Type' => 'image/svg+xml']
    );
})->name('favicon');
