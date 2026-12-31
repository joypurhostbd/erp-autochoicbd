<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations on central database.
     */
    public function up(): void
    {
        $schema = Schema::connection('central');

        if (! $schema->hasTable('sms_packages')) {
            $schema->create('sms_packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->integer('credits');
                $table->decimal('price', 15, 2);
                $table->decimal('cost_per_sms', 8, 4)->default(0.40);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->json('features')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenant_sms_wallets')) {
            $schema->create('tenant_sms_wallets', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->unique();
                $table->integer('balance_credits')->default(0);
                $table->integer('total_credited')->default(0);
                $table->integer('total_used')->default(0);
                $table->decimal('cost_per_sms', 8, 4)->default(0.40);
                $table->integer('low_balance_threshold')->default(50);
                $table->boolean('is_auto_recharge')->default(false);
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenant_sms_transactions')) {
            $schema->create('tenant_sms_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id')->index();
                $table->string('type')->default('credit'); // credit, debit, refund, adjustment
                $table->integer('credits');
                $table->integer('balance_after')->default(0);
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('payment_method')->nullable();
                $table->string('reference_id')->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('central');
        $schema->dropIfExists('tenant_sms_transactions');
        $schema->dropIfExists('tenant_sms_wallets');
        $schema->dropIfExists('sms_packages');
    }
};
