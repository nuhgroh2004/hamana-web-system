<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            // Persen tiap tahap (8 tahap), urut sesuai STEPS di data.js.
            $table->json('progress')->nullable()->after('pickup_date');
        });
    }

    public function down(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            $table->dropColumn('progress');
        });
    }
};
