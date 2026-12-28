<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('reversed_at')->nullable()->after('notes');
            $table->text('reversal_reason')->nullable()->after('reversed_at');
            $table->foreignId('reverses_payment_id')
                ->nullable()
                ->after('reversal_reason')
                ->constrained('payments')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reverses_payment_id');
            $table->dropColumn(['reversed_at', 'reversal_reason']);
        });
    }
};
