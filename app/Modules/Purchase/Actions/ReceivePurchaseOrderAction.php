<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Dtos\PurchaseReceiveDto;
use App\Modules\Purchase\Jobs\ProcessPurchaseOrderReceiveJob;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use App\Modules\Purchase\Services\PurchaseReceiveService;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ReceivePurchaseOrderAction extends Action
{
    public const ASYNC_THRESHOLD = 50;

    public function __construct(
        protected PurchaseReceiveService $purchaseReceiveService,
        protected OutboxService $outboxService,
    ) {}

    public function run(PurchaseOrder $po, PurchaseReceiveDto $dto): PurchaseOrder|PurchaseOrderReceiveRun
    {
        $tenantId = (string) tenant('id');
        $userId = auth()->id() ?? 1;

        if (! in_array($po->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
            throw ValidationException::withMessages([
                'error' => ["Only approved or partially received purchase orders can be received. PO #{$po->po_number} is '{$po->status}'."],
            ]);
        }

        // Self-heal stale runs (>10 minutes without update)
        $activeRun = PurchaseOrderReceiveRun::where('purchase_order_id', $po->id)
            ->whereIn('status', [PurchaseOrderReceiveRun::STATUS_PENDING, PurchaseOrderReceiveRun::STATUS_PROCESSING])
            ->latest()
            ->first();

        if ($activeRun && $activeRun->updated_at && $activeRun->updated_at->lt(now()->subMinutes(10))) {
            $activeRun->markFailed('Receive job timed out or worker stalled. Stale run automatically cleared.');
            $activeRun = null;
        }

        if ($activeRun) {
            return $activeRun;
        }

        $totalUnits = 0;
        foreach ($dto->items as $itemData) {
            $totalUnits += (float) ($itemData['received_quantity'] ?? 0);
        }

        $threshold = (int) config('purchase.async_receive_threshold', self::ASYNC_THRESHOLD);

        // Fast-Path: Small everyday receipts process synchronously (< 100ms) with zero queue delay
        if ($totalUnits <= $threshold) {
            return $this->purchaseReceiveService->executeReceiveWorkflow($po, $dto, auth()->user());
        }

        // Heavy Bulk Path: Queued execution with live progress tracking
        $run = PurchaseOrderReceiveRun::create([
            'tenant_id' => $tenantId,
            'purchase_order_id' => $po->id,
            'status' => PurchaseOrderReceiveRun::STATUS_PENDING,
            'payload' => $dto->toArray(),
            'total_serial_units' => (int) round($totalUnits),
            'processed_serial_units' => 0,
            'created_by' => $userId,
        ]);

        try {
            ProcessPurchaseOrderReceiveJob::dispatch($run->id, $tenantId);
        } catch (\Throwable $e) {
            $run->markFailed('Queue dispatch failed: '.$e->getMessage());
            Log::error("Failed to dispatch ProcessPurchaseOrderReceiveJob for run #{$run->id}: ".$e->getMessage(), [
                'exception' => $e,
                'tenant_id' => $tenantId,
                'purchase_order_id' => $po->id,
            ]);

            // Graceful Fallback: Attempt synchronous receipt so the user is never blocked
            try {
                $received = $this->purchaseReceiveService->executeReceiveWorkflow($po, $dto, auth()->user(), $run);
                $run->update([
                    'status' => PurchaseOrderReceiveRun::STATUS_COMPLETED,
                    'processed_serial_units' => $run->total_serial_units,
                    'error_message' => null,
                ]);

                return $received;
            } catch (\Throwable $syncError) {
                throw ValidationException::withMessages([
                    'error' => ["Failed to process receipt: {$syncError->getMessage()}"],
                ]);
            }
        }

        return $run;
    }

    public function htmlResponse($result = null): JsonResponse|RedirectResponse
    {
        if (request()->ajax() || request()->wantsJson() || request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'run_id' => $result instanceof PurchaseOrderReceiveRun ? $result->id : null,
                'status' => $result instanceof PurchaseOrderReceiveRun ? $result->status : 'completed',
                'status_url' => $result instanceof PurchaseOrderReceiveRun ? route('purchase-orders.receive.status', $result->id) : null,
                'redirect_url' => $result instanceof PurchaseOrder ? route('purchase-orders.show', $result->id) : ($result instanceof PurchaseOrderReceiveRun ? route('purchase-orders.show', $result->purchase_order_id) : null),
                'message' => $result instanceof PurchaseOrderReceiveRun ? 'Purchase order receiving is queued in the background.' : 'Purchase order items received successfully.',
            ]);
        }

        if ($result instanceof PurchaseOrderReceiveRun) {
            return redirect()
                ->route('purchase-orders.receive', $result->purchase_order_id)
                ->with('info', 'Purchase order receiving is currently processing in the background.');
        }

        return redirect()
            ->route('purchase-orders.show', $result->id)
            ->with('success', 'Purchase order items received and stock updated successfully.');
    }

    public function jsonResponse($result = null, $status = 200): JsonResponse
    {
        if ($result instanceof PurchaseOrderReceiveRun) {
            return response()->json([
                'success' => true,
                'run_id' => $result->id,
                'status' => $result->status,
                'status_url' => route('purchase-orders.receive.status', $result->id),
                'message' => 'Purchase order receive queued in background queue.',
                'data' => $result,
            ], 202);
        }

        return response()->json([
            'success' => true,
            'message' => 'Purchase order items received and stock updated successfully.',
            'data' => $result,
        ], $status);
    }
}
