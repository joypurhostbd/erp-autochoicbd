<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('po_reminders', function (Blueprint $table) {
            $table->string('reminder_reason')->nullable()->after('reminder_type'); // delivery, due, renewal
        });
    }

    public function down(): void
    {
        Schema::table('po_reminders', function (Blueprint $table) {
            $table->dropColumn('reminder_reason');
        });
    }
};
