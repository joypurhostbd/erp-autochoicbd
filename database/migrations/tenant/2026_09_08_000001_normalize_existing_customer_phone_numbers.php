<?php

declare(strict_types=1);

use App\Modules\Crm\Models\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Customer::withoutGlobalScopes()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->chunkById(100, function ($customers) {
                foreach ($customers as $customer) {
                    $normalized = Customer::normalizePhoneNumber($customer->phone);
                    if ($normalized !== null && $normalized !== $customer->phone) {
                        $exists = Customer::withoutGlobalScopes()
                            ->where('id', '!=', $customer->id)
                            ->where('phone', $normalized)
                            ->whereNull('deleted_at')
                            ->exists();

                        if (! $exists) {
                            DB::table('customers')
                                ->where('id', $customer->id)
                                ->update(['phone' => $normalized]);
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
        // Phone number normalization does not require structural rollback
    }
};
