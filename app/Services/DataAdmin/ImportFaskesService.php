<?php

namespace App\Services\DataAdmin;

use App\Models\FaskesBpjs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportFaskesService
{
    /**
     * Import health facilities from an XLSX file, updating rows by PPK code.
     */
    public function handle(UploadedFile $file): array
    {
        @set_time_limit(0); // ribuan baris bisa melewati batas waktu PHP

        [$header, $rows] = $this->readXlsx($file);

        $labels = [
            'namaprovinsi' => 'nama_provinsi',
            'kantorregional' => 'kantor_regional',
            'kantorcabang' => 'kantor_cabang',
            'namadati2' => 'kabupaten_kota',
            'kabupatenkota' => 'kabupaten_kota',
            'kodeppk' => 'kode_ppk',
            'namappk' => 'nama_ppk',
            'alamatppk' => 'alamat_ppk',
            'telpppk' => 'telp_ppk',
        ];

        $map = [];

        foreach ($header as $index => $label) {
            $key = $this->normalizeHeader((string) $label);

            if (isset($labels[$key])) {
                $map[$labels[$key]] = $index;
            }
        }

        if (! isset($map['nama_ppk'])) {
            throw ValidationException::withMessages([
                'file' => 'Kolom Nama PPK wajib ada di baris pertama.',
            ]);
        }

        $added = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $map, &$added, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $value = function (string $key) use ($row, $map): string {
                    return isset($map[$key], $row[$map[$key]])
                        ? trim((string) $row[$map[$key]])
                        : '';
                };

                $namaPpk = $value('nama_ppk');
                $kodePpk = $this->upper($value('kode_ppk'));

                // Baris tanpa Kode PPK tidak bisa dicocokkan, jadi tidak disimpan.
                if ($namaPpk === '' || $kodePpk === null) {
                    $skipped++;

                    continue;
                }

                $data = [
                    'nama_provinsi' => $this->upper($value('nama_provinsi')),
                    'kantor_regional' => $this->upper($value('kantor_regional')),
                    'kantor_cabang' => $this->upper($value('kantor_cabang')),
                    'kabupaten_kota' => $this->upper($value('kabupaten_kota')),
                    'kode_ppk' => $kodePpk,
                    'nama_ppk' => $this->upper($namaPpk),
                    'alamat_ppk' => $this->optional($value('alamat_ppk')),
                    'telp_ppk' => $this->optional($value('telp_ppk')),
                ];

                $existing = FaskesBpjs::query()->where('kode_ppk', $kodePpk)->first();

                if ($existing) {
                    foreach ($data as $key => $item) {
                        if ($item !== null) {
                            $existing->{$key} = $item;
                        }
                    }

                    $existing->save();
                    $updated++;

                    continue;
                }

                FaskesBpjs::query()->create($data);
                $added++;
            }
        });

        return [
            'ditambah' => $added,
            'diperbarui' => $updated,
            'dilewati' => $skipped,
        ];
    }

    /**
     * Read the uploaded XLSX into a header and data rows.
     */
    private function readXlsx(UploadedFile $file): array
    {
        $reader = new Reader;

        try {
            $reader->open($file->getRealPath());
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => 'Berkas Excel tidak dapat dibaca. Gunakan format .xlsx.',
            ]);
        }

        $header = [];
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $first = true;

                foreach ($sheet->getRowIterator() as $row) {
                    $values = array_map(fn ($value) => (string) ($value ?? ''), $row->toArray());

                    if ($first) {
                        $header = $values;
                        $first = false;

                        continue;
                    }

                    if (trim(implode('', $values)) === '') {
                        continue;
                    }

                    $rows[] = $values;
                }

                break;
            }
        } finally {
            $reader->close();
        }

        if (count($header) < 2) {
            throw ValidationException::withMessages([
                'file' => 'File kosong atau format Excel tidak sesuai.',
            ]);
        }

        return [$header, $rows];
    }

    /**
     * Uppercase a value when it is filled.
     */
    private function upper(string $value): ?string
    {
        return $value === '' ? null : mb_strtoupper($value);
    }

    /**
     * Trim a value and convert blanks to null.
     */
    private function optional(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    /**
     * Normalize a header label.
     */
    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($header))) ?? '';
    }
}
