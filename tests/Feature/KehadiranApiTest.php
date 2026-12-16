<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class KehadiranApiTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_halaman_menyertakan_data_awal_sesuai_periode_dan_hanya_pegawai_aktif(): void
    {
        $admin = $this->admin();
        $aktif = Employee::create([
            'nik' => 'TEST.31.00.01',
            'nama' => 'Pegawai Kehadiran Aktif',
            'jabatan' => 'Operator',
        ]);
        $nonaktif = Employee::create([
            'nik' => 'TEST.31.00.02',
            'nama' => 'Pegawai Kehadiran Nonaktif',
            'status_pegawai' => Employee::STATUS_TIDAK_AKTIF,
        ]);
        AttendanceEntry::create([
            'employee_id' => $aktif->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 21,
        ]);

        $this->actingAs($admin)
            ->get('/modul/transaksi-kehadiran?bulan=11&tahun=2026')
            ->assertOk()
            ->assertSee('id="kehadiran-awal"', false)
            ->assertSee('PEGAWAI KEHADIRAN AKTIF')
            ->assertSee('PEGAWAI KEHADIRAN NONAKTIF')
            ->assertSee('"jumlah":21', false);

        // Karyawan aktif masuk tabel, karyawan nonaktif hanya ada di pilihan Tambah Manual.
        $res = $this->actingAs($admin)
            ->getJson('/api/kehadiran?bulan=11&tahun=2026')
            ->assertOk()
            ->json();

        $this->assertContains($aktif->id, array_column($res['data'], 'employee_id'));
        $this->assertNotContains($nonaktif->id, array_column($res['data'], 'employee_id'));
        $this->assertContains($nonaktif->id, array_column($res['nonaktif'], 'id'));
    }

    public function test_kelola_kehadiran_terpisah_per_bulan_dan_menolak_duplikat(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.31.00.03', 'nama' => 'Pegawai Kehadiran Crud']);

        $id = $this->actingAs($admin)->postJson('/api/kehadiran', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('attendance_entries', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 20,
        ]);

        // Bulan lain tidak terpengaruh oleh data bulan November.
        $desember = $this->actingAs($admin)
            ->getJson('/api/kehadiran?bulan=12&tahun=2026')
            ->assertOk()
            ->json();

        $barisDesember = collect($desember['data'])->firstWhere('employee_id', $employee->id);

        $this->assertNull($barisDesember['entry_id']);
        $this->assertSame(0, $barisDesember['jumlah']);

        $this->actingAs($admin)->postJson('/api/kehadiran', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 22,
        ])->assertStatus(422)->assertJsonValidationErrors('bulan');

        $this->actingAs($admin)->putJson('/api/kehadiran/'.$id, [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 22,
        ])->assertOk()->assertJsonPath('data.jumlah', 22);

        $this->assertDatabaseHas('attendance_entries', ['id' => $id, 'jumlah' => 22]);

        $this->actingAs($admin)->deleteJson('/api/kehadiran/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('attendance_entries', ['id' => $id]);
    }

    public function test_karyawan_nonaktif_bisa_ditambahkan_manual(): void
    {
        $admin = $this->admin();
        $nonaktif = Employee::create([
            'nik' => 'TEST.31.00.04',
            'nama' => 'Pegawai Tambah Manual',
            'status_pegawai' => Employee::STATUS_TIDAK_AKTIF,
        ]);

        $id = $this->actingAs($admin)->postJson('/api/kehadiran', [
            'employee_id' => $nonaktif->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 15,
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)
            ->getJson('/api/kehadiran?bulan=11&tahun=2026')
            ->assertOk()
            ->assertJsonFragment(['employee_id' => $nonaktif->id, 'jumlah' => 15, 'aktif' => false]);

        // Setelah masuk periode, pegawai ini tidak lagi ditawarkan di Tambah Manual.
        $res = $this->actingAs($admin)
            ->getJson('/api/kehadiran?bulan=11&tahun=2026')
            ->assertOk()
            ->json();

        $this->assertNotContains($nonaktif->id, array_column($res['nonaktif'], 'id'));

        $this->actingAs($admin)->deleteJson('/api/kehadiran/'.$id)->assertNoContent();
    }

    public function test_template_mengunduh_data_tabel_sebagai_xlsx(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/api/kehadiran/template?bulan=11&tahun=2026')
            ->assertOk()
            ->assertDownload('kehadiran-2026-11.xlsx');
    }

    public function test_import_kehadiran_mencocokkan_nik_nama_dan_mengikuti_periode_terpilih(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.31.00.05', 'nama' => 'Pegawai Kehadiran Import']);

        $this->actingAs($admin)->post('/api/kehadiran/import', [
            'bulan' => 11,
            'tahun' => 2026,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Jumlah Kehadiran'],
                [['TEST.31.00.05', 'Pegawai Kehadiran Import', 18]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        $this->assertDatabaseHas('attendance_entries', [
            'employee_id' => $employee->id,
            'bulan' => 11,
            'tahun' => 2026,
            'jumlah' => 18,
        ]);

        $this->actingAs($admin)->post('/api/kehadiran/import', [
            'bulan' => 12,
            'tahun' => 2026,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Jumlah Kehadiran'],
                [['TEST.31.00.05', 'Pegawai Kehadiran Import', 19]],
            ),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('hasil.ditambahkan', 1);

        // Periode lain tidak menimpa data bulan sebelumnya.
        $this->assertSame(1, AttendanceEntry::query()
            ->where('employee_id', $employee->id)
            ->where('bulan', 11)
            ->where('jumlah', 18)
            ->count());
        $this->assertSame(1, AttendanceEntry::query()
            ->where('employee_id', $employee->id)
            ->where('bulan', 12)
            ->where('jumlah', 19)
            ->count());
    }

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.31.00.06', 'nama' => 'Pegawai Kehadiran Cocok']);

        $this->actingAs($admin)->post('/api/kehadiran/import', [
            'preview' => 1,
            'bulan' => 11,
            'tahun' => 2026,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Jumlah Kehadiran'],
                [['TEST.31.00.06', 'Nama Salah', 10]],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('attendance_entries', ['employee_id' => $employee->id]);
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_kehadiran(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/kehadiran')->assertForbidden();
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'kehadiran-uji-');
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

        return new UploadedFile($path, 'kehadiran.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
