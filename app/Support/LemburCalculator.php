<?php

namespace App\Support;

use App\Models\Holiday;
use Carbon\Carbon;
use DateTimeInterface;

/**
 * Aturan perhitungan lembur, disalin dari aplikasi payroll lama
 * (LemburHitung): jam ditulis sebagai jam.menit, bukan jam desimal.
 */
class LemburCalculator
{
    /**
     * Tipe hari: H untuk akhir pekan/tanggal libur, WD untuk hari kerja.
     */
    public static function tipe(string $tanggal): string
    {
        $date = Carbon::parse($tanggal);

        if ($date->isWeekend() || Holiday::query()->whereDate('tanggal', $tanggal)->exists()) {
            return 'H';
        }

        return 'WD';
    }

    /**
     * Hasil perhitungan siap simpan.
     *
     * @param  array{employee_id: int, tanggal: string, jam_masuk: string, jam_keluar: string}  $data
     * @return array<string, mixed>
     */
    public static function payload(array $data): array
    {
        $tipe = self::tipe($data['tanggal']);
        $hasil = self::hitung($data['jam_masuk'], $data['jam_keluar'], $tipe);

        return array_merge($data, ['tipe' => $tipe], $hasil);
    }

    /**
     * @return array{jam_kerja: float, overtime: float, normal: float, cal_satulima: float, cal_dua: float, cal_tiga: float, cal_empat: float, overtime_total: float}
     */
    public static function hitung(string $jamMasuk, string $jamKeluar, string $tipe = 'WD'): array
    {
        $awal = self::angkaJam($jamMasuk);
        $akhir = self::angkaJam($jamKeluar);

        if ($akhir > $awal) {
            if ($akhir <= 0) {
                $selisih = (24 - $awal) - 2;
            } elseif ($akhir > 21) {
                $selisih = ($akhir - $awal) - 2;
            } elseif ($akhir > 12 && $akhir <= 21) {
                $selisih = ($akhir - $awal) - 1;
            } elseif ($akhir <= 17) {
                $selisih = $akhir - $awal;
            } else {
                $selisih = 0;
            }
        } else {
            $selisih = ((24 + $akhir) - $awal) - 2;
        }

        $workhour = abs($selisih);

        if ($tipe === 'H') {
            $overtime1 = $workhour;
        } else {
            $overtime1 = max(0, $workhour - 8);
        }

        $normal = $workhour - $overtime1;

        if ($tipe === 'H') {
            $hitungsatulima = 0;
        } else {
            $hitungsatulima = $overtime1 >= 1 ? 1 : 0;
        }

        if ($tipe === 'H') {
            $hitungdua = min($overtime1, 8);
        } else {
            $hitungdua = $overtime1 > 1 ? $overtime1 - 1 : 0;
        }

        $hitungtiga = ($overtime1 - $hitungsatulima - $hitungdua) >= 1 ? 1 : 0;
        $hitungempat = $overtime1 - $hitungsatulima - $hitungdua - $hitungtiga;

        $jmlover = ($hitungsatulima * 1.5) + ($hitungdua * 2) + ($hitungtiga * 3) + ($hitungempat * 4);

        return [
            'jam_kerja' => round($workhour, 2),
            'overtime' => round($overtime1, 2),
            'normal' => round($normal, 2),
            'cal_satulima' => round($hitungsatulima, 2),
            'cal_dua' => round($hitungdua, 2),
            'cal_tiga' => round($hitungtiga, 2),
            'cal_empat' => round($hitungempat, 2),
            'overtime_total' => round($jmlover, 2),
        ];
    }

    /**
     * Format tanggal dari sel Excel/manual menjadi Y-m-d, null bila tidak valid.
     */
    public static function parseTanggal(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor($value))->format('Y-m-d');
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $text, $m)) {
            if (! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return null;
            }

            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Format jam dari sel Excel/manual menjadi H:i, null bila tidak valid.
     */
    public static function parseJam(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i');
        }

        if (is_int($value) || is_float($value)) {
            $angka = (float) $value;

            // Serial waktu Excel: pecahan hari (0.354 = 08:30).
            if ($angka >= 0 && $angka < 1) {
                $detik = (int) round($angka * 86400) % 86400;

                return sprintf('%02d:%02d', intdiv($detik, 3600), intdiv($detik % 3600, 60));
            }

            if (floor($angka) != $angka) {
                return self::parseJam($angka - floor($angka));
            }

            $bulat = (int) round($angka);

            if ($bulat <= 23) {
                return str_pad((string) $bulat, 2, '0', STR_PAD_LEFT).':00';
            }

            if ($bulat <= 2359) {
                $jam = intdiv($bulat, 100);
                $menit = $bulat % 100;

                if ($jam <= 23 && $menit <= 59) {
                    return str_pad((string) $jam, 2, '0', STR_PAD_LEFT).':'.str_pad((string) $menit, 2, '0', STR_PAD_LEFT);
                }
            }

            return null;
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        if (preg_match('/^\d{1,2}$/', $text)) {
            $jam = (int) $text;

            return $jam <= 23 ? str_pad((string) $jam, 2, '0', STR_PAD_LEFT).':00' : null;
        }

        if (preg_match('/^\d{3,4}$/', $text)) {
            $angka = (int) $text;
            $jam = intdiv($angka, 100);
            $menit = $angka % 100;

            if ($jam <= 23 && $menit <= 59) {
                return str_pad((string) $jam, 2, '0', STR_PAD_LEFT).':'.str_pad((string) $menit, 2, '0', STR_PAD_LEFT);
            }
        }

        $normal = preg_replace('/[.,]/', ':', $text);

        if (preg_match('/^\d{1,2}:\d{1,2}(:\d{1,2})?$/', $normal)) {
            try {
                return Carbon::parse($normal)->format('H:i');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($text)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Jam dan menit dibaca sebagai jam.menit (08:24 = 8.24).
     */
    private static function angkaJam(string $jam): float
    {
        $pecah = explode(':', $jam);

        return (int) ($pecah[0] ?? 0) + ((int) ($pecah[1] ?? 0) / 100);
    }
}
