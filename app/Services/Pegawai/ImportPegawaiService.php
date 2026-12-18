<?php

namespace App\Services\Pegawai;

use App\Models\Employee;
use App\Models\User;
use App\Support\ImportRows;
use App\Support\PegawaiSheet;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportPegawaiService
{
    public function __construct(
        private readonly CreateUserFromEmployeeProfileService $createUser,
    ) {}

    /**
     * Import employees from an XLSX or CSV file, updating rows by NIK.
     * With $simpan false the rows are only validated and previewed.
     *
     * @return array{ditambah: int, diperbarui: int, akun_dibuat: int, akun_dihubungkan: int, akun_sudah_ada: int, akun_dilewati: int, kolom: list<string>, baris: list<array<string, mixed>>}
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

        // Berkas sistem lama memakai judul berbeda untuk kolom yang sama.
        foreach ([
            'posisi' => 'divisi',
            'provinsi' => 'propinsi',
            'nodarurat1' => 'notelpdarurat1',
            'nodarurat2' => 'notelpdarurat2',
            'tanggalmasuk' => 'tanggalbergabung',
            'durasipkwtbulan' => 'durasipkwt',
        ] as $alias => $column) {
            if (! isset($map[$column]) && isset($map[$alias])) {
                $map[$column] = $map[$alias];
            }
        }

        if (! isset($map['nik']) || ! $this->hasAny($map, ['namalengkap', 'nama'])) {
            throw ValidationException::withMessages([
                'file' => 'Kolom NIK dan Nama Lengkap wajib ada di baris pertama.',
            ]);
        }

        $added = 0;
        $updated = 0;
        $accountCounts = [
            'akun_dibuat' => 0,
            'akun_dihubungkan' => 0,
            'akun_sudah_ada' => 0,
            'akun_dilewati' => 0,
        ];
        $pratinjau = [];
        $seenNik = [];

        // Pratinjau tidak menyimpan akun, jadi pakai hash tetap: tanpa ini
        // bcrypt dihitung ulang untuk setiap baris dan pratinjau jadi lambat.
        $akunPassword = $simpan ? null : Hash::make('pratinjau');

        // Pratinjau menjalankan alur yang sama lalu dibatalkan, jadi hasil
        // pencocokan identik dengan saat menyimpan.
        // shortcut: pratinjau menulis lalu rollback, ganti bila import memicu
        // efek luar seperti email atau berkas.
        DB::beginTransaction();

        try {
            foreach ($rows as $nomor => $row) {
                try {
                    $result = DB::transaction(function () use ($row, $map, $nomor, $akunPassword, &$accountCounts, &$seenNik) {
                        return $this->importRow($row, $map, $accountCounts, $nomor, $seenNik, $akunPassword);
                    });

                    if ($result === 'added') {
                        $added++;
                    } else {
                        $updated++;
                    }

                    $pratinjau[] = ImportRows::baris(
                        $nomor,
                        $row,
                        true,
                        $result === 'added' ? 'Siap ditambahkan' : 'Siap diperbarui',
                    );
                } catch (ValidationException $e) {
                    $pratinjau[] = ImportRows::baris(
                        $nomor,
                        $row,
                        false,
                        $e->errors()['file'][0] ?? 'Baris tidak valid.',
                    );
                }
            }
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        if ($simpan) {
            DB::commit();
        } else {
            DB::rollBack();
        }

        return [
            'ditambah' => $added,
            'diperbarui' => $updated,
            'kolom' => ImportRows::kolom($header),
            'baris' => $pratinjau,
        ] + $accountCounts;
    }

    /**
     * Import a single spreadsheet row.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     * @param  array<string, int>  $accountCounts
     * @param  array<string, true>  $seenNik
     * @param  ?string  $password  Password akun baru; null = dibuat otomatis.
     * @return 'added'|'updated'
     */
    private function importRow(array $row, array $map, array &$accountCounts, int $nomor, array &$seenNik, ?string $password): string
    {
        $nik = $this->text($row, $map, 'nik');
        $nama = $this->text($row, $map, 'namalengkap', 'nama');

        if ($nik === null || $nama === null) {
            $this->tolak($nomor, 'NIK dan Nama Lengkap wajib diisi.');
        }

        $kunci = mb_strtoupper($nik);

        if (isset($seenNik[$kunci])) {
            $this->tolak($nomor, "NIK {$nik} muncul lebih dari sekali di berkas.");
        }

        $employee = Employee::query()->where('nik', $nik)->first();
        $created = $employee === null;

        if ($employee && $employee->user_id !== null && $employee->user?->role !== User::ROLE_KARYAWAN) {
            $this->tolak($nomor, "NIK {$nik} terhubung ke akun non-karyawan.");
        }

        if ($employee && ! $this->sama($employee->nama, $nama)) {
            $this->tolak($nomor, "NIK {$nik} terdaftar dengan nama {$employee->nama}.");
        }

        if ($created) {
            $employee = new Employee([
                'nik' => $nik,
                'status_pegawai' => Employee::STATUS_AKTIF,
            ]);
        }

        $employee->nik = $nik;
        $employee->nama = $nama;

        foreach (['jabatan', 'divisi', 'tingkat', 'golongan'] as $field) {
            if ($this->has($map, $field)) {
                $employee->{$field} = $this->text($row, $map, $field);
            }
        }

        // Ref ID bersifat read-only: hanya diisi bila belum pernah ada.
        if ($this->has($map, 'refid') && ! $employee->ref_id) {
            $employee->ref_id = $this->text($row, $map, 'refid');
        }

        if ($this->hasAny($map, ['statuspegawai', 'status'])) {
            $status = $this->status($this->text($row, $map, 'statuspegawai', 'status'));

            if ($status !== null) {
                $employee->status_pegawai = $status;
            }
        }

        if ($this->has($map, 'durasipkwt')) {
            $employee->durasi_pkwt = $this->angka($this->raw($row, $map, 'durasipkwt'), 'Durasi PKWT', $nomor);
        }

        $employee->save();

        $this->importProfile($employee, $row, $map, $nomor);
        $this->importEducations($employee, $row, $map, $nomor);
        $this->importFamily($employee, $row, $map, $nomor);
        $this->importPhysical($employee, $row, $map, $nomor);

        $accountStatus = $this->createUser->handle($employee, $password);

        if ($accountStatus === CreateUserFromEmployeeProfileService::CREATED) {
            $accountCounts['akun_dibuat']++;
        } elseif ($accountStatus === CreateUserFromEmployeeProfileService::LINKED) {
            $accountCounts['akun_dihubungkan']++;
        } elseif ($accountStatus === CreateUserFromEmployeeProfileService::ALREADY_LINKED) {
            $accountCounts['akun_sudah_ada']++;
        } else {
            $this->tolak($nomor, "Pegawai dengan NIK {$nik} tidak dapat disinkronkan karena nama kosong atau email/NIK telah digunakan akun lain.");
        }

        $seenNik[$kunci] = true;

        return $created ? 'added' : 'updated';
    }

    /**
     * Import the employee profile columns.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function importProfile(Employee $employee, array $row, array $map, int $nomor): void
    {
        $data = [];

        $textFields = [
            'noktp' => 'no_ktp',
            'tempatlahir' => 'tempat_lahir',
            'agama' => 'agama',
            'statusnikah' => 'status_nikah',
            'email' => 'email',
            'nohp1' => 'no_hp_1',
            'nohp2' => 'no_hp_2',
            'rumahyangditinggali' => 'status_rumah',
            'alamatktp' => 'alamat_ktp',
            'alamatdomisili' => 'alamat_domisili',
            'propinsi' => 'propinsi',
            'nopassport' => 'no_passport',
            'npwp' => 'npwp',
            'bpjsketenagakerjaan' => 'bpjs_ketenagakerjaan',
            'bpjskesehatan' => 'bpjs_kesehatan',
            'rekeningmandiri' => 'rekening_mandiri',
            'departemen' => 'departemen',
            'kodefaskesppk' => 'faskes_kode_ppk',
            'namadarurat1' => 'darurat_nama_1',
            'notelpdarurat1' => 'darurat_telp_1',
            'hubungandarurat1' => 'darurat_hubungan_1',
            'namadarurat2' => 'darurat_nama_2',
            'notelpdarurat2' => 'darurat_telp_2',
            'hubungandarurat2' => 'darurat_hubungan_2',
            'instagram' => 'instagram',
            'facebook' => 'facebook',
            'twitter' => 'twitter',
        ];

        foreach ($textFields as $key => $column) {
            if ($this->has($map, $key)) {
                $value = $this->text($row, $map, $key);
                $data[$column] = $key === 'email' && $value !== null
                    ? mb_strtolower(trim($value))
                    : $value;
            }
        }

        if ($this->has($map, 'jeniskelamin')) {
            $data['jenis_kelamin'] = $this->gender($this->text($row, $map, 'jeniskelamin'));
        }

        if ($this->has($map, 'tanggallahir')) {
            $data['tanggal_lahir'] = $this->tanggal($this->raw($row, $map, 'tanggallahir'), 'Tanggal Lahir', $nomor);
        }

        if ($this->has($map, 'jumlahanak')) {
            $data['jumlah_anak'] = $this->angka($this->raw($row, $map, 'jumlahanak'), 'Jumlah Anak', $nomor);
        }

        if ($this->has($map, 'tanggalbergabung')) {
            $data['tanggal_gabung'] = $this->tanggal($this->raw($row, $map, 'tanggalbergabung'), 'Tanggal Masuk', $nomor);
        }

        if ($this->has($map, 'tanggalkeluar')) {
            $data['tanggal_keluar'] = $this->tanggal($this->raw($row, $map, 'tanggalkeluar'), 'Tanggal Keluar', $nomor);
        }

        foreach ([
            'codegruppajak' => 'code_grup_pajak',
            'codegrupstatuspernikahan' => 'code_grup_status_nikah',
            'codestatuspajak' => 'code_status_pajak',
        ] as $key => $column) {
            if ($this->has($map, $key)) {
                $data[$column] = $this->upper($this->text($row, $map, $key));
            }
        }

        if ($this->has($map, 'faskestingkati')) {
            $faskes = $this->text($row, $map, 'faskestingkati');

            $data['faskes_nama_ppk'] = $faskes;
            $data['faskes_terpilih'] = $faskes !== null;
        }

        if ($data !== []) {
            $employee->profile()->updateOrCreate(
                ['employee_id' => $employee->id],
                $data,
            );
        }
    }

    /**
     * Import the education columns.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function importEducations(Employee $employee, array $row, array $map, int $nomor): void
    {
        foreach (PegawaiSheet::EDUCATION_LEVELS as $label => $jenjang) {
            $base = PegawaiSheet::educationKey($label);
            $keys = [$base.'namasekolah', $base.'jurusan', $base.'tahun'];

            if (! $this->hasAny($map, $keys)) {
                continue;
            }

            $namaSekolah = $this->text($row, $map, $keys[0]);
            $jurusan = $this->text($row, $map, $keys[1]);
            $tahun = $this->text($row, $map, $keys[2]);

            if ($namaSekolah === null && $jurusan === null && $tahun === null) {
                continue;
            }

            $employee->educations()->updateOrCreate(
                ['jenjang' => $jenjang],
                [
                    'nama_sekolah' => $namaSekolah,
                    'jurusan' => $jurusan,
                    'tahun' => $tahun,
                    'aktif' => true,
                ],
            );
        }

        // Berkas sistem lama memakai satu kelompok kolom pendidikan.
        if (! $this->hasAny($map, ['namainstansipendidikan', 'jurusanpendidikan', 'tahunluluspendidikan'])) {
            return;
        }

        $namaSekolah = $this->text($row, $map, 'namainstansipendidikan');
        $jurusan = $this->text($row, $map, 'jurusanpendidikan');
        $tahun = $this->text($row, $map, 'tahunluluspendidikan');
        $jenjang = $this->jenjang($this->text($row, $map, 'pendidikanterakhir'), $nomor);

        if ($jenjang === null) {
            if ($namaSekolah !== null || $jurusan !== null || $tahun !== null) {
                $this->tolak($nomor, 'Kolom Pendidikan Terakhir wajib diisi bila kolom pendidikan lain terisi.');
            }

            return;
        }

        $employee->educations()->updateOrCreate(
            ['jenjang' => $jenjang],
            array_filter([
                'nama_sekolah' => $namaSekolah,
                'jurusan' => $jurusan,
                'tahun' => $tahun,
            ], fn ($value) => $value !== null) + ['aktif' => true],
        );
    }

    /**
     * Import the family columns.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function importFamily(Employee $employee, array $row, array $map, int $nomor): void
    {
        $gender = $employee->profile()->value('jenis_kelamin');

        foreach (PegawaiSheet::FAMILY_SLOTS as $slot) {
            $base = PegawaiSheet::familyKey($slot);
            $keys = [$base.'nama', $base.'usia', $base.'pekerjaan'];

            if (! $this->hasAny($map, $keys)) {
                continue;
            }

            $nama = $this->text($row, $map, $keys[0]);
            $usia = $this->angka($this->raw($row, $map, $keys[1]), 'Keluarga '.$slot['label'].' - Usia', $nomor);
            $pekerjaan = $this->text($row, $map, $keys[2]);

            if ($nama === null && $usia === null && $pekerjaan === null) {
                continue;
            }

            $hubungan = $slot['hubungan'];
            $urutan = $slot['urutan'];

            if ($slot['spouse'] ?? false) {
                if ($gender === 'Perempuan') {
                    $hubungan = 'ISTRI';
                }

                $employee->familyMembers()->whereIn('hubungan', ['SUAMI', 'ISTRI'])->delete();
            }

            $employee->familyMembers()->updateOrCreate(
                ['hubungan' => $hubungan, 'urutan' => $urutan],
                [
                    'nama' => $nama,
                    'usia' => $usia,
                    'pekerjaan' => $pekerjaan,
                    'aktif' => true,
                ],
            );
        }
    }

    /**
     * Import the physical trait columns.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function importPhysical(Employee $employee, array $row, array $map, int $nomor): void
    {
        $data = [];

        foreach ([
            'warnakulit' => 'warna_kulit',
            'warnarambut' => 'warna_rambut',
            'ukuranbaju' => 'ukuran_baju',
            'warnamata' => 'warna_mata',
            'ukurancelana' => 'ukuran_celana',
            'ukuransepatu' => 'ukuran_sepatu',
        ] as $key => $column) {
            if ($this->has($map, $key)) {
                $data[$column] = $this->text($row, $map, $key);
            }
        }

        if ($this->has($map, 'golongandarah')) {
            $data['golongan_darah'] = $this->upper($this->text($row, $map, 'golongandarah'));
        }

        if ($this->has($map, 'tinggibadan')) {
            $data['tinggi_badan'] = $this->desimal($this->raw($row, $map, 'tinggibadan'), 'Tinggi Badan', $nomor);
        }

        if ($this->has($map, 'beratbadan')) {
            $data['berat_badan'] = $this->desimal($this->raw($row, $map, 'beratbadan'), 'Berat Badan', $nomor);
        }

        if ($data !== []) {
            $employee->physical()->updateOrCreate(
                ['employee_id' => $employee->id],
                $data,
            );
        }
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
     * Read the uploaded spreadsheet into a header and data rows.
     *
     * @return array{0: list<mixed>, 1: list<array<int, mixed>>}
     */
    private function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === '') {
            $signature = (string) file_get_contents($file->getRealPath(), false, null, 0, 2);
            $extension = $signature === 'PK' ? 'xlsx' : 'csv';
        }

        if (in_array($extension, ['csv', 'txt'], true)) {
            return $this->readCsv($file);
        }

        return $this->readXlsx($file);
    }

    /**
     * Read an XLSX worksheet.
     *
     * @return array{0: list<mixed>, 1: list<array<int, mixed>>}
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
                    $values = $row->toArray();

                    if ($first) {
                        $header = $values;
                        $first = false;

                        continue;
                    }

                    if ($this->isEmptyRow($values)) {
                        continue;
                    }

                    $rows[] = $values;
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
     * Read the uploaded CSV into a header and data rows.
     *
     * @return array{0: list<mixed>, 1: list<array<int, mixed>>}
     */
    private function readCsv(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        $firstLine = strtok($content, "\r\n") ?: '';
        $candidates = [
            ',' => substr_count($firstLine, ','),
            ';' => substr_count($firstLine, ';'),
            "\t" => substr_count($firstLine, "\t"),
        ];
        arsort($candidates);
        $delimiter = array_key_first($candidates) ?: ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $header = fgetcsv($stream, 0, $delimiter) ?: [];
        $rows = [];

        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            $rows[] = $row;
        }

        fclose($stream);

        if ($header === [] || count($header) < 2) {
            throw ValidationException::withMessages([
                'file' => 'File kosong atau format CSV tidak sesuai.',
            ]);
        }

        return [$header, $rows];
    }

    /**
     * Check whether every cell in a row is empty.
     *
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
     * Check whether any of the given header keys is present.
     *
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
     * Check whether a header key is present.
     *
     * @param  array<string, int>  $map
     */
    private function has(array $map, string $key): bool
    {
        return array_key_exists($key, $map);
    }

    /**
     * Read the raw cell value for a header key.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function raw(array $row, array $map, string $key): mixed
    {
        return array_key_exists($key, $map) ? ($row[$map[$key]] ?? null) : null;
    }

    /**
     * Read a text cell, trying the given header keys in order.
     *
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $map
     */
    private function text(array $row, array $map, string ...$keys): ?string
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $map)) {
                continue;
            }

            $value = $row[$map[$key]] ?? null;

            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }

            $value = trim((string) $value);

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Normalize a required date cell.
     *
     * @throws ValidationException
     */
    private function tanggal(mixed $value, string $label, int $nomor): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $tanggal = $this->dateValue($value);

        if ($tanggal === null) {
            $this->tolak($nomor, "Kolom {$label} bukan tanggal yang valid.");
        }

        return $tanggal;
    }

    /**
     * Normalize an integer cell, rejecting values that are not numbers.
     *
     * @throws ValidationException
     */
    private function angka(mixed $value, string $label, int $nomor): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $angka = $this->integerValue($value);

        if ($angka === null) {
            $this->tolak($nomor, "Kolom {$label} harus angka.");
        }

        return $angka;
    }

    /**
     * Normalize a decimal cell, rejecting values that are not numbers.
     *
     * @throws ValidationException
     */
    private function desimal(mixed $value, string $label, int $nomor): ?float
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $angka = $this->decimalValue($value);

        if ($angka === null) {
            $this->tolak($nomor, "Kolom {$label} harus angka.");
        }

        return $angka;
    }

    /**
     * Map a legacy education level to the stored jenjang value.
     *
     * @throws ValidationException
     */
    private function jenjang(?string $value, int $nomor): ?string
    {
        if ($value === null) {
            return null;
        }

        $kode = mb_strtoupper(trim(explode(' - ', $value)[0]));

        $map = [
            'SD' => 'SD',
            'SMP' => 'SMP',
            'SMA' => 'SMA/SMK',
            'SMK' => 'SMA/SMK',
            'SMA/SMK' => 'SMA/SMK',
            'D1' => 'DIPLOMA',
            'D2' => 'DIPLOMA',
            'D3' => 'DIPLOMA',
            'D4' => 'DIPLOMA',
            'DIPLOMA' => 'DIPLOMA',
            'S1' => 'SARJANA',
            'SARJANA' => 'SARJANA',
            'S2' => 'MAGISTER',
            'MAGISTER' => 'MAGISTER',
            'S3' => 'DOKTORAL',
            'DOKTOR' => 'DOKTORAL',
            'DOKTORAL' => 'DOKTORAL',
        ];

        if (! isset($map[$kode])) {
            $this->tolak($nomor, "Kolom Pendidikan Terakhir berisi {$value} yang tidak dikenali.");
        }

        return $map[$kode];
    }

    /**
     * Compare two names ignoring case and repeated spaces.
     */
    private function sama(?string $a, ?string $b): bool
    {
        $rapi = fn (?string $value) => preg_replace('/\s+/u', ' ', mb_strtoupper(trim((string) $value)));

        return $rapi($a) === $rapi($b);
    }

    /**
     * Normalize a date value from XLSX or CSV.
     */
    private function dateValue(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        if (is_numeric($text)) {
            $serial = (float) $text;

            if ($serial > 20000 && $serial < 80000) {
                $timestamp = (int) round(($serial - 25569) * 86400);

                return gmdate('Y-m-d', $timestamp);
            }
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $text);

            if ($date !== false && $date->format($format) === $text) {
                return $date->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($text)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Normalize a nullable integer value.
     */
    private function integerValue(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value;
        }

        $text = preg_replace('/[^0-9-]/', '', trim((string) $value));

        return $text === '' || $text === null ? null : (int) $text;
    }

    /**
     * Normalize a nullable decimal value.
     */
    private function decimalValue(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = str_replace(',', '.', trim((string) $value));
        $text = preg_replace('/[^0-9.-]/', '', $text);

        return $text === '' || $text === null ? null : (float) $text;
    }

    /**
     * Normalize a gender value.
     */
    private function gender(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($value));

        if (in_array($normalized, ['l', 'lk', 'laki-laki', 'laki laki', 'pria', 'male', 'm'], true)) {
            return 'Laki-Laki';
        }

        if (in_array($normalized, ['p', 'pr', 'perempuan', 'wanita', 'female', 'f'], true)) {
            return 'Perempuan';
        }

        return trim($value);
    }

    /**
     * Normalize the employment status.
     */
    private function status(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return preg_match('/tidak|non|^0$|false|inactive/i', $value)
            ? Employee::STATUS_TIDAK_AKTIF
            : Employee::STATUS_AKTIF;
    }

    /**
     * Normalize an optional code value to uppercase.
     */
    private function upper(?string $value): ?string
    {
        return $value === null ? null : mb_strtoupper($value);
    }
}
