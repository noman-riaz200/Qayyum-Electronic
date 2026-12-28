<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customers are khata holders (buyers). Soft deletes keep ledger history.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('khata_number', 50)->unique();
            $table->string('name')->index();
            $table->string('father_name')->nullable()->index();
            $table->string('cnic', 13)->index();
            $table->string('phone', 20)->index();
            $table->text('address')->nullable();
            $table->string('occupation')->nullable();
            $table->string('shop_or_work_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
