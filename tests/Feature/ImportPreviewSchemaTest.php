<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Skema import 7 halaman payroll dengan satu baris pegawai per berkas:
 * pratinjau mencocokkan NIK dan nama tanpa menyimpan, baris yang tidak cocok
 * ditandai bermasalah, dan simpan hanya menulis baris valid.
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
        $cocok = ['employee_id' => $employee->id] + $modul['cocok'];

        $this->actingAs($admin)
            ->get($modul['halaman'])
            ->assertOk()
            ->assertSee('id="import-preview"', false);

        // Satu baris dengan nama salah: pratinjau menandai baris bermasalah
        // dan tidak menulis apa pun.
        $salah = $modul['baris'];
        $salah[1] = 'Nama Tidak Cocok';

        $pratinjauSalah = $this->actingAs($admin)->post($modul['url'], $modul['tambahan'] + [
            'preview' => 1,
            'file' => $this->xlsx($modul['header'], [$salah]),
        ], ['Accept' => 'application/json']);

        $pratinjauSalah->assertOk()
            ->assertJsonCount(1, $awalan.'baris')
            ->assertJsonPath($awalan.'baris.0.nomor', 2)
            ->assertJsonPath($awalan.'baris.0.valid', false);

        $this->assertStringContainsString('tidak cocok', (string) $pratinjauSalah->json($awalan.'baris.0.pesan'));
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // Satu baris valid: tabel verifikasi lengkap, database belum berubah.
        $pratinjauValid = $this->actingAs($admin)->post($modul['url'], $modul['tambahan'] + [
            'preview' => 1,
            'file' => $this->xlsx($modul['header'], [$modul['baris']]),
        ], ['Accept' => 'application/json']);

        $pratinjauValid->assertOk()
            ->assertJsonCount(1, $awalan.'baris')
            ->assertJsonPath($awalan.'baris.0.nomor', 2)
            ->assertJsonPath($awalan.'baris.0.valid', true)
            ->assertJsonPath($awalan.'baris.0.nilai.0', $modul['baris'][0])
            ->assertJsonPath($awalan.'baris.0.nilai.1', $modul['baris'][1]);

        $this->assertSame($modul['header'], $pratinjauValid->json($awalan.'kolom'));
        $this->assertDatabaseMissing($modul['tabel'], ['employee_id' => $employee->id]);

        // Simpan file yang sama: baris valid ditulis.
        $this->actingAs($admin)->post($modul['url'], $modul['tambahan'] + [
            'file' => $this->xlsx($modul['header'], [$modul['baris']]),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath($modul['hitung'], 1);

        $this->assertDatabaseHas($modul['tabel'], $cocok);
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
