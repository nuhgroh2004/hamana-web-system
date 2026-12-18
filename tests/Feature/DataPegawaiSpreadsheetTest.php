<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Services\Pegawai\ExportPegawaiService;
use App\Support\PegawaiSheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class DataPegawaiSpreadsheetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_import_rows_without_email_or_birth_date_still_get_user_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nik' => 'TEST.XLSX.INVALID']);

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'pegawai.csv',
                    "NIK,Nama,Email,Tanggal Lahir\nTEST.XLSX.INVALID.01,Pegawai Baru,,\n",
                ),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.akun_dibuat', 1);

        $employee = Employee::query()
            ->where('nik', 'TEST.XLSX.INVALID.01')
            ->firstOrFail();
        $user = User::query()->findOrFail($employee->user_id);
        $this->assertSame('karyawan', $user->role);
        $this->assertNull($user->email);
        $this->assertNull($employee->profile?->tanggal_lahir);
    }

    public function test_import_accepts_legacy_posisi_header_for_divisi(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nik' => 'TEST.XLSX.LEGACY']);

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'pegawai.csv',
                    "NIK,Nama,Posisi\nTEST.XLSX.LEGACY.01,Pegawai Lama,Divisi Lama\n",
                ),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1);

        $this->assertSame(
            'Divisi Lama',
            Employee::query()->where('nik', 'TEST.XLSX.LEGACY.01')->firstOrFail()->divisi,
        );
    }

    public function test_import_still_fills_ref_id_when_the_file_has_the_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nik' => 'TEST.REF.ADMIN']);

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'pegawai.csv',
                    "NIK,Nama Lengkap,Ref ID\nTEST.REF.01,Pegawai Ref,REF-LEGACY-01\n",
                ),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1);

        $this->assertSame(
            'REF-LEGACY-01',
            Employee::query()->where('nik', 'TEST.REF.01')->firstOrFail()->ref_id,
        );
    }

    public function test_legacy_import_preview_marks_problems_and_saves_valid_rows_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nik' => 'TEST.LEGACY.ADMIN']);
        $existing = Employee::query()->create(['nik' => 'TEST.LEGACY.01', 'nama' => 'Pegawai Lama']);

        $header = [
            'NO', 'NIK', 'Nama Lengkap', 'Email', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin',
            'Agama', 'Status Nikah', 'Jumlah Anak', 'No. KTP', 'No. Passport', 'NPWP',
            'BPJS Ketenagakerjaan', 'BPJS Kesehatan', 'Rekening Mandiri', 'Faskes Tingkat I',
            'Kode Faskes (PPK)', 'Alamat KTP', 'Alamat Domisili', 'Provinsi', 'Rumah yang Ditinggali',
            'No. HP 1', 'No. HP 2', 'Nama Darurat 1', 'No. Darurat 1', 'Hubungan Darurat 1',
            'Nama Darurat 2', 'No. Darurat 2', 'Hubungan Darurat 2', 'Instagram', 'Facebook', 'Twitter',
            'Tingkat', 'Golongan', 'Jabatan', 'Departemen', 'Posisi', 'Tanggal Masuk', 'Tanggal Keluar',
            'Status Pegawai', 'Code Grup Pajak', 'Code Grup Status Pernikahan', 'Code Status Pajak',
            'Pendidikan Terakhir', 'Nama Instansi Pendidikan', 'Jurusan Pendidikan', 'Tahun Lulus Pendidikan',
        ];

        $values = [
            'NO' => 1,
            'NIK' => 'TEST.LEGACY.02',
            'Nama Lengkap' => 'Pegawai Baru',
            'Email' => 'legacy@example.test',
            'Tempat Lahir' => 'Tegal',
            'Tanggal Lahir' => '1990-05-17',
            'Jenis Kelamin' => 'L',
            'Jumlah Anak' => 1,
            'Faskes Tingkat I' => 'KLINIK LAMA',
            'Kode Faskes (PPK)' => 'PPK-01',
            'Provinsi' => 'JAWA TENGAH',
            'Jabatan' => 'Officer',
            'Posisi' => 'Officer HRD',
            'Tanggal Masuk' => '2021-02-01',
            'Status Pegawai' => 'Aktif',
            'Pendidikan Terakhir' => 'S1',
            'Nama Instansi Pendidikan' => 'Universitas Test',
            'Jurusan Pendidikan' => 'Teknik',
            'Tahun Lulus Pendidikan' => '2012',
        ];

        $row = fn (array $ubah = []) => array_map(
            fn (string $label) => ($ubah + $values)[$label] ?? null,
            $header,
        );

        $berkas = fn () => $this->xlsx([
            $header,
            $row(),
            $row(['NIK' => 'TEST.LEGACY.01', 'Nama Lengkap' => 'Nama Tidak Cocok']),
            $row(['NIK' => 'TEST.LEGACY.03', 'Tanggal Lahir' => 'bukan tanggal']),
            $row(['Nama Lengkap' => 'Pegawai Baru']),
        ]);

        $this->actingAs($admin)
            ->get('/modul/data-pegawai')
            ->assertOk()
            ->assertSee('id="import-preview"', false);

        $pratinjau = $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'preview' => 1,
                'file' => $berkas(),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.kolom', $header)
            ->assertJsonCount(4, 'hasil.baris')
            ->assertJsonPath('hasil.baris.0.valid', true)
            ->assertJsonPath('hasil.baris.1.valid', false)
            ->assertJsonPath('hasil.baris.2.valid', false)
            ->assertJsonPath('hasil.baris.3.valid', false);

        $this->assertStringContainsString('terdaftar dengan nama', (string) $pratinjau->json('hasil.baris.1.pesan'));
        $this->assertStringContainsString('lebih dari sekali', (string) $pratinjau->json('hasil.baris.3.pesan'));

        $this->assertDatabaseMissing('employees', ['nik' => 'TEST.LEGACY.02']);
        $this->assertDatabaseMissing('users', ['email' => 'legacy@example.test']);
        $this->assertSame('PEGAWAI LAMA', $existing->fresh()->nama);

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => $berkas(),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.akun_dibuat', 1)
            ->assertJsonPath('hasil.baris.0.valid', true)
            ->assertJsonPath('hasil.baris.1.valid', false);

        $employee = Employee::query()->where('nik', 'TEST.LEGACY.02')->firstOrFail();
        $profile = $employee->profile()->firstOrFail();

        $this->assertSame('Officer HRD', $employee->divisi);
        $this->assertSame('JAWA TENGAH', $profile->propinsi);
        $this->assertSame('PPK-01', $profile->faskes_kode_ppk);
        $this->assertSame('2021-02-01', $profile->tanggal_gabung->format('Y-m-d'));
        $this->assertDatabaseHas('employee_educations', [
            'employee_id' => $employee->id,
            'jenjang' => 'SARJANA',
            'nama_sekolah' => 'Universitas Test',
            'tahun' => '2012',
        ]);
        $this->assertDatabaseHas('users', ['email' => 'legacy@example.test', 'role' => 'karyawan']);
        $this->assertDatabaseMissing('employees', ['nik' => 'TEST.LEGACY.03']);
        $this->assertSame('PEGAWAI LAMA', $existing->fresh()->nama);
    }

    public function test_admin_can_import_full_xlsx_and_export_it_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nik' => 'TEST.XLSX.ADMIN']);

        $headers = PegawaiSheet::headers();

        $values = [
            'No' => 1,
            'NIK' => 'TEST.XLSX.01',
            'No. KTP' => '1234567890123456',
            'Nama Lengkap' => 'Pegawai Excel',
            'Jenis Kelamin' => 'L',
            'Tempat Lahir' => 'Tegal',
            'Tanggal Lahir' => '1990-05-17',
            'Agama' => 'Islam',
            'Status Nikah' => 'Menikah',
            'Jumlah Anak' => 2,
            'Email' => 'excel@example.test',
            'No. HP 1' => '081234567890',
            'No. HP 2' => '089876543210',
            'Rumah yang Ditinggali' => 'Milik Sendiri',
            'Alamat KTP' => 'Jl. KTP No. 1',
            'Alamat Domisili' => 'Jl. Domisili No. 2',
            'Propinsi' => 'JAWA TENGAH',
            'No. Passport' => 'A1234567',
            'NPWP' => '09.876.543.2-001.000',
            'BPJS Ketenagakerjaan' => '12345678901',
            'BPJS Kesehatan' => '0001234567890',
            'Rekening Mandiri' => '1300012345678',
            'Faskes Tingkat I' => 'KLINIK SEHAT',
            'Pendidikan Terakhir' => 'DOKTORAL - Sekolah Fiktif (2030)',
            'Tingkat' => 'III/A',
            'Golongan' => 'Staff',
            'Jabatan' => 'Officer',
            'Departemen' => 'HRD',
            'Divisi' => 'Officer HRD',
            'Tanggal Bergabung' => '2021-02-01',
            'Status Pegawai' => null,
            'Durasi PKWT' => '6 bulan',
            'Nama Darurat 1' => 'Bapak Darurat',
            'No. Telp Darurat 1' => '081111111111',
            'Hubungan Darurat 1' => 'Ayah',
            'Nama Darurat 2' => 'Ibu Darurat',
            'No. Telp Darurat 2' => '082222222222',
            'Hubungan Darurat 2' => 'Ibu',
            'Instagram' => '@pegawai',
            'Facebook' => 'pegawai.excel',
            'Twitter' => '@pegawaix',
            'Code Grup Pajak' => 'a1',
            'Code Grup Status Pernikahan' => 'k2',
            'Code Status Pajak' => 'tk0',
            'Pendidikan SD - Nama Sekolah' => 'SDN 1 Tegal',
            'Pendidikan SD - Jurusan' => 'Umum',
            'Pendidikan SD - Tahun' => '2002 - 2008',
            'Pendidikan SMA/SMK - Nama Sekolah' => 'SMK Negeri 1',
            'Pendidikan SMA/SMK - Jurusan' => 'TKJ',
            'Pendidikan SMA/SMK - Tahun' => '2011',
            'Keluarga Ayah - Nama' => 'Bapak Kandung',
            'Keluarga Ayah - Usia' => 60,
            'Keluarga Ayah - Pekerjaan' => 'Petani',
            'Keluarga Ibu - Nama' => 'Ibu Kandung',
            'Keluarga Ibu - Usia' => 58,
            'Keluarga Ibu - Pekerjaan' => 'Ibu Rumah Tangga',
            'Keluarga Saudara 1 - Nama' => 'Kakak Kandung',
            'Keluarga Saudara 1 - Usia' => 35,
            'Keluarga Saudara 1 - Pekerjaan' => 'Karyawan',
            'Keluarga Suami - Nama' => 'Suami Tercinta',
            'Keluarga Suami - Usia' => 34,
            'Keluarga Suami - Pekerjaan' => 'Wiraswasta',
            'Keluarga Anak 1 - Nama' => 'Anak Pertama',
            'Keluarga Anak 1 - Usia' => 5,
            'Keluarga Anak 1 - Pekerjaan' => 'Belum Bekerja',
            'Warna Kulit' => 'Sawo Matang',
            'Golongan Darah' => 'o',
            'Warna Rambut' => 'Hitam',
            'Ukuran Baju' => 'L',
            'Warna Mata' => 'Coklat',
            'Ukuran Celana' => '32',
            'Tinggi Badan' => 172,
            'Berat Badan' => 68.5,
            'Ukuran Sepatu' => '42',
        ];

        $row = array_map(fn (string $header) => $values[$header] ?? null, $headers);

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => $this->xlsx([$headers, $row]),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.akun_dibuat', 1);

        $employee = Employee::query()->where('nik', 'TEST.XLSX.01')->firstOrFail();
        $user = User::query()->findOrFail($employee->user_id);
        $this->assertSame('karyawan', $user->role);
        $this->assertNull($user->permissions);
        $this->assertTrue(Hash::check('pegawai1705', $user->password));

        $this->assertNull($employee->ref_id);
        $this->assertSame('III/A', $employee->tingkat);
        $this->assertSame('Staff', $employee->golongan);
        $this->assertSame('Officer', $employee->jabatan);
        $this->assertSame('Officer HRD', $employee->divisi);
        $this->assertSame('Aktif', $employee->status_pegawai);
        $this->assertSame(6, $employee->durasi_pkwt);
        $this->assertTrue($user->is_active);

        $profile = $employee->profile()->firstOrFail();

        $this->assertSame('Laki-Laki', $profile->jenis_kelamin);
        $this->assertSame('1990-05-17', $profile->tanggal_lahir->format('Y-m-d'));
        $this->assertSame('2021-02-01', $profile->tanggal_gabung->format('Y-m-d'));
        $this->assertSame('JAWA TENGAH', $profile->propinsi);
        $this->assertSame('1234567890123456', $profile->no_ktp);
        $this->assertSame('KLINIK SEHAT', $profile->faskes_nama_ppk);
        $this->assertTrue((bool) $profile->faskes_terpilih);
        $this->assertSame('A1', $profile->code_grup_pajak);
        $this->assertSame('K2', $profile->code_grup_status_nikah);
        $this->assertSame('TK0', $profile->code_status_pajak);

        $this->assertDatabaseHas('employee_educations', [
            'employee_id' => $employee->id,
            'jenjang' => 'SD',
            'nama_sekolah' => 'SDN 1 Tegal',
            'tahun' => '2002 - 2008',
        ]);
        $this->assertDatabaseHas('employee_educations', [
            'employee_id' => $employee->id,
            'jenjang' => 'SMA/SMK',
            'nama_sekolah' => 'SMK Negeri 1',
            'jurusan' => 'TKJ',
        ]);
        // Pendidikan Terakhir hanya informasi: tidak di-import.
        $this->assertDatabaseMissing('employee_educations', [
            'employee_id' => $employee->id,
            'jenjang' => 'DOKTORAL',
        ]);
        $this->assertDatabaseHas('employee_family_members', [
            'employee_id' => $employee->id,
            'hubungan' => 'AYAH',
            'urutan' => 1,
            'nama' => 'Bapak Kandung',
            'usia' => 60,
        ]);
        $this->assertDatabaseHas('employee_family_members', [
            'employee_id' => $employee->id,
            'hubungan' => 'SUAMI',
            'urutan' => 1,
            'nama' => 'Suami Tercinta',
        ]);
        $this->assertDatabaseHas('employee_physicals', [
            'employee_id' => $employee->id,
            'warna_kulit' => 'Sawo Matang',
            'golongan_darah' => 'O',
            'ukuran_sepatu' => '42',
        ]);

        $path = app(ExportPegawaiService::class)->handle(['search' => 'TEST.XLSX.01']);

        try {
            [$exportedHeaders, $exportedRow] = $this->firstDataRow($path);

            $this->assertSame($headers, $exportedHeaders);

            $exported = array_combine($exportedHeaders, $exportedRow);

            $this->assertSame('TEST.XLSX.01', $exported['NIK']);
            $this->assertArrayNotHasKey('Ref ID', $exported);
            $this->assertSame('PEGAWAI EXCEL', $exported['Nama Lengkap']);
            $this->assertSame('III/A', $exported['Tingkat']);
            $this->assertSame('Staff', $exported['Golongan']);
            $this->assertEquals(6, $exported['Durasi PKWT']);
            $this->assertSame('JAWA TENGAH', $exported['Propinsi']);
            $this->assertSame('KLINIK SEHAT', $exported['Faskes Tingkat I']);
            $this->assertSame('SMA/SMK - SMK Negeri 1 (2011)', $exported['Pendidikan Terakhir']);
            $this->assertSame('SDN 1 Tegal', $exported['Pendidikan SD - Nama Sekolah']);
            $this->assertSame('2002 - 2008', $exported['Pendidikan SD - Tahun']);
            $this->assertSame('SMK Negeri 1', $exported['Pendidikan SMA/SMK - Nama Sekolah']);
            $this->assertSame('Bapak Kandung', $exported['Keluarga Ayah - Nama']);
            $this->assertSame('Suami Tercinta', $exported['Keluarga Suami - Nama']);
            $this->assertSame('Sawo Matang', $exported['Warna Kulit']);
            $this->assertSame('O', $exported['Golongan Darah']);
            $this->assertEquals(172, $exported['Tinggi Badan']);
            $this->assertEquals(68.5, $exported['Berat Badan']);
        } finally {
            @unlink($path);
        }

        $this->actingAs($admin)
            ->get('/api/data-pegawai/template')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /**
     * Build an XLSX upload from spreadsheet rows.
     *
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pegawai-test-');

        if ($path === false) {
            $this->fail('Tidak dapat membuat berkas uji.');
        }

        @unlink($path);
        $path .= '.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        $file = UploadedFile::fake()->createWithContent(
            'data-pegawai.xlsx',
            (string) file_get_contents($path),
        );

        @unlink($path);

        return $file;
    }

    /**
     * Read the first data row from an XLSX file.
     *
     * @return array{0: list<mixed>, 1: list<mixed>}
     */
    private function firstDataRow(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);

        $header = [];
        $row = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $first = true;

            foreach ($sheet->getRowIterator() as $current) {
                if ($first) {
                    $header = $current->toArray();
                    $first = false;

                    continue;
                }

                $row = $current->toArray();
                break;
            }

            break;
        }

        $reader->close();

        return [$header, $row];
    }
}
