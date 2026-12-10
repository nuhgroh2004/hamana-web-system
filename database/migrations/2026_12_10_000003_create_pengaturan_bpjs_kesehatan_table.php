<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengaturan_bpjs_kesehatan', function (Blueprint $table) {
            $table->id();
            $table->decimal('reguler_c', 5, 2);
            $table->decimal('reguler_e', 5, 2);
            $table->decimal('dependent_1', 5, 2);
            $table->decimal('dependent_2', 5, 2);
            $table->decimal('dependent_3', 5, 2);
            $table->decimal('batas_upah', 15, 2);
            $table->unsignedTinyInteger('bulan_mulai');
            $table->unsignedSmallInteger('tahun_mulai');
            $table->timestamps();

            $table->unique(['tahun_mulai', 'bulan_mulai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_bpjs_kesehatan');
    }
};
