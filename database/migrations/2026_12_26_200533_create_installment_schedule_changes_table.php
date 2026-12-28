<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_schedule_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')
                ->constrained('sales')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->unsignedSmallInteger('old_remaining_count');
            $table->unsignedSmallInteger('new_remaining_count');
            $table->unsignedBigInteger('old_installment_amount');
            $table->unsignedBigInteger('new_installment_amount');
            $table->unsignedBigInteger('remaining_balance');
            $table->unsignedSmallInteger('paid_installments_preserved');
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_schedule_changes');
    }
};
