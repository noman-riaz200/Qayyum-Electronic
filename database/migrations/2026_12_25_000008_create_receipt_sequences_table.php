<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });

        $max = 0;
        if (Schema::hasTable('payments')) {
            foreach (DB::table('payments')->pluck('receipt_number') as $receipt) {
                if (is_string($receipt) && preg_match('/(\d+)$/', $receipt, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }
        }

        DB::table('receipt_sequences')->insert([
            'id' => 1,
            'last_number' => $max,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_sequences');
    }
};
