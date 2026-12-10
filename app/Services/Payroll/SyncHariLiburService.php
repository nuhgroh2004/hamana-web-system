<?php

namespace App\Services\Payroll;

use App\Models\Holiday;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SyncHariLiburService
{
    /**
     * Ambil hari libur satu tahun dari API lalu simpan ke database.
     * Tanggal yang sudah ada diperbarui namanya.
     *
     * @return array{tahun: int, ditambah: int, diperbarui: int}
     */
    public function handle(int $tahun): array
    {
        $url = (string) config('services.hari_libur.url');

        if ($url === '') {
            throw new RuntimeException('URL API hari libur belum diatur.');
        }

        $placeholder = str_contains($url, '{tahun}');
        $url = str_replace('{tahun}', (string) $tahun, $url);

        $payload = Http::acceptJson()
            ->timeout(30)
            ->get($url, $placeholder ? [] : ['year' => $tahun])
            ->throw()
            ->json();

        $daftar = is_array($payload) ? ($payload['data'] ?? $payload) : [];
        $daftar = is_array($daftar) ? $daftar : [];
        $ditambah = 0;
        $diperbarui = 0;

        foreach ($daftar as $item) {
            if (! is_array($item) || ($item['is_national_holiday'] ?? true) === false) {
                continue;
            }

            $tanggal = trim((string) ($item['date'] ?? $item['holiday_date'] ?? ''));
            $nama = trim((string) ($item['description'] ?? $item['holiday_name'] ?? ''));

            // Sebagian API menulis tanggal tanpa nol di depan (2026-06-1).
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $tanggal, $m)) {
                $tanggal = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
            }

            $valid = \DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);

            if (! $valid || $valid->format('Y-m-d') !== $tanggal || $nama === '' || ! str_starts_with($tanggal, $tahun.'-')) {
                continue;
            }

            $holiday = Holiday::query()->where('tanggal', $tanggal)->first();

            if ($holiday) {
                $holiday->update(['nama' => $nama]);
                $diperbarui++;
            } else {
                Holiday::create(['tanggal' => $tanggal, 'nama' => $nama]);
                $ditambah++;
            }
        }

        return ['tahun' => $tahun, 'ditambah' => $ditambah, 'diperbarui' => $diperbarui];
    }
}
