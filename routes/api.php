<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Cache\RateLimiting\Limit;

/*
|--------------------------------------------------------------------------
| API Routes — Product Inventory Microservice
|--------------------------------------------------------------------------
|
| All routes are versioned under /api/v1/.
| Rate limiting is applied globally to the API via the 'api' rate limiter
| configured in AppServiceProvider (100 req/min per IP).
|
*/

// ─── Health check (no rate limit) ─────────────────────────────────────────────
Route::get('/health', function (): \Illuminate\Http\JsonResponse {
    return response()->json([
        'success' => true,
        'service' => 'Product Inventory Microservice',
        'version' => '1.0.0',
        'status'  => 'healthy',
        'time'    => now()->toIso8601String(),
    ]);
})->name('api.health');

// ─── API v1 ───────────────────────────────────────────────────────────────────
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['throttle:api'])
    ->group(function (): void {

        // ── Products resource ─────────────────────────────────────────────────
        Route::prefix('products')->name('products.')->group(function (): void {

            // GET /api/v1/products/low-stock
            // IMPORTANT: this route must be declared BEFORE {id} to avoid
            // "low-stock" being captured as a UUID parameter.
            Route::get('low-stock', [ProductController::class, 'lowStock'])
                ->name('low-stock');

            // GET    /api/v1/products
            Route::get('/', [ProductController::class, 'index'])
                ->name('index');

            // POST   /api/v1/products
            Route::post('/', [ProductController::class, 'store'])
                ->name('store');

            // GET    /api/v1/products/{id}
            Route::get('{id}', [ProductController::class, 'show'])
                ->name('show');

            // PUT    /api/v1/products/{id}
            Route::put('{id}', [ProductController::class, 'update'])
                ->name('update');

            // DELETE /api/v1/products/{id}
            Route::delete('{id}', [ProductController::class, 'destroy'])
                ->name('destroy');

            // POST   /api/v1/products/{id}/stock
            Route::post('{id}/stock', [ProductController::class, 'adjustStock'])
                ->name('stock.adjust');
        });
    });
