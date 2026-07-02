<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * AppServiceProvider — core application bootstrapping.
 *
 * Configures:
 *  - API rate limiting (100 req/min per IP, configurable via .env)
 *  - Any global application-level setup
 */
final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     *
     * The 'api' limiter is applied to all /api/* routes via bootstrap/app.php.
     * The limit is configurable via INVENTORY_RATE_LIMIT in .env (default: 100/min).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $maxAttempts = (int) config('inventory.rate_limit.max_attempts', 100);

            return Limit::perMinute($maxAttempts)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers): \Illuminate\Http\JsonResponse {
                    return response()->json([
                        'success' => false,
                        'message' => 'Too many requests. Please slow down.',
                        'retry_after' => $headers['Retry-After'] ?? 60,
                    ], 429)->withHeaders($headers);
                });
        });
    }
}
