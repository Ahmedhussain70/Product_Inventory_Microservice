<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductUpdated;
use Illuminate\Support\Facades\Log;

/**
 * LogProductUpdated — logs when a product is updated.
 */
final class LogProductUpdated
{
    /**
     * Handle the ProductUpdated event.
     */
    public function handle(ProductUpdated $event): void
    {
        Log::channel('daily')->info('[ProductUpdated] Product record modified.', [
            'product_id' => $event->product->id,
            'sku'        => $event->product->sku,
            'name'       => $event->product->name,
            'status'     => $event->product->status->value,
            'timestamp'  => now()->toIso8601String(),
        ]);
    }
}
