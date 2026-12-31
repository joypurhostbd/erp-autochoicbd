<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Actions\PostVoucherAction;
use Tests\TestCase;

class PostVoucherActionTest extends TestCase
{
    public function test_rules_require_balanced_entries_structure(): void
    {
        $action = PostVoucherAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('voucher_type', $rules);
        $this->assertArrayHasKey('voucher_date', $rules);
        $this->assertArrayHasKey('entries', $rules);
        $this->assertArrayHasKey('entries.*.ledger_account_id', $rules);
        $this->assertArrayHasKey('entries.*.entry_type', $rules);
        $this->assertArrayHasKey('entries.*.amount', $rules);
    }
}
