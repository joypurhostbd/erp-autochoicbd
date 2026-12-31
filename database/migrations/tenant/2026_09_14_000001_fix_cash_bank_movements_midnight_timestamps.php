<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cash_bank_movements')) {
            return;
        }

        $records = DB::table('cash_bank_movements')
            ->select('id', 'transferred_at', 'created_at')
            ->get();

        foreach ($records as $row) {
            if (empty($row->transferred_at) || empty($row->created_at)) {
                continue;
            }

            $transferredAt = Carbon::parse($row->transferred_at);
            $createdAt = Carbon::parse($row->created_at);

            // If transferred_at was saved at midnight (00:00:00) on the same date it was created,
            // update it to match created_at so it falls correctly within open cash register sessions.
            if ($transferredAt->format('H:i:s') === '00:00:00'
                && $transferredAt->isSameDay($createdAt)
                && $createdAt->format('H:i:s') !== '00:00:00'
            ) {
                DB::table('cash_bank_movements')
                    ->where('id', $row->id)
                    ->update(['transferred_at' => $row->created_at]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reversible down method: no destructive schema reversal needed.
    }
};
