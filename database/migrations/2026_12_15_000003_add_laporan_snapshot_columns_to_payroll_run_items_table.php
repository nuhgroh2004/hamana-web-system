<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_run_items', function (Blueprint $table) {
            // Data identitas ikut dibekukan saat payroll digenerate agar laporan
            // tidak berubah ketika master pegawai diedit.
            $table->date('tanggal_gabung')->nullable()->after('departemen');
            $table->date('tanggal_keluar')->nullable()->after('tanggal_gabung');
            $table->string('npwp', 30)->nullable()->after('status_nikah');
            $table->string('status_pajak', 30)->nullable()->after('npwp');
            $table->string('norek', 50)->nullable()->after('status_pajak');
            $table->decimal('overtime_hours', 8, 2)->default(0)->after('overtime');
            $table->string('adjustment_note')->nullable()->after('adjustment_deduction');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_run_items', function (Blueprint $table) {
            $table->dropColumn([
                'tanggal_gabung',
                'tanggal_keluar',
                'npwp',
                'status_pajak',
                'norek',
                'overtime_hours',
                'adjustment_note',
            ]);
        });
    }
};
