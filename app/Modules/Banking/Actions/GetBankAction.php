<?php

declare(strict_types=1);

namespace App\Modules\Banking\Actions;

use App\Modules\Banking\Models\Bank;
use App\Modules\Sales\Models\Payment;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetBankAction extends Action
{
    public function run(Bank $bank): Bank
    {
        return $bank->loadMissing(['transfersOut.toBank', 'transfersIn.fromBank', 'payments']);
    }

    public function htmlResponse($bank = null)
    {
        if (view()->exists('banks.show')) {
            $storeCurrency = (string) Setting::getValue('currency', 'BDT');
            $dateFrom = request('date_from');
            $dateTo = request('date_to');
            $search = request('search');

            $paymentsQuery = $bank->payments()
                ->where('status', Payment::STATUS_COMPLETED)
                ->when($dateFrom, fn ($q) => $q->whereDate('paid_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('paid_at', '<=', $dateTo))
                ->when($search, function ($q) use ($search) {
                    $term = '%'.$search.'%';
                    $q->where(function ($q2) use ($term) {
                        $q2->where('reference_number', 'like', $term)
                            ->orWhere('payment_number', 'like', $term)
                            ->orWhereHas('salesOrder', fn ($o) => $o->where('order_number', 'like', $term));
                    });
                })
                ->with('salesOrder:id,order_number');

            $totalAmount = (float) (clone $paymentsQuery)->sum('amount');
            $transactionCount = (int) (clone $paymentsQuery)->count();
            $payments = $paymentsQuery->orderByDesc('paid_at')->paginate(15);

            return view('banks.show', compact(
                'bank',
                'payments',
                'totalAmount',
                'transactionCount',
                'storeCurrency',
                'dateFrom',
                'dateTo'
            ));
        }

        return view('banking::banks.show', compact('bank'));
    }

    public function jsonResponse($bank = null, $status = 200)
    {
        return response()->json(['data' => $bank]);
    }
}
