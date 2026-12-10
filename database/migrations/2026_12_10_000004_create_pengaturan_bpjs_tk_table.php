<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_bpjs_tk', function (Blueprint $table) {
            $table->id();
            $table->decimal('jkk', 5, 2);
            $table->decimal('jkm_c', 5, 2);
            $table->decimal('jht_c', 5, 2);
            $table->decimal('jht_e', 5, 2);
            $table->decimal('jp_c', 5, 2);
            $table->decimal('jp_e', 5, 2);
            $table->decimal('batas_upah', 15, 2);
            $table->unsignedTinyInteger('bulan_mulai');
            $table->unsignedSmallInteger('tahun_mulai');
            $table->timestamps();

            $table->unique(['tahun_mulai', 'bulan_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_bpjs_tk');
    }
};
