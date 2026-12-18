<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_run_items', function (Blueprint $table) {
            $table->string('grup_pajak', 30)->nullable()->after('status_nikah');
            $table->string('grup_nikah', 30)->nullable()->after('grup_pajak');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_run_items', function (Blueprint $table) {
            $table->dropColumn(['grup_pajak', 'grup_nikah']);
        });
    }
};
