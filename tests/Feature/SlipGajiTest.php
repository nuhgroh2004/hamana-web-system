<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PayrollRunItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SlipGajiTest extends TestCase
{
    use DatabaseTransactions;

    private function makeEmployeeUser(string $label): array
    {
        $user = User::factory()->create([
            'name' => $label.' User',
            'permissions' => null,
        ]);
        $employee = Employee::create([
            'user_id' => $user->id,
            'nik' => 'TEST.SLIP.'.$label,
            'nama' => $label.' Employee',
        ]);

        return [$user, $employee];
    }

    private function makeRun(int $bulan, int $tahun, string $status = 'generated'): PayrollRun
    {
        return PayrollRun::create([
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tanggal_awal' => sprintf('%04d-%02d-01', $tahun, $bulan),
            'tanggal_akhir' => sprintf('%04d-%02d-28', $tahun, $bulan),
            'status' => $status,
        ]);
    }

    private function makeItem(PayrollRun $run, Employee $employee, string $nik): PayrollRunItem
    {
        return PayrollRunItem::create([
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'employee_name' => $employee->nama,
            'nik' => $nik,
            'dependent_labels' => [1 => '', 2 => '', 3 => ''],
        ]);
    }

    public function test_slip_gaji_page_lists_only_the_logged_in_users_generated_slips(): void
    {
        [$owner, $ownerEmployee] = $this->makeEmployeeUser('OWNER');
        [, $otherEmployee] = $this->makeEmployeeUser('OTHER');
        $run = $this->makeRun(1, 2199);
        $draftRun = $this->makeRun(2, 2199, 'draft');
        $ownItem = $this->makeItem($run, $ownerEmployee, $ownerEmployee->nik);
        $otherItem = $this->makeItem($run, $otherEmployee, $otherEmployee->nik);
        $draftItem = $this->makeItem($draftRun, $ownerEmployee, $ownerEmployee->nik);

        $this->actingAs($owner)
            ->get('/modul/slip-gaji')
            ->assertOk()
            ->assertSee('"id":'.$ownItem->id, false)
            ->assertSee('"bulan":1', false)
            ->assertSee('"tahun":2199', false)
            ->assertDontSee('"id":'.$otherItem->id, false)
            ->assertDontSee('"id":'.$draftItem->id, false)
            ->assertDontSee('slip-gaji-dummy.pdf')
            ->assertDontSee('Masukkan PIN');
    }

    public function test_user_can_open_only_their_own_slip_pdf_while_other_slips_return_404(): void
    {
        [$owner, $ownerEmployee] = $this->makeEmployeeUser('OWNER');
        [, $otherEmployee] = $this->makeEmployeeUser('OTHER');
        $run = $this->makeRun(1, 2199);
        $ownItem = $this->makeItem($run, $ownerEmployee, $ownerEmployee->nik);
        $otherItem = $this->makeItem($run, $otherEmployee, $otherEmployee->nik);

        $this->actingAs($owner)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $ownItem->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($owner)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $otherItem->id]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => 999999]))
            ->assertNotFound();

        $payrollStaff = User::factory()->create(['permissions' => ['payroll-slip-gaji']]);
        $this->actingAs($payrollStaff)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $otherItem->id]))
            ->assertNotFound();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $otherItem->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_without_slip_gaji_access_cannot_open_slip_pdf(): void
    {
        [$owner, $ownerEmployee] = $this->makeEmployeeUser('OWNER');
        $run = $this->makeRun(1, 2199);
        $ownItem = $this->makeItem($run, $ownerEmployee, $ownerEmployee->nik);
        $blocked = User::factory()->create(['permissions' => ['dashboard']]);

        $this->actingAs($blocked)
            ->get(route('api.payroll-slip-gaji.pdf', ['payrollRunItem' => $ownItem->id]))
            ->assertForbidden();
    }
}
