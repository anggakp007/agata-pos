<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.submit');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
    Route::get('/sales', [PosController::class, 'sales'])->name('sales.index');
    Route::get('/sales/{sale}', [PosController::class, 'show'])->name('sales.show');
    Route::get('/customers', fn () => redirect('/master/customers'))->name('customers.index');
    Route::get('/master/customers', [MasterController::class, 'index'])->defaults('type', 'customers')->name('customers.manage');
    Route::post('/master/customers', [MasterController::class, 'store'])->defaults('type', 'customers')->name('customers.store');
    Route::put('/master/customers/{id}', [MasterController::class, 'update'])->defaults('type', 'customers')->name('customers.update');
    Route::delete('/master/customers/{id}', [MasterController::class, 'destroy'])->defaults('type', 'customers')->name('customers.destroy');
    Route::middleware('role:admin')->group(function () {
        Route::get('/master/{type}', [MasterController::class, 'index'])->whereIn('type', ['categories', 'customers', 'suppliers'])->name('master.index');
        Route::post('/master/{type}', [MasterController::class, 'store'])->name('master.store');
        Route::put('/master/{type}/{id}', [MasterController::class, 'update'])->name('master.update');
        Route::delete('/master/{type}/{id}', [MasterController::class, 'destroy'])->name('master.destroy');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/stock-adjustments', [StockController::class, 'index'])->name('stock.index');
        Route::post('/stock-adjustments', [StockController::class, 'store'])->name('stock.store');
        Route::get('/receivables', [DebtController::class, 'receivables'])->name('receivables.index');
        Route::post('/receivables/{receivable}/pay', [DebtController::class, 'payReceivable'])->name('receivables.pay');
        Route::get('/payables', [DebtController::class, 'payables'])->name('payables.index');
        Route::post('/payables/{payable}/pay', [DebtController::class, 'payPayable'])->name('payables.pay');
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
        Route::get('/reports/{type}', [ReportController::class, 'debts'])->whereIn('type', ['receivables', 'payables'])->name('reports.debts');
    });
});
