<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Dtos\ProcessPurchaseReturnDto;
use App\Modules\Purchase\Events\PurchaseReturnProcessedEvent;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Services\PurchaseReturnService;
use App\Ship\Abstracts\Actions\Action;
use App\Ship\Services\OutboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProcessPurchaseReturnAction extends Action
{
    public function __construct(
        protected PurchaseReturnService $purchaseReturnService,
        protected OutboxService $outboxService,
    ) {}

    public function run(PurchaseOrder $po, ProcessPurchaseReturnDto $dto): PurchaseOrderReturn
    {
        $data = array_merge($dto->toArray(), [
            'purchase_order_id' => $po->id,
        ]);

        $returnRecord = $this->transaction(function () use ($data, $po) {
            $return = $this->purchaseReturnService->createReturn($data);

            $this->outboxService->record('PurchaseReturnProcessed', [
                'return_id' => $return->id,
                'return_number' => $return->return_number,
                'purchase_order_id' => $return->purchase_order_id,
                'total_amount' => $return->total_amount,
            ], 'PurchaseOrderReturn', (string) $return->id);

            if (isset($data['refund_amount']) && (float) $data['refund_amount'] > 0 && (float) $po->paid_amount > 0) {
                $this->purchaseReturnService->recordRefund($return, [
                    'amount' => min((float) $data['refund_amount'], (float) $po->paid_amount),
                    'refund_method' => $data['refund_method'] ?? PurchaseOrderRefund::METHOD_CASH,
                    'refund_date' => $data['refund_date'] ?? null,
                    'notes' => $data['refund_notes'] ?? null,
                    'reference_number' => $data['refund_reference'] ?? null,
                ]);
            }

            return $return;
        });

        event(new PurchaseReturnProcessedEvent($returnRecord));

        return $returnRecord;
    }

    protected function prepareForValidation(Request $request): void
    {
        $poId = $request->route('po')
            ?? $request->route('id')
            ?? $request->route('purchase_order')
            ?? $request->input('purchase_order_id');

        if ($poId && ! $request->has('purchase_order_id')) {
            $request->merge([
                'purchase_order_id' => is_numeric($poId) ? (int) $poId : $poId,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'purchase_order_id' => ['nullable', 'integer'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'items.*.serial_imei' => ['nullable', 'string'],
            'items.*.batch_number' => ['nullable', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['nullable', 'string', 'max:100'],
            'refund_date' => ['nullable', 'date'],
            'refund_notes' => ['nullable', 'string', 'max:1000'],
            'refund_reference' => ['nullable', 'string', 'max:255'],
            'idempotency_token' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Please select at least one item to return.',
            'items.min' => 'Please select at least one item to return.',
            'return_date.required' => 'Return date is required.',
        ];
    }

    public function htmlResponse($data = null): RedirectResponse
    {
        /** @var PurchaseOrderReturn $data */
        return redirect()
            ->route('purchase-orders.show', $data->purchase_order_id)
            ->with('success', "Purchase Return #{$data->return_number} recorded successfully.");
    }

    public function jsonResponse($data = null, $status = 201): JsonResponse
    {
        /** @var PurchaseOrderReturn $data */
        return response()->json([
            'success' => true,
            'message' => "Purchase Return #{$data->return_number} recorded successfully.",
            'data' => $data->load(['items.product', 'purchaseOrder']),
        ], $status);
    }
}
