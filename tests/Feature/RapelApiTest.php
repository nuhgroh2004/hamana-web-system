<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Rapel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class RapelApiTest extends TestCase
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
            'nik' => 'TEST.32.00.01',
            'nama' => 'Pegawai Rapel Awal',
            'jabatan' => 'Operator',
        ]);
        Rapel::create([
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 311306,
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-rapel')
            ->assertOk()
            ->assertSee('id="rapel-awal"', false)
            ->assertSee('PEGAWAI RAPEL AWAL')
            ->assertSee('311306');
    }

    public function test_kelola_rapel_dan_menolak_periode_ganda(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.32.00.02', 'nama' => 'Pegawai Rapel Crud']);

        $id = $this->actingAs($admin)->postJson('/api/rapel', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 311306,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('rapels', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 311306,
        ]);

        $this->actingAs($admin)->postJson('/api/rapel', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 250000,
        ])->assertStatus(422)->assertJsonValidationErrors('bulan');

        $this->actingAs($admin)->putJson('/api/rapel/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2026,
            'jumlah' => 250000,
        ])->assertOk();

        $this->assertDatabaseHas('rapels', [
            'id' => $id,
            'bulan' => 12,
            'jumlah' => 250000,
        ]);

        $this->actingAs($admin)->deleteJson('/api/rapel/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('rapels', ['id' => $id]);
    }

    public function test_export_dan_template_mengunduh_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/api/rapel/export')->assertOk()->assertDownload();
        $this->actingAs($admin)->get('/api/rapel/template')->assertOk()->assertDownload();
    }

    public function test_import_rapel_mencocokkan_nik_nama_dan_periode(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.32.00.03', 'nama' => 'Pegawai Rapel Import']);

        $this->actingAs($admin)->post('/api/rapel/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Total (Rp)'],
                [['TEST.32.00.03', 'Pegawai Rapel Import', 'November', 2026, 311306]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('rapels', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 311306,
        ]);

        // Baris dengan periode yang sama diperbarui, bukan digandakan.
        $this->actingAs($admin)->post('/api/rapel/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Total (Rp)'],
                [['TEST.32.00.03', 'Pegawai Rapel Import', 11, 2026, '311.306']],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.diperbarui', 1);

        $this->assertSame(1, Rapel::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('rapels', [
            'employee_id' => $employee->id,
            'jumlah' => 311306,
        ]);
    }

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.32.00.04', 'nama' => 'Pegawai Rapel Cocok']);

        $this->actingAs($admin)->post('/api/rapel/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Total (Rp)'],
                [['TEST.32.00.04', 'Nama Salah', 11, 2026, 311306]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('rapels', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_rapel(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/rapel')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'rapel-uji-');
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

        return new UploadedFile($path, 'rapel.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
