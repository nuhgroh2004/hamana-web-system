<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Payroll\GetLaporanKenaikanGajiService;
use Database\Seeders\PayrollNovember2026SnapshotSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LaporanKenaikanGajiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rekap_kenaikan_gaji_menyediakan_thp_snapshot_per_periode(): void
    {
        $this->seed(PayrollNovember2026SnapshotSeeder::class);

        $data = app(GetLaporanKenaikanGajiService::class)->handle();

        $this->assertArrayHasKey('2026-11', $data['thp']);
        $this->assertSame(2871040.0, $data['thp']['2026-11']['0623.11.01.06']);
        $this->assertContains('0623.11.01.06', array_column($data['karyawan'], 'nik'));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get('/modul/laporan-rekap-kenaikan-gaji')
            ->assertOk()
            ->assertSee('id="lrg-thp"', false)
            ->assertSee('"2026-11"', false);
    }
}
