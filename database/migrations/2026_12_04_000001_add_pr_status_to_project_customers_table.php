<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_customers', function (Blueprint $table) {
            $table->string('pr_status')->default('belum')->after('pr_sheet');
        });
    }

    public function down(): void
    {
        Schema::table('project_customers', function (Blueprint $table) {
            $table->dropColumn('pr_status');
        });
    }
};
