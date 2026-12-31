<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Actions\PostVoucherAction;
use RuntimeException;
use Tests\TestCase;

class DoubleEntryIntegrityTest extends TestCase
{
    public function test_unbalanced_voucher_throws_runtime_exception(): void
    {
        $action = app(PostVoucherAction::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Accounting integrity violation: Total Debit (100.00) does not equal Total Credit (50.00).');

        $action->run([
            'voucher_type' => 'journal',
            'voucher_date' => date('Y-m-d'),
            'narration' => 'Unbalanced test entry',
            'entries' => [
                ['ledger_account_id' => 1, 'entry_type' => 'debit', 'amount' => 100.00],
                ['ledger_account_id' => 2, 'entry_type' => 'credit', 'amount' => 50.00],
            ],
        ]);
    }
}
