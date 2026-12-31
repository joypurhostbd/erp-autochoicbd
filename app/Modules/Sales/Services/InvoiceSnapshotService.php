<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Storage\Models\ArchivedDocument;
use App\Ship\Storage\Services\DocumentSnapshotService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class InvoiceSnapshotService
{
    public function __construct(
        protected DocumentSnapshotService $documentSnapshotService,
        protected ReceiptService $receiptService
    ) {}

    /**
     * Generate and archive an immutable PDF snapshot for a completed SalesOrder invoice.
     */
    public function snapshotInvoice(SalesOrder $salesOrder, ?int $userId = null, bool $forceRecreate = false): ArchivedDocument
    {
        // Check if an immutable invoice already exists
        if (! $forceRecreate) {
            /** @var ArchivedDocument|null $existing */
            $existing = ArchivedDocument::where('documentable_type', $salesOrder->getMorphClass())
                ->where('documentable_id', $salesOrder->id)
                ->where('document_type', 'invoice')
                ->latest()
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        // 1. Render A4 invoice HTML
        $html = $this->receiptService->generateReceipt(
            salesOrder: $salesOrder,
            template: null,
            forInvoice: true,
            hideSerialBatch: false,
            isPdf: true
        );

        // 2. Compile to PDF binary
        $pdfBinary = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->output();

        // 3. Prepare ledger-invariant metadata snapshot
        $metadata = [
            'order_id' => $salesOrder->id,
            'order_number' => $salesOrder->order_number,
            'order_date' => optional($salesOrder->order_date)->toIso8601String(),
            'customer_id' => $salesOrder->customer_id,
            'warehouse_id' => $salesOrder->warehouse_id,
            'subtotal' => (float) $salesOrder->subtotal,
            'tax_amount' => (float) $salesOrder->tax_amount,
            'discount_amount' => (float) $salesOrder->discount_amount,
            'shipping_cost' => (float) $salesOrder->shipping_cost,
            'total_amount' => (float) $salesOrder->total_amount,
            'paid_amount' => (float) $salesOrder->paid_amount,
            'due_amount' => (float) $salesOrder->due_amount,
            'payment_status' => $salesOrder->payment_status,
            'status' => $salesOrder->status,
        ];

        // 4. Archive snapshot via DocumentSnapshotService
        $document = $this->documentSnapshotService->archive(
            documentable: $salesOrder,
            documentType: 'invoice',
            documentNumber: (string) $salesOrder->order_number,
            binaryContent: (string) $pdfBinary,
            metadata: $metadata,
            createdBy: $userId
        );

        Log::info("Invoice snapshot archived for order {$salesOrder->order_number} (ID: {$salesOrder->id})");

        return $document;
    }
}
