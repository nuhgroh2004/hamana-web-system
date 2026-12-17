<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\GolonganBpjs;
use App\Support\ImportRows;
use App\Support\PegawaiSheet;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportPayrollPegawaiService
{
    /**
     * Impor data payroll dari XLSX. Setiap baris harus cocok dengan NIK dan nama pegawai.
     * Baris bermasalah dilewati dan dikembalikan sebagai pratinjau.
     *
     * @return array{diperbarui: int, kolom: list<string>, baris: list<array<string, mixed>>}
     */
    public function handle(UploadedFile $file, bool $simpan = true): array
    {
        [$header, $rows] = $this->read($file);

        $map = [];

        foreach ($header as $index => $label) {
            $key = PegawaiSheet::normalize((string) $label);

            if ($key !== '') {
                $map[$key] = $index;
            }
        }

        if (! isset($map['nik']) || ! $this->hasAny($map, ['nama', 'namalengkap'])) {
            throw ValidationException::withMessages([
                'file' => 'Kolom NIK dan Nama wajib ada di baris pertama.',
            ]);
        }

        $employees = Employee::query()
            ->forDataPegawai()
            ->get(['id', 'nik', 'nama'])
            ->keyBy(fn (Employee $employee) => $employee->nik.'|'.mb_strtoupper($employee->nama));

        $kolom = [
            'golbpjs' => ['golongan_bpjs', false],
            'gajipokok' => ['gaji_pokok', true],
            'profesionalkeahlian' => ['tunjangan_profesional', true],
            'positionjabatan' => ['tunjangan_jabatan', true],
            'externalprallowance' => ['tunjangan_external', true],
            'addjob' => ['add_job', true],
            'transportday' => ['transport_per_hari', true],
            'lunchday' => ['makan_per_hari', true],
            'performance' => ['performance', true],
        ];

        $aktif = [
            'dependent1' => 'dependent_1_aktif',
            'dependent1aktif' => 'dependent_1_aktif',
            'dependent2' => 'dependent_2_aktif',
            'dependent2aktif' => 'dependent_2_aktif',
            'dependent3' => 'dependent_3_aktif',
            'dependent3aktif' => 'dependent_3_aktif',
        ];

        // Berkas data pegawai (bukan payroll) selalu gagal per baris, jadi
        // hentikan lebih awal dengan pesan yang jelas.
        if (! $this->hasAny($map, [...array_keys($kolom), ...array_keys($aktif)])) {
            throw ValidationException::withMessages([
                'file' => 'Berkas tidak memuat kolom payroll. Impor data pegawai lewat menu Data Pegawai, lalu isi gaji di sini.',
            ]);
        }

        $golongan = [];

        foreach (GolonganBpjs::query()->get(['kode', 'nama']) as $row) {
            $golongan[mb_strtolower(trim($row->kode))] = $row->kode;
            $golongan[mb_strtolower(trim($row->nama))] = $row->kode;
        }

        $diperbarui = 0;
        $pratinjau = [];

        DB::transaction(function () use ($rows, $map, $kolom, $aktif, $golongan, $header, $employees, $simpan, &$diperbarui, &$pratinjau) {
            foreach ($rows as $nomor => $row) {
                try {
                    $nik = $this->text($row, $map, 'nik');
                    $nama = $this->text($row, $map, 'nama', 'namalengkap');

                    if ($nik === null || $nama === null) {
                        $this->tolak($nomor, 'NIK dan Nama wajib diisi.');
                    }

                    $employee = $employees->get($nik.'|'.mb_strtoupper($nama));

                    if (! $employee) {
                        $this->tolak($nomor, "NIK {$nik} dan nama {$nama} tidak cocok dengan data pegawai.");
                    }

                    $data = [];

                    foreach ($kolom as $key => [$column, $numeric]) {
                        if (! array_key_exists($key, $map)) {
                            continue;
                        }

                        $value = $row[$map[$key]] ?? null;

                        if ($key === 'golbpjs') {
                            $teks = trim((string) $value);
                            $data[$column] = $teks === ''
                                ? null
                                : ($golongan[mb_strtolower($teks)] ?? mb_strtoupper($teks));

                            continue;
                        }

                        $angka = $numeric ? $this->decimal($value) : null;

                        if ($numeric && $angka === null && trim((string) $value) !== '') {
                            $this->tolak($nomor, 'Kolom '.trim((string) $header[$map[$key]]).' harus angka.');
                        }

                        $data[$column] = $numeric ? $angka : $this->upper($value);
                    }

                    foreach ($aktif as $key => $column) {
                        if (! array_key_exists($key, $map)) {
                            continue;
                        }

                        $value = $this->aktif($row[$map[$key]] ?? null);

                        if ($value === null) {
                            $this->tolak($nomor, 'Kolom '.trim((string) $header[$map[$key]]).' harus Aktif atau Tidak aktif.');
                        }

                        $data[$column] = $value;
                    }

                    if ($data === []) {
                        $this->tolak($nomor, 'Tidak ada kolom payroll yang diisi.');
                    }

                    if ($simpan) {
                        $employee->payroll()->updateOrCreate([], $data);
                    }

                    $diperbarui++;
                    $pratinjau[] = ImportRows::baris($nomor, $row, true, 'Siap diperbarui');
                } catch (ValidationException $e) {
                    $pratinjau[] = ImportRows::baris(
                        $nomor,
                        $row,
                        false,
                        $e->errors()['file'][0] ?? 'Baris tidak valid.',
                    );
                }
            }
        });

        return [
            'diperbarui' => $diperbarui,
            'kolom' => ImportRows::kolom($header),
            'baris' => $pratinjau,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function tolak(int $nomor, string $pesan): never
    {
        throw ValidationException::withMessages([
            'file' => 'Baris '.($nomor + 2).': '.$pesan,
        ]);
    }

    /**
     * @return array{0: list<mixed>, 1: list<array<int, mixed>>}
     */
    private function read(UploadedFile $file): array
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
                    $values = $row->toArray();

                    if ($first) {
                        $header = $values;
                        $first = false;

                        continue;
                    }

                    if (! $this->isEmptyRow($values)) {
                        $rows[] = $values;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        if ($header === [] || count($header) < 2) {
            throw ValidationException::withMessages([
                'file' => 'File kosong atau format XLSX tidak sesuai.',
            ]);
        }

        return [$header, $rows];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value instanceof DateTimeInterface) {
                return false;
            }

            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, int>  $map
     * @param  list<string>  $keys
     */
    private function hasAny(array $map, array $keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $map)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function text(array $row, array $map, string ...$keys): ?string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $map)) {
                continue;
            }

            $value = trim((string) ($row[$map[$key]] ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function decimal(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = preg_replace('/[^0-9.,-]/', '', trim((string) $value));

        if ($text === null || $text === '') {
            return null;
        }

        if (str_contains($text, ',') && ! str_contains($text, '.')) {
            $text = str_replace(',', '.', $text);
        } else {
            $text = str_replace(',', '', $text);
        }

        return (float) $text;
    }

    private function upper(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : mb_strtoupper($text);
    }

    private function aktif(mixed $value): ?bool
    {
        if ($value === null) {
            return false;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value != 0.0;
        }

        $text = mb_strtolower(trim((string) $value));

        if ($text === '') {
            return false;
        }

        if (in_array($text, ['1', 'true', 'ya', 'y', 'aktif'], true)) {
            return true;
        }

        if (in_array($text, ['0', 'false', 'tidak', 't', 'tidak aktif', 'n'], true)) {
            return false;
        }

        return null;
    }
}
