<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Skema import 7 halaman payroll dengan satu baris pegawai per berkas:
 * baris yang NIK/nama/formatnya salah harus ditandai bermasalah dan tidak
 * tersimpan, sedangkan baris valid baru ditulis saat simpan.
 */
class ImportPreviewSchemaTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function modul(): array
    {
        return [
            'master-data-pegawai' => [[
                'halaman' => '/modul/master-data-pegawai',
                'url' => '/api/master-data-pegawai/import',
                'header' => ['NIK', 'Nama', 'Gaji Pokok'],
                'baris' => ['TEST.SCHEMA.01', 'Pegawai Schema Satu', 5000000],
                'tambahan' => [],
                'hitung' => 'diperbarui',
                'tabel' => 'employee_payrolls',
                'cocok' => ['gaji_pokok' => 5000000],
                'format' => [2, 'bukan angka'],
            ]],
            'transaksi-lembur' => [[
                'halaman' => '/modul/transaksi-lembur',
                'url' => '/api/lembur/import',
                'header' => ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                'baris' => ['TEST.SCHEMA.02', 'Pegawai Schema Dua', '2031-01-06', '09:00', '15:00'],
                'tambahan' => [],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'lemburs',
                'cocok' => ['tanggal' => '2031-01-06'],
                'format' => [2, 'bukan tanggal'],
            ]],
            'transaksi-makan-lembur' => [[
                'halaman' => '/modul/transaksi-makan-lembur',
                'url' => '/api/makan-lembur/import',
                'header' => ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Jumlah'],
                'baris' => ['TEST.SCHEMA.03', 'Pegawai Schema Tiga', 'Januari', 2031, 20000],
                'tambahan' => [],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'meal_allowances',
                'cocok' => ['bulan' => 1, 'tahun' => 2031, 'jumlah' => 20000],
                'format' => [2, 'Bulan Salah'],
            ]],
            'transaksi-kehadiran' => [[
                'halaman' => '/modul/transaksi-kehadiran',
                'url' => '/api/kehadiran/import',
                'header' => ['NIK', 'Nama Karyawan', 'Jumlah Kehadiran'],
                'baris' => ['TEST.SCHEMA.04', 'Pegawai Schema Empat', 22],
                'tambahan' => ['bulan' => 1, 'tahun' => 2031],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'attendance_entries',
                'cocok' => ['bulan' => 1, 'tahun' => 2031, 'jumlah' => 22],
                'format' => [2, 99],
            ]],
            'transaksi-rapel' => [[
                'halaman' => '/modul/transaksi-rapel',
                'url' => '/api/rapel/import',
                'header' => ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Total (Rp)'],
                'baris' => ['TEST.SCHEMA.05', 'Pegawai Schema Lima', 'Januari', 2031, 311306],
                'tambahan' => [],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'rapels',
                'cocok' => ['bulan' => 1, 'tahun' => 2031, 'jumlah' => 311306],
                'format' => [4, 'bukan angka'],
            ]],
            'transaksi-adjustment' => [[
                'halaman' => '/modul/transaksi-adjustment',
                'url' => '/api/adjustment/import',
                'header' => ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Adjustment Proporsional'],
                'baris' => ['TEST.SCHEMA.06', 'Pegawai Schema Enam', 'Januari', 2031, 345000],
                'tambahan' => [],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'adjustments',
                'cocok' => ['bulan' => 1, 'tahun' => 2031, 'proporsional' => 345000],
                'format' => [4, 'bukan angka'],
            ]],
            'transaksi-tunjangan-lain-lain' => [[
                'halaman' => '/modul/transaksi-tunjangan-lain-lain',
                'url' => '/api/tunjangan-lain-lain/import',
                'header' => ['NIK', 'Nama Karyawan', 'Bulan', 'Tahun', 'Project (Rp)'],
                'baris' => ['TEST.SCHEMA.07', 'Pegawai Schema Tujuh', 'Januari', 2031, 500000],
                'tambahan' => [],
                'hitung' => 'hasil.ditambahkan',
                'tabel' => 'lain_lains',
                'cocok' => ['bulan' => 1, 'tahun' => 2031, 'project' => 500000],
                'format' => [4, 'bukan angka'],
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $modul
     */
    #[DataProvider('modul')]
    public function test_import_satu_baris(array $modul): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create(['nik' => $modul['baris'][0], 'nama' => $modul['baris'][1]]);
        $awalan = $modul['hitung'] === 'diperbarui' ? '' : 'hasil.';

        $this->actingAs($admin)
            ->get($modul['halaman'])
            ->assertOk()
            ->assertSee('id="import-preview"', false);

        // Nama salah: NIK cocok tapi nama tidak, baris ditandai bermasalah.
        $salahNama = $this->kirim($admin, $modul, $this->ubah($modul['baris'], 1, 'Nama Tidak Cocok'));

        $salahNama->assertOk()
            ->assertJsonCount(1, $awalan.'baris')
            ->assertJsonPath($awalan.'baris.0.nomor', 2)
            ->assertJsonPath($awalan.'baris.0.valid', false);

        $this->assertStringContainsString('tidak cocok', (string) $salahNama->json($awalan.'baris.0.pesan'));
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // NIK tidak terdaftar.
        $salahNik = $this->kirim($admin, $modul, $this->ubah($modul['baris'], 0, 'TEST.SCHEMA.99'));

        $salahNik->assertOk()->assertJsonPath($awalan.'baris.0.valid', false);
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // NIK kosong.
        $nikKosong = $this->kirim($admin, $modul, $this->ubah($modul['baris'], 0, ''));

        $nikKosong->assertOk()->assertJsonPath($awalan.'baris.0.valid', false);
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // Format sel salah (tanggal, bulan, jumlah, atau nominal).
        $salahFormat = $this->kirim(
            $admin,
            $modul,
            $this->ubah($modul['baris'], $modul['format'][0], $modul['format'][1]),
        );

        $salahFormat->assertOk()->assertJsonPath($awalan.'baris.0.valid', false);
        $this->assertNotSame('', (string) $salahFormat->json($awalan.'baris.0.pesan'));
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // Satu baris valid: tabel verifikasi lengkap, database belum berubah.
        $pratinjau = $this->kirim($admin, $modul, $modul['baris']);

        $pratinjau->assertOk()
            ->assertJsonCount(1, $awalan.'baris')
            ->assertJsonPath($awalan.'baris.0.nomor', 2)
            ->assertJsonPath($awalan.'baris.0.valid', true)
            ->assertJsonPath($awalan.'baris.0.nilai.0', $modul['baris'][0])
            ->assertJsonPath($awalan.'baris.0.nilai.1', $modul['baris'][1]);

        $this->assertSame($modul['header'], $pratinjau->json($awalan.'kolom'));
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // Simpan file yang sama: baris valid ditulis.
        $simpan = $this->kirim($admin, $modul, $modul['baris'], false);

        $simpan->assertOk()->assertJsonPath($modul['hitung'], 1);
        $this->assertDatabaseHas($modul['tabel'], ['employee_id' => $employee->id] + $modul['cocok']);
    }

    public function test_berkas_tanpa_kolom_wajib_ditolak(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan'],
                [['TEST.SCHEMA.08', 'Pegawai Schema Delapan']],
            ),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    /**
     * @param  array<string, mixed>  $modul
     * @param  array<int, mixed>  $baris
     */
    private function kirim(User $admin, array $modul, array $baris, bool $preview = true): TestResponse
    {
        $data = $modul['tambahan'];
        $data['file'] = $this->xlsx($modul['header'], [$baris]);

        if ($preview) {
            $data['preview'] = 1;
        }

        return $this->actingAs($admin)->post($modul['url'], $data, ['Accept' => 'application/json']);
    }

    /**
     * @param  array<int, mixed>  $baris
     * @return array<int, mixed>
     */
    private function ubah(array $baris, int $index, mixed $nilai): array
    {
        $baris[$index] = $nilai;

        return $baris;
    }

    private function xlsx(array $headers, array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'import-skema-');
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

        return new UploadedFile($path, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
