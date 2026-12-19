<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interns', function (Blueprint $table) {
            $table->string('status', 30)->default('Aktif')->after('divisi');
        });

        Schema::table('outsourcings', function (Blueprint $table) {
            $table->string('status', 30)->default('Aktif')->after('divisi');
        });
    }

    public function down(): void
    {
        Schema::table('interns', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('outsourcings', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
