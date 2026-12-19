
<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionImportController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::patch('/locale', [ProfileController::class, 'updateLocale'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::resource('accounts', AccountController::class)->except(['destroy']);
    Route::patch('accounts/{account}/archive', [AccountController::class, 'archive'])->name('accounts.archive');
    Route::patch('accounts/{account}/restore', [AccountController::class, 'restore'])->name('accounts.restore');

    Route::get('transactions/import', [TransactionImportController::class, 'showImportForm'])
        ->name('transactions.import.form');
    Route::get('transactions/import/result', [TransactionImportController::class, 'importResult'])
        ->name('transactions.import.result');
    Route::resource('transactions', TransactionController::class);
    Route::resource('transfers', TransferController::class);

    Route::post('transactions/import', [TransactionImportController::class, 'importUpload'])
        ->middleware('auth')
        ->name('transactions.import');
    Route::post('transactions/import/confirm', [TransactionImportController::class, 'importConfirm'])
        ->middleware('auth')
        ->name('transactions.import.confirm');

    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::resource('budgets', BudgetController::class);

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggle'])
        ->name('categories.toggle');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('/profile/upload-photo', [ProfileController::class, 'uploadPhoto'])->name('profile.uploadPhoto');
    Route::post('/profile/delete-photo', [ProfileController::class, 'deletePhoto'])->name('profile.deletePhoto');

    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
