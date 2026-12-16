<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Menyiapkan baris XLSX untuk pratinjau import: nilai tampilan, nomor baris,
 * dan keterangan valid atau bermasalah.
 */
class ImportRows
{
    /**
     * @param  list<mixed>  $header
     * @return list<string>
     */
    public static function kolom(array $header): array
    {
        return array_map(fn ($label) => trim((string) $label), $header);
    }

    /**
     * @param  array<int, mixed>  $row
     * @return list<string>
     */
    public static function nilai(array $row): array
    {
        return array_map(function ($value) {
            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }

            return trim((string) $value);
        }, array_values($row));
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array{nomor: int, nilai: list<string>, valid: bool, pesan: ?string}
     */
    public static function baris(int $nomor, array $row, bool $valid, ?string $pesan): array
    {
        return [
            'nomor' => $nomor + 2,
            'nilai' => self::nilai($row),
            'valid' => $valid,
            'pesan' => $pesan,
        ];
    }
}
