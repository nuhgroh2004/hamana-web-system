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
        Schema::create('employee_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('gaji_pokok', 15, 2)->nullable();
            $table->decimal('tunjangan_profesional', 15, 2)->nullable();
            $table->decimal('tunjangan_jabatan', 15, 2)->nullable();
            $table->decimal('tunjangan_external', 15, 2)->nullable();
            $table->decimal('add_job', 15, 2)->nullable();
            $table->decimal('transport_per_hari', 15, 2)->nullable();
            $table->decimal('makan_per_hari', 15, 2)->nullable();
            $table->decimal('performance', 15, 2)->nullable();
            $table->decimal('simpanan_koperasi', 15, 2)->nullable();
            $table->string('golongan_bpjs')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_payrolls');
    }
};
