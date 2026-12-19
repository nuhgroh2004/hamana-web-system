<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interns', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 50)->unique();
            $table->string('nama');
            $table->string('email');
            $table->string('no_telp', 30);
            $table->string('sekolah_universitas');
            $table->date('tanggal_gabung');
            $table->date('tanggal_keluar');
            $table->unsignedBigInteger('uang_saku');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interns');
    }
};
