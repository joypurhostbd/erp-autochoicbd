<?php

declare(strict_types=1);

namespace App\Modules\Sales\Jobs;

use App\Modules\Crm\Services\CustomerService;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessSalesOrderFulfillmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public int $tries = 3;

    public function __construct(
        public int $salesOrderId,
        public string $tenantId,
        public ?int $userId = null
    ) {}

    public function handle(
        StockService $stockService,
        BatchPricingService $batchPricingService,
        CustomerService $customerService
    ): void {
        if (! tenancy()->initialized || tenancy()->tenant?->id !== $this->tenantId) {
            $tenant = Tenant::find($this->tenantId);
            if ($tenant) {
                tenancy()->initialize($tenant);
            }
        }

        $salesOrder = SalesOrder::withoutGlobalScopes()
            ->where('tenant_id', $this->tenantId)
            ->with(['items.product', 'customer', 'warehouse'])
            ->find($this->salesOrderId);

        if (! $salesOrder) {
            Log::error("ProcessSalesOrderFulfillmentJob: SalesOrder {$this->salesOrderId} not found for tenant {$this->tenantId}.");
            $this->releaseLock();

            return;
        }

        $lockKey = $this->getLockKey();
        $totalSerialsCount = 0;
        foreach ($salesOrder->items as $item) {
            $raw = trim((string) ($item->serial_imei ?? ''));
            if ($raw !== '') {
                $totalSerialsCount += count(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $raw))));
            } else {
                $totalSerialsCount += (int) $item->quantity;
            }
        }

        $processedCount = 0;

        try {
            foreach ($salesOrder->items as $item) {
                $serialImei = trim((string) ($item->serial_imei ?? ''));
                if ($serialImei !== '') {
                    $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))));
                    if (! empty($serials)) {
                        // Strict Chunking in batches of 300
                        $chunks = array_chunk($serials, 300);
                        foreach ($chunks as $chunk) {
                            ProductSerial::query()->where('product_id', $item->product_id)
                                ->whereIn('serial_number', $chunk)
                                ->where('status', ProductSerial::STATUS_AVAILABLE)
                                ->where(function ($q) use ($salesOrder) {
                                    $q->where('warehouse_id', $salesOrder->warehouse_id)->orWhereNull('warehouse_id');
                                })
                                ->update([
                                    'status' => ProductSerial::STATUS_SOLD,
                                    'sales_order_item_id' => $item->id,
                                ]);

                            $processedCount += count($chunk);
                            $this->updateProgress($lockKey, $totalSerialsCount, $processedCount);
                        }
                    }
                } else {
                    $processedCount += (int) $item->quantity;
                    $this->updateProgress($lockKey, $totalSerialsCount, $processedCount);
                }
            }

            // Loyalty points handling
            if ($salesOrder->customer_id && $salesOrder->customer) {
                $customer = $salesOrder->customer;
                if (! $salesOrder->loyalty_points_earned) {
                    $earned = $customerService->calculatePointsEarned($salesOrder->total_amount);
                    $salesOrder->update([
                        'loyalty_points_earned' => $earned,
                        'is_loyalty_eligible' => true,
                    ]);
                    if ($earned > 0) {
                        $customer->increment('loyalty_points', $earned);
                    }
                }
                if ($salesOrder->loyalty_points_used > 0) {
                    $customer->decrement('loyalty_points', $salesOrder->loyalty_points_used);
                }
            }

            // Complete and release user lock
            $this->releaseLock();
            Log::info("ProcessSalesOrderFulfillmentJob: Completed order #{$salesOrder->order_number} ({$processedCount} items processed in 300-chunks).");
        } catch (Throwable $e) {
            Log::error('ProcessSalesOrderFulfillmentJob Error: '.$e->getMessage(), [
                'order_id' => $this->salesOrderId,
                'trace' => $e->getTraceAsString(),
            ]);
            $this->releaseLock();
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $this->releaseLock();
    }

    protected function getLockKey(): string
    {
        $uid = $this->userId ?: 0;

        return "tenant:{$this->tenantId}:sales_lock:user:{$uid}";
    }

    protected function updateProgress(string $lockKey, int $total, int $processed): void
    {
        $percent = $total > 0 ? (int) round(($processed / $total) * 100) : 100;
        app('globalCache')->put($lockKey, [
            'is_locked' => true,
            'order_id' => $this->salesOrderId,
            'total' => $total,
            'processed' => $processed,
            'progress' => min(100, $percent),
            'updated_at' => now()->toIso8601String(),
        ], 300);
    }

    protected function releaseLock(): void
    {
        app('globalCache')->forget($this->getLockKey());
    }
}
