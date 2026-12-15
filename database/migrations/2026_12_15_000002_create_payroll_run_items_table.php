<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_run_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_name');
            $table->string('nik', 30);
            $table->string('jabatan')->nullable();
            $table->string('tingkat')->nullable();
            $table->string('departemen')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('status_nikah', 30)->nullable();
            $table->unsignedSmallInteger('jumlah_anak')->default(0);
            $table->json('dependent_labels');
            $table->unsignedTinyInteger('attendance_count')->default(0);
            $table->unsignedTinyInteger('meal_count')->default(0);
            $table->decimal('transport_rate', 15, 2)->default(0);
            $table->decimal('lunch_rate', 15, 2)->default(0);

            foreach ([
                'basic_salary',
                'professional_allowance',
                'position_allowance',
                'external_allowance',
                'adjustment_proporsional',
                'transport',
                'performance',
                'lunch',
                'overtime',
                'add_job',
                'rapel',
                'thr',
                'bonus',
                'project',
                'kompensasi',
                'others',
                'jkk',
                'jkm',
                'jht',
                'jp',
                'reguler',
                'deduction_jkk_c',
                'deduction_jkm_c',
                'deduction_jht_c',
                'deduction_jht_e',
                'deduction_jp_c',
                'deduction_jp_e',
                'deduction_reguler_c',
                'deduction_reguler_e',
                'dependent_1',
                'dependent_2',
                'dependent_3',
                'overholiday',
                'pinjaman',
                'pot_lain',
                'simpanan_koperasi',
                'adjustment_deduction',
                'fixed_allowances',
                'fixed_salary',
                'variable_allowances',
                'other_allowances',
                'benefits',
                'gross_salary',
                'deductions_bpjs_tk',
                'deductions_bpjs_kesehatan',
                'deductions_other',
                'total_deduction',
                'net_salary',
            ] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }

            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
            $table->index(['nik', 'employee_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_run_items');
    }
};
