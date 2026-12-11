<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('production_projects')->cascadeOnDelete();
            $table->date('pickup_date')->nullable();
            $table->time('pickup_time')->nullable();
            $table->string('picker')->nullable();
            $table->string('status', 10)->default('wait');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_deliveries');
    }
};
