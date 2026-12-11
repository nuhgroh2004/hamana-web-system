<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('production_projects')->cascadeOnDelete();
            $table->date('date');
            $table->string('title');
            $table->string('severity', 10);
            $table->unsignedTinyInteger('step');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_incidents');
    }
};
