<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReceiptScanController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UpgradeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Fitur utama: wajib login, email terverifikasi, dan punya akses (trial/lifetime).
Route::middleware(['auth', 'verified', 'access'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('transactions', TransactionController::class)->except('show');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::post('/budgets/copy', [BudgetController::class, 'copyPrevious'])->name('budgets.copy');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');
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
    Route::view('/more', 'more')->name('more');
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
