<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One guarantor can stand for many customers, and one customer can have many guarantors.
     */
    public function up(): void
    {
        Schema::create('customer_guarantor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();
            $table->foreignId('guarantor_id')
                ->constrained('guarantors')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'guarantor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_guarantor');
    }
};
