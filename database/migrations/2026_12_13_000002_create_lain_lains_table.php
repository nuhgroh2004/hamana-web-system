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
        Schema::create('lain_lains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('project', 15, 2)->default(0);
            $table->decimal('kompensasi', 15, 2)->default(0);
            $table->decimal('others', 15, 2)->default(0);
            $table->decimal('thr', 15, 2)->default(0);
            $table->decimal('bonus', 15, 2)->default(0);
            $table->string('ket_project', 255)->nullable();
            $table->string('ket_kompensasi', 255)->nullable();
            $table->string('ket_others', 255)->nullable();
            $table->string('ket_thr', 255)->nullable();
            $table->string('ket_bonus', 255)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'bulan', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lain_lains');
    }
};
