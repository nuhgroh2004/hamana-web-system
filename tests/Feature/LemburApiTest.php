<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Lembur;
use App\Models\User;
use App\Support\LemburCalculator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class LemburApiTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_perhitungan_lembur_mengikuti_aturan_payroll(): void
    {
        // Hari kerja 08:00-17:00: 8 jam kerja, tanpa lembur.
        $this->assertSame(8.0, LemburCalculator::hitung('08:00', '17:00', 'WD')['jam_kerja']);
        $this->assertSame(0.0, LemburCalculator::hitung('08:00', '17:00', 'WD')['overtime_total']);

        // Hari kerja 08:00-20:00: 3 jam lembur (1 x 1,5 + 2 x 2).
        $this->assertSame(5.5, LemburCalculator::hitung('08:00', '20:00', 'WD')['overtime_total']);

        // Hari libur 09:00-15:00: 5 jam kerja dihitung lembur 2x.
        $hasil = LemburCalculator::hitung('09:00', '15:00', 'H');
        $this->assertSame(5.0, $hasil['overtime']);
        $this->assertSame(10.0, $hasil['overtime_total']);

        // Lembur melewati tengah malam 22:00-06:00.
        $this->assertSame(6.0, LemburCalculator::hitung('22:00', '06:00', 'WD')['jam_kerja']);
    }

    public function test_halaman_menyertakan_data_awal_dan_pilihan_pegawai(): void
    {
        $admin = $this->admin();
        $employee = Employee::create([
            'nik' => 'TEST.33.00.01',
            'nama' => 'Pegawai Lembur Awal',
            'jabatan' => 'Operator',
        ]);
        Lembur::create([
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-10',
            'jam_masuk' => '08:00',
            'jam_keluar' => '20:00',
            'tipe' => 'WD',
            'jam_kerja' => 11,
            'overtime' => 3,
            'normal' => 8,
            'cal_satulima' => 1,
            'cal_dua' => 2,
            'cal_tiga' => 0,
            'cal_empat' => 0,
            'overtime_total' => 5.5,
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-lembur')
            ->assertOk()
            ->assertSee('id="lembur-awal"', false)
            ->assertSee('PEGAWAI LEMBUR AWAL')
            ->assertSee('"overtime_total":5.5', false);
    }

    public function test_kelola_lembur_dan_menolak_tanggal_ganda(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.02', 'nama' => 'Pegawai Lembur Crud']);

        $id = $this->actingAs($admin)->postJson('/api/lembur', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-11',
            'jam_masuk' => '08:00',
            'jam_keluar' => '20:00',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('lemburs', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-11',
            'tipe' => 'WD',
            'overtime_total' => 5.5,
        ]);

        $this->actingAs($admin)->postJson('/api/lembur', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-11',
            'jam_masuk' => '08:00',
            'jam_keluar' => '17:00',
        ])->assertStatus(422)->assertJsonValidationErrors('tanggal');

        // Tanggal Minggu dihitung sebagai hari libur.
        $this->actingAs($admin)->putJson('/api/lembur/'.$id, [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-13',
            'jam_masuk' => '09:00',
            'jam_keluar' => '15:00',
        ])->assertOk();

        $this->assertDatabaseHas('lemburs', [
            'id' => $id,
            'tanggal' => '2026-12-13',
            'tipe' => 'H',
            'overtime_total' => 10,
        ]);

        $this->actingAs($admin)->deleteJson('/api/lembur/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('lemburs', ['id' => $id]);
    }

    public function test_tanggal_libur_nasional_dihitung_hari_libur(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.03', 'nama' => 'Pegawai Lembur Libur']);

        Holiday::create(['tanggal' => '2026-12-14', 'nama' => 'Libur Uji']);

        $this->actingAs($admin)->postJson('/api/lembur', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-14',
            'jam_masuk' => '09:00',
            'jam_keluar' => '15:00',
        ])->assertCreated();

        $this->assertDatabaseHas('lemburs', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-14',
            'tipe' => 'H',
            'overtime_total' => 10,
        ]);
    }

    public function test_export_dan_template_mengunduh_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/api/lembur/export')->assertOk()->assertDownload();
        $this->actingAs($admin)->get('/api/lembur/template')->assertOk()->assertDownload();
    }

    public function test_import_lembur_mencocokkan_nik_nama_dan_menimpa_tanggal_sama(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.04', 'nama' => 'Pegawai Lembur Import']);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                [['TEST.33.00.04', 'Pegawai Lembur Import', '2026-12-12', '09:00', '15:00']],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('lemburs', [
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-12',
            'tipe' => 'H',
            'overtime_total' => 10,
        ]);

        // Karyawan dan tanggal sama diperbarui, bukan digandakan.
        $this->actingAs($admin)->post('/api/lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                [['TEST.33.00.04', 'Pegawai Lembur Import', '2026-12-12', '08:00', '17:00']],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.diperbarui', 1);

        $this->assertSame(1, Lembur::query()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseHas('lemburs', [
            'employee_id' => $employee->id,
            'jam_masuk' => '08:00',
            'overtime_total' => 16,
        ]);
    }

    public function test_import_menolak_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.05', 'nama' => 'Pegawai Lembur Cocok']);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                [['TEST.33.00.05', 'Nama Salah', '2026-12-12', '09:00', '15:00']],
            ),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseMissing('lemburs', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_lembur(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/lembur')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lembur-uji-');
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

        return new UploadedFile($path, 'lembur.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
