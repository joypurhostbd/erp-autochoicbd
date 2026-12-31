<?php

namespace App\Modules\Sales\Commands;

use App\Modules\Sales\Models\EmiInstallment;
use Illuminate\Console\Command;

class MarkEmiOverdueCommand extends Command
{
    protected $signature = 'emi:mark-overdue';

    protected $description = 'Mark EMI installments as overdue when due_date has passed';

    public function handle(): int
    {
        $today = now()->toDateString();
        $updated = EmiInstallment::where('status', EmiInstallment::STATUS_PENDING)
            ->where('due_date', '<', $today)
            ->update(['status' => EmiInstallment::STATUS_OVERDUE]);

        $this->info("Marked {$updated} installment(s) as overdue.");

        return self::SUCCESS;
    }
}
