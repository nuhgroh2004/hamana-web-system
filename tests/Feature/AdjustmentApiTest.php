<?php

namespace Tests\Feature;

use App\Models\Adjustment;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AdjustmentApiTest extends TestCase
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
            'nik' => 'TEST.33.00.01',
            'nama' => 'Pegawai Adjustment Awal',
            'jabatan' => 'Operator',
        ]);
        Adjustment::create([
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 345000,
            'deduction' => 50000,
            'ket_proporsional' => 'Koreksi gaji pokok',
            'ket_deduction' => 'Potongan absen',
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-adjustment')
            ->assertOk()
            ->assertSee('id="adjustment-awal"', false)
            ->assertSee('PEGAWAI ADJUSTMENT AWAL')
            ->assertSee('345000')
            ->assertSee('Koreksi gaji pokok');
    }

    public function test_simpan_adjustment_dan_perbarui_periode_yang_sama(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.02', 'nama' => 'Pegawai Adjustment Crud']);

        $id = $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 345000,
            'deduction' => 50000,
            'ket_proporsional' => 'Koreksi gaji pokok',
            'ket_deduction' => 'Potongan absen',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('adjustments', [
            'id' => $id,
            'employee_id' => $employee->id,
            'proporsional' => 345000,
            'deduction' => 50000,
        ]);

        $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 400000,
            'deduction' => 0,
            'ket_proporsional' => 'Koreksi gaji pokok',
        ])->assertOk()->assertJsonPath('data.diperbarui', true);

        $this->assertSame(1, Adjustment::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('adjustments', [
            'id' => $id,
            'proporsional' => 400000,
            'deduction' => 0,
            'ket_deduction' => null,
        ]);
    }

    public function test_deduction_negatif_disimpan_sebagai_penambahan(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.03', 'nama' => 'Pegawai Adjustment Tambah']);

        $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2027,
            'deduction' => -250000,
            'ket_deduction' => 'Penambahan transport',
        ])->assertCreated();

        $this->assertDatabaseHas('adjustments', [
            'employee_id' => $employee->id,
            'deduction' => -250000,
            'ket_deduction' => 'Penambahan transport',
        ]);
    }

    public function test_menolak_saat_kedua_nominal_kosong(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.04', 'nama' => 'Pegawai Adjustment Kosong']);

        $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 0,
            'deduction' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('proporsional');
    }

    public function test_ubah_dan_hapus_adjustment_serta_menolak_periode_ganda(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.05', 'nama' => 'Pegawai Adjustment Ubah']);

        $id = $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 345000,
        ])->assertCreated()->json('data.id');

        $lain = $this->actingAs($admin)->postJson('/api/adjustment', [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2027,
            'deduction' => 75000,
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->putJson('/api/adjustment/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 360000,
            'ket_proporsional' => 'Koreksi kedua',
        ])->assertOk();

        $this->assertDatabaseHas('adjustments', [
            'id' => $id,
            'proporsional' => 360000,
            'ket_proporsional' => 'Koreksi kedua',
        ]);

        $this->actingAs($admin)->putJson('/api/adjustment/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2027,
            'proporsional' => 360000,
        ])->assertStatus(422)->assertJsonValidationErrors('bulan');

        $this->actingAs($admin)->deleteJson('/api/adjustment/'.$lain)->assertNoContent();
        $this->assertDatabaseMissing('adjustments', ['id' => $lain]);
    }

    public function test_template_mengunduh_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/api/adjustment/template')->assertOk()->assertDownload();
    }

    public function test_import_adjustment_mencocokkan_nik_nama_dan_periode(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.06', 'nama' => 'Pegawai Adjustment Import']);

        $this->actingAs($admin)->post('/api/adjustment/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Adjustment Proporsional', 'Adjustment Deduction', 'Ket Proporsional', 'Ket Deduction'],
                [['TEST.33.00.06', 'Pegawai Adjustment Import', 'November', 2027, '345.000', 50000, 'Koreksi gaji', 'Potongan absen']],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('adjustments', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2027,
            'proporsional' => 345000,
            'deduction' => 50000,
            'ket_proporsional' => 'Koreksi gaji',
        ]);

        // Baris dengan periode sama diperbarui; deduction negatif berarti penambahan.
        $this->actingAs($admin)->post('/api/adjustment/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Adjustment Proporsional', 'Adjustment Deduction'],
                [['TEST.33.00.06', 'Pegawai Adjustment Import', 11, 2027, 0, -250000]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.diperbarui', 1);

        $this->assertSame(1, Adjustment::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('adjustments', [
            'employee_id' => $employee->id,
            'proporsional' => 0,
            'deduction' => -250000,
        ]);
    }

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.07', 'nama' => 'Pegawai Adjustment Cocok']);

        $this->actingAs($admin)->post('/api/adjustment/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Adjustment Proporsional'],
                [['TEST.33.00.07', 'Nama Salah', 11, 2027, 345000]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('adjustments', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_adjustment(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/adjustment')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'adjustment-uji-');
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

        return new UploadedFile($path, 'adjustment.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
