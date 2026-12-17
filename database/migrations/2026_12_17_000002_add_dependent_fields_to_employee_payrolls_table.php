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
        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->string('dependent_1', 100)->nullable();
            $table->string('dependent_2', 100)->nullable();
            $table->string('dependent_3', 100)->nullable();
            $table->boolean('dependent_1_aktif')->default(false);
            $table->boolean('dependent_2_aktif')->default(false);
            $table->boolean('dependent_3_aktif')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_payrolls', function (Blueprint $table) {
            $table->dropColumn([
                'dependent_1',
                'dependent_2',
                'dependent_3',
                'dependent_1_aktif',
                'dependent_2_aktif',
                'dependent_3_aktif',
            ]);
        });
    }
};
