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
        Schema::create('leave_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('wait_months')->default(12);
            $table->decimal('first_quota', 4, 1)->default(10);
            $table->unsignedSmallInteger('first_valid_months')->default(18);
            $table->decimal('year_quota', 4, 1)->default(8);
            $table->unsignedSmallInteger('year_valid_months')->default(12);
            $table->unsignedSmallInteger('year_extension_months')->default(6);
            $table->date('effective_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_settings');
    }
};
