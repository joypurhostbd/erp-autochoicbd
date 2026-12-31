<?php

namespace App\Modules\Purchase\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\ReceiptService;
use App\Modules\Settings\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ReceiptController extends Controller
{
    protected $receiptService;

    public function __construct(ReceiptService $receiptService)
    {
        $this->receiptService = $receiptService;
    }

    /**
     * Print receipt.
     */
    public function print(Request $request, $orderId)
    {
        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson', 'refunds.processedByUser'])
            ->findOrFail($orderId);

        $templateId = $request->input('template_id');
        $template = $templateId
            ? ReceiptTemplate::query()->find($templateId)
            : null;

        $hideSerialBatch = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $html = $this->receiptService->generateReceipt($salesOrder, $template, forInvoice: true, hideSerialBatch: $hideSerialBatch);

        // Add print button and print styles
        $html = str_replace(
            '</head>',
            '<style>@media print { body { margin: 0; padding: 10px; } .no-print { display: none !important; } }</style><script>window.addEventListener("load", function() { window.print(); });</script></head>',
            $html
        );
        $downloadUrl = route('sales-orders.invoice', $orderId);
        if ($templateId) {
            $downloadUrl .= '?template_id='.(int) $templateId;
        }
        $backUrl = route('sales-orders.show', $orderId);
        $toolbarHtml = '<div class="no-print" style="position:fixed;top:12px;right:12px;z-index:9999;display:flex;gap:8px;">'
            .'<a href="'.e($backUrl).'" style="padding:10px 20px;background:#4b5563;color:#fff;border:none;border-radius:8px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(15,23,42,0.3);">Back to Order</a>'
            .'<a href="'.e($downloadUrl).'" target="_blank" rel="noopener" download style="padding:10px 20px;background:#16a34a;color:#fff;border:none;border-radius:8px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(22,163,74,0.3);">Download</a>'
            .'<button onclick="window.print()" style="padding:10px 20px;background:#ea580c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;box-shadow:0 2px 8px rgba(234,88,12,0.3);">Print Receipt</button>'
            .'</div>';
        $bottomBarHtml = '<div class="no-print" style="margin-top:24px;padding:16px;border-top:1px solid #e5e7eb;display:flex;flex-wrap:wrap;gap:12px;justify-content:center;">'
            .'<a href="'.e($backUrl).'" style="padding:10px 20px;background:#4b5563;color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">Back to Order</a>'
            .'<a href="'.e($downloadUrl).'" target="_blank" rel="noopener" download style="padding:10px 20px;background:#16a34a;color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">Download</a>'
            .'<button type="button" onclick="window.print()" style="padding:10px 20px;background:#ea580c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">Print Receipt</button>'
            .'</div>';
        $html = preg_replace('/<body\b[^>]*>/i', '$0'.$toolbarHtml, $html, 1) ?? $html;
        $html = str_replace('</body>', $bottomBarHtml.'</body>', $html);

        return response($html)
            ->header('Content-Type', 'text/html')
            ->header('Content-Security-Policy', "default-src 'none'; img-src 'self' data: https:; style-src 'unsafe-inline'; script-src 'unsafe-inline';");
    }

    /**
     * Download invoice as PDF. Uses the same receipt HTML as Print Receipt (A4 invoice layout).
     */
    public function downloadInvoice(Request $request, $orderId)
    {
        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson', 'refunds.processedByUser'])
            ->findOrFail($orderId);

        $templateId = $request->input('template_id');
        $template = $templateId
            ? ReceiptTemplate::query()->find($templateId)
            : null;

        $hideSerialBatch = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $effectiveTemplate = $template ?? ReceiptTemplate::getDefault();
        $paperSize = ($effectiveTemplate && $effectiveTemplate->isCashMemoLayout() && $effectiveTemplate->resolvedPaperSize() === 'a5')
            ? 'a5'
            : 'a4';
        $html = $this->receiptService->generateReceipt($salesOrder, $effectiveTemplate, forInvoice: true, hideSerialBatch: $hideSerialBatch, isPdf: true);

        $pdf = Pdf::loadHTML($html)
            ->setPaper($paperSize, 'portrait')
            ->setOption('defaultMediaType', 'print')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);
        $fileName = 'invoice-'.preg_replace('/[^a-zA-Z0-9\-]/', '_', $salesOrder->order_number).'.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Email receipt to customer.
     */
    public function email(Request $request, $orderId)
    {
        $tenantId = function_exists('tenant') && tenant('id') ? (string) tenant('id') : null;
        $templateExistsRule = Rule::exists('receipt_templates', 'id')->whereNull('deleted_at');
        if ($tenantId !== null && ! config('tenancy.standalone_mode', false)) {
            $templateExistsRule->where('tenant_id', $tenantId);
        }

        $validated = $request->validate([
            'email' => 'required|email',
            'template_id' => ['nullable', $templateExistsRule],
        ]);

        $salesOrder = SalesOrder::query()->with(['customer', 'warehouse', 'items.product', 'payments', 'salesperson', 'refunds.processedByUser'])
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

            return redirect()
                ->route('sales-orders.show', $salesOrder->id)
                ->with('success', 'Receipt sent successfully to '.$email);
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to send receipt: '.$e->getMessage());
        }
    }
}
