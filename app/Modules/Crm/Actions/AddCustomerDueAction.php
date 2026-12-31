<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Dtos\AddCustomerDueDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AddCustomerDueAction extends Action
{
    public ?CustomerDueTransaction $lastTransaction = null;

    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer, AddCustomerDueDto $dto): Customer
    {
        return $this->transaction(function () use ($customer, $dto) {
            $amount = round((float) $dto->amount, 2);
            if ($amount <= 0) {
                throw new \InvalidArgumentException('Due amount must be greater than zero.');
            }

            $direction = in_array($dto->adjustment_direction, ['decrease', 'credit'], true) ? 'decrease' : 'increase';
            $dueType = $dto->due_type ?? 'opening_due';
            $ref = trim((string) ($dto->reference_no ?? ''));
            $userNote = trim((string) ($dto->note ?? ''));

            $currentDue = (float) ($customer->due_balance ?? 0.0);

            if ($direction === 'decrease') {
                if ($amount > $currentDue) {
                    throw new \InvalidArgumentException("Cannot reduce due by {$amount} BDT. Current opening due balance is {$currentDue} BDT.");
                }
                $newDue = round(max(0.0, $currentDue - $amount), 2);
                $txType = CustomerDueTransaction::TYPE_ADJUSTMENT;
                $prefix = ($dueType === 'opening_due') ? 'Opening Balance Credit Adjustment' : 'Direct Due Credit Adjustment / Waiver';
            } else {
                $newDue = round($currentDue + $amount, 2);
                $txType = CustomerDueTransaction::TYPE_DEBIT;
                $prefix = ($dueType === 'opening_due') ? 'Opening Balance / Initial Due' : 'Direct Due Adjustment';
            }

            $details = [];
            if ($ref !== '') {
                $details[] = 'Ref: '.$ref;
            }
            if ($userNote !== '') {
                $details[] = $userNote;
            }
            $fullNote = $prefix.(! empty($details) ? ' ('.implode(' - ', $details).')' : '');

            // Timestamp (allows historical effective date)
            $effectiveDate = $dto->effective_date
                ? Carbon::parse($dto->effective_date)->setHour((int) now()->format('H'))->setMinute((int) now()->format('i'))->setSecond((int) now()->format('s'))
                : now();

            // 1. Update Customer's due_balance
            $this->crmRepository->update($customer, [
                'due_balance' => $newDue,
            ]);

            // 2. Create CustomerDueTransaction audit record
            $transaction = CustomerDueTransaction::create([
                'tenant_id' => function_exists('tenant') ? tenant('id') : null,
                'customer_id' => $customer->id,
                'amount' => $amount,
                'type' => $txType,
                'payment_method' => ($direction === 'decrease') ? 'adjustment' : null,
                'note' => $fullNote,
                'created_by' => Auth::id(),
            ]);

            // Override timestamps if custom effective date provided
            if ($dto->effective_date) {
                $transaction->created_at = $effectiveDate;
                $transaction->updated_at = $effectiveDate;
                $transaction->saveQuietly();
            }

            $this->lastTransaction = $transaction;

            // Post balanced journal voucher to General Ledger
            if (class_exists(SalesAccountingService::class)) {
                try {
                    $voucherRef = $ref !== ''
                        ? ('CUST-DUE-'.$customer->id.'-'.$ref)
                        : ('CUST-DUE-'.$customer->id.'-'.$transaction->id);

                    app(SalesAccountingService::class)->postCustomerOpeningBalanceAdjustment(
                        $customer,
                        $amount,
                        $direction,
                        $fullNote,
                        $effectiveDate,
                        $voucherRef
                    );
                } catch (\Throwable $e) {
                    Log::warning('AddCustomerDueAction ledger posting failed: '.$e->getMessage(), [
                        'customer_id' => $customer->id,
                        'amount' => $amount,
                        'direction' => $direction,
                    ]);
                }
            }

            Log::info("Adjusted customer opening/direct due: Customer #{$customer->id} ".($direction === 'decrease' ? "-{$amount}" : "+{$amount}")." BDT ({$dueType})", [
                'customer_id' => $customer->id,
                'amount' => $amount,
                'direction' => $direction,
                'previous_due_balance' => $currentDue,
                'new_due_balance' => $newDue,
                'effective_date' => $effectiveDate->toDateString(),
                'created_by' => Auth::id(),
            ]);

            return $customer->fresh();
        });
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'adjustment_direction' => ['nullable', 'string', 'in:increase,decrease'],
            'due_type' => ['nullable', 'string', 'in:opening_due,direct_adjustment'],
            'effective_date' => ['nullable', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
