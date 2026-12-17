<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\EmployeeProfile;
use App\Models\GolonganBpjs;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class PayrollMasterDataPegawaiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daftar_pegawai_dibuat_di_database_dengan_nilai_null(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $aktif = Employee::create(['nik' => 'TEST.10.00.01', 'nama' => 'Pegawai Aktif']);
        EmployeeProfile::create(['employee_id' => $aktif->id, 'email' => 'aktif@example.test']);

        $nonaktif = Employee::create([
            'nik' => 'TEST.10.00.02',
            'nama' => 'Pegawai Nonaktif',
            'status_pegawai' => Employee::STATUS_TIDAK_AKTIF,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/master-data-pegawai')->assertOk();
        $data = collect($response->json('data'));

        $this->assertSame($data->count(), $response->json('counts.aktif') + $response->json('counts.nonaktif'));
        $this->assertSame(
            Employee::query()->forDataPegawai()->count(),
            EmployeePayroll::query()->count(),
        );
        $this->assertSame(1, EmployeePayroll::query()->where('employee_id', $aktif->id)->count());
        $this->assertSame(1, EmployeePayroll::query()->where('employee_id', $nonaktif->id)->count());
        $this->assertDatabaseHas('employee_payrolls', ['employee_id' => $aktif->id, 'gaji_pokok' => null]);
        $this->assertDatabaseHas('employee_payrolls', ['employee_id' => $nonaktif->id, 'gaji_pokok' => null]);

        $baris = $data->firstWhere('nik', 'TEST.10.00.01');

        $this->assertNull($baris['gaji']);
        $this->assertNull($baris['rek']);
        $this->assertSame('aktif@example.test', $baris['email']);

        // Permintaan berikutnya tidak membuat baris ganda.
        $this->actingAs($admin)->getJson('/api/master-data-pegawai')->assertOk();
        $this->assertSame(1, EmployeePayroll::query()->where('employee_id', $aktif->id)->count());
    }

    public function test_nilai_payroll_yang_tersimpan_dikirim_ke_daftar(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.03', 'nama' => 'Pegawai Gaji']);

        EmployeePayroll::create([
            'employee_id' => $employee->id,
            'gaji_pokok' => 6182000,
            'transport_per_hari' => 14000,
            'golongan_bpjs' => 'Golongan 3',
        ]);

        $baris = collect($this->actingAs($admin)->getJson('/api/master-data-pegawai')->json('data'))
            ->firstWhere('nik', 'TEST.10.00.03');

        $this->assertSame(6182000.0, (float) $baris['gaji']);
        $this->assertSame(14000.0, (float) $baris['trans']);
        $this->assertSame('Golongan 3', $baris['bpjs']);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_membuka_daftar(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/master-data-pegawai')->assertForbidden();
    }

    public function test_halaman_menyertakan_data_awal_tanpa_menunggu_api(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Employee::create(['nik' => 'TEST.10.00.08', 'nama' => 'Pegawai Awal']);

        $this->actingAs($admin)
            ->get('/modul/master-data-pegawai')
            ->assertOk()
            ->assertSee('id="payroll-pegawai-awal"', false)
            ->assertSee('PEGAWAI AWAL');
    }

    public function test_gol_bpjs_memakai_pilihan_dari_aturan_potongan_bpjs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        GolonganBpjs::create(['kode' => 'TESTGOL', 'nama' => 'Golongan Uji']);
        Employee::create(['nik' => 'TEST.10.00.09', 'nama' => 'Pegawai Golongan']);

        $this->actingAs($admin)
            ->get('/modul/master-data-pegawai')
            ->assertOk()
            ->assertSee('id="fb-btn"', false)
            ->assertSee('id="f-bpjs"', false)
            ->assertSee('<option value="TESTGOL">Golongan Uji</option>', false);
    }

    public function test_edit_payroll_menyimpan_nilai_dan_menolak_angka_negatif(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.04', 'nama' => 'Pegawai Edit']);

        $this->actingAs($admin)->putJson('/api/master-data-pegawai/'.$employee->id, [
            'golongan_bpjs' => 'Golongan 3',
            'gaji_pokok' => 6182000,
            'tunjangan_profesional' => 0,
            'transport_per_hari' => 14000,
        ])->assertOk();

        $this->assertDatabaseHas('employee_payrolls', [
            'employee_id' => $employee->id,
            'golongan_bpjs' => 'Golongan 3',
            'gaji_pokok' => 6182000,
            'tunjangan_profesional' => 0,
            'transport_per_hari' => 14000,
        ]);

        $this->actingAs($admin)->putJson('/api/master-data-pegawai/'.$employee->id, [
            'gaji_pokok' => -1,
        ])->assertStatus(422)->assertJsonValidationErrors('gaji_pokok');
    }

    public function test_edit_payroll_menyimpan_data_dependent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.11', 'nama' => 'Pegawai Dependent']);

        $this->actingAs($admin)->putJson('/api/master-data-pegawai/'.$employee->id, [
            'dependent_1' => 'Ani',
            'dependent_1_aktif' => true,
            'dependent_2' => 'Budi',
            'dependent_2_aktif' => false,
            'dependent_3' => null,
            'dependent_3_aktif' => false,
        ])->assertOk();

        $this->assertDatabaseHas('employee_payrolls', [
            'employee_id' => $employee->id,
            'dependent_1' => 'Ani',
            'dependent_1_aktif' => true,
            'dependent_2' => 'Budi',
            'dependent_2_aktif' => false,
            'dependent_3' => null,
            'dependent_3_aktif' => false,
        ]);

        $baris = collect($this->actingAs($admin)->getJson('/api/master-data-pegawai')->json('data'))
            ->firstWhere('nik', 'TEST.10.00.11');

        $this->assertSame('Ani', $baris['dep1']);
        $this->assertTrue($baris['dep1_aktif']);
        $this->assertSame('Budi', $baris['dep2']);
        $this->assertFalse($baris['dep2_aktif']);
    }

    public function test_export_payroll_mengunduh_xlsx(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.05', 'nama' => 'Pegawai Export']);
        EmployeePayroll::create([
            'employee_id' => $employee->id,
            'dependent_1_aktif' => true,
            'dependent_2_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->get('/api/master-data-pegawai/export')
            ->assertOk()
            ->assertDownload();

        $path = app(\App\Services\Payroll\ExportPayrollPegawaiService::class)->handle();
        $reader = new Reader;
        $reader->open($path);
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }

            break;
        }

        $reader->close();
        @unlink($path);

        $this->assertSame(['Dependent 1', 'Dependent 2', 'Dependent 3'], array_slice($rows[0], -3));
        $baris = collect($rows)->first(fn ($row) => ($row[0] ?? null) === 'TEST.10.00.05');
        $this->assertSame(['Aktif', 'Tidak aktif', 'Tidak aktif'], array_slice($baris, -3));
    }

    public function test_import_payroll_mencocokkan_nik_dan_nama(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.06', 'nama' => 'Pegawai Import']);
        GolonganBpjs::create(['kode' => 'T2', 'nama' => 'Golongan Uji Dua']);

        $this->actingAs($admin)->post('/api/master-data-pegawai/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama', 'Gol. BPJS', 'Gaji Pokok', 'Transport/Day', 'Dependent 1', 'Dependent 2', 'Dependent 3'],
                [['TEST.10.00.06', 'Pegawai Import', 'Golongan Uji Dua', 5000000, 12000, 'Aktif', 'Tidak aktif', 1]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('diperbarui', 1);

        $this->assertDatabaseHas('employee_payrolls', [
            'employee_id' => $employee->id,
            'golongan_bpjs' => 'T2',
            'gaji_pokok' => 5000000,
            'transport_per_hari' => 12000,
            'dependent_1_aktif' => true,
            'dependent_2_aktif' => false,
            'dependent_3_aktif' => true,
        ]);

        $this->actingAs($admin)->post('/api/master-data-pegawai/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama', 'Gol. BPJS'],
                [['TEST.10.00.06', 'Pegawai Import', 3]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('diperbarui', 1);

        $this->assertDatabaseHas('employee_payrolls', [
            'employee_id' => $employee->id,
            'golongan_bpjs' => '3',
        ]);
    }

    public function test_pratinjau_import_payroll_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => 'TEST.10.00.07', 'nama' => 'Pegawai Cocok']);

        $this->actingAs($admin)->post('/api/master-data-pegawai/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama', 'Gaji Pokok'],
                [['TEST.10.00.07', 'Nama Salah', 5000000]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('baris.0.valid', false);

        $this->assertDatabaseMissing('employee_payrolls', [
            'employee_id' => $employee->id,
            'gaji_pokok' => 5000000,
        ]);
    }

    public function test_import_payroll_menolak_berkas_yang_bukan_format_payroll(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post('/api/master-data-pegawai/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NO', 'NIK', 'Nama Lengkap', 'Email'],
                [['1', 'TEST.10.00.10', 'Pegawai Data', 'data@example.test']],
            ),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'payroll-uji-');
        $this->assertNotFalse($path);
        @unlink($path);
        $path .= '.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return new UploadedFile($path, 'payroll.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
