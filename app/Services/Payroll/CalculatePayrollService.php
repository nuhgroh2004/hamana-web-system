<?php

namespace App\Services\Payroll;

use App\Models\Adjustment;
use App\Models\AttendanceEntry;
use App\Models\Employee;
use App\Models\GolonganBpjs;
use App\Models\LainLain;
use App\Models\Lembur;
use App\Models\MealAllowance;
use App\Models\PengaturanBpjsKesehatan;
use App\Models\PengaturanBpjsTk;
use App\Models\Rapel;
use Illuminate\Validation\ValidationException;

class CalculatePayrollService
{
    /**
     * @return array{items: list<array<string, mixed>>, settings: array<string, mixed>}
     */
    public function handle(string $tanggalAwal, string $tanggalAkhir, int $bulan, int $tahun): array
    {
        $bpjsTk = PengaturanBpjsTk::query()
            ->where(function ($query) use ($tahun, $bulan) {
                $query->where('tahun_mulai', '<', $tahun)
                    ->orWhere(fn ($query) => $query->where('tahun_mulai', $tahun)->where('bulan_mulai', '<=', $bulan));
            })
            ->orderByDesc('tahun_mulai')
            ->orderByDesc('bulan_mulai')
            ->first();
        $bpjsKesehatan = PengaturanBpjsKesehatan::query()
            ->where(function ($query) use ($tahun, $bulan) {
                $query->where('tahun_mulai', '<', $tahun)
                    ->orWhere(fn ($query) => $query->where('tahun_mulai', $tahun)->where('bulan_mulai', '<=', $bulan));
            })
            ->orderByDesc('tahun_mulai')
            ->orderByDesc('bulan_mulai')
            ->first();

        if (! $bpjsTk || ! $bpjsKesehatan) {
            throw ValidationException::withMessages([
                'periode' => 'Pengaturan iuran BPJS TK dan BPJS Kesehatan harus tersedia untuk periode payroll.',
            ]);
        }

        $employees = Employee::query()
            ->forDataPegawai()
            ->where('status_pegawai', Employee::STATUS_AKTIF)
            ->with(['profile', 'payroll'])
            ->orderBy('nama')
            ->get();
        $golongan = GolonganBpjs::query()->get()->keyBy('kode');
        $attendance = AttendanceEntry::query()->where('bulan', $bulan)->where('tahun', $tahun)->get()->keyBy('employee_id');
        $meals = MealAllowance::query()->where('bulan', $bulan)->where('tahun', $tahun)->get()->keyBy('employee_id');
        $rapels = Rapel::query()->where('bulan', $bulan)->where('tahun', $tahun)->get()->keyBy('employee_id');
        $adjustments = Adjustment::query()->where('bulan', $bulan)->where('tahun', $tahun)->get()->keyBy('employee_id');
        $lainLain = LainLain::query()->where('bulan', $bulan)->where('tahun', $tahun)->get()->keyBy('employee_id');
        $overtimes = Lembur::query()
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->selectRaw('employee_id, SUM(overtime_total) as jumlah_jam')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $missingPayroll = [];
        $items = [];
        foreach ($employees as $employee) {
            $profile = $employee->profile;
            $belumMasuk = $profile?->tanggal_gabung
                && $profile->tanggal_gabung->format('Y-m-d') > $tanggalAkhir;

            $payroll = $employee->payroll;
            if (! $payroll) {
                $missingPayroll[] = $employee->nik;

                continue;
            }

            $golonganBpjs = filled($payroll->golongan_bpjs) ? $golongan->get($payroll->golongan_bpjs) : null;
            if (filled($payroll->golongan_bpjs) && ! $golonganBpjs) {
                throw ValidationException::withMessages([
                    'golongan_bpjs' => "Golongan BPJS {$payroll->golongan_bpjs} untuk NIK {$employee->nik} tidak ditemukan.",
                ]);
            }
            $aktif = fn (string $komponen): bool => $golonganBpjs ? (bool) $golonganBpjs->{$komponen} : true;

            $basic = $this->money($payroll->gaji_pokok);
            $professional = $this->money($payroll->tunjangan_profesional);
            $position = $this->money($payroll->tunjangan_jabatan);
            $external = $this->money($payroll->tunjangan_external);
            $fixedWage = $basic + $professional + $position + $external;
            $adjustment = $adjustments->get($employee->id);
            $lain = $lainLain->get($employee->id);
            $rapel = $this->money($rapels->get($employee->id)?->jumlah);
            $attendanceCount = (int) ($attendance->get($employee->id)?->jumlah ?? 0);
            $mealCount = (int) ($meals->get($employee->id)?->jumlah ?? 0);
            $transport = $this->money($payroll->transport_per_hari * $attendanceCount);
            $lunch = $this->money($payroll->makan_per_hari * $mealCount);
            $overtimeHours = (float) ($overtimes->get($employee->id)?->jumlah_jam ?? 0);
            $overtime = $this->money(round($fixedWage * $overtimeHours / 173));
            $adjustmentProporsional = $this->money($adjustment?->proporsional);
            $adjustmentDeduction = $this->money($adjustment?->deduction);

            $jumlahAnak = (int) ($profile?->jumlah_anak ?? 0);
            $capTk = (float) $bpjsTk->batas_upah;
            $capKesehatan = (float) $bpjsKesehatan->batas_upah;
            $dasarJp = $capTk > 0 ? min($fixedWage, $capTk) : $fixedWage;
            $dasarKesehatan = $capKesehatan > 0 ? min($fixedWage, $capKesehatan) : $fixedWage;
            $iuran = fn (float $dasar, mixed $tarif): float => $this->money($dasar * (float) $tarif / 100);

            $jkk = $aktif('jkk') ? $iuran($fixedWage, $bpjsTk->jkk) : 0;
            $jkm = $aktif('jkm') ? $iuran($fixedWage, $bpjsTk->jkm_c) : 0;
            $jht = $aktif('jht') ? $iuran($fixedWage, $bpjsTk->jht_c) : 0;
            $jp = $aktif('jp') ? $iuran($dasarJp, $bpjsTk->jp_c) : 0;
            $reguler = $aktif('reg') ? $iuran($dasarKesehatan, $bpjsKesehatan->reguler_c) : 0;
            $deductionJhtE = $aktif('jht') ? $iuran($fixedWage, $bpjsTk->jht_e) : 0;
            $deductionJpE = $aktif('jp') ? $iuran($dasarJp, $bpjsTk->jp_e) : 0;
            $deductionRegulerE = $aktif('reg') ? $iuran($dasarKesehatan, $bpjsKesehatan->reguler_e) : 0;
            $dependentAmounts = [];
            $dependentLabels = [];
            foreach ([1, 2, 3] as $index) {
                $dependent = 'dependent_'.$index;
                $eligible = $aktif('reg') && (bool) $payroll->{$dependent.'_aktif'};
                $dependentAmounts[$index] = $eligible
                    ? $iuran($dasarKesehatan, $bpjsKesehatan->{$dependent})
                    : 0;
                $dependentLabels[$index] = $payroll->{$dependent} ?? '';
            }

            $transportRate = $this->money($payroll->transport_per_hari);
            $lunchRate = $this->money($payroll->makan_per_hari);
            $performance = $this->money($payroll->performance);
            $addJob = $this->money($payroll->add_job);
            $thr = $this->money($lain?->thr);
            $bonus = $this->money($lain?->bonus);
            $project = $this->money($lain?->project);
            $kompensasi = $this->money($lain?->kompensasi);
            $others = $this->money($lain?->others);
            $fixedAllowances = $professional + $position + $external + $adjustmentProporsional;
            $fixedSalary = $basic + $fixedAllowances;
            $variableAllowances = $transport + $performance + $lunch + $overtime + $addJob;
            $otherAllowances = $rapel + $thr + $bonus + $project + $kompensasi + $others;
            $benefits = $jkk + $jkm + $jht + $jp + $reguler;
            $gross = $fixedSalary + $variableAllowances + $otherAllowances + $benefits;
            $deductionsBpjsTk = $jkk + $jkm + $jht + $deductionJhtE + $jp + $deductionJpE;
            $deductionsBpjsKesehatan = $reguler + $deductionRegulerE + array_sum($dependentAmounts);
            $simpananKoperasi = $this->money($payroll->simpanan_koperasi);
            $deductionsOther = $simpananKoperasi + $adjustmentDeduction;
            $totalDeduction = $deductionsBpjsTk + $deductionsBpjsKesehatan + $deductionsOther;

            $item = [
                'employee_id' => $employee->id,
                'employee_name' => $employee->nama,
                'nik' => $employee->nik,
                'jabatan' => $employee->jabatan,
                'tingkat' => $employee->tingkat,
                'departemen' => $profile?->departemen,
                'tanggal_gabung' => $profile?->tanggal_gabung?->format('Y-m-d'),
                'tanggal_keluar' => $profile?->tanggal_keluar?->format('Y-m-d'),
                'telepon' => $profile?->no_hp_1,
                'status_nikah' => $profile?->status_nikah,
                'grup_pajak' => $profile?->code_grup_pajak,
                'grup_nikah' => $profile?->code_grup_status_nikah,
                'npwp' => $profile?->npwp,
                'status_pajak' => $profile?->code_status_pajak,
                'norek' => $profile?->rekening_mandiri,
                'jumlah_anak' => $jumlahAnak,
                'dependent_labels' => $dependentLabels,
                'basic_salary' => $basic,
                'professional_allowance' => $professional,
                'position_allowance' => $position,
                'external_allowance' => $external,
                'adjustment_proporsional' => $adjustmentProporsional,
                'transport' => $transport,
                'performance' => $performance,
                'lunch' => $lunch,
                'overtime' => $overtime,
                'overtime_hours' => round($overtimeHours, 2),
                'add_job' => $addJob,
                'rapel' => $rapel,
                'thr' => $thr,
                'bonus' => $bonus,
                'project' => $project,
                'kompensasi' => $kompensasi,
                'others' => $others,
                'jkk' => $jkk,
                'jkm' => $jkm,
                'jht' => $jht,
                'jp' => $jp,
                'reguler' => $reguler,
                'deduction_jkk_c' => $jkk,
                'deduction_jkm_c' => $jkm,
                'deduction_jht_c' => $jht,
                'deduction_jht_e' => $deductionJhtE,
                'deduction_jp_c' => $jp,
                'deduction_jp_e' => $deductionJpE,
                'deduction_reguler_c' => $reguler,
                'deduction_reguler_e' => $deductionRegulerE,
                'dependent_1' => $dependentAmounts[1],
                'dependent_2' => $dependentAmounts[2],
                'dependent_3' => $dependentAmounts[3],
                'overholiday' => 0,
                'pinjaman' => 0,
                'pot_lain' => 0,
                'simpanan_koperasi' => $simpananKoperasi,
                'adjustment_deduction' => $adjustmentDeduction,
                'adjustment_note' => $adjustment?->ket_deduction,
                'fixed_allowances' => $fixedAllowances,
                'fixed_salary' => $fixedSalary,
                'variable_allowances' => $variableAllowances,
                'other_allowances' => $otherAllowances,
                'benefits' => $benefits,
                'gross_salary' => $this->money($gross),
                'deductions_bpjs_tk' => $this->money($deductionsBpjsTk),
                'deductions_bpjs_kesehatan' => $this->money($deductionsBpjsKesehatan),
                'deductions_other' => $this->money($deductionsOther),
                'total_deduction' => $this->money($totalDeduction),
                'net_salary' => $this->money($gross - $totalDeduction),
                'transport_rate' => $transportRate,
                'lunch_rate' => $lunchRate,
                'attendance_count' => $attendanceCount,
                'meal_count' => $mealCount,
            ];

            // Pegawai yang belum bergabung pada periode ini tetap dicatat
            // sebagai baris kosong agar laporan historis memuat semua pegawai aktif.
            if ($belumMasuk) {
                foreach ([
                    'basic_salary', 'professional_allowance', 'position_allowance', 'external_allowance',
                    'adjustment_proporsional', 'transport', 'performance', 'lunch', 'overtime', 'add_job',
                    'rapel', 'thr', 'bonus', 'project', 'kompensasi', 'others',
                    'jkk', 'jkm', 'jht', 'jp', 'reguler',
                    'deduction_jkk_c', 'deduction_jkm_c', 'deduction_jht_c', 'deduction_jht_e',
                    'deduction_jp_c', 'deduction_jp_e', 'deduction_reguler_c', 'deduction_reguler_e',
                    'dependent_1', 'dependent_2', 'dependent_3', 'overholiday', 'pinjaman', 'pot_lain',
                    'simpanan_koperasi', 'adjustment_deduction',
                    'fixed_allowances', 'fixed_salary', 'variable_allowances', 'other_allowances', 'benefits',
                    'gross_salary', 'deductions_bpjs_tk', 'deductions_bpjs_kesehatan', 'deductions_other',
                    'total_deduction', 'net_salary', 'transport_rate', 'lunch_rate', 'overtime_hours',
                    'attendance_count', 'meal_count',
                ] as $field) {
                    $item[$field] = 0;
                }
            }

            $items[] = $item;
        }

        if ($missingPayroll) {
            throw ValidationException::withMessages([
                'pegawai' => 'Data payroll belum diatur untuk NIK: '.implode(', ', $missingPayroll),
            ]);
        }
        if ($items === []) {
            throw ValidationException::withMessages([
                'pegawai' => 'Tidak ada karyawan aktif yang memenuhi periode payroll.',
            ]);
        }

        return [
            'items' => $items,
            'settings' => [
                'bpjs_tk' => $bpjsTk->only([
                    'id', 'jkk', 'jkm_c', 'jht_c', 'jht_e', 'jp_c', 'jp_e', 'batas_upah', 'bulan_mulai', 'tahun_mulai',
                ]),
                'bpjs_kesehatan' => $bpjsKesehatan->only([
                    'id', 'reguler_c', 'reguler_e', 'dependent_1', 'dependent_2', 'dependent_3',
                    'batas_upah', 'bulan_mulai', 'tahun_mulai',
                ]),
            ],
        ];
    }

    private function money(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }
}
