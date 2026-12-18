<?php

namespace Tests\Feature;

use App\Livewire\Pengaturan;
use App\Models\Employee;
use App\Models\EmployeeAlasanResign;
use App\Models\EmployeeDepartement;
use App\Models\EmployeeDivisi;
use App\Models\EmployeeJabatan;
use App\Models\EmployeeLevel;
use App\Models\FaskesBpjs;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class DataAdminApiTest extends TestCase
{
    use DatabaseTransactions;

    private function initialPayload(string $url, string $scriptId): array
    {
        $content = $this->get($url)->assertOk()->getContent();
        $matched = preg_match(
            '~<script type="application/json" id="'.preg_quote($scriptId, '~').'">(.*?)</script>~s',
            $content,
            $matches,
        );

        $this->assertSame(1, $matched, 'Expected initial data JSON script in rendered page.');

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * Build an XLSX upload with the faskes import headers.
     */
    private function faskesXlsx(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'faskes-').'.xlsx';

        $writer = new Writer(new Options);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues([
            'NAMA PROVINSI',
            'KANTOR REGIONAL',
            'KANTOR CABANG',
            'NAMA DATI2',
            'KODE PPK',
            'NAMA PPK',
            'ALAMAT PPK',
            'telpppk',
        ]));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        $file = UploadedFile::fake()->createWithContent('faskes.xlsx', file_get_contents($path));
        @unlink($path);

        return $file;
    }

    private function makeKaryawan(): User
    {
        return User::factory()->create(['role' => 'karyawan']);
    }

    public function test_admin_can_manage_tingkat(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->getJson('/api/data-admin/tingkat')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);

        $created = $this->actingAs($admin)
            ->postJson('/api/data-admin/tingkat', ['nama' => 'Tingkat Test'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Tingkat Test')
            ->json('data');

        $this->actingAs($admin)
            ->postJson('/api/data-admin/tingkat', ['nama' => 'Tingkat Test'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/tingkat/'.$created['id'], ['nama' => 'Tingkat Ubah'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Tingkat Ubah');

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/tingkat/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('employee_levels', ['id' => $created['id']]);
    }

    public function test_admin_can_manage_jabatan(): void
    {
        $admin = $this->makeAdmin();

        $created = $this->actingAs($admin)
            ->postJson('/api/data-admin/jabatan', ['nama' => 'Jabatan Test'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Jabatan Test')
            ->json('data');

        $this->actingAs($admin)
            ->putJson('/api/data-admin/jabatan/'.$created['id'], ['nama' => 'Jabatan Ubah'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Jabatan Ubah');

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/jabatan/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('employee_jabatans', ['id' => $created['id']]);
    }

    public function test_admin_can_manage_alasan_resign(): void
    {
        $admin = $this->makeAdmin();

        $created = $this->actingAs($admin)
            ->postJson('/api/data-admin/alasan-resign', ['nama' => 'Alasan Test'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Alasan Test')
            ->json('data');

        $this->actingAs($admin)
            ->postJson('/api/data-admin/alasan-resign', ['nama' => 'Alasan Test'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/alasan-resign/'.$created['id'], ['nama' => 'Alasan Ubah'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Alasan Ubah');

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/alasan-resign/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('employee_alasan_resigns', ['id' => $created['id']]);
    }

    public function test_admin_can_manage_departement_and_divisi(): void
    {
        $admin = $this->makeAdmin();

        $departement = $this->actingAs($admin)
            ->postJson('/api/data-admin/departement', ['nama' => 'Departement Test'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Departement Test')
            ->json('data');

        $this->actingAs($admin)
            ->postJson('/api/data-admin/departement', ['nama' => 'Departement Test'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->getJson('/api/data-admin/departement?search=Departement%20Test')
            ->assertOk()
            ->assertJsonStructure(['data'])
            ->assertJsonPath('data.0.nama', 'Departement Test')
            ->assertJsonMissingPath('meta');

        $divisi = $this->actingAs($admin)
            ->postJson('/api/data-admin/departement/'.$departement['id'].'/divisi', ['nama' => 'Divisi Test'])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Divisi Test')
            ->json('data');

        $this->actingAs($admin)
            ->postJson('/api/data-admin/departement/'.$departement['id'].'/divisi', ['nama' => 'Divisi Test'])
            ->assertStatus(422);

        // Nama divisi boleh sama di departement lain.
        $lain = $this->actingAs($admin)
            ->postJson('/api/data-admin/departement', ['nama' => 'Departement Lain'])
            ->json('data');

        $this->actingAs($admin)
            ->postJson('/api/data-admin/departement/'.$lain['id'].'/divisi', ['nama' => 'Divisi Test'])
            ->assertCreated();

        $this->actingAs($admin)
            ->getJson('/api/data-admin/departement/'.$departement['id'].'/divisi')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Divisi Test')
            ->assertJsonMissingPath('meta');

        $this->actingAs($admin)
            ->putJson('/api/data-admin/divisi/'.$divisi['id'], ['nama' => 'Divisi Ubah'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Divisi Ubah');

        $this->actingAs($admin)
            ->putJson('/api/data-admin/departement/'.$departement['id'], ['nama' => 'Departement Ubah'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Departement Ubah');

        // Menghapus departement ikut menghapus divisinya.
        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/departement/'.$departement['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('employee_departements', ['id' => $departement['id']]);
        $this->assertDatabaseMissing('employee_divisis', ['id' => $divisi['id']]);
    }

    public function test_admin_can_manage_faskes(): void
    {
        $admin = $this->makeAdmin();

        $payload = [
            'nama_provinsi' => 'jawa tengah',
            'kantor_regional' => 'regional vi',
            'kantor_cabang' => 'semarang',
            'kabupaten_kota' => 'kota semarang',
            'kode_ppk' => '1234u001',
            'nama_ppk' => 'klinik contoh',
            'alamat_ppk' => 'Jl. Contoh 1',
            'telp_ppk' => '08123456789',
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/data-admin/faskes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.nama_ppk', 'KLINIK CONTOH')
            ->assertJsonPath('data.kode_ppk', '1234U001')
            ->json('data');

        $this->actingAs($admin)
            ->getJson('/api/data-admin/faskes?search=1234U001')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta', 'counts', 'options'])
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kode_ppk', '1234U001');

        $this->actingAs($admin)
            ->putJson('/api/data-admin/faskes/'.$created['id'], array_merge($payload, [
                'nama_ppk' => 'klinik baru',
            ]))
            ->assertOk()
            ->assertJsonPath('data.nama_ppk', 'KLINIK BARU');

        $this->actingAs($admin)
            ->get('/api/data-admin/faskes/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->post('/api/data-admin/faskes/import', [
                'file' => $this->faskesXlsx([
                    ['JAWA BARAT', 'REGIONAL III', 'BANDUNG', 'KOTA BANDUNG', '9999U001', 'KLINIK IMPORT', 'JL CONTOH', '08123456789'],
                    ['JAWA BARAT', 'REGIONAL III', 'BANDUNG', 'KOTA BANDUNG', '', 'TANPA KODE IMPORT', 'JL CONTOH', '08123456789'],
                ]),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambah', 1)
            ->assertJsonPath('hasil.dilewati', 1);

        $this->assertDatabaseHas('faskes_bpjs', ['kode_ppk' => '9999U001']);
        $this->assertDatabaseMissing('faskes_bpjs', ['nama_ppk' => 'TANPA KODE IMPORT']);

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/faskes/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('faskes_bpjs', ['id' => $created['id']]);
    }

    public function test_admin_can_manage_admin_accounts(): void
    {
        $admin = $this->makeAdmin();

        $created = $this->actingAs($admin)
            ->postJson('/api/data-admin/admin', [
                'email' => 'admin.baru@example.test',
                'nik' => '8888.00.00.01',
                'nama' => 'Admin Baru',
                'password' => 'rahasia123',
                'aktif' => true,
                'karyawan_aktif' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Admin Baru')
            ->assertJsonPath('data.karyawan_aktif', true)
            ->json('data');

        $this->assertDatabaseHas('users', [
            'email' => 'admin.baru@example.test',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('employees', [
            'user_id' => $created['id'],
            'nama' => 'ADMIN BARU',
        ]);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/admin/'.$created['id'], [
                'email' => 'admin.baru@example.test',
                'nik' => '8888.00.00.01',
                'nama' => 'Admin Diubah',
                'password' => '',
                'aktif' => false,
                'karyawan_aktif' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Admin Diubah')
            ->assertJsonPath('data.aktif', false)
            ->assertJsonPath('data.karyawan_aktif', false);

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/admin/'.$admin->id)
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/admin/'.$created['id'])
            ->assertNoContent();
    }

    public function test_admin_can_manage_satpam_accounts(): void
    {
        $admin = $this->makeAdmin();

        $created = $this->actingAs($admin)
            ->postJson('/api/list-satpam', [
                'email' => 'satpam.baru@example.test',
                'nama' => 'Satpam Baru',
                'password' => 'rahasia123',
                'aktif' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Satpam Baru')
            ->json('data');

        $this->assertDatabaseHas('users', [
            'email' => 'satpam.baru@example.test',
            'role' => 'satpam',
        ]);

        $this->actingAs($admin)
            ->putJson('/api/list-satpam/'.$created['id'], [
                'email' => 'satpam.baru@example.test',
                'nama' => 'Satpam Diubah',
                'password' => '',
                'aktif' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Satpam Diubah')
            ->assertJsonPath('data.aktif', false);

        $this->actingAs($admin)
            ->deleteJson('/api/list-satpam/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $created['id']]);
    }

    public function test_karyawan_cannot_manage_data_admin(): void
    {
        $user = $this->makeKaryawan();
        $departement = EmployeeDepartement::query()->create(['nama' => 'Divisi Terlarang']);

        foreach ([
            '/api/data-admin/tingkat',
            '/api/data-admin/jabatan',
            '/api/data-admin/alasan-resign',
            '/api/data-admin/departement',
            '/api/data-admin/departement/'.$departement->id.'/divisi',
            '/api/data-admin/faskes',
            '/api/data-admin/admin',
            '/api/list-satpam',
        ] as $url) {
            $this->actingAs($user)
                ->getJson($url)
                ->assertForbidden();
        }
    }

    public function test_new_data_admin_module_appears_in_sidebar_and_access_settings(): void
    {
        $karyawan = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'permissions' => ['dashboard', 'data-admin-departement'],
        ]);

        $this->actingAs($karyawan)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(url('/modul/data-admin-departement'), false)
            ->assertDontSee(url('/modul/data-admin-divisi'), false);

        $this->actingAs($this->makeAdmin());

        $groups = Livewire::test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->viewData('moduleGroups');
        $slugs = collect($groups)->flatMap(fn (array $group) => $group['slugs'])->all();
        $this->assertContains('data-admin-departement', $slugs);
        $this->assertNotContains('data-admin-divisi', $slugs);
    }

    public function test_dashboard_shows_logged_in_employee(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Dashboard',
            'position' => 'Posisi Dashboard',
            'role' => 'karyawan',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Nama Dashboard')
            ->assertSee('Posisi Dashboard');

        $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('NAMA DASHBOARD', $employee->nama);
    }

    public function test_data_admin_pages_render(): void
    {
        $admin = $this->makeAdmin();

        foreach ([
            'data-admin-list-admin',
            'data-admin-tingkat',
            'data-admin-jabatan',
            'data-admin-alasan-resign',
            'data-admin-departement',
            'data-admin-faskes-bpjs',
            'list-satpam',
        ] as $module) {
            $this->actingAs($admin)
                ->get('/modul/'.$module)
                ->assertOk();
        }

        $departement = EmployeeDepartement::query()->create(['nama' => 'Divisi Induk']);

        $this->actingAs($admin)
            ->get('/modul/data-admin-divisi?departement='.$departement->id)
            ->assertOk()
            ->assertSee('Divisi Induk');

        $this->actingAs($admin)
            ->get('/modul/data-admin-divisi')
            ->assertNotFound();
    }

    public function test_hris_list_pages_render_their_initial_data_payloads(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        Employee::query()->create([
            'nik' => 'INIT.00.00.01',
            'nama' => 'Initial Employee',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        EmployeeLevel::query()->create(['nama' => 'Initial Level']);
        EmployeeJabatan::query()->create(['nama' => 'Initial Jabatan']);
        EmployeeAlasanResign::query()->create(['nama' => 'Initial Alasan Resign']);
        $departement = EmployeeDepartement::query()->create(['nama' => 'Initial Departement']);
        EmployeeDivisi::query()->create([
            'departement_id' => $departement->id,
            'nama' => 'Initial Divisi',
        ]);
        FaskesBpjs::query()->create([
            'nama_provinsi' => 'Initial Province',
            'kabupaten_kota' => 'Initial City',
            'nama_ppk' => 'Initial Faskes',
        ]);
        User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'name' => 'Initial Admin',
            'email' => 'initial.admin@example.test',
            'nik' => '1111.11.11.11',
        ]);
        User::factory()->create([
            'role' => User::ROLE_SATPAM,
            'name' => 'Initial Satpam',
            'email' => 'initial.satpam@example.test',
        ]);

        $employee = $this->initialPayload(
            '/modul/data-pegawai?search=Initial%20Employee&status=1&per_page=3',
            'data-pegawai-initial-data',
        );
        $this->assertSame('INIT.00.00.01', $employee['data'][0]['nik']);
        $this->assertSame('Initial Employee', $employee['query']['search']);
        $this->assertSame('1', $employee['query']['status']);
        $this->assertSame(3, $employee['meta']['per_page']);

        $level = $this->initialPayload(
            '/modul/data-admin-tingkat?search=Initial%20Level&page=3',
            'data-admin-data-tingkat-initial-data',
        );
        $this->assertSame('Initial Level', $level['data'][0]['nama']);
        $this->assertSame(1, $level['meta']['current_page']);

        $jabatan = $this->initialPayload(
            '/modul/data-admin-jabatan?search=Initial%20Jabatan',
            'data-admin-data-jabatan-initial-data',
        );
        $this->assertSame('Initial Jabatan', $jabatan['data'][0]['nama']);

        $alasanResign = $this->initialPayload(
            '/modul/data-admin-alasan-resign?search=Initial%20Alasan%20Resign',
            'data-admin-data-alasan-resign-initial-data',
        );
        $this->assertSame('Initial Alasan Resign', $alasanResign['data'][0]['nama']);

        $departement = $this->initialPayload(
            '/modul/data-admin-departement?search=Initial%20Departement',
            'data-admin-data-departement-initial-data',
        );
        $this->assertSame('Initial Departement', $departement['data'][0]['nama']);
        $this->assertArrayNotHasKey('meta', $departement);

        $divisi = $this->initialPayload(
            '/modul/data-admin-divisi?departement='.$departement['data'][0]['id'].'&search=Initial%20Divisi',
            'data-admin-data-divisi-initial-data',
        );
        $this->assertSame('Initial Divisi', $divisi['data'][0]['nama']);
        $this->assertSame('Initial Departement', $divisi['departement']['nama']);
        $this->assertArrayNotHasKey('meta', $divisi);

        $listAdmin = $this->initialPayload(
            '/modul/data-admin-list-admin?search=initial.admin%40example.test',
            'data-admin-list-admin-initial-data',
        );
        $this->assertSame('initial.admin@example.test', $listAdmin['data'][0]['email']);

        $faskes = $this->initialPayload(
            '/modul/data-admin-faskes-bpjs?search=Initial%20Faskes&provinsi=Initial%20Province&kabupaten=Initial%20City&tanpa_kode=1',
            'data-admin-data-faskes-bpjs-initial-data',
        );
        $this->assertSame('Initial Faskes', $faskes['data'][0]['nama_ppk']);
        $this->assertSame('Initial City', $faskes['options']['kabupaten'][0]);
        $this->assertTrue($faskes['query']['tanpa_kode']);

        $satpam = $this->initialPayload(
            '/modul/list-satpam?search=initial.satpam%40example.test',
            'list-satpam-initial-data',
        );
        $this->assertSame('Initial Satpam', $satpam['data'][0]['nama']);
    }
}
