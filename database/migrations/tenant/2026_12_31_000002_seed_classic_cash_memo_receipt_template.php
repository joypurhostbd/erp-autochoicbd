<?php

declare(strict_types=1);

use App\Modules\Sales\Services\ReceiptTemplatePresetRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the tenant migration to idempotently provision the Classic Cash Memo (A4) template.
     */
    public function up(): void
    {
        if (! Schema::hasTable('receipt_templates')) {
            return;
        }

        app(ReceiptTemplatePresetRegistry::class)->ensureCashMemoTemplate(null, false);
    }

    /**
     * Intentional no-op on rollback to preserve tenant receipt templates and customizations.
     */
    public function down(): void
    {
        // Preserves user-owned or customized Classic Cash Memo templates on rollback.
    }
};
