<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Slug modul di kolom users.permissions ikut berubah.
     */
    public function up(): void
    {
        $this->renamePermission('bom-project', 'project');
    }

    public function down(): void
    {
        $this->renamePermission('project', 'bom-project');
    }

    private function renamePermission(string $from, string $to): void
    {
        $users = DB::table('users')->whereNotNull('permissions')->get(['id', 'permissions']);

        foreach ($users as $user) {
            $list = json_decode($user->permissions, true);

            if (! is_array($list) || ! in_array($from, $list, true)) {
                continue;
            }

            $list = array_map(fn ($item) => $item === $from ? $to : $item, $list);

            DB::table('users')->where('id', $user->id)->update([
                'permissions' => json_encode(array_values($list)),
            ]);
        }
    }
};
