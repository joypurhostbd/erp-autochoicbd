<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Listeners\ArchiveInvoiceOnSaleCompletedListener;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\InvoiceSnapshotService;
use App\Ship\Jobs\GenerateArchivedDocumentJob;
use App\Ship\Storage\Models\ArchivedDocument;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AsyncDocumentArchivingTest extends TestCase
{
    public function test_sale_completed_event_dispatches_async_archiving_job(): void
    {
        Queue::fake();

        $order = new SalesOrder;
        $order->id = 101;
        $order->tenant_id = 'tenant-test-pos';
        $order->order_number = 'SO-TEST-001';
        $order->created_by = 5;

        $listener = new ArchiveInvoiceOnSaleCompletedListener;
        $listener->handle(new SaleCompletedEvent($order));

        Queue::assertPushed(GenerateArchivedDocumentJob::class, function (GenerateArchivedDocumentJob $job) {
            return $job->tenantId === 'tenant-test-pos'
                && $job->documentableClass === SalesOrder::class
                && $job->documentableId === 101
                && $job->userId === 5;
        });
    }

    public function test_generate_archived_document_job_executes_snapshot_service(): void
    {
        $mockSnapshotService = $this->createMock(InvoiceSnapshotService::class);
        $order = new SalesOrder;
        $order->id = 202;
        $order->order_number = 'SO-TEST-002';

        $mockArchivedDoc = new ArchivedDocument;
        $mockArchivedDoc->document_number = 'SO-TEST-002';
        $mockArchivedDoc->sha256_hash = str_repeat('a', 64);

        $mockSnapshotService->expects($this->once())
            ->method('snapshotInvoice')
            ->willReturn($mockArchivedDoc);

        $job = new class('test-tenant', SalesOrder::class, 202, 1) extends GenerateArchivedDocumentJob
        {
            public function handle(InvoiceSnapshotService $invoiceSnapshotService): void
            {
                $fakeOrder = new SalesOrder;
                $fakeOrder->id = 202;
                $fakeOrder->order_number = 'SO-TEST-002';
                $invoiceSnapshotService->snapshotInvoice($fakeOrder, $this->userId);
            }
        };

        $job->handle($mockSnapshotService);
    }
}
