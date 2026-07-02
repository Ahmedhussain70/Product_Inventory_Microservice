<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ProductCreated;
use Illuminate\Support\Facades\Log;

/**
 * LogProductCreated — logs when a product is created.
 */
final class LogProductCreated
{
    /**
     * Handle the ProductCreated event.
     */
    public function handle(ProductCreated $event): void
    {
        Log::channel('daily')->info('[ProductCreated] New product added to inventory.', [
            'product_id' => $event->product->id,
            'sku'        => $event->product->sku,
            'name'       => $event->product->name,
            'price'      => $event->product->price,
            'status'     => $event->product->status->value,
            'timestamp'  => now()->toIso8601String(),
        ]);
    }
}
