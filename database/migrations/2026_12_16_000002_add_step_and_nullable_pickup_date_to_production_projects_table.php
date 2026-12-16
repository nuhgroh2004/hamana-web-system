<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            $table->unsignedTinyInteger('step')->default(0);
            $table->date('pickup_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('production_projects')->whereNull('pickup_date')->update(['pickup_date' => now()->toDateString()]);

        Schema::table('production_projects', function (Blueprint $table) {
            $table->dropColumn('step');
            $table->date('pickup_date')->nullable(false)->change();
        });
    }
};
