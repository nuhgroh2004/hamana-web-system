<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('employees')
            ->select('id', 'nama')
            ->orderBy('id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    $nama = mb_strtoupper(trim((string) $row->nama));

                    if ($nama !== $row->nama) {
                        DB::table('employees')->where('id', $row->id)->update(['nama' => $nama]);
                    }
                }
            });

        // Nama akun karyawan mengikuti nama lengkap pegawai yang tertaut.
        DB::table('employees')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->select('users.id', 'employees.nama')
            ->orderBy('users.id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('users')->where('id', $row->id)->update(['name' => $row->nama]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Normalisasi huruf tidak dibalik.
    }
};
