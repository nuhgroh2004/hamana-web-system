<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\LainLain;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class LainLainApiTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_halaman_menyertakan_data_awal_dan_pilihan_pegawai(): void
    {
        $admin = $this->admin();
        $employee = Employee::create([
            'nik' => 'TEST.34.00.01',
            'nama' => 'Pegawai Lain-lain Awal',
            'jabatan' => 'Operator',
        ]);
        LainLain::create([
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 500000,
            'kompensasi' => 75000,
            'others' => 25000,
            'thr' => 1000000,
            'bonus' => 150000,
            'ket_project' => 'Koreksi project',
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-tunjangan-lain-lain')
            ->assertOk()
            ->assertSee('id="lain-lain-awal"', false)
            ->assertSee('PEGAWAI LAIN-LAIN AWAL')
            ->assertSee('500000')
            ->assertSee('Koreksi project');
    }

    public function test_simpan_tunjangan_dan_perbarui_periode_yang_sama(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.02', 'nama' => 'Pegawai Lain-lain Crud']);

        $id = $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 500000,
            'kompensasi' => 75000,
            'others' => 25000,
            'thr' => 1000000,
            'bonus' => 150000,
            'ket_project' => 'Koreksi project',
            'ket_thr' => 'THR tahunan',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('lain_lains', [
            'id' => $id,
            'employee_id' => $employee->id,
            'project' => 500000,
            'thr' => 1000000,
            'ket_thr' => 'THR tahunan',
        ]);

        $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 600000,
            'kompensasi' => 0,
            'others' => 0,
            'thr' => 0,
            'bonus' => 0,
            'ket_project' => 'Koreksi project kedua',
        ])->assertOk()->assertJsonPath('data.diperbarui', true);

        $this->assertSame(1, LainLain::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('lain_lains', [
            'id' => $id,
            'project' => 600000,
            'kompensasi' => 0,
            'thr' => 0,
            'ket_thr' => null,
            'ket_project' => 'Koreksi project kedua',
        ]);
    }

    public function test_kompensasi_pkwt_dihitung_dari_gaji_tetap(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.03', 'nama' => 'Pegawai Lain-lain Pkwt']);
        EmployeePayroll::create([
            'employee_id' => $employee->id,
            'gaji_pokok' => 6000000,
            'tunjangan_profesional' => 1000000,
            'tunjangan_jabatan' => 500000,
            'add_job' => 500000,
        ]);

        $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2028,
            'kom_mode' => 'pkwt',
            'kom_bulan' => 6,
            'ket_kompensasi' => 'diabaikan',
        ])->assertCreated();

        $this->assertDatabaseHas('lain_lains', [
            'employee_id' => $employee->id,
            'kompensasi' => 4000000,
            'ket_kompensasi' => 'kompensasi pkwt',
        ]);
    }

    public function test_pkwt_ditolak_saat_gaji_tetap_kosong(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.04', 'nama' => 'Pegawai Lain-lain Tanpa Gaji']);

        $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2028,
            'kom_mode' => 'pkwt',
            'kom_bulan' => 6,
        ])->assertStatus(422)->assertJsonValidationErrors('kom_bulan');

        $this->assertDatabaseMissing('lain_lains', ['employee_id' => $employee->id]);
    }

    public function test_menolak_saat_semua_nominal_kosong(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.05', 'nama' => 'Pegawai Lain-lain Kosong']);

        $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 0,
            'kompensasi' => 0,
            'others' => 0,
            'thr' => 0,
            'bonus' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('project');
    }

    public function test_ubah_dan_hapus_serta_menolak_periode_ganda(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.06', 'nama' => 'Pegawai Lain-lain Ubah']);

        $id = $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 500000,
        ])->assertCreated()->json('data.id');

        $lain = $this->actingAs($admin)->postJson('/api/tunjangan-lain-lain', [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2028,
            'others' => 50000,
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->putJson('/api/tunjangan-lain-lain/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 600000,
            'ket_project' => 'Koreksi kedua',
        ])->assertOk();

        $this->assertDatabaseHas('lain_lains', [
            'id' => $id,
            'project' => 600000,
            'ket_project' => 'Koreksi kedua',
        ]);

        $this->actingAs($admin)->putJson('/api/tunjangan-lain-lain/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2028,
            'project' => 600000,
        ])->assertStatus(422)->assertJsonValidationErrors('bulan');

        $this->actingAs($admin)->deleteJson('/api/tunjangan-lain-lain/'.$lain)->assertNoContent();
        $this->assertDatabaseMissing('lain_lains', ['id' => $lain]);
    }

    public function test_template_mengunduh_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/api/tunjangan-lain-lain/template')->assertOk()->assertDownload();
    }

    public function test_import_mencocokkan_nik_nama_dan_periode(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.07', 'nama' => 'Pegawai Lain-lain Import']);

        $this->actingAs($admin)->post('/api/tunjangan-lain-lain/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Project (Rp)', 'Kompensasi (Rp)', 'Others (Rp)', 'THR (Rp)', 'Bonus (Rp)', 'Ket Project', 'Ket Kompensasi', 'Ket Others', 'Ket THR', 'Ket Bonus'],
                [['TEST.34.00.07', 'Pegawai Lain-lain Import', 'November', 2028, 500000, '750.000', 0, 1000000, 0, 'Koreksi project', '', '', 'THR tahunan', '']],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('lain_lains', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2028,
            'project' => 500000,
            'kompensasi' => 750000,
            'thr' => 1000000,
            'ket_project' => 'Koreksi project',
            'ket_thr' => 'THR tahunan',
        ]);

        // Baris dengan periode sama diperbarui; keterangan nominal 0 menjadi null.
        $this->actingAs($admin)->post('/api/tunjangan-lain-lain/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Project (Rp)', 'Others (Rp)'],
                [['TEST.34.00.07', 'Pegawai Lain-lain Import', 11, 2028, 0, 125000]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.diperbarui', 1);

        $this->assertSame(1, LainLain::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('lain_lains', [
            'employee_id' => $employee->id,
            'project' => 0,
            'others' => 125000,
            'ket_project' => null,
        ]);
    }

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.34.00.08', 'nama' => 'Pegawai Lain-lain Cocok']);

        $this->actingAs($admin)->post('/api/tunjangan-lain-lain/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Project'],
                [['TEST.34.00.08', 'Nama Salah', 11, 2028, 500000]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('lain_lains', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_tunjangan(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/tunjangan-lain-lain')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lain-lain-uji-');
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

        return new UploadedFile($path, 'lain-lain.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
