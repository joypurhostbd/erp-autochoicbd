<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Contracts\BankingRepositoryInterface;
use App\Modules\Banking\Models\Bank;
use App\Modules\Banking\Models\BankTransfer;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ListBanksAction extends Action
{
    public function __construct(
        protected BankingRepositoryInterface $bankingRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        return $this->bankingRepository->searchBanks($request->all(), (int) $request->get('per_page', 25));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($banks = null)
    {
        if (view()->exists('banks.index')) {
            $totalBanks = Bank::count();
            $activeBanksCount = Bank::where('is_active', true)->count();
            $totalBankBalance = (float) Bank::where('is_active', true)->sum('opening_balance');
            $banksForTransfer = Bank::where('is_active', true)->orderBy('name')->get();
            $storeCurrency = (string) Setting::getValue('currency', 'BDT');
            $bankTransfers = BankTransfer::with(['fromBank', 'toBank'])
                ->latest('transferred_at')
                ->take(10)
                ->get()
                ->map(fn ($bt) => [
                    'at' => $bt->transferred_at,
                    'from' => $bt->fromBank?->name ?? 'Bank',
                    'to' => $bt->toBank?->name ?? 'Bank',
                    'amount' => (float) $bt->amount,
                    'reference' => $bt->reference_number,
                ]);

            $cashMovements = CashBankMovement::with('bank')
                ->whereIn('type', [
                    CashBankMovement::TYPE_DEPOSIT,
                    CashBankMovement::TYPE_WITHDRAWAL,
                ])
                ->latest('transferred_at')
                ->take(10)
                ->get()
                ->map(fn ($cm) => [
                    'at' => $cm->transferred_at,
                    'from' => $cm->type === CashBankMovement::TYPE_DEPOSIT ? 'Cash' : ($cm->bank?->name ?? 'Bank'),
                    'to' => $cm->type === CashBankMovement::TYPE_DEPOSIT ? ($cm->bank?->name ?? 'Bank') : 'Cash',
                    'amount' => (float) $cm->amount,
                    'reference' => $cm->reference_number,
                ]);

            $recentTransfers = $bankTransfers->concat($cashMovements)
                ->sortByDesc(fn ($item) => $item['at'] ? Carbon::parse($item['at'])->timestamp : 0)
                ->values()
                ->take(10);
            $recentFundTransfers = $recentTransfers;

            $defaultWarehouseId = Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
                ?? Warehouse::query()->where('is_active', true)->value('id');

            $openCashSession = CashRegisterSession::query()
                ->where('user_id', auth()->id())
                ->where('status', CashRegisterSession::STATUS_OPEN)
                ->orderByDesc('opened_at')
                ->first();

            $storeCashBalance = (float) Setting::getValue('store_cash_balance', 0);
            $cashResult = app(CashRegisterSessionService::class)
                ->calculateAvailableCashForWarehouse((int) ($openCashSession?->warehouse_id ?? $defaultWarehouseId), auth()->id());
            $openSessionAvailableCash = (float) $cashResult['available'];
            $cashSource = $cashResult['source'] ?? ($openCashSession ? 'session' : 'store');
            $totalLiquidFunds = round($totalBankBalance + $openSessionAvailableCash, 2);
            $canTransferFromCash = $openCashSession !== null || $openSessionAvailableCash > 0 || $storeCashBalance > 0;

            $dateFrom = request('date_from');
            $dateTo = request('date_to');
            $search = request('search');

            return view('banks.index', compact(
                'banks',
                'banksForTransfer',
                'totalBanks',
                'activeBanksCount',
                'totalBankBalance',
                'storeCurrency',
                'recentTransfers',
                'recentFundTransfers',
                'openCashSession',
                'openSessionAvailableCash',
                'storeCashBalance',
                'cashSource',
                'totalLiquidFunds',
                'canTransferFromCash',
                'defaultWarehouseId',
                'dateFrom',
                'dateTo',
                'search'
            ));
        }

        return view('banking::banks.index', compact('banks'));
    }

    public function jsonResponse($banks = null, $status = 200)
    {
        return response()->json($banks);
    }
}
