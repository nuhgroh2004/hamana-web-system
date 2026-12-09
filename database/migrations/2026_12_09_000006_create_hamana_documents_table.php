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
        Schema::create('hamana_documents', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 120);
            $table->string('keterangan', 500)->nullable();
            $table->string('path');
            $table->string('nama_file');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('ukuran');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hamana_documents');
    }
};
