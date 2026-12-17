<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bagan_jabatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('bagan_jabatans')->nullOnDelete();
            $table->string('nama', 100);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['parent_id', 'urutan']);
        });

        Schema::create('bagan_jabatan_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bagan_jabatan_id')->constrained('bagan_jabatans')->cascadeOnDelete();
            $table->foreignId('employee_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->index('bagan_jabatan_id');
        });

        DB::table('bagan_jabatans')->insert([
            'parent_id' => null,
            'nama' => 'Presiden Direktur',
            'urutan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bagan_jabatan_employees');
        Schema::dropIfExists('bagan_jabatans');
    }
};
