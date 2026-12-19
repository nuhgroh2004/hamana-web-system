<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeDepartement;
use App\Models\EmployeeDivisi;
use App\Models\EmployeeDocument;
use App\Models\EmployeeJabatan;
use App\Models\EmployeeLevel;
use App\Models\FaskesBpjs;
use App\Models\Intern;
use App\Models\User;
use App\Services\Pegawai\DeletePegawaiService;
use App\Services\Pegawai\GetDaftarKontrakPegawaiService;
use App\Services\Pegawai\GetDaftarPegawaiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilPegawaiApiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    public function test_karyawan_can_manage_own_profile(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = $this->makeUser([
            'nik' => 'TEST.00.00.01',
            'name' => 'Karyawan Profil',
            'position' => 'Staff Test',
            'permissions' => [...User::DEFAULT_PERMISSIONS, 'edit-data-kepegawaian'],
        ]);

        $this->actingAs($user)
            ->getJson('/api/profil/data-pribadi')
            ->assertOk()
            ->assertJsonPath('nik', 'TEST.00.00.01')
            ->assertJsonPath('nama', 'KARYAWAN PROFIL');

        $this->actingAs($user)
            ->putJson('/api/profil/data-pribadi', [
                'nik' => 'TEST.00.00.01',
                'nama' => 'Karyawan Profil Baru',
                'gender' => 'Laki-Laki',
                'tempat_lahir' => 'Tegal',
                'tgl_lahir' => '1995-01-10',
                'agama' => 'Islam',
                'status_nikah' => 'Menikah',
                'jml_anak' => 1,
                'jabatan' => 'Officer',
                'tingkat' => 'Tingkat Test',
                'status_pegawai' => 'Aktif',
                'departemen' => 'HRD',
                'divisi' => 'Officer HRD',
                'tgl_gabung' => '2020-01-01',
                'email' => 'profil@example.test',
                'hp1' => '08123456789',
                'alamat_ktp' => 'Jl. Contoh',
                'ktp' => '1234567890123456',
                'faskes_terpilih' => false,
                'code_pajak' => 'a1',
            ])
            ->assertOk()
            ->assertJsonPath('nama', 'KARYAWAN PROFIL BARU')
            ->assertJsonPath('tingkat', 'Tingkat Test')
            ->assertJsonPath('code_pajak', 'A1');

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'nik' => 'TEST.00.00.01',
            'nama' => 'KARYAWAN PROFIL BARU',
            'divisi' => 'Officer HRD',
            'tingkat' => 'Tingkat Test',
        ]);
        $this->assertDatabaseHas('employee_profiles', [
            'departemen' => 'HRD',
            'code_grup_pajak' => 'A1',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'KARYAWAN PROFIL BARU',
            'email' => 'profil@example.test',
            'position' => 'Officer HRD',
        ]);

        FaskesBpjs::create([
            'nama_provinsi' => 'PROVINSI TEST',
            'kantor_regional' => 'REGIONAL TEST',
            'kantor_cabang' => 'CABANG TEST',
            'kabupaten_kota' => 'KOTA TEST',
            'kode_ppk' => 'TESTFASKES01',
            'nama_ppk' => 'FASKES PROFIL TEST',
            'alamat_ppk' => 'JL TEST',
            'telp_ppk' => '0800',
        ]);

        $this->actingAs($user)
            ->getJson('/api/profil/faskes?search=TESTFASKES01')
            ->assertOk()
            ->assertJsonPath('data.0.kode_ppk', 'TESTFASKES01')
            ->assertJsonPath('data.0.nama_ppk', 'FASKES PROFIL TEST');

        $this->actingAs($user)
            ->getJson('/api/profil/faskes/options?provinsi=PROVINSI TEST')
            ->assertOk()
            ->assertJsonPath('kabupaten', ['KOTA TEST']);

        $this->actingAs($user)
            ->putJson('/api/profil/pendidikan', [
                'items' => [[
                    'jenjang' => 'SARJANA',
                    'nama_sekolah' => 'Universitas Contoh',
                    'jurusan' => 'Teknik Informatika',
                    'tahun' => '2018',
                    'aktif' => true,
                ]],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'items');

        $this->actingAs($user)
            ->putJson('/api/profil/keluarga', [
                'items' => [[
                    'hubungan' => 'AYAH',
                    'urutan' => 1,
                    'nama' => 'Bapak Contoh',
                    'usia' => 60,
                    'hidup' => 'hidup',
                    'pekerjaan' => 'Wiraswasta',
                    'aktif' => true,
                ]],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.hidup', 'hidup');

        $this->actingAs($user)
            ->putJson('/api/profil/ciri-fisik', [
                'warna_kulit' => 'Sawo Matang',
                'golongan_darah' => 'o',
                'tinggi_badan' => 170.5,
            ])
            ->assertOk()
            ->assertJsonPath('golongan_darah', 'O');

        $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->post('/api/profil/data-pribadi/photo', [
                'photo' => UploadedFile::fake()->image('profil.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonStructure(['photo_url']);

        $this->actingAs($user)
            ->get('/api/profil/foto/'.$employee->id)
            ->assertOk();
    }

    public function test_karyawan_can_upload_and_delete_document(): void
    {
        Storage::fake('local');

        $user = $this->makeUser(['nik' => 'TEST.00.00.02']);

        $this->actingAs($user)
            ->post('/api/profil/dokumen', [
                'kategori' => 'KTP',
                'nomor' => '1234567890123456',
                'file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('dokumen.cat', 'KTP');

        $this->assertDatabaseHas('employee_document_numbers', [
            'kategori' => 'KTP',
            'nomor' => '1234567890123456',
        ]);

        $document = EmployeeDocument::query()->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/profil/dokumen')
            ->assertOk()
            ->assertJsonPath('nomor.KTP', '1234567890123456')
            ->assertJsonCount(1, 'dokumen');

        $this->actingAs($user)
            ->get('/api/profil/dokumen/'.$document->id.'/lihat')
            ->assertOk();

        $this->actingAs($user)
            ->deleteJson('/api/profil/dokumen/'.$document->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('employee_documents', ['id' => $document->id]);
    }

    public function test_admin_can_manage_employees(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.03']);

        $this->actingAs($admin)
            ->getJson('/api/data-pegawai')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta', 'counts']);

        $this->actingAs($admin)
            ->postJson('/api/data-pegawai', [
                'nik' => 'TEST.00.00.40',
                'nama' => 'Pegawai Tanpa Data Akun',
            ])
            ->assertCreated()
            ->assertJsonPath('pegawai.email', null);

        $employeeWithoutEmail = Employee::query()
            ->where('nik', 'TEST.00.00.40')
            ->firstOrFail();
        $userWithoutEmail = User::query()->findOrFail($employeeWithoutEmail->user_id);
        $this->assertNull($userWithoutEmail->email);
        $this->assertSame('karyawan', $userWithoutEmail->role);

        $response = $this->actingAs($admin)
            ->postJson('/api/data-pegawai', [
                'nik' => 'TEST.00.00.04',
                'nama' => 'Pegawai Baru',
                'email' => 'pegawai.baru@example.test',
                'tanggal_lahir' => '1990-05-17',
                'jabatan' => 'Officer',
                'divisi' => 'Officer Produksi',
                'status' => 'Aktif',
            ])
            ->assertCreated()
            ->assertJsonPath('pegawai.nama', 'PEGAWAI BARU');

        $employee = Employee::query()->findOrFail($response->json('pegawai.id'));
        $employeeUser = User::query()->findOrFail($employee->user_id);
        $this->assertSame('karyawan', $employeeUser->role);
        $this->assertNull($employeeUser->permissions);
        $this->assertTrue(Hash::check('pegawai1705', $employeeUser->password));

        $this->actingAs($admin)
            ->putJson('/api/data-pegawai/'.$employee->id, [
                'nik' => 'TEST.00.00.04',
                'nama' => 'Pegawai Diubah',
                'email' => 'pegawai.diubah@example.test',
                'tanggal_lahir' => '1991-04-20',
                'password' => 'password-baru',
                'jabatan' => 'Supervisor',
                'divisi' => 'Supervisor Produksi',
                'status' => 'Tidak Aktif',
            ])
            ->assertOk()
            ->assertJsonPath('pegawai.nama', 'PEGAWAI DIUBAH')
            ->assertJsonPath('pegawai.aktif', false);

        $employeeUser->refresh();
        $this->assertSame('pegawai.diubah@example.test', $employeeUser->email);
        $this->assertSame('TEST.00.00.04', $employeeUser->nik);
        $this->assertSame('Supervisor Produksi', $employeeUser->position);
        $this->assertFalse($employeeUser->is_active);
        $this->assertTrue(Hash::check('password-baru', $employeeUser->password));

        $storedPassword = $employeeUser->password;
        $this->actingAs($admin)
            ->putJson('/api/data-pegawai/'.$employee->id, [
                'nik' => 'TEST.00.00.04',
                'nama' => 'Pegawai Diubah Lagi',
            ])
            ->assertOk();
        $employeeUser->refresh();
        $this->assertSame($storedPassword, $employeeUser->password);

        $this->actingAs($admin)
            ->get('/api/data-pegawai/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->post('/api/data-pegawai/import', [
                'file' => UploadedFile::fake()->createWithContent(
                    'pegawai.csv',
                    "NIK,Nama,Email,Tanggal Lahir,Jabatan,Divisi,Status\nTEST.00.00.05,Pegawai Import,pegawai.import@example.test,1992-08-03,Officer,Staff,Aktif\n",
                ),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.akun_dibuat', 1);

        $importedEmployee = Employee::query()->where('nik', 'TEST.00.00.05')->firstOrFail();
        $this->assertDatabaseHas('employees', [
            'nik' => 'TEST.00.00.05',
            'nama' => 'PEGAWAI IMPORT',
        ]);
        $importedUser = User::query()->findOrFail($importedEmployee->user_id);
        $this->assertSame('karyawan', $importedUser->role);
        $this->assertTrue(Hash::check('pegawai0308', $importedUser->password));

        $this->actingAs($admin)
            ->deleteJson('/api/data-pegawai/'.$employee->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
        $this->assertDatabaseMissing('users', ['id' => $employeeUser->id]);
    }

    public function test_karyawan_cannot_manage_employees(): void
    {
        $user = $this->makeUser(['nik' => 'TEST.00.00.06']);

        $this->actingAs($user)
            ->getJson('/api/data-pegawai')
            ->assertForbidden();
    }

    public function test_deleting_employee_does_not_delete_a_linked_admin_account(): void
    {
        $admin = $this->makeUser([
            'role' => 'admin',
            'nik' => 'TEST.00.00.60',
        ]);
        $employee = Employee::query()->create([
            'user_id' => $admin->id,
            'nik' => 'TEST.00.00.60',
            'nama' => $admin->name,
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);

        app(DeletePegawaiService::class)->handle($employee);

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_data_pegawai_counts_and_lists_exclude_employees_linked_to_admins(): void
    {
        $baseline = app(GetDaftarPegawaiService::class)->handle(['per_page' => 1])['counts'];

        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.70']);
        Employee::query()->create([
            'user_id' => $admin->id,
            'nik' => 'TEST.00.00.70',
            'nama' => 'Admin Tersembunyi',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);

        $worker = $this->makeUser(['role' => 'karyawan', 'nik' => 'TEST.00.00.71']);
        Employee::query()->create([
            'user_id' => $worker->id,
            'nik' => 'TEST.00.00.71',
            'nama' => 'Pegawai Terlihat',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        Employee::query()->create([
            'nik' => 'TEST.00.00.72',
            'nama' => 'Pegawai Tanpa User',
            'status_pegawai' => Employee::STATUS_TIDAK_AKTIF,
        ]);

        $result = app(GetDaftarPegawaiService::class)->handle([
            'per_page' => 100,
            'search' => 'TEST.00.00.7',
        ]);

        $this->assertSame([
            'aktif' => $baseline['aktif'] + 1,
            'tidak_aktif' => $baseline['tidak_aktif'] + 1,
            'semua' => $baseline['semua'] + 2,
        ], $result['counts']);
        $this->assertEqualsCanonicalizing(
            ['TEST.00.00.71', 'TEST.00.00.72'],
            array_column($result['data'], 'nik'),
        );

        $inactive = app(GetDaftarPegawaiService::class)->handle([
            'per_page' => 100,
            'status' => '0',
            'search' => 'TEST.00.00.7',
        ]);
        $this->assertSame(['TEST.00.00.72'], array_column($inactive['data'], 'nik'));
    }

    public function test_profile_and_employee_pages_render(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.07']);

        foreach ([
            'profil-data-pribadi',
            'profil-riwayat-pendidikan',
            'profil-anggota-keluarga',
            'profil-ciri-fisik',
            'profil-kelola-file',
            'data-pegawai',
        ] as $module) {
            $this->actingAs($admin)
                ->get('/modul/'.$module)
                ->assertOk();
        }
    }

    public function test_data_kontrak_pegawai_page_renders_with_tabs(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.08']);

        $this->actingAs($admin)
            ->get('/modul/data-pegawai')
            ->assertOk()
            ->assertSee(route('data-pegawai.kontrak'), false)
            ->assertSee('Data Kontrak Pegawai');

        $this->actingAs($admin)
            ->get('/modul/data-pegawai/kontrak')
            ->assertOk()
            ->assertSee('id="nav"', false)
            ->assertSee('class="dp-tabs"', false)
            ->assertDontSee('<nav class="dp-tabs"', false)
            ->assertSee('Data Kontrak Pegawai')
            ->assertSee('Data Pegawai');

        $user = $this->makeUser(['nik' => 'TEST.00.00.09']);

        $this->actingAs($user)
            ->get('/modul/data-pegawai/kontrak')
            ->assertForbidden();
    }

    public function test_data_kontrak_pegawai_lists_employees_and_contract_period(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.10']);

        $tetap = Employee::query()->create([
            'nik' => 'TEST.00.00.11',
            'nama' => 'Pegawai Tetap',
            'jabatan' => 'Operator',
            'divisi' => 'Produksi',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        $tetap->profile()->create([
            'departemen' => 'Produksi',
            'tanggal_gabung' => '2024-01-15',
        ]);

        $kontrak = Employee::query()->create([
            'nik' => 'TEST.00.00.12',
            'nama' => 'Pegawai Kontrak',
            'jabatan' => 'Staff QC',
            'divisi' => 'Quality Control',
            'status_pegawai' => Employee::STATUS_AKTIF,
            'durasi_pkwt' => 6,
        ]);
        $kontrak->profile()->create([
            'departemen' => 'Produksi',
            'tanggal_gabung' => '2026-01-01',
            'tanggal_keluar' => '2026-07-05',
        ]);

        $kontrakTanpaDurasi = Employee::query()->create([
            'nik' => 'TEST.00.00.13',
            'nama' => 'Pegawai Kontrak Tanpa Durasi',
            'jabatan' => 'Officer',
            'divisi' => 'IT Programmer',
            'status_pegawai' => Employee::STATUS_AKTIF,
            'durasi_pkwt' => null,
        ]);
        $kontrakTanpaDurasi->profile()->create([
            'departemen' => 'Operational',
            'tanggal_gabung' => '2026-09-11',
            'tanggal_keluar' => '2027-03-11',
        ]);

        $groups = app(GetDaftarKontrakPegawaiService::class)->handle();
        $tetapRow = collect($groups['tetap'])->firstWhere('nik', 'TEST.00.00.11');
        $kontrakRow = collect($groups['kontrak'])->firstWhere('nik', 'TEST.00.00.12');
        $kontrakTanpaDurasiRow = collect($groups['kontrak'])->firstWhere('nik', 'TEST.00.00.13');

        $this->assertNotNull($tetapRow);
        $this->assertSame('15/01/2024', $tetapRow['tanggal_bergabung']);
        $this->assertNotNull($kontrakRow);
        $this->assertSame('05/07/2026', $kontrakRow['tanggal_keluar']);
        $this->assertSame('6 bulan 4 hari', $kontrakRow['sisa_kontrak']);
        $this->assertNotNull($kontrakTanpaDurasiRow);
        $this->assertNull($kontrakTanpaDurasiRow['durasi_pkwt']);
        $this->assertSame('6 bulan 0 hari', $kontrakTanpaDurasiRow['sisa_kontrak']);

        $this->actingAs($admin)
            ->get('/modul/data-pegawai/kontrak')
            ->assertOk()
            ->assertSee('Karyawan Tetap')
            ->assertSee('Karyawan Kontrak')
            ->assertSee('Outsourcing')
            ->assertSee('Magang')
            ->assertSee('TEST.00.00.11')
            ->assertSee('TEST.00.00.12')
            ->assertSee('6 bulan 4 hari');
    }

    public function test_data_kontrak_pegawai_lists_interns(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.14']);
        $mulai = now()->startOfMonth()->subMonths(2);
        $selesai = $mulai->copy()->addMonths(6);

        Intern::query()->create([
            'nim' => 'TEST-NIM-001',
            'nama' => 'PESERTA MAGANG',
            'email' => 'magang@example.test',
            'no_telp' => '081234567890',
            'departemen' => 'Departemen Test',
            'divisi' => 'Divisi Test',
            'sekolah_universitas' => 'Universitas Test',
            'tanggal_gabung' => $mulai->format('Y-m-d'),
            'tanggal_keluar' => $selesai->format('Y-m-d'),
            'uang_saku' => 1500000,
        ]);

        $rows = app(GetDaftarKontrakPegawaiService::class)->handle()['magang'];
        $row = collect($rows)->firstWhere('nim', 'TEST-NIM-001');

        $this->assertNotNull($row);
        $this->assertSame($mulai->format('d/m/Y'), $row['tanggal_bergabung']);
        $this->assertSame($selesai->format('d/m/Y'), $row['tanggal_keluar']);
        $this->assertSame('Aktif', $row['status']);
        $this->assertTrue($row['aktif']);
        $this->assertSame('6 bulan 0 hari', $row['durasi_magang']);
        $this->assertNotContains($row['sisa_waktu_magang'], ['-', 'Belum dimulai', 'Selesai']);
        $this->assertSame('Rp 1.500.000', $row['uang_saku_format']);

        $this->actingAs($admin)
            ->get('/modul/data-pegawai/kontrak')
            ->assertOk()
            ->assertSee('PESERTA MAGANG')
            ->assertSee('TEST-NIM-001')
            ->assertSee('Departemen Test')
            ->assertSee('Divisi Test')
            ->assertSee('Universitas Test')
            ->assertSee('Rp 1.500.000')
            ->assertSee('id="kt-magang-add"', false)
            ->assertSee('id="kt-form"', false)
            ->assertSee('data-ico="edit"', false)
            ->assertSee('data-ico="hapus"', false);
    }

    public function test_data_kontrak_pegawai_uses_master_departemen_and_divisi_options(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.19']);
        $departement = EmployeeDepartement::query()->create(['nama' => 'DEPARTEMEN MASTER TEST']);
        EmployeeDivisi::query()->create([
            'departement_id' => $departement->id,
            'nama' => 'DIVISI MASTER TEST',
        ]);

        $this->actingAs($admin)
            ->get('/modul/data-pegawai/kontrak')
            ->assertOk()
            ->assertSee('id="kt-departemen"', false)
            ->assertSee('id="kt-divisi"', false)
            ->assertSee('<option value="DEPARTEMEN MASTER TEST">DEPARTEMEN MASTER TEST</option>', false)
            ->assertSee('"DEPARTEMEN MASTER TEST":["DIVISI MASTER TEST"]', false);
    }

    public function test_magang_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.15']);
        $user = $this->makeUser(['nik' => 'TEST.00.00.16']);

        $this->actingAs($admin)
            ->postJson('/api/data-pegawai/magang', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nim',
                'nama',
                'email',
                'no_telp',
                'departemen',
                'divisi',
                'status',
                'sekolah_universitas',
                'tanggal_gabung',
                'tanggal_keluar',
                'uang_saku',
            ]);

        $payload = [
            'nim' => 'TEST-NIM-002',
            'nama' => 'Peserta Magang Baru',
            'email' => 'Peserta@Example.Test',
            'no_telp' => '081298765432',
            'departemen' => 'Departemen Baru',
            'divisi' => 'Divisi Baru',
            'status' => 'Aktif',
            'sekolah_universitas' => 'Politeknik Test',
            'tanggal_gabung' => '2026-01-01',
            'tanggal_keluar' => '2026-03-01',
            'uang_saku' => 1200000,
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/data-pegawai/magang', $payload)
            ->assertCreated();

        $row = collect($created->json('magang'))->firstWhere('nim', 'TEST-NIM-002');
        $id = $row['id'];

        $this->assertSame('PESERTA MAGANG BARU', $row['nama']);
        $this->assertSame('peserta@example.test', $row['email']);
        $this->assertSame('Departemen Baru', $row['departemen']);
        $this->assertSame('Divisi Baru', $row['divisi']);
        $this->assertDatabaseHas('interns', [
            'id' => $id,
            'nim' => 'TEST-NIM-002',
            'uang_saku' => 1200000,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/data-pegawai/magang', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nim');

        $updated = $this->actingAs($admin)
            ->putJson('/api/data-pegawai/magang/'.$id, [
                ...$payload,
                'nama' => 'Peserta Magang Diperbarui',
                'sekolah_universitas' => 'Universitas Baru',
                'status' => 'Tidak Aktif',
                'tanggal_keluar' => '2026-04-01',
                'uang_saku' => 1750000,
            ])
            ->assertOk();

        $row = collect($updated->json('magang'))->firstWhere('id', $id);

        $this->assertSame('PESERTA MAGANG DIPERBARUI', $row['nama']);
        $this->assertSame('Tidak Aktif', $row['status']);
        $this->assertFalse($row['aktif']);
        $this->assertSame('Rp 1.750.000', $row['uang_saku_format']);

        $this->assertDatabaseHas('interns', [
            'id' => $id,
            'nama' => 'PESERTA MAGANG DIPERBARUI',
            'sekolah_universitas' => 'Universitas Baru',
            'status' => 'Tidak Aktif',
            'uang_saku' => 1750000,
        ]);

        $this->actingAs($admin)
            ->putJson('/api/data-pegawai/magang/'.$id, [
                ...$payload,
                'tanggal_keluar' => '2025-12-31',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_keluar');

        $this->actingAs($user)
            ->postJson('/api/data-pegawai/magang', $payload)
            ->assertForbidden();

        $deleted = $this->actingAs($admin)
            ->deleteJson('/api/data-pegawai/magang/'.$id)
            ->assertOk();

        $this->assertNull(collect($deleted->json('magang'))->firstWhere('id', $id));
        $this->assertDatabaseMissing('interns', ['id' => $id]);
    }

    public function test_outsourcing_can_be_created_updated_and_deleted(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.17']);
        $user = $this->makeUser(['nik' => 'TEST.00.00.18']);

        $this->actingAs($admin)
            ->postJson('/api/data-pegawai/outsourcing', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'no_ktp',
                'nama',
                'email',
                'no_telp',
                'departemen',
                'divisi',
                'status',
            ]);

        $payload = [
            'no_ktp' => 'TEST-KTP-001',
            'nama' => 'Karyawan Outsourcing',
            'email' => 'Outsourcing@Example.Test',
            'no_telp' => '081211112222',
            'departemen' => 'Departemen O',
            'divisi' => 'Divisi O',
            'status' => 'Aktif',
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/data-pegawai/outsourcing', $payload)
            ->assertCreated();

        $row = collect($created->json('outsourcing'))->firstWhere('no_ktp', 'TEST-KTP-001');
        $id = $row['id'];

        $this->assertSame('KARYAWAN OUTSOURCING', $row['nama']);
        $this->assertSame('outsourcing@example.test', $row['email']);
        $this->assertSame('Departemen O', $row['departemen']);
        $this->assertSame('Divisi O', $row['divisi']);
        $this->assertDatabaseHas('outsourcings', ['id' => $id, 'no_ktp' => 'TEST-KTP-001']);

        $this->actingAs($admin)
            ->postJson('/api/data-pegawai/outsourcing', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('no_ktp');

        $updated = $this->actingAs($admin)
            ->putJson('/api/data-pegawai/outsourcing/'.$id, [
                ...$payload,
                'nama' => 'Karyawan Outsourcing Diperbarui',
                'divisi' => 'Divisi Baru',
                'status' => 'Tidak Aktif',
            ])
            ->assertOk();

        $row = collect($updated->json('outsourcing'))->firstWhere('id', $id);

        $this->assertSame('KARYAWAN OUTSOURCING DIPERBARUI', $row['nama']);
        $this->assertSame('Divisi Baru', $row['divisi']);
        $this->assertSame('Tidak Aktif', $row['status']);
        $this->assertFalse($row['aktif']);

        $this->actingAs($admin)
            ->putJson('/api/data-pegawai/outsourcing/'.$id, [
                ...$payload,
                'status' => 'Nonaktif',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($user)
            ->postJson('/api/data-pegawai/outsourcing', $payload)
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/modul/data-pegawai/kontrak')
            ->assertOk()
            ->assertSee('KARYAWAN OUTSOURCING DIPERBARUI')
            ->assertSee('TEST-KTP-001')
            ->assertSee('Divisi Baru')
            ->assertSee('id="kt-outsourcing-add"', false)
            ->assertSee('id="kt-outsourcing-list"', false);

        $deleted = $this->actingAs($admin)
            ->deleteJson('/api/data-pegawai/outsourcing/'.$id)
            ->assertOk();

        $this->assertNull(collect($deleted->json('outsourcing'))->firstWhere('id', $id));
        $this->assertDatabaseMissing('outsourcings', ['id' => $id]);
    }

    public function test_profile_pages_render_authorized_initial_data(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.80']);
        $employee = Employee::query()->create([
            'nik' => 'TEST.00.00.81',
            'nama' => 'Target Profil',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        $employee->profile()->create(['email' => 'target@example.test']);
        $employee->educations()->create([
            'jenjang' => 'SARJANA',
            'nama_sekolah' => 'Kampus Target',
            'jurusan' => 'Teknik',
            'tahun' => '2020',
            'aktif' => true,
        ]);
        $employee->familyMembers()->create([
            'hubungan' => 'AYAH',
            'urutan' => 1,
            'nama' => 'Anggota Target',
            'usia' => 60,
            'hidup' => 'hidup',
            'pekerjaan' => 'Wiraswasta',
            'aktif' => true,
        ]);
        $employee->physical()->create(['golongan_darah' => 'O']);
        $employee->documentNumbers()->create(['kategori' => 'KTP', 'nomor' => 'TARGET-KTP']);

        $expectations = [
            'profil-data-pribadi' => fn (array $data) => $this->assertSame('TEST.00.00.81', $data['nik']),
            'profil-riwayat-pendidikan' => fn (array $data) => $this->assertSame(
                'Kampus Target',
                $data['items'][0]['nama_sekolah'],
            ),
            'profil-anggota-keluarga' => fn (array $data) => $this->assertSame(
                'Anggota Target',
                $data['items'][0]['nama'],
            ),
            'profil-ciri-fisik' => fn (array $data) => $this->assertSame('O', $data['golongan_darah']),
            'profil-kelola-file' => fn (array $data) => $this->assertSame('TARGET-KTP', $data['nomor']['KTP']),
        ];

        foreach ($expectations as $module => $assertInitialData) {
            $response = $this->actingAs($admin)
                ->get('/modul/'.$module.'?nik='.$employee->nik)
                ->assertOk();

            $assertInitialData($this->profileInitialData($response->getContent()));
        }
    }

    public function test_profile_initial_data_does_not_allow_nik_override_without_employee_access(): void
    {
        $user = $this->makeUser(['nik' => 'TEST.00.00.82']);
        $own = Employee::query()->create([
            'user_id' => $user->id,
            'nik' => 'TEST.00.00.82',
            'nama' => 'Profil Sendiri',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        Employee::query()->create([
            'nik' => 'TEST.00.00.83',
            'nama' => 'Profil Pegawai Lain',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($user)
            ->get('/modul/profil-data-pribadi?nik=TEST.00.00.83')
            ->assertOk();

        $data = $this->profileInitialData($response->getContent());
        $this->assertSame($own->nik, $data['nik']);
        $this->assertSame('PROFIL SENDIRI', $data['nama']);
    }

    public function test_profile_departemen_options_come_from_master_data(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.84']);
        $employee = Employee::query()->create([
            'user_id' => $admin->id,
            'nik' => 'TEST.00.00.84',
            'nama' => 'Profil Master',
            'divisi' => 'Divisi Lama',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        $employee->profile()->create(['departemen' => 'Departemen Lama']);
        $departement = EmployeeDepartement::query()->create(['nama' => 'Departemen Master']);
        EmployeeDivisi::query()->create([
            'departement_id' => $departement->id,
            'nama' => 'Divisi Master',
        ]);

        $response = $this->actingAs($admin)
            ->get('/modul/profil-data-pribadi')
            ->assertOk();

        $response->assertSee('<option value="Departemen Master">Departemen Master</option>', false)
            ->assertDontSee('<option value="Departemen Lama">Departemen Lama</option>', false)
            ->assertDontSee('<option value="Divisi Lama">Divisi Lama</option>', false);
        $data = $this->profileInitialData($response->getContent());
        $this->assertSame('Divisi Lama', $data['divisi']);
        $this->assertSame(['Divisi Master'], $data['divisi_map']['Departemen Master']);
    }

    public function test_profile_jabatan_options_come_from_master_data(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.85']);
        EmployeeJabatan::query()->create(['nama' => 'Jabatan Master']);

        $response = $this->actingAs($admin)
            ->get('/modul/profil-data-pribadi')
            ->assertOk();

        $response->assertSee('<option value="Jabatan Master">Jabatan Master</option>', false);
        $data = $this->profileInitialData($response->getContent());
        $this->assertContains('Jabatan Master', $data['jabatan_list']);
    }

    public function test_profile_tingkat_options_come_from_master_data(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'nik' => 'TEST.00.00.86']);
        EmployeeLevel::query()->create(['nama' => 'Tingkat Master']);

        $response = $this->actingAs($admin)
            ->get('/modul/profil-data-pribadi')
            ->assertOk();

        $response->assertSee('<option value="Tingkat Master">Tingkat Master</option>', false);
        $data = $this->profileInitialData($response->getContent());
        $this->assertContains('Tingkat Master', $data['tingkat_list']);
    }

    private function profileInitialData(string $html): array
    {
        $this->assertSame(
            1,
            preg_match('/<script type="application\/json" data-profile-initial>(.*?)<\/script>/s', $html, $matches),
        );

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
