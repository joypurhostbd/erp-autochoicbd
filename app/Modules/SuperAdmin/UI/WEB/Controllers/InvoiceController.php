<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Sales\Models\Payment;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices.
     */
    public function index()
    {
        $invoices = Invoice::orderBy('created_at', 'desc')->paginate(20);

        return view('super-admin.invoices.index', compact('invoices'));
    }

    /**
     * Generate invoice for tenant creation.
     */
    public function generateForTenant(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'required|string|max:255',
            'tenant_name' => 'nullable|string|max:255',
            'tenant_domain' => 'required|string|max:255',
            'plan_slug' => 'nullable|string|exists:plans,slug',
            'billing_email' => 'nullable|email|max:255',
            'billing_phone' => 'nullable|string|max:255',
            'billing_address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $plan = null;
        $subtotal = 0;

        if (! empty($validated['plan_slug'])) {
            $plan = Plan::where('slug', $validated['plan_slug'])->first();
            if ($plan) {
                $subtotal = $plan->price;
            }
        }

        // Calculate totals
        $taxRate = 0; // Can be configured
        $taxAmount = ($subtotal * $taxRate) / 100;
        $discountRate = 0; // Can be configured
        $discountAmount = ($subtotal * $discountRate) / 100;
        $totalAmount = $subtotal + $taxAmount - $discountAmount;

        $invoice = Invoice::create([
            'tenant_id' => null, // Will be set after tenant creation
            'tenant_name' => $validated['tenant_name'] ?? $validated['tenant_id'],
            'tenant_domain' => $validated['tenant_domain'],
            'plan_slug' => $validated['plan_slug'],
            'plan_name' => $plan ? $plan->name : null,
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'discount_rate' => $discountRate,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
            'due_amount' => $totalAmount,
            'status' => Invoice::STATUS_PENDING,
            'billing_email' => $validated['billing_email'] ?? null,
            'billing_phone' => $validated['billing_phone'] ?? null,
            'billing_address' => $validated['billing_address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
        ]);

        return redirect()->route('super-admin.invoices.show', $invoice->id)
            ->with('success', 'Invoice generated successfully. Please complete payment to proceed with tenant creation.');
    }

    /**
     * Display the specified invoice.
     */
    public function show($id)
    {
        $invoice = Invoice::findOrFail($id);

        return view('super-admin.invoices.show', compact('invoice'));
    }

    /**
     * Process payment for invoice.
     */
    public function processPayment(Request $request, $id)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:cash,bkash,piprapay,uddoktapay',
            'payment_reference' => 'nullable|string|max:255',
            'payment_notes' => 'nullable|string',
            'paid_amount' => 'required|numeric|min:0',
        ]);

        $invoice = Invoice::findOrFail($id);

        $method = $validated['payment_method'];
        if (in_array($method, ['bkash', 'piprapay', 'uddoktapay'], true) && ! app(CentralPaymentGatewayService::class)->isAvailable($method)) {
            return back()->withErrors(['payment_method' => "Selected payment method ({$method}) is currently disabled or unavailable."]);
        }

        // If Bkash payment, redirect to Bkash payment gateway
        if ($validated['payment_method'] === 'bkash') {
            return redirect()->route('super-admin.invoices.bkash.create', $invoice->id);
        }

        // If PipraPay payment, redirect to PipraPay payment gateway
        if ($validated['payment_method'] === 'piprapay') {
            return redirect()->route('super-admin.invoices.piprapay.create', $invoice->id);
        }

        // If UddoktaPay payment, redirect to UddoktaPay payment gateway
        if ($validated['payment_method'] === 'uddoktapay') {
            return redirect()->route('super-admin.invoices.uddoktapay.create', $invoice->id);
        }

        $paidAmount = (float) $validated['paid_amount'];

        if ($paidAmount > $invoice->due_amount) {
            return back()->withErrors(['paid_amount' => 'Payment amount cannot exceed due amount.']);
        }

        $invoice->paid_amount += $paidAmount;
        $invoice->payment_method = $validated['payment_method'];
        $invoice->payment_reference = $validated['payment_reference'] ?? null;
        $invoice->payment_notes = $validated['payment_notes'] ?? null;

        if ($invoice->paid_amount >= $invoice->total_amount) {
            $invoice->status = Invoice::STATUS_PAID;
            $invoice->paid_at = now();
        } elseif ($invoice->paid_amount > 0) {
            $invoice->status = Invoice::STATUS_PARTIAL;
        }

        $invoice->save();

        return redirect()->route('super-admin.invoices.show', $invoice->id)
            ->with('success', 'Payment processed successfully.');
    }

    /**
     * Print/download invoice.
     */
    public function print($id)
    {
        $invoice = Invoice::findOrFail($id);

        return view('super-admin.invoices.print', compact('invoice'));
    }
}
