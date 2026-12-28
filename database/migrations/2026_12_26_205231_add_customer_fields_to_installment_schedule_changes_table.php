<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installment_schedule_changes', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->after('sale_id')
                ->constrained('customers')
                ->restrictOnDelete();
            $table->string('customer_name')
                ->nullable()
                ->after('customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('installment_schedule_changes', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn(['customer_id', 'customer_name']);
        });
    }
};
