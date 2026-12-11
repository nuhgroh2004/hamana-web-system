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
        Schema::create('lemburs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk');
            $table->time('jam_keluar');
            $table->string('tipe', 2);
            $table->decimal('jam_kerja', 6, 2)->default(0);
            $table->decimal('overtime', 6, 2)->default(0);
            $table->decimal('normal', 6, 2)->default(0);
            $table->decimal('cal_satulima', 6, 2)->default(0);
            $table->decimal('cal_dua', 6, 2)->default(0);
            $table->decimal('cal_tiga', 6, 2)->default(0);
            $table->decimal('cal_empat', 6, 2)->default(0);
            $table->decimal('overtime_total', 6, 2)->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lemburs');
    }
};
