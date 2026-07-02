<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductDeleted;
use Illuminate\Support\Facades\Log;

/**
 * LogProductDeleted — logs when a product is soft-deleted.
 */
final class LogProductDeleted
{
    /**
     * Handle the ProductDeleted event.
     */
    public function handle(ProductDeleted $event): void
    {
        Log::channel('daily')->info('[ProductDeleted] Product soft-deleted from inventory.', [
            'product_id' => $event->productId,
            'sku'        => $event->sku,
            'timestamp'  => now()->toIso8601String(),
        ]);
    }
}
