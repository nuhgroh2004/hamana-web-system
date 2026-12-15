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
        Schema::table('employee_divisis', function (Blueprint $table) {
            $table->foreignId('departement_id')->after('id')
                ->constrained('employee_departements')
                ->cascadeOnDelete();

            // Nama divisi hanya perlu unik di dalam satu departement.
            $table->dropUnique(['nama']);
            $table->unique(['departement_id', 'nama']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_divisis', function (Blueprint $table) {
            $table->dropForeign(['departement_id']);
        });

        Schema::table('employee_divisis', function (Blueprint $table) {
            $table->dropUnique(['departement_id', 'nama']);
            $table->unique(['nama']);
            $table->dropColumn('departement_id');
        });
    }
};
