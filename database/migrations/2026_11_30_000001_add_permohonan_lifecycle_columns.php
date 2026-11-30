<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_requests', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('tanggal_pengajuan');
            $table->boolean('rejected_by_system')->default(false)->after('rejection_reason');
        });

        Schema::table('permohonan_attachments', function (Blueprint $table) {
            $table->string('kind')->default('lampiran')->after('mime_type');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_attachments', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::table('permohonan_requests', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'rejected_by_system']);
        });
    }
};
