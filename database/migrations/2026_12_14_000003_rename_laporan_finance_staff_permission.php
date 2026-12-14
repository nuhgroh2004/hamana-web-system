<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('permissions')->pluck('permissions', 'id')
            ->each(function ($permissions, $id) {
                $slugs = json_decode($permissions, true);

                if (! is_array($slugs) || ! in_array('laporan-rekap-per-karyawan', $slugs, true)) {
                    return;
                }

                $renamed = array_map(
                    fn (string $slug) => $slug === 'laporan-rekap-per-karyawan' ? 'laporan-finance-staff' : $slug,
                    $slugs,
                );

                DB::table('users')->where('id', $id)->update(['permissions' => json_encode($renamed)]);
            });
    }

    public function down(): void
    {
        //
    }
};
