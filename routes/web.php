<?php

use App\Http\Controllers\ApprovalQueueController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExternalQuotationController;
use App\Http\Controllers\ProspectController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Seluruh aplikasi di balik login (termasuk tampilan eksternal penawaran!)
Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Penawaran & Studi Kelayakan
    Route::get('/penawaran', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/penawaran/buat', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/penawaran', [QuotationController::class, 'store'])->name('quotations.store');
    Route::post('/penawaran/simulasi', [QuotationController::class, 'simulate'])->name('quotations.simulate');
    Route::post('/penawaran/hitung-jarak', [QuotationController::class, 'calculateDistance'])->name('quotations.calculate-distance');
    Route::get('/template-biaya/{template}/items', [QuotationController::class, 'templateItems'])->name('cost-templates.items');

    // Detail Internal & Cetak Internal
    Route::get('/penawaran/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::get('/penawaran/{quotation}/edit', [QuotationController::class, 'edit'])->name('quotations.edit');
    Route::put('/penawaran/{quotation}', [QuotationController::class, 'update'])->name('quotations.update');
    Route::get('/penawaran/{quotation}/cetak-internal', [QuotationController::class, 'printInternal'])->name('quotations.print-internal');

    // Tampilan EKSTERNAL TERPISAH (route + controller + DTO + view terpisah, tetap di balik login)
    Route::get('/penawaran/{quotation}/eksternal', [ExternalQuotationController::class, 'show'])->name('quotations.external');

    // Aksi State Machine Penawaran
    Route::post('/penawaran/{quotation}/ajukan', [QuotationController::class, 'submit'])->name('quotations.submit');
    Route::post('/penawaran/{quotation}/buat-revisi', [QuotationController::class, 'createRevision'])->name('quotations.create-revision');

    Route::middleware('role:finance,admin')->group(function () {
        Route::get('/review-finance', [ApprovalQueueController::class, 'financeQueue'])->name('queues.finance');
        Route::post('/penawaran/{quotation}/mulai-review', [QuotationController::class, 'startReview'])->name('quotations.start-review');
        Route::post('/penawaran/{quotation}/acc-finance', [QuotationController::class, 'financeApprove'])->name('quotations.finance-approve');
        Route::post('/penawaran/{quotation}/kirim-manajemen', [QuotationController::class, 'sendToManagement'])->name('quotations.send-management');
        Route::post('/penawaran/{quotation}/minta-revisi', [QuotationController::class, 'financeRequestRevision'])->name('quotations.finance-revision');
    });

    Route::middleware('role:management,admin')->group(function () {
        Route::get('/persetujuan-manajemen', [ApprovalQueueController::class, 'managementQueue'])->name('queues.management');
        Route::post('/penawaran/{quotation}/setujui', [QuotationController::class, 'managementApprove'])->name('quotations.management-approve');
        Route::post('/penawaran/{quotation}/tolak', [QuotationController::class, 'managementReject'])->name('quotations.management-reject');
    });

    // Master Prospek
    Route::resource('prospek', ProspectController::class)
        ->parameters(['prospek' => 'prospect'])
        ->names('prospects')
        ->except(['show']);

    // Pengaturan, Master Referensi Bahan Bakar, Tarif PRS, Template Biaya, Pengguna
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan/umum', [SettingsController::class, 'updateGeneral'])->name('settings.update-general');
    Route::put('/pengaturan/bahan-bakar/{fuelReference}', [SettingsController::class, 'updateFuelReference'])->name('settings.fuel-update');
    Route::post('/pengaturan/prs', [SettingsController::class, 'storePrsTariff'])->name('settings.prs-store');
    Route::put('/pengaturan/prs/{prsTariff}', [SettingsController::class, 'updatePrsTariff'])->name('settings.prs-update');
    Route::post('/pengaturan/template-biaya', [SettingsController::class, 'storeCostTemplate'])->name('settings.template-store');
    Route::delete('/pengaturan/template-biaya/{costTemplate}', [SettingsController::class, 'destroyCostTemplate'])->name('settings.template-destroy');
    Route::post('/pengaturan/pengguna', [SettingsController::class, 'storeUser'])->name('settings.users-store');
    Route::put('/pengaturan/pengguna/{user}', [SettingsController::class, 'updateUser'])->name('settings.users-update');
});
