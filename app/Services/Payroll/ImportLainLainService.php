<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\LainLain;
use App\Support\ImportRows;
use App\Support\PegawaiSheet;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportLainLainService
{
    private const BULAN = [
        'januari' => 1,
        'februari' => 2,
        'maret' => 3,
        'april' => 4,
        'mei' => 5,
        'juni' => 6,
        'juli' => 7,
        'agustus' => 8,
        'september' => 9,
        'oktober' => 10,
        'november' => 11,
        'desember' => 12,
    ];

    /**
     * Kolom nominal dan kunci header yang diterima.
     *
     * @var array<string, list<string>>
     */
    private const NOMINAL = [
        'project' => ['project', 'projectrp'],
        'kompensasi' => ['kompensasi', 'kompensasirp'],
        'others' => ['others', 'othersrp'],
        'thr' => ['thr', 'thrrp'],
        'bonus' => ['bonus', 'bonusrp'],
    ];

    /**
     * Impor data tunjangan lain-lain dari XLSX. Baris dengan karyawan dan
     * periode yang sudah ada akan diperbarui. Baris bermasalah dilewati dan
     * dikembalikan sebagai pratinjau.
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
            || ! isset($map['bulan'], $map['tahun'])
            || ! $this->hasNominal($map)
        ) {
            throw ValidationException::withMessages([
                'file' => 'Kolom NIK, Nama Karyawan, Bulan, Tahun, dan minimal satu kolom tunjangan wajib ada di baris pertama.',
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

                    $bulan = $this->bulan($baris[$map['bulan']] ?? null);

                    if ($bulan === null) {
                        $this->tolak($nomor, 'Bulan harus 1-12 atau nama bulan.');
                    }

                    $tahun = (int) trim((string) ($baris[$map['tahun']] ?? ''));

                    if ($tahun < 2000 || $tahun > 2100) {
                        $this->tolak($nomor, 'Tahun tidak valid.');
                    }

                    $nominal = [];

                    foreach (self::NOMINAL as $kolom => $keys) {
                        $nilai = $this->nominal($baris, $map, $keys);

                        if ($nilai === null || $nilai < 0) {
                            $this->tolak($nomor, 'Kolom '.$kolom.' harus angka nol atau lebih.');
                        }

                        $nominal[$kolom] = round($nilai, 2);
                    }

                    if (array_sum($nominal) == 0) {
                        $this->tolak($nomor, 'Isi minimal satu nominal tunjangan.');
                    }

                    $data = LainLain::query()->firstOrNew([
                        'employee_id' => $employee->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ]);

                    $status = $data->exists ? 'diperbarui' : 'ditambahkan';
                    $hasil[$status]++;

                    if ($simpan) {
                        foreach ($nominal as $kolom => $nilai) {
                            $data->{$kolom} = $nilai;
                            $data->{'ket_'.$kolom} = $nilai > 0
                                ? $this->text($baris, $map, 'ket'.$kolom, 'keterangan'.$kolom)
                                : null;
                        }

                        $data->save();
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
     * @param  array<string, int>  $map
     */
    private function hasNominal(array $map): bool
    {
        foreach (self::NOMINAL as $keys) {
            if ($this->hasAny($map, $keys)) {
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
                return mb_substr($value, 0, 255);
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     * @param  list<string>  $keys
     */
    private function nominal(array $row, array $map, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $map)) {
                continue;
            }

            return $this->angka($row[$map[$key]] ?? null);
        }

        return 0.0;
    }

    private function bulan(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            $angka = (int) $value;

            return $angka >= 1 && $angka <= 12 ? $angka : null;
        }

        $teks = mb_strtolower(trim((string) $value));

        if ($teks === '') {
            return null;
        }

        if (ctype_digit($teks)) {
            $angka = (int) $teks;

            return $angka >= 1 && $angka <= 12 ? $angka : null;
        }

        return self::BULAN[$teks] ?? null;
    }

    private function angka(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $teks = trim((string) $value);
        $negatif = str_starts_with($teks, '-');
        $teks = preg_replace('/[^0-9.,]/', '', $teks);

        if ($teks === null || $teks === '') {
            return null;
        }

        if (str_contains($teks, '.') && str_contains($teks, ',')) {
            $teks = str_replace('.', '', $teks);
            $teks = str_replace(',', '.', $teks);
        } elseif (str_contains($teks, ',')) {
            $teks = preg_match('/^\d{1,3}(,\d{3})+$/', $teks)
                ? str_replace(',', '', $teks)
                : str_replace(',', '.', $teks);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $teks)) {
            $teks = str_replace('.', '', $teks);
        }

        if (! is_numeric($teks)) {
            return null;
        }

        return $negatif ? -(float) $teks : (float) $teks;
    }
}
