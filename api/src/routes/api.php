<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\AdminController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.  These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group.  Enjoy building your API!
|
*/

// Health check
Route::get('/health', HealthController::class);

// Public search endpoint
Route::get('/search', SearchController::class)->name('search');

// Order endpoints
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{id}', [OrderController::class, 'show']);

// Admin authentication
Route::post('/admin/login', [AdminController::class, 'login']);

// Admin‑protected routes require a valid bearer token.  The
// CheckAdminToken middleware checks the Authorization header
// against the ADMIN_API_TOKEN environment variable.
Route::middleware('admin.auth')->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);
    Route::get('/orders', [AdminController::class, 'orders']);
    Route::get('/orders/{id}', [AdminController::class, 'order']);
    Route::put('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);
    Route::post('/products/import', [AdminController::class, 'importProducts']);
    Route::post('/products/{id}/toggle-prescription', [AdminController::class, 'togglePrescription']);
    Route::post('/reindex', [AdminController::class, 'reindex']);
    Route::get('/settings', [AdminController::class, 'settings']);
    Route::post('/settings', [AdminController::class, 'saveSettings']);
});