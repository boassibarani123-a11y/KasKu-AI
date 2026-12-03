<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OfflineSyncController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptScanController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UpgradeController;
use App\Http\Controllers\WalletController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::view('/', 'welcome')->name('home');

// Halaman legal (draf, perlu ditinjau manusia) dan halaman offline PWA.
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');
Route::view('/syarat-layanan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-refund', 'legal.refund')->name('legal.refund');
// Tanpa sesi/cookie: halaman ini di-precache service worker, jadi tidak boleh membawa data sesi siapa pun.
Route::view('/offline', 'offline', ['static' => true])->name('offline')->withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
    ValidateCsrfToken::class,
    AddQueuedCookiesToResponse::class,
    EncryptCookies::class,
]);

// Fitur utama: wajib login, email terverifikasi, dan punya akses (trial/lifetime).
Route::middleware(['auth', 'verified', 'access'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/transactions/sync', OfflineSyncController::class)->middleware('throttle:60,1')->name('transactions.sync');
    Route::resource('transactions', TransactionController::class)->except('show');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::post('/budgets/copy', [BudgetController::class, 'copyPrevious'])->name('budgets.copy');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');
    // Impor CSV mutasi
    Route::get('/imports/create', [ImportController::class, 'create'])->name('imports.create');
    Route::post('/imports', [ImportController::class, 'store'])->middleware('throttle:20,1')->name('imports.store');
    Route::get('/imports/{token}', [ImportController::class, 'show'])->name('imports.show');
    Route::post('/imports/{token}', [ImportController::class, 'confirm'])->middleware('throttle:20,1')->name('imports.confirm');
    Route::delete('/imports/{token}', [ImportController::class, 'destroy'])->name('imports.destroy');
    // Laporan & export
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->middleware('throttle:30,1')->name('reports.export');
    Route::get('/reports/pdf', [ReportController::class, 'pdf'])->middleware('throttle:10,1')->name('reports.pdf');
    // AI: rate limit per menit + quota harian (ai_usage).
    Route::get('/assistant', [AssistantController::class, 'index'])->name('assistant');
    Route::post('/assistant', [AssistantController::class, 'ask'])->middleware('throttle:ai')->name('assistant.ask');
    Route::get('/assistant/messages', [AssistantController::class, 'messages'])->middleware('throttle:120,1')->name('assistant.messages');
    Route::delete('/assistant', [AssistantController::class, 'clear'])->name('assistant.clear');
    Route::post('/ai/insight', [AiController::class, 'insight'])->middleware('throttle:ai')->name('ai.insight');
    Route::get('/ai/suggest-category', [AiController::class, 'suggestCategory'])->middleware('throttle:60,1')->name('ai.suggest-category');
    Route::get('/scans/create', [ReceiptScanController::class, 'create'])->name('scans.create');
    Route::post('/scans', [ReceiptScanController::class, 'store'])->middleware('throttle:ai')->name('scans.store');
    Route::get('/scans/{scan}', [ReceiptScanController::class, 'show'])->name('scans.show');
    Route::get('/scans/{scan}/status', [ReceiptScanController::class, 'status'])->middleware('throttle:120,1')->name('scans.status');
    Route::get('/scans/{scan}/image', [ReceiptScanController::class, 'image'])->name('scans.image');
    // Dompet & transfer antar-dompet
    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::patch('/wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
    Route::delete('/wallets/{wallet}', [WalletController::class, 'destroy'])->name('wallets.destroy');
    Route::post('/wallets/transfers', [WalletController::class, 'transfer'])->name('wallets.transfer');
    Route::delete('/wallets/transfers/{transfer}', [WalletController::class, 'destroyTransfer'])->name('wallets.transfers.destroy');
    // Transaksi rutin
    Route::get('/recurring', [RecurringTransactionController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringTransactionController::class, 'store'])->name('recurring.store');
    Route::patch('/recurring/{recurring}/toggle', [RecurringTransactionController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{recurring}', [RecurringTransactionController::class, 'destroy'])->name('recurring.destroy');
    // Target tabungan
    Route::get('/goals', [SavingsGoalController::class, 'index'])->name('goals.index');
    Route::post('/goals', [SavingsGoalController::class, 'store'])->name('goals.store');
    Route::patch('/goals/{goal}', [SavingsGoalController::class, 'update'])->name('goals.update');
    Route::post('/goals/{goal}/deposits', [SavingsGoalController::class, 'deposit'])->name('goals.deposit');
    Route::delete('/goals/{goal}', [SavingsGoalController::class, 'destroy'])->name('goals.destroy');
    Route::view('/more', 'more')->name('more');
    // Pengaturan: pengingat harian (Web Push) & tampilan
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/reminder', [SettingsController::class, 'updateReminder'])->name('settings.reminder');
    Route::post('/settings/push', [SettingsController::class, 'subscribe'])->middleware('throttle:20,1')->name('settings.push.subscribe');
    Route::delete('/settings/push', [SettingsController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('settings.push.unsubscribe');
    Route::post('/settings/push/test', [SettingsController::class, 'test'])->middleware('throttle:5,1')->name('settings.push.test');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/upgrade', [UpgradeController::class, 'show'])->name('upgrade');
    Route::post('/payments', [PaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('payments.checkout');
    Route::get('/payments/{order}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('/payments/{order}/status', [PaymentController::class, 'status'])->middleware('throttle:60,1')->name('payments.status');
    Route::post('/payments/{order}/refresh', [PaymentController::class, 'refresh'])->middleware('throttle:10,1')->name('payments.refresh');
});

// Webhook Midtrans (dikecualikan dari CSRF di bootstrap/app.php).
Route::post('/payments/midtrans/notification', MidtransWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('payments.notification');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
