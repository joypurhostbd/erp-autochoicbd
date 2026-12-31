<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerCommunicationLog;
use App\Modules\Settings\Services\ManagerPinService;
use App\Services\QuerySearchService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GdprController extends Controller
{
    /**
     * GDPR Data Export & Deletion page.
     */
    public function index()
    {
        return view('reports.gdpr', ['hideLayoutAlerts' => true]);
    }

    /**
     * Search customers for GDPR operations (AJAX).
     */
    public function search(Request $request)
    {
        $search = $request->get('search', '');
        if (strlen(trim($search)) < 2) {
            return response()->json(['customers' => []]);
        }

        $customers = app(QuerySearchService::class)->applyCustomerSearch(
            Customer::query(),
            trim($search)
        )->orderBy('name')->limit(20)->get(['id', 'name', 'email', 'phone']);

        return response()->json(['customers' => $customers]);
    }

    /**
     * Export all personal data for a customer (Right to Access / Data Portability).
     */
    public function export(Customer $customer): StreamedResponse
    {
        $customer->load([
            'salesOrders' => fn ($q) => $q->orderBy('order_date', 'desc'),
            'storeCreditTransactions' => fn ($q) => $q->orderBy('created_at', 'desc'),
            'communicationLogs',
            'refundPayouts',
        ]);

        $data = [
            'exported_at' => now()->toIso8601String(),
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'date_of_birth' => $customer->date_of_birth?->format('Y-m-d'),
                'gender' => $customer->gender,
                'address' => $customer->address,
                'city' => $customer->city,
                'state' => $customer->state,
                'zip_code' => $customer->zip_code,
                'country' => $customer->country,
                'loyalty_points' => (float) $customer->loyalty_points,
                'loyalty_level' => $customer->loyalty_level,
                'store_credit_balance' => (float) $customer->store_credit_balance,
                'total_spent' => (float) $customer->total_spent,
                'total_orders' => (int) $customer->total_orders,
                'notes' => $customer->notes,
            ],
            'sales_orders' => $customer->salesOrders->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'order_date' => $o->order_date?->format('Y-m-d'),
                'status' => $o->status,
                'total_amount' => (float) $o->total_amount,
                'paid_amount' => (float) $o->paid_amount,
                'due_amount' => (float) $o->due_amount,
            ])->toArray(),
            'store_credit_transactions' => $customer->storeCreditTransactions->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => (float) $t->amount,
                'balance_after' => (float) $t->balance_after,
                'notes' => $t->notes,
                'created_at' => $t->created_at?->toIso8601String(),
            ])->toArray(),
            'communication_logs' => $customer->communicationLogs->map(fn ($c) => [
                'id' => $c->id,
                'channel' => $c->channel,
                'subject' => $c->subject,
                'created_at' => $c->created_at?->toIso8601String(),
            ])->toArray(),
            'refund_payouts' => $customer->refundPayouts->map(fn ($r) => [
                'id' => $r->id,
                'amount' => (float) $r->amount,
                'notes' => $r->notes,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->toArray(),
        ];

        $filename = 'gdpr_export_customer_'.$customer->id.'_'.now()->format('Y-m-d_His').'.json';

        return response()->streamDownload(
            function () use ($data) {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            },
            $filename,
            ['Content-Type' => 'application/json']
        );
    }

    /**
     * Initiate deletion - store customer in session and redirect to PIN verification.
     */
    /**
     * Export all personal data for a customer as official GDPR Subject Access Request (SAR) PDF dossier.
     */
    public function exportPdf(Customer $customer)
    {
        $customer->load([
            'salesOrders' => fn ($q) => $q->orderBy('order_date', 'desc'),
            'storeCreditTransactions' => fn ($q) => $q->orderBy('created_at', 'desc'),
            'communicationLogs',
            'refundPayouts',
        ]);

        $pdf = Pdf::loadView('reports.gdpr-export', compact('customer'))
            ->setPaper('a4', 'portrait');

        $filename = 'gdpr_sar_customer_'.$customer->id.'_'.now()->format('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }

    public function prepareDelete(Request $request, Customer $customer)
    {
        $request->session()->put('gdpr_delete_customer_id', $customer->id);

        return redirect()->route('reports.gdpr.verify-delete');
    }

    /**
     * Show PIN verification form for data deletion.
     */
    public function verifyDeletePin(Request $request)
    {
        $customerId = $request->session()->get('gdpr_delete_customer_id');
        if (! $customerId) {
            return redirect()->route('reports.gdpr')->with('error', 'No deletion request in progress.');
        }

        $customer = Customer::find($customerId);
        if (! $customer) {
            $request->session()->forget('gdpr_delete_customer_id');

            return redirect()->route('reports.gdpr')->with('error', 'Customer not found.');
        }

        return view('reports.gdpr-verify-delete', compact('customer'));
    }

    /**
     * Verify PIN and anonymize customer data (Right to Erasure).
     */
    public function delete(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
            'customer_id' => 'required|exists:customers,id',
            'confirm' => 'required|in:DELETE',
        ]);

        $managerPinService = app(ManagerPinService::class);
        if (! $managerPinService->verifyPin($validated['pin'])) {
            return back()->withErrors(['pin' => 'Invalid PIN. Please try again.'])->withInput();
        }

        $customer = Customer::findOrFail($validated['customer_id']);

        $managerPinService->logOverride(
            ManagerPinOverride::ACTION_OTHER,
            null, null, null, null, $validated['pin'],
            'GDPR: Anonymize customer #'.$customer->id
        );

        // Anonymize PII - preserve id and relations for accounting/legal
        $customer->update([
            'name' => '[Anonymized]',
            'email' => 'deleted-'.$customer->id.'@anonymized.local',
            'phone' => null,
            'date_of_birth' => null,
            'gender' => null,
            'address' => null,
            'city' => null,
            'state' => null,
            'zip_code' => null,
            'country' => null,
            'notes' => 'GDPR right to erasure - anonymized on '.now()->toDateString(),
        ]);

        // Anonymize PII in communication logs (subject, body, recipient may contain personal data)
        CustomerCommunicationLog::where('customer_id', $customer->id)->update([
            'subject' => null,
            'body' => null,
            'recipient' => null,
        ]);

        $request->session()->forget('gdpr_delete_customer_id');

        return redirect()->route('reports.gdpr')->with('success', 'Customer personal data has been anonymized successfully.');
    }
}
