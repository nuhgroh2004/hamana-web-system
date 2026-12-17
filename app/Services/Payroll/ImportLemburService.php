<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\Lembur;
use App\Support\ImportRows;
use App\Support\LemburCalculator;
use App\Support\PegawaiSheet;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportLemburService
{
    /**
     * Impor data lembur dari XLSX. Setiap baris harus cocok dengan NIK dan nama pegawai.
     * Baris bermasalah dilewati dan dikembalikan sebagai pratinjau.
     *
     * @return array{ditambahkan: int, diperbarui: int, kolom: list<string>, baris: list<array<string, mixed>>}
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

        if (
            ! isset($map['nik'])
            || ! $this->hasAny($map, ['nama', 'namakaryawan', 'namalengkap'])
            || ! isset($map['tanggal'])
            || ! isset($map['jammasuk'])
            || ! $this->hasAny($map, ['jampulang', 'jamkeluar'])
        ) {
            throw ValidationException::withMessages([
                'file' => 'Kolom NIK, Nama Karyawan, Tanggal, Jam Masuk, dan Jam Pulang wajib ada di baris pertama.',
            ]);
        }

        $employees = Employee::query()
            ->forDataPegawai()
            ->get(['id', 'nik', 'nama'])
            ->keyBy(fn (Employee $employee) => $employee->nik.'|'.mb_strtoupper($employee->nama));

        $hasil = ['ditambahkan' => 0, 'diperbarui' => 0];
        $pratinjau = [];

        DB::transaction(function () use ($rows, $map, $employees, $simpan, &$hasil, &$pratinjau) {
            foreach ($rows as $nomor => $baris) {
                try {
                    $nik = $this->text($baris, $map, 'nik');
                    $nama = $this->text($baris, $map, 'nama', 'namakaryawan', 'namalengkap');

                    if ($nik === null || $nama === null) {
                        $this->tolak($nomor, 'NIK dan Nama Karyawan wajib diisi.');
                    }

                    $employee = $employees->get($nik.'|'.mb_strtoupper($nama));

                    if (! $employee) {
                        $this->tolak($nomor, "NIK {$nik} dan nama {$nama} tidak cocok dengan data pegawai.");
                    }

                    $tanggal = LemburCalculator::parseTanggal($baris[$map['tanggal']] ?? null);

                    if ($tanggal === null) {
                        $this->tolak($nomor, 'Tanggal tidak valid. Gunakan format DD/MM/YYYY.');
                    }

                    $masuk = LemburCalculator::parseJam($baris[$map['jammasuk']] ?? null);
                    $keluar = $this->jamKeluar($baris, $map);

                    if ($masuk === null || $keluar === null) {
                        $this->tolak($nomor, 'Jam masuk/pulang tidak valid. Gunakan format HH:MM.');
                    }

                    $data = LemburCalculator::payload([
                        'employee_id' => $employee->id,
                        'tanggal' => $tanggal,
                        'jam_masuk' => $masuk,
                        'jam_keluar' => $keluar,
                    ]);

                    $lembur = Lembur::query()->firstOrNew([
                        'employee_id' => $employee->id,
                        'tanggal' => $tanggal,
                    ]);

                    $status = $lembur->exists ? 'diperbarui' : 'ditambahkan';
                    $hasil[$status]++;

                    if ($simpan) {
                        $lembur->fill($data)->save();
                    }

                    $pratinjau[] = ImportRows::baris(
                        $nomor,
                        $baris,
                        true,
                        $status === 'ditambahkan' ? 'Siap ditambahkan' : 'Siap diperbarui',
                    );
                } catch (ValidationException $e) {
                    $pratinjau[] = ImportRows::baris(
                        $nomor,
                        $baris,
                        false,
                        $e->errors()['file'][0] ?? 'Baris tidak valid.',
                    );
                }
            }
        });

        return $hasil + [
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
    private function jamKeluar(array $row, array $map): ?string
    {
        foreach (['jampulang', 'jamkeluar'] as $key) {
            if (array_key_exists($key, $map)) {
                return LemburCalculator::parseJam($row[$map[$key]] ?? null);
            }
        }

        return null;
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
}
