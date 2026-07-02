<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ProductCreated;
use App\Events\ProductDeleted;
use App\Events\ProductUpdated;
use App\Events\StockThresholdReached;
use App\Listeners\LogProductCreated;
use App\Listeners\LogProductDeleted;
use App\Listeners\LogProductUpdated;
use App\Listeners\SendLowStockNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * EventServiceProvider — maps all domain events to their listeners.
 */
final class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, list<class-string>>
     */
    protected $listen = [
        ProductCreated::class => [
            LogProductCreated::class,
        ],

        ProductUpdated::class => [
            LogProductUpdated::class,
        ],

        ProductDeleted::class => [
            LogProductDeleted::class,
        ],

        StockThresholdReached::class => [
            SendLowStockNotification::class,
        ],
    ];

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
