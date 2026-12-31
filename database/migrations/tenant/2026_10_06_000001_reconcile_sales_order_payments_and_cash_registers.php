<?php

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            // 1. Reconcile sales orders where paid_amount exceeds total_amount
            $overpaidOrders = SalesOrder::query()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->whereRaw('paid_amount > total_amount')
                ->with(['payments' => function ($pq) use ($tenantId) {
                    $pq->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                        ->where('payment_method', Payment::METHOD_CASH)
                        ->where('status', Payment::STATUS_COMPLETED)
                        ->orderByDesc('id');
                }])
                ->get();

            foreach ($overpaidOrders as $order) {
                $totalAmount = (float) $order->total_amount;
                $overpaidDiff = (float) $order->paid_amount - $totalAmount;

                $cashPayment = $order->payments->first();
                if ($cashPayment) {
                    $oldAmount = (float) $cashPayment->amount;
                    $newAmount = max(0.0, $oldAmount - $overpaidDiff);
                    $changeNote = 'Tendered: '.number_format($oldAmount, 2).' BDT, Change: '.number_format($overpaidDiff, 2).' BDT';
                    $notes = ! empty($cashPayment->notes) ? $cashPayment->notes." ({$changeNote})" : $changeNote;

                    $cashPayment->update([
                        'amount' => $newAmount,
                        'notes' => $notes,
                    ]);
                }

                $order->update([
                    'paid_amount' => $totalAmount,
                    'due_amount' => 0.00,
                ]);
            }

            // 2. Reconcile currently open cash register session opening_cash if it was inflated by previous sessions
            $openSession = CashRegisterSession::query()
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('status', 'open')
                ->first();

            if ($openSession) {
                $cashAccount = LedgerAccount::query()
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->where('code', 'CASH001')
                    ->first();

                if ($cashAccount) {
                    $entries = VoucherEntry::query()
                        ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                        ->where('ledger_account_id', $cashAccount->id)
                        ->whereHas('voucher', fn ($vq) => $vq->where('status', 'posted'))
                        ->get();

                    $debits = (float) $entries->where('entry_type', 'debit')->sum('amount');
                    $credits = (float) $entries->where('entry_type', 'credit')->sum('amount');
                    $glNetCash = $debits - $credits;

                    if ($glNetCash > 0 && abs((float) $openSession->opening_cash - $glNetCash) > 0.01) {
                        $openSession->update([
                            'opening_cash' => $glNetCash,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe reversible migration
    }
};
