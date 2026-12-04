<?php

use App\Http\Controllers\AccountsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\DebtLifecycleController;
use App\Http\Middleware\CurrentSession;
use App\Http\Middleware\Role;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'show'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/lupa-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordRecoveryController::class, 'send'])->middleware('throttle:login')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->middleware('throttle:30,1')->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:login')->name('password.reset.store');
});
Route::middleware(['auth', CurrentSession::class])->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get(
        '/password',
        fn() => auth()->user()->temporary_until ? view('auth.password') : to_route('dashboard'),
    )->name('password.edit');
    Route::post('/password', [AuthController::class, 'change'])->name('password.update');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profil/email/verifikasi', [ProfileController::class, 'confirmForm'])->name('profile.email.confirm');
    Route::middleware('throttle:profile-write')->group(function () {
        Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/email', [ProfileController::class, 'requestEmail'])->middleware('throttle:profile-email')->name('profile.email.request');
        Route::post('/profil/email/verifikasi', [ProfileController::class, 'confirmEmail'])->name('profile.email.verify');
        Route::patch('/profil/password', [ProfileController::class, 'changePassword'])->name('profile.password.update');
    });
    Route::get('/referensi/{kind}', [CatalogController::class, 'index'])
        ->whereIn('kind', ['kategori', 'jenis', 'pemberi'])
        ->name('catalog');
    Route::middleware(Role::class . ':admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/pengguna', [AccountsController::class, 'index'])->name('users');
            Route::post('/pengguna', [AccountsController::class, 'store'])->name('users.store');
            Route::post('/pengguna/{account}/reset', [AccountsController::class, 'reset'])->name(
                'users.reset',
            );
            Route::get('/password-sementara', [AccountsController::class, 'credentials'])->name(
                'credentials',
            );
            Route::post('/referensi/{kind}', [CatalogController::class, 'store'])
                ->whereIn('kind', ['kategori', 'jenis', 'pemberi'])
                ->name('catalog.store');
        });
    Route::middleware(Role::class . ':user')->group(function () {
        Route::post('/referensi/{kind}', [CatalogController::class, 'store'])
            ->whereIn('kind', ['kategori', 'jenis', 'pemberi'])
            ->name('catalog.store');
        Route::get('/hutang', [DebtController::class, 'index'])->name('debts.index');
        Route::get('/hutang/tambah', [DebtController::class, 'create'])->name('debts.create');
        Route::post('/hutang', [DebtController::class, 'store'])->name('debts.store');
        Route::get('/hutang/arsip', [DebtLifecycleController::class, 'archiveList'])->name('debts.archive');
        Route::get('/hutang/tempat-sampah', [DebtLifecycleController::class, 'trash'])->name('debts.trash');
        Route::get('/hutang/audit', [DebtLifecycleController::class, 'audit'])->name('debts.audit');
        Route::get('/hutang/{debt}/edit', [DebtLifecycleController::class, 'edit'])->name('debts.edit');
        Route::put('/hutang/{debt}', [DebtLifecycleController::class, 'update'])->name('debts.update');
        Route::get('/hutang/{debt}/hapus', [DebtLifecycleController::class, 'deleteConfirm'])->name('debts.delete.confirm');
        Route::delete('/hutang/{debt}', [DebtLifecycleController::class, 'destroy'])->name('debts.destroy');
        Route::patch('/hutang/{debt}/pulihkan', [DebtLifecycleController::class, 'restore'])->name('debts.restore');
        Route::get('/hutang/{debt}/hapus-permanen', [DebtLifecycleController::class, 'purgeConfirm'])->name('debts.purge.confirm');
        Route::delete('/hutang/{debt}/hapus-permanen', [DebtLifecycleController::class, 'forceDelete'])->name('debts.purge');
        Route::patch('/hutang/{debt}/arsip', [DebtLifecycleController::class, 'archive'])->name('debts.archive.store');
        Route::patch('/hutang/{debt}/keluar-arsip', [DebtLifecycleController::class, 'unarchive'])->name('debts.unarchive');
        Route::patch('/hutang/{debt}/cicilan/{installment}/bayar/{payment}', [DebtLifecycleController::class, 'correctPayment'])->name('payments.correct');
        Route::delete('/hutang/{debt}/cicilan/{installment}/bayar/{payment}', [DebtLifecycleController::class, 'cancelPayment'])->name('payments.cancel');
        Route::get('/hutang/{debt}', [DebtController::class, 'show'])->name('debts.show');
        Route::post('/hutang/{debt}/cicilan/{installment}/bayar', [
            DebtController::class,
            'pay',
        ])->name('payments.store');
        Route::get('/jadwal', [DebtController::class, 'schedule'])->name('schedule');
        Route::get('/pembayaran', [DebtController::class, 'history'])->name('history');
    });
});
