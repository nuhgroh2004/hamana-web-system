<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('bom_project_customers', 'project_customers');
        Schema::rename('bom_project_types', 'project_types');
        Schema::rename('bom_projects', 'projects');

        Schema::table('project_types', function (Blueprint $table) {
            $table->renameColumn('bom_project_id', 'project_id');
        });

        Schema::table('project_customers', function (Blueprint $table) {
            $table->renameColumn('bom_project_type_id', 'project_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('project_customers', function (Blueprint $table) {
            $table->renameColumn('project_type_id', 'bom_project_type_id');
        });

        Schema::table('project_types', function (Blueprint $table) {
            $table->renameColumn('project_id', 'bom_project_id');
        });

        Schema::rename('projects', 'bom_projects');
        Schema::rename('project_types', 'bom_project_types');
        Schema::rename('project_customers', 'bom_project_customers');
    }
};
