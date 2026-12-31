<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the database connection for this migration.
     */
    protected function getConnectionName(): string
    {
        return config('tenancy.database.central_connection') ?? 'central';
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection($this->getConnectionName());

        if (! $schema->hasTable('partner_wallet_transactions')) {
            $schema->create('partner_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('partner_id')->constrained('partners')->onDelete('cascade');
                $table->foreignId('billing_account_id')->constrained('partner_billing_accounts')->onDelete('cascade');
                $table->string('transaction_number', 64)->unique();
                $table->string('idempotency_key', 128)->nullable()->unique();
                $table->string('type', 50)->index();
                $table->string('direction', 10)->index();
                $table->decimal('amount', 14, 2);
                $table->decimal('balance_before', 14, 2);
                $table->decimal('balance_after', 14, 2);
                $table->string('reference_type')->nullable();
                $table->string('reference_id', 64)->nullable();
                $table->string('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['reference_type', 'reference_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnectionName());
        $schema->dropIfExists('partner_wallet_transactions');
    }
};
