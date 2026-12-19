<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outsourcings', function (Blueprint $table) {
            $table->id();
            $table->string('no_ktp', 50)->unique();
            $table->string('nama');
            $table->string('email');
            $table->string('no_telp', 30);
            $table->string('departemen');
            $table->string('divisi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outsourcings');
    }
};
