<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Inventory\Services\BatchService;
use Tests\TestCase;

class BatchStockRestorationTest extends TestCase
{
    public function test_batch_service_has_restore_batch_stock_method(): void
    {
        $service = app(BatchService::class);
        $this->assertTrue(method_exists($service, 'restoreBatchStock'));
    }

    public function test_batch_service_has_consume_from_batches_method(): void
    {
        $service = app(BatchService::class);
        $this->assertTrue(method_exists($service, 'consumeFromBatches'));
    }
}
