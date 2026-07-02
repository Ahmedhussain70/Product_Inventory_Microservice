<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * ProductStatus — backed enum representing the lifecycle state of a product.
 *
 * Values:
 *  - active:       Product is available for sale/use.
 *  - inactive:     Product is temporarily unavailable.
 *  - discontinued: Product is permanently retired.
 */
enum ProductStatus: string
{
    case Active       = 'active';
    case Inactive     = 'inactive';
    case Discontinued = 'discontinued';

    /**
     * Return all valid enum values as a plain string array.
     *
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Return a human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active       => 'Active',
            self::Inactive     => 'Inactive',
            self::Discontinued => 'Discontinued',
        };
    }

    /**
     * Determine whether a product with this status is available.
     */
    public function isAvailable(): bool
    {
        return $this === self::Active;
    }

    /**
     * Return the CSS/UI badge colour hint for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Active       => 'green',
            self::Inactive     => 'yellow',
            self::Discontinued => 'red',
        };
    }
}
