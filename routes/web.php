<?php

use App\Http\Controllers\AdminKeuanganController;
use App\Http\Controllers\AdminWebsiteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasirPosController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PengurusController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\WaliDonaturController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->dashboardRouteName())
        : redirect()->route('login');
})->name('home');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Flip Webhook (CSRF-exempt in bootstrap/app.php)
Route::post('/webhooks/flip', [PaymentController::class, 'flipWebhook'])->name('webhooks.flip');

// Payment Checkout & Sandbox Simulator
Route::middleware('auth')->group(function () {
    Route::get('/pembayaran/{referenceCode}', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::post('/pembayaran/{referenceCode}/simulasi-bayar', [PaymentController::class, 'simulatePay'])->name('payment.simulate');
});

// 1. Donatur / Wali Santri
Route::middleware(['auth', 'role:'.User::ROLE_WALI_DONATUR.','.User::ROLE_ADMIN_KEUANGAN])
    ->prefix('wali')
    ->name('wali.')
    ->group(function () {
        Route::get('/', [WaliDonaturController::class, 'dashboard'])->name('dashboard');
        Route::post('/kirim-dana', [WaliDonaturController::class, 'storeFunding'])->name('funding.store');
    });

// 2. Santri
Route::middleware(['auth', 'role:'.User::ROLE_SANTRI])
    ->prefix('santri')
    ->name('santri.')
    ->group(function () {
        Route::get('/', [SantriController::class, 'dashboard'])->name('dashboard');
        Route::post('/ewallet', [SantriController::class, 'updateEwallet'])->name('ewallet.update');
        Route::post('/ajukan-pencairan', [SantriController::class, 'requestDisbursement'])->name('disbursement.request');
    });

// 3. Pengurus Santri
Route::middleware(['auth', 'role:'.User::ROLE_PENGURUS_SANTRI.','.User::ROLE_ADMIN_KEUANGAN])
    ->prefix('pengurus')
    ->name('pengurus.')
    ->group(function () {
        Route::get('/', [PengurusController::class, 'dashboard'])->name('dashboard');
        Route::get('/pencairan/riwayat', [PengurusController::class, 'disbursementHistory'])->name('disbursement.history');
        Route::post('/santri', [PengurusController::class, 'storeSantri'])->name('santri.store');
        Route::put('/santri/{santri}', [PengurusController::class, 'updateSantri'])->name('santri.update');
        Route::post('/pencairan/{disbursement}/acc', [PengurusController::class, 'approveDisbursement'])->name('disbursement.approve');
        Route::post('/pencairan/{disbursement}/tolak', [PengurusController::class, 'rejectDisbursement'])->name('disbursement.reject');
    });

// 4. Admin Keuangan
Route::middleware(['auth', 'role:'.User::ROLE_ADMIN_KEUANGAN])
    ->prefix('admin-keuangan')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminKeuanganController::class, 'dashboard'])->name('dashboard');
        Route::get('/buku-besar', [AdminKeuanganController::class, 'ledger'])->name('ledger');
        Route::get('/buku-besar/data', [AdminKeuanganController::class, 'filterLedgers'])->name('ledger.data');
        Route::get('/buku-besar/export', [AdminKeuanganController::class, 'exportLedgers'])->name('ledger.export');
        Route::post('/pengaturan', [AdminKeuanganController::class, 'updateSettings'])->name('settings.update');
        Route::post('/alokasi-donasi', [AdminKeuanganController::class, 'allocateCommonPool'])->name('pool.allocate');
        Route::post('/jadwal', [AdminKeuanganController::class, 'storeSchedule'])->name('schedules.store');
        Route::post('/jadwal/{schedule}/jalankan', [AdminKeuanganController::class, 'runSchedule'])->name('schedules.run');
        Route::post('/pencairan/{disbursement}/flip', [AdminKeuanganController::class, 'executeFlip'])->name('disbursement.flip');
        Route::post('/pencairan/{disbursement}/manual', [AdminKeuanganController::class, 'executeManual'])->name('disbursement.manual');
    });

// Admin Website
Route::middleware(['auth', 'role:' . User::ROLE_ADMIN_WEBSITE])
    ->prefix('admin-website')
    ->name('website.')
    ->group(function () {
        Route::get('/', [AdminWebsiteController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminWebsiteController::class, 'users'])->name('users.index');
        Route::get('/roles', [AdminWebsiteController::class, 'roles'])->name('roles');
        Route::get('/user-roles', [AdminWebsiteController::class, 'userRoles'])->name('user-roles');
        Route::put('/biaya-transaksi', [AdminWebsiteController::class, 'updateFees'])->name('fees.update');
        Route::post('/users', [AdminWebsiteController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}/roles', [AdminWebsiteController::class, 'updateUserRoles'])->name('users.roles.update');
    });

// 5. Kasir Koperasi (POS & Produk)
Route::middleware(['auth', 'role:'.User::ROLE_KASIR_KOPERASI.','.User::ROLE_ADMIN_KEUANGAN])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/pos', [KasirPosController::class, 'pos'])->name('pos');
        Route::get('/lookup-santri', [KasirPosController::class, 'lookupSantri'])->name('lookup.santri');
        Route::get('/lookup-product', [KasirPosController::class, 'lookupProduct'])->name('lookup.product');
        Route::post('/checkout', [KasirPosController::class, 'checkout'])->name('checkout');
        Route::get('/struk/{transaction}', [KasirPosController::class, 'receipt'])->name('receipt');

        Route::get('/produk', [KasirPosController::class, 'products'])->name('products');
        Route::post('/produk', [KasirPosController::class, 'storeProduct'])->name('products.store');
        Route::post('/produk/{product}/stok', [KasirPosController::class, 'adjustStock'])->name('products.stock');
    });
