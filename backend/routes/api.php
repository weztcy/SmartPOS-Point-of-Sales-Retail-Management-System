<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SalesController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['status' => 'ok', 'app' => 'SmartPOS']);
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1,pos-login:');
Route::post('/auth/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:3,1,pos-forgot:');
Route::post('/auth/reset-password', [AuthController::class, 'reset'])->middleware('throttle:6,1,pos-reset:');
Route::middleware(['pos.auth', 'throttle:240,1,pos-api:'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/password', [AuthController::class, 'password']);
    Route::get('/settings', [CatalogController::class, 'settings']);
    Route::put('/settings', [CatalogController::class, 'updateSettings']);
    Route::get('/customers/{id}/history', [CatalogController::class, 'customerHistory']);
    Route::get('/sales', [SalesController::class, 'index']);
    Route::post('/sales', [SalesController::class, 'store']);
    Route::get('/sales/{id}', [SalesController::class, 'show']);
    Route::post('/sales/{id}/void', [SalesController::class, 'reverse']);
    Route::post('/sales/{id}/returns', [SalesController::class, 'reverse']);
    Route::get('/held-carts', [SalesController::class, 'holds']);
    Route::post('/held-carts', [SalesController::class, 'hold']);
    Route::delete('/held-carts/{id}', [SalesController::class, 'deleteHold']);
    Route::get('/inventory/reconciliation', [InventoryController::class, 'reconcile']);
    Route::get('/inventory/stocks', [InventoryController::class, 'stocks']);
    Route::get('/inventory/movements', [InventoryController::class, 'movements']);
    Route::post('/inventory/adjustments', [InventoryController::class, 'adjust']);
    Route::get('/purchase-receipts', [InventoryController::class, 'receipts']);
    Route::get('/purchase-receipts/{id}', [InventoryController::class, 'receiptDetail']);
    Route::post('/purchase-receipts', [InventoryController::class, 'receipt']);
    Route::post('/purchase-receipts/{id}/post', [InventoryController::class, 'postReceipt']);
    Route::get('/inventory/transfers', [InventoryController::class, 'transfers']);
    Route::post('/inventory/transfers', [InventoryController::class, 'transfer']);
    Route::post('/inventory/transfers/{id}/receive', [InventoryController::class, 'receiveTransfer']);
    Route::get('/reports/cashiers', [ReportsController::class, 'cashiers']);
    Route::get('/reports/sales', [ReportsController::class, 'report']);
    Route::get('/reports/sales/export', [ReportsController::class, 'export']);
    Route::get('/audit-logs', [ReportsController::class, 'audit']);
    Route::get('/{table}', [CatalogController::class, 'index'])->whereIn('table', ['products', 'categories', 'suppliers', 'customers', 'users', 'branches']);
    Route::post('/{table}', [CatalogController::class, 'save'])->whereIn('table', ['products', 'categories', 'suppliers', 'customers', 'users', 'branches']);
    Route::put('/{table}/{id}', [CatalogController::class, 'save'])->whereIn('table', ['products', 'categories', 'suppliers', 'customers', 'users', 'branches']);
});
