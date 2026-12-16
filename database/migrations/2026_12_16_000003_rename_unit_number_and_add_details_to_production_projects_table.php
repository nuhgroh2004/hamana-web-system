<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            $table->renameColumn('unit_number', 'production_number');
        });

        Schema::table('production_projects', function (Blueprint $table) {
            $table->dateTime('started_at')->nullable()->after('customer');
            $table->dateTime('finished_at')->nullable()->after('started_at');
            $table->string('defect_status', 30)->nullable()->after('finished_at');
            $table->text('notes')->nullable()->after('defect_status');
            $table->dropColumn('pickup_date');
        });
    }

    public function down(): void
    {
        Schema::table('production_projects', function (Blueprint $table) {
            $table->date('pickup_date')->nullable()->after('customer');
            $table->dropColumn(['started_at', 'finished_at', 'defect_status', 'notes']);
        });

        Schema::table('production_projects', function (Blueprint $table) {
            $table->renameColumn('production_number', 'unit_number');
        });
    }
};
