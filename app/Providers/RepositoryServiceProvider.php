<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Eloquent\ProductRepository;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use Illuminate\Support\ServiceProvider;

/**
 * RepositoryServiceProvider — registers all repository interface bindings.
 *
 * This is the DI wiring layer. Swapping the concrete implementation
 * (e.g., to a cached or mock repository) requires changing only this file.
 */
final class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * All repository interface → concrete implementation bindings.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ProductRepositoryInterface::class => ProductRepository::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        // Bindings are resolved automatically via the $bindings property.
        // Additional singleton or contextual bindings can be added here.
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
