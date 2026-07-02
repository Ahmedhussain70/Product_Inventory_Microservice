<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ProductDeleted — fired after a product is soft-deleted.
 *
 * Carries only the ID and SKU because the model instance
 * is no longer fully accessible after deletion.
 */
final class ProductDeleted
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly string $productId,
        public readonly string $sku,
    ) {}
}
