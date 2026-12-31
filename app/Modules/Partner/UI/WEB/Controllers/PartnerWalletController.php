<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\DepositWalletAction;
use App\Modules\Partner\Actions\ListWalletTransactionsAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PartnerWalletController extends Controller
{
    public function __construct(
        protected PartnerContext $partnerContext,
        protected ListWalletTransactionsAction $listTransactionsAction,
        protected DepositWalletAction $depositAction,
        protected ResolveEffectiveBrandingAction $brandingAction,
    ) {}

    /**
     * Display prepaid wallet overview and transaction ledger.
     */
    public function index(Request $request): View
    {
        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);
        $billingAccount = $partner->billingAccount;

        $filters = [];
        if ($request->filled('type')) {
            $filters['type'] = (string) $request->input('type');
        }
        if ($request->filled('direction')) {
            $filters['direction'] = (string) $request->input('direction');
        }

        $transactions = $this->listTransactionsAction->run(
            partnerId: $partner->id,
            filters: $filters,
            perPage: 20
        );

        $cachedBalance = $billingAccount?->cached_balance ?? 0.00;
        $creditLimit = $billingAccount?->credit_limit ?? 0.00;
        $availableBalance = $billingAccount ? $billingAccount->getAvailableBalance() : 0.00;

        return view('partner::wallet.index', compact(
            'partner',
            'branding',
            'billingAccount',
            'transactions',
            'cachedBalance',
            'creditLimit',
            'availableBalance',
            'filters'
        ));
    }

    /**
     * Deposit prepaid credit balance into the partner wallet.
     */
    public function deposit(Request $request): RedirectResponse
    {
        $partner = $this->partnerContext->getPartner();
        $staffUser = $this->partnerContext->getStaffUser();

        $request->validate([
            'amount' => 'required|numeric|min:10',
            'reference_id' => 'nullable|string|max:64',
            'description' => 'nullable|string|max:255',
        ]);

        $dto = DepositWalletDto::fromValidated(
            data: array_merge($request->all(), [
                'idempotency_key' => 'DEP-'.strtoupper(Str::random(16)),
                'reference_type' => 'partner_portal_topup',
            ]),
            partnerId: $partner->id,
            createdBy: $staffUser?->id
        );

        $tx = $this->depositAction->run($dto);

        return redirect()->route('partner.wallet.index')
            ->with('success', 'Deposited ৳'.number_format((float) $tx->amount, 2).' into your wholesale wallet successfully.');
    }
}
