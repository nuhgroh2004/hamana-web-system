<?php

namespace App\Services\Payroll;

use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use App\Support\LaporanBodText;
use InvalidArgumentException;

class GetLaporanPayrollService
{
    /**
     * Laporan payroll dari snapshot payroll yang sudah disimpan (bukan data master terbaru).
     *
     * @return array{periode: list<array{bulan: int, tahun: int}>, bulan: int, tahun: int, generated: bool, rows: list<array<string, mixed>>}
     */
    public function handle(string $jenis, ?int $bulan = null, ?int $tahun = null, string $language = 'ID'): array
    {
        $bulan ??= (int) now()->month;
        $tahun ??= (int) now()->year;

        $periods = PayrollRun::query()
            ->where('status', 'generated')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get(['bulan', 'tahun']);

        $run = PayrollRun::query()
            ->where('status', 'generated')
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        return [
            'periode' => $periods
                ->map(fn (PayrollRun $run) => ['bulan' => (int) $run->bulan, 'tahun' => (int) $run->tahun])
                ->values()
                ->all(),
            'bulan' => $bulan,
            'tahun' => $tahun,
            'generated' => $run !== null,
            'rows' => $run
                ? $run->items()
                    ->orderBy('employee_name')
                    ->get()
                    ->map(fn (PayrollRunItem $item) => $this->row($jenis, $item, $language))
                    ->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $jenis, PayrollRunItem $item, string $language): array
    {
        return match ($jenis) {
            'master' => $this->masterRow($item),
            'bod' => $this->bodRow($item, $language),
            'finance-staff' => $this->financeRow($item),
            default => throw new InvalidArgumentException("Jenis laporan {$jenis} tidak dikenal."),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function masterRow(PayrollRunItem $item): array
    {
        $fixedSubtotal = $this->money(
            $item->professional_allowance + $item->position_allowance + $item->external_allowance
        );
        $fixedSalary = $this->money($item->basic_salary + $fixedSubtotal);

        return [
            'nik' => $item->nik,
            'nama' => $item->employee_name,
            'tgl_masuk' => $item->tanggal_gabung,
            'tgl_keluar' => $item->tanggal_keluar,
            'group' => $item->grup_pajak,
            'status_kawin' => $item->grup_nikah,
            'status_pajak' => $item->status_pajak,
            'npwp' => $item->npwp,
            'work_days' => (int) $item->attendance_count,
            'basic_salary' => $this->money($item->basic_salary),
            'allowance_fixed_profesional' => $this->money($item->professional_allowance),
            'allowance_fixed_position' => $this->money($item->position_allowance),
            'allowance_fixed_eksternal' => $this->money($item->external_allowance),
            'allowance_fixed_subtotal' => $fixedSubtotal,
            'fixed_salary' => $fixedSalary,
            'adjustment_proporsional' => $this->money($item->adjustment_proporsional),
            'fixed_salary_after' => $this->money($fixedSalary + $item->adjustment_proporsional),
            'variable_transport' => $this->money($item->transport),
            'variable_performance' => $this->money($item->performance),
            'variable_lunch' => $this->money($item->lunch),
            'variable_overtime' => $this->money($item->overtime),
            'variable_rapel' => $this->money($item->rapel),
            'variable_thr' => $this->money($item->thr),
            'variable_project' => $this->money($item->project),
            'variable_add_job' => $this->money($item->add_job),
            'variable_bonus' => $this->money($item->bonus),
            'variable_kompensasi' => $this->money($item->kompensasi),
            'variable_others' => $this->money($item->others),
            'variable_subtotal' => $this->money($item->variable_allowances + $item->other_allowances),
            'others_jkk' => $this->money($item->jkk),
            'others_jkm' => $this->money($item->jkm),
            'others_jht' => $this->money($item->jht),
            'others_jp' => $this->money($item->jp),
            'others_bpjs' => $this->money($item->reguler),
            'others_subtotal' => $this->money($item->benefits),
            'gross_salary' => (int) round($item->gross_salary),
            'ded_jkk' => $this->money($item->deduction_jkk_c),
            'ded_jkm' => $this->money($item->deduction_jkm_c),
            'ded_jht' => $this->money($item->deduction_jht_c),
            'ded_jht_e' => $this->money($item->deduction_jht_e),
            'ded_jht_total' => $this->money(
                $item->deduction_jkk_c + $item->deduction_jkm_c + $item->deduction_jht_c + $item->deduction_jht_e
            ),
            'ded_jp' => $this->money($item->deduction_jp_c),
            'ded_jp_e' => $this->money($item->deduction_jp_e),
            'ded_jp_total' => $this->money($item->deduction_jp_c + $item->deduction_jp_e),
            'ded_bpjs' => $this->money($item->deduction_reguler_c),
            'ded_bpjs_e' => $this->money($item->deduction_reguler_e),
            'ded_bpjs_total' => $this->money($item->deduction_reguler_c + $item->deduction_reguler_e),
            'ded_bpjs_add1' => $this->money($item->dependent_1),
            'ded_bpjs_add2' => $this->money($item->dependent_2),
            'ded_bpjs_add3' => $this->money($item->dependent_3),
            'ded_adjustment' => $this->money($item->adjustment_deduction),
            'ded_ket' => $item->adjustment_note,
            'sub_total' => $this->money($item->total_deduction),
            'take_home_pay' => (int) round($item->net_salary),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bodRow(PayrollRunItem $item, string $language): array
    {
        $fixedSubtotal = $this->money(
            $item->professional_allowance + $item->position_allowance + $item->external_allowance
        );

        return [
            'nik' => $item->nik,
            'nama' => $item->employee_name,
            'departemen' => LaporanBodText::departemen($language, $item->departemen),
            'group' => $item->grup_pajak,
            'tgl_masuk' => $item->tanggal_gabung,
            'tgl_keluar' => $item->tanggal_keluar,
            'status_kawin' => LaporanBodText::statusKawin($language, $item->status_nikah),
            'status_pajak' => $item->status_pajak,
            'gaji_pokok' => $this->money($item->basic_salary),
            'tunj_profesional' => $this->money($item->professional_allowance),
            'tunj_position' => $this->money($item->position_allowance),
            'tunj_pr' => $this->money($item->external_allowance),
            'tunj_subtotal' => $fixedSubtotal,
            'gaji_tetap' => $this->money($item->basic_salary + $fixedSubtotal),
            'var_transport' => $this->money($item->transport),
            'var_performance' => $this->money($item->performance),
            'var_lunch' => $this->money($item->lunch),
            'var_overtime_jam' => (float) $item->overtime_hours,
            'var_overtime' => $this->money($item->overtime),
            'var_rapel' => $this->money($item->rapel),
            'var_thr' => $this->money($item->thr),
            'var_project' => $this->money($item->project),
            'var_add_job' => $this->money($item->add_job),
            'var_bonus' => $this->money($item->bonus),
            'var_kompensasi' => $this->money($item->kompensasi),
            'var_others' => $this->money($item->others),
            'var_subtotal' => $this->money($item->variable_allowances + $item->other_allowances),
            'pot_tk_p' => $this->money(
                $item->deduction_jkk_c + $item->deduction_jkm_c + $item->deduction_jht_c + $item->deduction_jp_c
            ),
            'pot_tk_e' => $this->money($item->deduction_jht_e + $item->deduction_jp_e),
            'pot_kes_p' => $this->money($item->deduction_reguler_c),
            'pot_kes_e' => $this->money(
                $item->deduction_reguler_e + $item->dependent_1 + $item->dependent_2 + $item->dependent_3
            ),
            'pot_adjustment' => $this->money($item->adjustment_deduction),
            'pot_ket' => $item->adjustment_note,
            'sub_total' => $this->money($item->total_deduction),
            'take_home_pay' => $this->money($item->net_salary),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function financeRow(PayrollRunItem $item): array
    {
        return [
            'nik' => $item->nik,
            'nama' => $item->employee_name,
            'norek' => (string) ($item->norek ?? ''),
            'thp' => $this->money($item->net_salary),
        ];
    }

    private function money(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }
}
