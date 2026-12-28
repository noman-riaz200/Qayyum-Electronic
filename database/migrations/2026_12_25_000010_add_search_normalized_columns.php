<?php

use App\Support\UrduNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('name_normalized')->nullable()->after('name')->index();
            $table->string('father_name_normalized')->nullable()->after('father_name')->index();
        });

        Schema::table('guarantors', function (Blueprint $table) {
            $table->string('name_normalized')->nullable()->after('name')->index();
        });

        foreach (DB::table('customers')->select('id', 'name', 'father_name')->get() as $row) {
            DB::table('customers')->where('id', $row->id)->update([
                'name_normalized' => UrduNormalizer::normalize($row->name),
                'father_name_normalized' => UrduNormalizer::normalize($row->father_name),
            ]);
        }

        foreach (DB::table('guarantors')->select('id', 'name')->get() as $row) {
            DB::table('guarantors')->where('id', $row->id)->update([
                'name_normalized' => UrduNormalizer::normalize($row->name),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['name_normalized', 'father_name_normalized']);
        });

        Schema::table('guarantors', function (Blueprint $table) {
            $table->dropColumn('name_normalized');
        });
    }
};
