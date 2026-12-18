<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\EmployeeProfile;
use App\Models\GolonganBpjs;
use App\Models\PayrollRun;
use App\Models\PengaturanBpjsKesehatan;
use App\Models\PengaturanBpjsTk;
use App\Models\User;
use App\Services\Payroll\GetLaporanPayrollService;
use Database\Seeders\PayrollNovember2026SnapshotSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LaporanPayrollTest extends TestCase
{
    use DatabaseTransactions;

    public function test_laporan_payroll_memakai_snapshot_dan_filter_periode(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = $this->buatPegawai();
        $this->generatePayroll($admin);

        $url = '/api/laporan-payroll/master?bulan=6&tahun=2001';

        $this->actingAs($admin)->getJson($url)
            ->assertOk()
            ->assertJsonPath('generated', true)
            ->assertJsonPath('bulan', 6)
            ->assertJsonPath('tahun', 2001);

        $awal = $this->getJson($url)->assertOk();
        $baris = collect($awal->json('rows'))->firstWhere('nik', 'TEST.LAPORAN.01');
        $this->assertNotNull($baris);
        $this->assertSame(1000000.0, (float) $baris['basic_salary']);
        $this->assertSame('2000-01-01', $baris['tgl_masuk']);
        $this->assertSame('D', $baris['group']);
        $this->assertSame('TK/0', $baris['status_kawin']);
        $this->assertSame('09.123.456.7-001.000', $baris['npwp']);
        $this->assertSame('TK/1', $baris['status_pajak']);
        $this->assertSame(1175000.0, (float) $baris['fixed_salary']);
        $this->assertSame(3525.0, (float) $baris['others_jkm']);
        $this->assertSame(40000.0, (float) $baris['others_bpjs']);
        $this->assertSame(80957.5, (float) $baris['ded_jht_total']);

        // Master diubah setelah payroll disimpan: laporan tetap memakai snapshot.
        EmployeePayroll::query()->where('employee_id', $employee->id)->update(['gaji_pokok' => 10000000]);
        EmployeeProfile::query()->where('employee_id', $employee->id)->update([
            'rekening_mandiri' => '9999999999',
            'tanggal_gabung' => '1999-01-01',
        ]);

        $lagi = collect($this->getJson($url)->assertOk()->json('rows'))->firstWhere('nik', 'TEST.LAPORAN.01');
        $this->assertSame(1000000.0, (float) $lagi['basic_salary']);
        $this->assertSame('2000-01-01', $lagi['tgl_masuk']);

        $finance = collect(
            $this->getJson('/api/laporan-payroll/finance-staff?bulan=6&tahun=2001')->assertOk()->json('rows')
        )->firstWhere('nik', 'TEST.LAPORAN.01');
        $this->assertSame('1234567890', $finance['norek']);
        $this->assertSame(1131500.0, (float) $finance['thp']);

        $this->get('/modul/laporan-master?bulan=6&tahun=2001')
            ->assertOk()
            ->assertSee('"generated":true', false)
            ->assertSee('"basic_salary":1000000', false)
            ->assertSee('"npwp":"09.123.456.7-001.000"', false);

        $kosong = $this->getJson('/api/laporan-payroll/master?bulan=7&tahun=2001')->assertOk();
        $this->assertFalse($kosong->json('generated'));
        $this->assertSame([], $kosong->json('rows'));

        $this->getJson('/api/laporan-payroll/master?bulan=13&tahun=2001')->assertUnprocessable();
        $this->getJson('/api/laporan-payroll/asing?bulan=6&tahun=2001')->assertNotFound();
    }

    public function test_snapshot_seeder_november_2026(): void
    {
        $this->seed(PayrollNovember2026SnapshotSeeder::class);

        $master = collect(app(GetLaporanPayrollService::class)->handle('master', 11, 2026)['rows']);
        $this->assertCount(94, $master);
        $this->assertSame('D', $master->firstWhere('nik', '0623.11.01.06')['group']);
        $this->assertSame('TK/0', $master->firstWhere('nik', '0623.11.01.06')['status_kawin']);
        $this->assertSame(8780412, $master->firstWhere('nik', '0316.03.01.06')['gross_salary']);
        $this->assertSame(0, $master->firstWhere('nik', '1126.32.01.05')['gross_salary']);

        $bod = collect(app(GetLaporanPayrollService::class)->handle('bod', 11, 2026)['rows']);
        $finance = collect(app(GetLaporanPayrollService::class)->handle('finance-staff', 11, 2026)['rows']);
        $this->assertCount(94, $bod);
        $this->assertCount(94, $finance);
        $this->assertSame($master->pluck('nama', 'nik')->all(), $bod->pluck('nama', 'nik')->all());
        $this->assertSame($master->pluck('group', 'nik')->all(), $bod->pluck('group', 'nik')->all());
        $this->assertSame($master->pluck('nama', 'nik')->all(), $finance->pluck('nama', 'nik')->all());
        $this->assertEquals($master->pluck('take_home_pay', 'nik')->all(), $finance->pluck('thp', 'nik')->all());
        $this->assertSame('', $finance->firstWhere('nik', '1226.42.01.06')['norek']);
    }

    public function test_laporan_bod_mengikuti_bahasa_akun(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'language' => 'JP',
        ]);
        $this->buatPegawai();
        $this->generatePayroll($admin);

        $baris = collect(
            $this->getJson('/api/laporan-payroll/bod?bulan=6&tahun=2001')->assertOk()->json('rows')
        )->firstWhere('nik', 'TEST.LAPORAN.01');

        $this->assertSame('未婚', $baris['status_kawin']);
        $this->assertSame('財務', $baris['departemen']);
        $this->assertSame('D', $baris['group']);

        $this->get('/modul/laporan-bod?bulan=6&tahun=2001')
            ->assertOk()
            ->assertSee('"language":"JP"', false)
            ->assertSee('婚姻状況');
    }

    private function buatPegawai(): Employee
    {
        $employee = Employee::create([
            'nik' => 'TEST.LAPORAN.01',
            'nama' => 'Pegawai Laporan',
            'jabatan' => 'Officer',
            'tingkat' => 'II',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Finance',
            'status_nikah' => 'single',
            'jumlah_anak' => 1,
            'tanggal_gabung' => '2000-01-01',
            'npwp' => '09.123.456.7-001.000',
            'code_status_pajak' => 'TK/1',
            'code_grup_pajak' => 'D',
            'code_grup_status_nikah' => 'TK/0',
            'rekening_mandiri' => '1234567890',
        ]);
        EmployeePayroll::create([
            'employee_id' => $employee->id,
            'gaji_pokok' => 1000000,
            'tunjangan_profesional' => 100000,
            'tunjangan_jabatan' => 50000,
            'tunjangan_external' => 25000,
            'golongan_bpjs' => 'FULL',
        ]);
        GolonganBpjs::create([
            'kode' => 'FULL',
            'nama' => 'Seluruh Komponen',
            'jkk' => true,
            'jkm' => true,
            'jht' => true,
            'jp' => true,
            'reg' => true,
        ]);
        PengaturanBpjsTk::create([
            'jkk' => 0.89,
            'jkm_c' => 0.3,
            'jht_c' => 3.7,
            'jht_e' => 2,
            'jp_c' => 2,
            'jp_e' => 1,
            'batas_upah' => 1000000,
            'bulan_mulai' => 1,
            'tahun_mulai' => 2000,
        ]);
        PengaturanBpjsKesehatan::create([
            'reguler_c' => 4,
            'reguler_e' => 1,
            'dependent_1' => 1,
            'dependent_2' => 1,
            'dependent_3' => 1,
            'batas_upah' => 1000000,
            'bulan_mulai' => 1,
            'tahun_mulai' => 2000,
        ]);
        AttendanceEntry::create([
            'employee_id' => $employee->id,
            'bulan' => 6,
            'tahun' => 2001,
            'jumlah' => 20,
        ]);

        return $employee;
    }

    private function generatePayroll(User $admin): PayrollRun
    {
        $this->actingAs($admin)->postJson('/api/generate-payroll/preview', [
            'dari' => '2001-05-16',
            'sampai' => '2001-06-15',
        ])->assertCreated();

        $run = PayrollRun::query()->where('bulan', 6)->where('tahun', 2001)->firstOrFail();
        $this->postJson('/api/generate-payroll/'.$run->id.'/save')->assertOk();

        return $run;
    }
}
