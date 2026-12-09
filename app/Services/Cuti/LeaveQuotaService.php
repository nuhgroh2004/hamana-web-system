<?php

namespace App\Services\Cuti;

use App\Models\Employee;
use App\Models\LeaveRecord;
use App\Models\LeaveSetting;
use Carbon\CarbonImmutable;

class LeaveQuotaService
{
    /**
     * Jenis cuti/sakit yang memotong jatah cuti.
     */
    public const POTONG = ['Cuti Tahunan', 'Cuti Setengah Hari', 'Sakit', 'Sakit Setengah Hari'];

    public function setting(): LeaveSetting
    {
        return LeaveSetting::query()->firstOrCreate([]);
    }

    /**
     * Ringkasan jatah cuti aktif seorang karyawan untuk kolom tabel.
     *
     * @return array{ada: bool, total: float, used: float, over: float, rows: list<array<string, mixed>>}
     */
    public function ringkas(Employee $employee, LeaveSetting $setting): array
    {
        $today = CarbonImmutable::today();
        $grants = $this->grants($employee, $setting, $today);
        $sisa = array_column($grants, 'jumlah');
        $over = 0.0;

        $records = $employee->leaveRecords
            ->filter(fn (LeaveRecord $r) => in_array($r->jenis, self::POTONG, true))
            ->sortBy(fn (LeaveRecord $r) => $r->tanggal_mulai->toDateString());

        // Pemakaian dipotong dari jatah yang tanggalnya mencakup hari cuti.
        foreach ($records as $record) {
            $tanggal = $record->tanggal_mulai->toDateString();
            $hari = (float) $record->hari;

            foreach ($grants as $i => $grant) {
                if ($hari <= 0) {
                    break;
                }

                if ($grant['tanggal'] <= $tanggal && $tanggal <= $grant['sampai'] && $sisa[$i] > 0) {
                    $pakai = min($hari, $sisa[$i]);

                    $sisa[$i] = round($sisa[$i] - $pakai, 1);
                    $hari = round($hari - $pakai, 1);
                }
            }

            $over = round($over + $hari, 1);
        }

        $kosong = ['ada' => false, 'total' => 0.0, 'used' => 0.0, 'over' => 0.0, 'rows' => []];

        if ($grants === []) {
            return $kosong;
        }

        $hariIni = $today->toDateString();

        foreach ($grants as $i => &$grant) {
            $grant['used'] = round($grant['jumlah'] - $sisa[$i], 1);
            $grant['periode'] = (int) substr($grant['tanggal'], 0, 4);
            $grant['soon'] = CarbonImmutable::parse($grant['sampai'])->lte($today->addMonthsNoOverflow(3));
        }
        unset($grant);

        $aktif = array_values(array_filter(
            $grants,
            fn (array $g) => $g['tanggal'] <= $hariIni && $hariIni <= $g['sampai'],
        ));

        if ($aktif === []) {
            return $kosong;
        }

        $total = round(array_sum(array_map(fn (array $g) => $g['jumlah'], $aktif)), 1);
        $used = round(array_sum(array_map(fn (array $g) => $g['used'], $aktif)) + $over, 1);

        // Ada pengurangan manual: tampilkan total bersih terpakai/jatah.
        if (array_filter($aktif, fn (array $g) => $g['jumlah'] < 0) !== []) {
            $r = array_values(array_filter($aktif, fn (array $g) => $g['jumlah'] > 0 && $g['used'] < $g['jumlah']))[0]
                ?? array_values(array_filter($aktif, fn (array $g) => $g['jumlah'] > 0))[0]
                ?? $aktif[0];
            $rows = [$this->baris($r, $total, $used)];
        } else {
            $sisaAktif = array_values(array_filter($aktif, fn (array $g) => $g['used'] < $g['jumlah']));

            if ($sisaAktif === []) {
                $sisaAktif = [end($aktif)];
            }

            $rows = array_map(fn (array $g) => $this->baris($g), $sisaAktif);
        }

        return ['ada' => true, 'total' => $total, 'used' => $used, 'over' => $over, 'rows' => $rows];
    }

    /**
     * @return array<string, mixed>
     */
    private function baris(array $grant, ?float $total = null, ?float $used = null): array
    {
        return [
            'periode' => $grant['periode'],
            'exp' => $grant['sampai'],
            'amt' => $total ?? $grant['jumlah'],
            'used' => $used ?? $grant['used'],
            'soon' => $grant['soon'],
        ];
    }

    /**
     * Jatah otomatis (dari tanggal masuk) ditambah jatah manual.
     *
     * @return list<array{tanggal: string, jumlah: float, sampai: string, catatan: string}>
     */
    private function grants(Employee $employee, LeaveSetting $setting, CarbonImmutable $today): array
    {
        $out = [];
        $gabung = $employee->profile?->tanggal_gabung;
        $efektif = $setting->effective_date ? CarbonImmutable::parse($setting->effective_date) : null;

        if ($gabung) {
            $pertama = CarbonImmutable::parse($gabung)->addMonthsNoOverflow($setting->wait_months);

            if ($efektif === null || $pertama->gte($efektif)) {
                $out[] = [
                    'tanggal' => $pertama->toDateString(),
                    'jumlah' => (float) $setting->first_quota,
                    'sampai' => $pertama->addMonthsNoOverflow($setting->first_valid_months)->toDateString(),
                    'catatan' => 'Jatah pertama',
                ];
            }

            for ($tahun = $pertama->year + 1; $tahun <= $today->year; $tahun++) {
                $mulai = CarbonImmutable::create($tahun, 1, 1);

                if ($efektif !== null && $mulai->lt($efektif)) {
                    continue;
                }

                $out[] = [
                    'tanggal' => $mulai->toDateString(),
                    'jumlah' => (float) $setting->year_quota,
                    'sampai' => $mulai->addMonthsNoOverflow($setting->year_valid_months + $setting->year_extension_months)->toDateString(),
                    'catatan' => 'Jatah awal tahun',
                ];
            }
        }

        foreach ($employee->leaveGrants as $grant) {
            $out[] = [
                'tanggal' => $grant->tanggal->toDateString(),
                'jumlah' => (float) $grant->jumlah,
                'sampai' => $grant->berlaku_sampai->toDateString(),
                'catatan' => $grant->catatan ?: 'Jatah manual',
            ];
        }

        usort($out, fn (array $a, array $b) => strcmp($a['tanggal'], $b['tanggal']));

        return $out;
    }
}
