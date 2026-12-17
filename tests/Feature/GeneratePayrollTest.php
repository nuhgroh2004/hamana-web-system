<?php

namespace Tests\Feature;

use App\Models\Adjustment;
use App\Models\AttendanceEntry;
use App\Models\Employee;
use App\Models\EmployeePayroll;
use App\Models\EmployeeProfile;
use App\Models\GolonganBpjs;
use App\Models\LainLain;
use App\Models\Lembur;
use App\Models\MealAllowance;
use App\Models\PayrollRun;
use App\Models\PengaturanBpjsKesehatan;
use App\Models\PengaturanBpjsTk;
use App\Models\Rapel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GeneratePayrollTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payroll_preview_persists_snapshot_and_generates_matching_pdf_slip(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employee = Employee::create([
            'nik' => 'TEST.PAYROLL.01',
            'nama' => 'Pegawai Payroll',
            'jabatan' => 'Officer',
            'tingkat' => 'II',
        ]);
        EmployeeProfile::create([
            'employee_id' => $employee->id,
            'departemen' => 'Finance',
            'no_hp_1' => '08123456789',
            'status_nikah' => 'single',
            'jumlah_anak' => 2,
            'tanggal_gabung' => '2020-01-01',
        ]);
        EmployeePayroll::create([
            'employee_id' => $employee->id,
            'gaji_pokok' => 1000000,
            'tunjangan_profesional' => 100000,
            'tunjangan_jabatan' => 50000,
            'tunjangan_external' => 25000,
            'add_job' => 30000,
            'transport_per_hari' => 10000,
            'makan_per_hari' => 15000,
            'performance' => 40000,
            'simpanan_koperasi' => 5000,
            'golongan_bpjs' => 'FULL',
            'dependent_1' => 'Anak Satu',
            'dependent_1_aktif' => true,
            'dependent_2' => 'Anak Dua',
            'dependent_2_aktif' => true,
            'dependent_3' => 'Anak Tiga',
            'dependent_3_aktif' => false,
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
            'tahun_mulai' => 2026,
        ]);
        PengaturanBpjsKesehatan::create([
            'reguler_c' => 4,
            'reguler_e' => 1,
            'dependent_1' => 1,
            'dependent_2' => 1,
            'dependent_3' => 1,
            'batas_upah' => 1000000,
            'bulan_mulai' => 1,
            'tahun_mulai' => 2026,
        ]);
        AttendanceEntry::create(['employee_id' => $employee->id, 'bulan' => 12, 'tahun' => 2026, 'jumlah' => 20]);
        MealAllowance::create(['employee_id' => $employee->id, 'bulan' => 12, 'tahun' => 2026, 'jumlah' => 18]);
        Lembur::create([
            'employee_id' => $employee->id,
            'tanggal' => '2026-12-01',
            'jam_masuk' => '17:00',
            'jam_keluar' => '22:00',
            'tipe' => 'WD',
            'overtime_total' => 5,
        ]);
        Rapel::create(['employee_id' => $employee->id, 'bulan' => 12, 'tahun' => 2026, 'jumlah' => 1000]);
        Adjustment::create([
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2026,
            'proporsional' => 10000,
            'deduction' => -1000,
        ]);
        LainLain::create([
            'employee_id' => $employee->id,
            'bulan' => 12,
            'tahun' => 2026,
            'thr' => 2000,
            'bonus' => 3000,
            'project' => 4000,
            'kompensasi' => 5000,
            'others' => 6000,
        ]);

        $preview = $this->actingAs($admin)->postJson('/api/generate-payroll/preview', [
            'dari' => '2026-11-16',
            'sampai' => '2026-12-15',
        ])->assertCreated();
        $run = PayrollRun::query()->with('items')->firstOrFail();
        $item = $run->items->sole();

        $this->assertSame(12, $run->bulan);
        $this->assertSame(2026, $run->tahun);
        $this->assertSame(1185000.0, (float) $item->fixed_salary);
        $this->assertSame(573960.0, (float) $item->variable_allowances);
        $this->assertSame(117457.5, (float) $item->benefits);
        $this->assertSame(1897417.5, (float) $item->gross_salary);
        $this->assertSame(184957.5, (float) $item->total_deduction);
        $this->assertSame(1712460.0, (float) $item->net_salary);
        $this->assertSame('Anak Satu', $item->dependent_labels[1]);
        $this->assertSame(10000.0, (float) $item->dependent_1);
        $this->assertSame(10000.0, (float) $item->dependent_2);
        $this->assertSame(0.0, (float) $item->dependent_3);
        $this->get($preview->json('preview_url'))
            ->assertOk()
            ->assertSee('"basic_salary":1000000', false);

        $this->postJson('/api/generate-payroll/'.$run->id.'/save')->assertOk();
        $this->assertDatabaseHas('payroll_runs', ['id' => $run->id, 'status' => 'generated']);
        $this->get(route('generate-payroll.priview', ['draft_id' => $run->id, 'mode' => 'view']))
            ->assertOk()
            ->assertSee('"mode":"view"', false)
            ->assertDontSee('id="gpv-simpan"');
        $this->get(route('generate-payroll.priview', ['draft_id' => $run->id, 'mode' => 'edit']))
            ->assertOk()
            ->assertSee('"mode":"edit"', false)
            ->assertSee('Simpan Perubahan');
        $this->putJson('/api/generate-payroll/'.$run->id.'/items', [
            'items' => [['id' => $item->id, 'transport' => 201000]],
        ])->assertOk();
        $item->refresh();
        $this->assertSame(1898417.5, (float) $item->gross_salary);
        $this->assertSame(1713460.0, (float) $item->net_salary);
        $this->get('/modul/payroll-slip-gaji?bulan=12&tahun=2026')
            ->assertOk()
            ->assertSee('PEGAWAI PAYROLL')
            ->assertSee('"bersih":1713460', false);
        $pdfResponse = $this->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $item->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        preg_match_all('/\/Type\s*\/Page\b/', $pdfResponse->getContent(), $pdfPages);
        $this->assertCount(1, $pdfPages[0]);

        $this->actingAs($admin)->postJson('/api/generate-payroll/preview', [
            'dari' => '2026-11-16',
            'sampai' => '2026-12-15',
        ])->assertUnprocessable();

        $this->deleteJson('/api/generate-payroll/'.$run->id)
            ->assertOk()
            ->assertJsonPath('redirect_url', route('module', 'generate-payroll'));
        $this->assertDatabaseMissing('payroll_runs', ['id' => $run->id]);
        $this->assertDatabaseMissing('payroll_run_items', ['id' => $item->id]);
        $this->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $item->id]))->assertNotFound();
    }

    public function test_generate_payroll_rejects_reversed_period_dates(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->postJson('/api/generate-payroll/preview', [
            'dari' => '2026-12-16',
            'sampai' => '2026-12-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('sampai');
    }
}
