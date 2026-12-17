<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\Holiday;
use App\Models\Lembur;
use App\Models\User;
use App\Services\Payroll\ExportLemburService;
use App\Services\Payroll\GetRekapLemburService;
use App\Support\LemburCalculator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\SheetWithMergeCellsInterface;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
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

        // Tanggal format DD/MM/YYYY (hari lebih kecil dari 13 tetap hari).
        $this->assertSame('2026-10-16', LemburCalculator::parseTanggal('16/10/2026'));
        $this->assertSame('2026-10-05', LemburCalculator::parseTanggal('05/10/2026'));
        $this->assertNull(LemburCalculator::parseTanggal('31/02/2026'));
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
            ->assertSee('id="import-preview"', false)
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

        $this->actingAs($admin)
            ->get('/api/lembur/export?dari=2026-12-01&sampai=2026-12-31')
            ->assertOk()
            ->assertDownload();

        // Rentang tanggal wajib; export tanpa periode ditolak.
        $this->actingAs($admin)
            ->getJson('/api/lembur/export')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dari', 'sampai']);

        $this->actingAs($admin)->get('/api/lembur/template')->assertOk()->assertDownload();
    }

    public function test_import_lembur_mencocokkan_nik_nama_dan_menimpa_tanggal_sama(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.04', 'nama' => 'Pegawai Lembur Import']);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                [['TEST.33.00.04', 'Pegawai Lembur Import', '12/12/2026', '09:00', '15:00']],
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

    public function test_pratinjau_import_menandai_baris_yang_nama_atau_niknya_tidak_cocok(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.05', 'nama' => 'Pegawai Lembur Cocok']);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                [['TEST.33.00.05', 'Nama Salah', '2026-12-12', '09:00', '15:00']],
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.baris.0.valid', false);

        $this->assertDatabaseMissing('lemburs', ['employee_id' => $employee->id]);
    }

    public function test_import_lembur_menyimpan_baris_valid_dan_melewati_baris_bermasalah(): void
    {
        $admin = $this->admin();
        $employee = Employee::create(['nik' => 'TEST.33.00.05', 'nama' => 'Pegawai Lembur Cocok']);

        $baris = [
            ['TEST.33.00.05', 'Pegawai Lembur Cocok', '2026-12-12', '09:00', '15:00'],
            ['TEST.33.00.05', 'Nama Salah', '2026-12-13', '09:00', '15:00'],
        ];

        $this->actingAs($admin)->post('/api/lembur/import', [
            'preview' => 1,
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                $baris,
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.kolom.0', 'NIK')
            ->assertJsonPath('hasil.baris.0.nomor', 2)
            ->assertJsonPath('hasil.baris.0.nilai.0', 'TEST.33.00.05')
            ->assertJsonPath('hasil.baris.0.valid', true)
            ->assertJsonPath('hasil.baris.1.valid', false);

        // Pratinjau tidak menulis apa pun.
        $this->assertDatabaseMissing('lemburs', ['employee_id' => $employee->id]);

        $this->actingAs($admin)->post('/api/lembur/import', [
            'file' => $this->xlsx(
                ['NIK', 'Nama Karyawan', 'Tanggal', 'Jam Masuk', 'Jam Pulang'],
                $baris,
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('hasil.ditambahkan', 1);

        // Hanya baris valid yang tersimpan.
        $this->assertSame(1, Lembur::query()->where('employee_id', $employee->id)->count());
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_mengelola_lembur(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/lembur')->assertForbidden();
    }

    public function test_export_rekap_rupiah_berisi_detail_dan_total_per_karyawan(): void
    {
        $employee = Employee::create(['nik' => 'TEST.33.00.06', 'nama' => 'Pegawai Lembur Rekap']);
        EmployeePayroll::create(['employee_id' => $employee->id, 'gaji_pokok' => 6182000]);
        Lembur::create([
            'employee_id' => $employee->id,
            'tanggal' => '2031-03-15',
            'jam_masuk' => '08:00',
            'jam_keluar' => '18:00',
            'tipe' => 'H',
            'jam_kerja' => 9,
            'overtime' => 9,
            'normal' => 0,
            'cal_satulima' => 0,
            'cal_dua' => 8,
            'cal_tiga' => 1,
            'cal_empat' => 0,
            'overtime_total' => 19,
        ]);

        $path = app(ExportLemburService::class)->handle('2031-03-01', '2031-03-31');

        $readerOptions = new ReaderOptions;
        $readerOptions->SHOULD_LOAD_MERGE_CELLS = true;
        $readerOptions->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($readerOptions);
        $reader->open($path);
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }

            $this->assertInstanceOf(SheetWithMergeCellsInterface::class, $sheet);
            $this->assertContains('A1:H1', $sheet->getMergeCells());
            $this->assertContains('A2:H2', $sheet->getMergeCells());
            $this->assertContains('A6:G6', $sheet->getMergeCells());
            $this->assertContains('A7:G7', $sheet->getMergeCells());

            break;
        }

        $reader->close();
        @unlink($path);

        $this->assertSame('DETAIL UPAH LEMBUR KARYAWAN', $rows[0][0]);
        $this->assertSame('Periode: 01/03/2031 - 31/03/2031', $rows[1][0]);
        $this->assertSame(
            ['No.', 'Detail Karyawan', 'Tanggal', 'Tipe', 'Mulai', 'Selesai', 'Upah Rp', 'Overtime Rp'],
            $rows[3],
        );

        $this->assertSame('TEST.33.00.06 - PEGAWAI LEMBUR REKAP', $rows[4][1]);
        $this->assertSame('15/03/2031', $rows[4][2]);
        $this->assertSame('Holiday', $rows[4][3]);
        $this->assertEqualsWithDelta(6182000 / 173, $rows[4][6], 0.01);
        $this->assertEqualsWithDelta(6182000 * 19 / 173, $rows[4][7], 0.01);

        $this->assertSame('Total Overtime - TEST.33.00.06 PEGAWAI LEMBUR REKAP', $rows[5][0]);
        $this->assertSame(678948.0, (float) $rows[5][7]);
        $this->assertSame('TOTAL OVERTIME SELURUH KARYAWAN', $rows[6][0]);
        $this->assertSame(678948.0, (float) $rows[6][7]);

        // Angka di halaman rekap harus sama dengan berkas export di atas.
        $rekap = app(GetRekapLemburService::class)->handle('2031-03-01', '2031-03-31');

        $this->assertSame('2031-03-01', $rekap['dari']);
        $this->assertCount(1, $rekap['grup']);
        $this->assertSame('TEST.33.00.06 - PEGAWAI LEMBUR REKAP', $rekap['grup'][0]['detail']);
        $this->assertEqualsWithDelta(678948.0, $rekap['grup'][0]['rows'][0]['overtime'], 1);
        $this->assertSame(678948.0, $rekap['grup'][0]['subtotal']);
        $this->assertSame(678948.0, $rekap['total']);
    }

    public function test_halaman_rekap_lembur_memakai_periode_16_sampai_15_dan_menerima_query(): void
    {
        $this->travelTo('2031-03-20');

        $this->actingAs($this->admin())
            ->get('/modul/laporan-rekap-lembur')
            ->assertOk()
            ->assertSee('id="payroll-laporan-rekap-lembur"', false)
            ->assertSee('value="2031-02-16"', false)
            ->assertSee('value="2031-03-15"', false);

        $this->actingAs($this->admin())
            ->get('/modul/laporan-rekap-lembur?dari=2031-03-01&sampai=2031-03-31')
            ->assertOk()
            ->assertSee('value="2031-03-01"', false)
            ->assertSee('value="2031-03-31"', false);

        $this->travelBack();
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
