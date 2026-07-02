<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StockThresholdReached;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * SendLowStockNotification — handles the StockThresholdReached event.
 *
 * Implements ShouldQueue so it runs asynchronously without
 * blocking the API response. In production, extend this to send
 * email/Slack/PagerDuty alerts via a Notification or Mailable.
 */
final class SendLowStockNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The queue this listener is pushed onto.
     */
    public string $queue = 'notifications';

    /**
     * Number of times to attempt the job before failing.
     */
    public int $tries = 3;

    /**
     * Handle the StockThresholdReached event.
     */
    public function handle(StockThresholdReached $event): void
    {
        $product = $event->product;

        Log::warning('LOW STOCK ALERT: Product stock has reached or fallen below threshold.', [
            'product_id'      => $product->id,
            'sku'             => $product->sku,
            'name'            => $product->name,
            'stock_quantity'  => $product->stock_quantity,
            'threshold'       => $product->low_stock_threshold,
            'status'          => $product->status->value,
            'alert_channel'   => 'log',
            'timestamp'       => now()->toIso8601String(),
        ]);

        // TODO: Replace with a real notification dispatch, e.g.:
        // Notification::route('mail', config('inventory.alerts.email'))
        //     ->notify(new LowStockNotification($product));
        //
        // Notification::route('slack', config('inventory.alerts.slack_webhook'))
        //     ->notify(new LowStockNotification($product));
    }

    /**
     * Handle a job failure.
     */
    public function failed(StockThresholdReached $event, \Throwable $exception): void
    {
        Log::error('Failed to send low stock notification.', [
            'product_id' => $event->product->id,
            'sku'        => $event->product->sku,
            'error'      => $exception->getMessage(),
        ]);
    }
}
