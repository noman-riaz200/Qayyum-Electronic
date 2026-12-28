<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One installment plan / purchase. Money is stored as whole rupees.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();
            $table->foreignId('guarantor_id')
                ->nullable()
                ->constrained('guarantors')
                ->nullOnDelete();
            $table->date('sale_date')->index();
            $table->string('item_name')->index();
            $table->string('engine_chassis_number')->nullable()->index();
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('advance_amount')->default(0);
            $table->unsignedBigInteger('remaining_amount');
            $table->unsignedBigInteger('installment_amount');
            $table->unsignedSmallInteger('number_of_installments');
            $table->date('first_due_date');
            $table->unsignedTinyInteger('due_day_of_month');
            $table->unsignedTinyInteger('late_penalty_percent')->default(20);
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
