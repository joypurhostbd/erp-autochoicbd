<?php

namespace App\Modules\Purchase\UI\API\Controllers;

use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\ReceiptService;
use App\Modules\Settings\Models\Setting;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ReceiptController extends BaseController
{
    protected $receiptService;

    public function __construct(ReceiptService $receiptService)
    {
        $this->receiptService = $receiptService;
    }

    /**
     * Generate receipt HTML for a sales order.
     */
    public function generate(Request $request, $orderId)
    {
        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson'])
            ->findOrFail($orderId);

        $templateId = $request->input('template_id');
        $template = $templateId
            ? ReceiptTemplate::query()->find($templateId)
            : null;

        $hideSerialBatch = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $html = $this->receiptService->generateReceipt($salesOrder, $template, forInvoice: false, hideSerialBatch: $hideSerialBatch);

        return response($html)
            ->header('Content-Type', 'text/html');
    }

    /**
     * Print receipt (returns HTML for printing).
     */
    public function print(Request $request, $orderId)
    {
        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson'])
            ->findOrFail($orderId);

        $templateId = $request->input('template_id');
        $template = $templateId
            ? ReceiptTemplate::query()->find($templateId)
            : null;

        $hideSerialBatch = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $html = $this->receiptService->generateReceipt($salesOrder, $template, forInvoice: false, hideSerialBatch: $hideSerialBatch);

        // Add print styles
        $html = str_replace(
            '</head>',
            '<style>@media print { body { margin: 0; padding: 10px; } .no-print { display: none; } }</style></head>',
            $html
        );

        return response($html)
            ->header('Content-Type', 'text/html');
    }

    /**
     * Email receipt to customer.
     */
    public function email(Request $request, $orderId)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'template_id' => 'nullable|exists:receipt_templates,id',
        ]);

        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson'])
            ->findOrFail($orderId);

        $templateId = $validated['template_id'] ?? null;
        $template = $templateId
            ? ReceiptTemplate::query()->find($templateId)
            : null;

        $hideSerialBatch = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $html = $this->receiptService->generateReceipt($salesOrder, $template, forInvoice: false, hideSerialBatch: $hideSerialBatch);
        $email = $validated['email'];

        try {
            Mail::send([], [], function ($message) use ($email, $salesOrder, $html) {
                $message->to($email)
                    ->subject('Receipt - Order #'.$salesOrder->order_number)
                    ->html($html);
            });

            return $this->sendResponse([], 'Receipt sent successfully');
        } catch (\Exception $e) {
            return $this->sendError('Failed to send receipt: '.$e->getMessage(), [], 500);
        }
    }

    /**
     * Get receipt templates.
     */
    public function templates(Request $request)
    {
        $templates = ReceiptTemplate::query()->where('is_active', true)
            ->when($request->warehouse_id, function ($q) {
                // Can filter by warehouse if needed
            })
            ->get();

        return $this->sendResponse($templates, 'Receipt templates retrieved successfully');
    }
}
