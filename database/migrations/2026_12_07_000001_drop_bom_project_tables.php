<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('bom_project_customers');
        Schema::dropIfExists('bom_project_types');
        Schema::dropIfExists('bom_projects');

        DB::table('users')->whereNotNull('permissions')->pluck('permissions', 'id')
            ->each(function ($permissions, $id) {
                $slugs = json_decode($permissions, true);

                if (! is_array($slugs)) {
                    return;
                }

                $kept = array_values(array_diff($slugs, ['bom-project', 'pr-list']));

                if ($kept !== $slugs) {
                    DB::table('users')->where('id', $id)->update(['permissions' => json_encode($kept)]);
                }
            });
    }

    public function down(): void
    {
        //
    }
};
