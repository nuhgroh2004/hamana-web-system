<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            // Waktu input tiap tahap, dipakai untuk urutan Aktivitas terbaru.
            $table->json('progress_at')->nullable()->after('progress');
        });
    }

    public function down(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            $table->dropColumn('progress_at');
        });
    }
};
