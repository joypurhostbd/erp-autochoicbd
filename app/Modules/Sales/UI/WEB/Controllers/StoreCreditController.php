<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerRefundPayout;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreCreditController extends Controller
{
    /**
     * Show overview of all customers with store credit.
     */
    public function overview(Request $request)
    {
        $query = Customer::query()->where('store_credit_balance', '>', 0)
            ->orderBy('store_credit_balance', 'desc');

        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(20);

        return view('store-credit.overview', compact('customers'));
    }

    /**
     * Show store credit transactions for a customer.
     */
    public function index(Request $request, Customer $customer)
    {
        $transactions = StoreCreditTransaction::query()->where('customer_id', $customer->id)
            ->with('creator')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $customerService = app(CustomerService::class);
        $refundOwed = $customerService->getCustomerRefundOwedAmount($customer);

        return view('store-credit.index', compact('customer', 'transactions', 'refundOwed'));
    }

    /**
     * Show form to add store credit.
     */
    public function create(Customer $customer)
    {
        return view('store-credit.create', compact('customer'));
    }

    /**
     * Store new store credit transaction.
     */
    public function store(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date|after:today',
        ]);

        try {
            return app('db')->transaction(function () use ($customer, $validated) {
                $customer->addStoreCredit(
                    $validated['amount'],
                    StoreCreditTransaction::TYPE_CREDIT,
                    null,
                    null,
                    $validated['notes'] ?? null,
                    isset($validated['expires_at']) ? new \DateTime($validated['expires_at']) : null
                );

                return redirect()
                    ->route('store-credit.index', $customer)
                    ->with('success', 'Store credit added successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to add store credit: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Show form to adjust store credit.
     */
    public function edit(Customer $customer)
    {
        return view('store-credit.adjust', compact('customer'));
    }

    /**
     * Update store credit balance (adjustment).
     */
    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'new_balance' => 'required|numeric|min:0',
            'notes' => 'required|string|max:1000',
        ]);

        try {
            return app('db')->transaction(function () use ($customer, $validated) {
                $currentBalance = $customer->store_credit_balance;
                $newBalance = $validated['new_balance'];
                $difference = $newBalance - $currentBalance;

                if ($difference > 0) {
                    $customer->addStoreCredit(
                        $difference,
                        StoreCreditTransaction::TYPE_ADJUSTMENT,
                        null,
                        null,
                        $validated['notes']
                    );
                } elseif ($difference < 0) {
                    $customer->deductStoreCredit(
                        abs($difference),
                        StoreCreditTransaction::TYPE_ADJUSTMENT,
                        null,
                        null,
                        $validated['notes']
                    );
                }

                return redirect()
                    ->route('store-credit.index', $customer)
                    ->with('success', 'Store credit balance adjusted successfully.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to adjust store credit: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Show form to record refund payout (mark refund as paid / adjust refund amount).
     */
    public function createRefundPayout(Customer $customer)
    {
        $customerService = app(CustomerService::class);
        $refundOwed = $customerService->getCustomerRefundOwedAmount($customer);

        return view('store-credit.refund-payout-create', compact('customer', 'refundOwed'));
    }

    /**
     * Store refund payout (record that we paid the customer their refund).
     */
    public function storeRefundPayout(Request $request, Customer $customer)
    {
        if (! Schema::hasTable('customer_refund_payouts')) {
            return redirect()
                ->route('store-credit.index', $customer)
                ->with('error', 'Refund payouts are not set up yet. Please run tenant migrations: php artisan tenants:migrate');
        }

        $customerService = app(CustomerService::class);
        $refundOwed = $customerService->getCustomerRefundOwedAmount($customer);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.max(0.01, (float) $refundOwed)],
            'type' => ['required', Rule::in([CustomerRefundPayout::TYPE_PAYOUT, CustomerRefundPayout::TYPE_ADJUSTMENT])],
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            return app('db')->transaction(function () use ($customer, $validated) {
                CustomerRefundPayout::query()->create([
                    'customer_id' => $customer->id,
                    'amount' => $validated['amount'],
                    'type' => $validated['type'],
                    'reference' => $validated['reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                return redirect()
                    ->route('store-credit.index', $customer)
                    ->with('success', 'Refund payout recorded. Refund owed has been reduced by '.number_format($validated['amount'], 2).' '.Setting::getValue('currency', 'BDT').'.');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to record refund payout: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Show store credit transaction details.
     */
    public function show(Customer $customer, StoreCreditTransaction $transaction)
    {
        if ($transaction->customer_id !== $customer->id) {
            abort(404);
        }

        $transaction->load(['customer', 'creator', 'reference']);

        return view('store-credit.show', compact('customer', 'transaction'));
    }
}
