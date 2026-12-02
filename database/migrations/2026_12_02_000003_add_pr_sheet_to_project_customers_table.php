<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_customers', function (Blueprint $table) {
            $table->longText('pr_sheet')->nullable()->after('sheet');
        });
    }

    public function down(): void
    {
        Schema::table('project_customers', function (Blueprint $table) {
            $table->dropColumn('pr_sheet');
        });
    }
};
