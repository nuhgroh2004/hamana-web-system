<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\MealAllowance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MakanLemburApiTest extends TestCase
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
            'nik' => 'TEST.30.00.01',
            'nama' => 'Pegawai Makan Awal',
            'jabatan' => 'Operator',
        ]);
        MealAllowance::create([
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20000,
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-makan-lembur')
            ->assertOk()
            ->assertSee('id="makan-lembur-awal"', false)
            ->assertSee('PEGAWAI MAKAN AWAL')
            ->assertSee('20000');
    }

    public function test_kelola_makan_lembur_dan_menolak_periode_ganda(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.30.00.02', 'nama' => 'Pegawai Makan Crud']);

        $id = $this->actingAs($admin)->postJson('/api/makan-lembur', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20000,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('meal_allowances', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20000,
        ]);

        $this->actingAs($admin)->postJson('/api/makan-lembur', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 25000,
        ])->assertStatus(422)->assertJsonValidationErrors('bulan');

        $this->actingAs($admin)->putJson('/api/makan-lembur/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2026,
            'jumlah' => 25000,
        ])->assertOk();

        $this->assertDatabaseHas('meal_allowances', [
            'id' => $id,
            'bulan' => 12,
            'jumlah' => 25000,
        ]);

        $this->actingAs($admin)->deleteJson('/api/makan-lembur/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('meal_allowances', ['id' => $id]);
    }

    public function test_export_dan_template_mengunduh_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/api/makan-lembur/export')->assertOk()->assertDownload();
        $this->actingAs($admin)->get('/api/makan-lembur/template')->assertOk()->assertDownload();
    }

    public function test_import_makan_lembur_mencocokkan_nik_nama_dan_periode(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.30.00.03', 'nama' => 'Pegawai Makan Import']);

        $this->actingAs($admin)->post('/api/makan-lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Jumlah'],
                [['TEST.30.00.03', 'Pegawai Makan Import', 'November', 2026, 20000]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('meal_allowances', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20000,
        ]);

        // Baris dengan periode yang sama diperbarui, bukan digandakan.
        $this->actingAs($admin)->post('/api/makan-lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Jumlah'],
                [['TEST.30.00.03', 'Pegawai Makan Import', 11, 2026, 30000]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.diperbarui', 1);

        $this->assertSame(1, MealAllowance::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('meal_allowances', [
            'employee_id' => $employee->id,
            'jumlah' => 30000,
        ]);
    }

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.30.00.04', 'nama' => 'Pegawai Cocok']);

        $this->actingAs($admin)->post('/api/makan-lembur/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Jumlah'],
                [['TEST.30.00.04', 'Nama Salah', 11, 2026, 20000]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('meal_allowances', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_makan_lembur(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/makan-lembur')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'makan-lembur-uji-');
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

        return new UploadedFile($path, 'makan-lembur.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
