<?php

namespace Tests\Feature;

use App\Models\PermohonanRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PermohonanModulePageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_permohonan_modules_render_as_plain_pages_without_livewire(): void
    {
        $admin = User::factory()->create([
            'email' => 'permohonan-modules@hamana.co.id',
            'nik' => '9111.00.00.21',
            'role' => 'admin',
        ]);

        $modules = [
            'permohonan-masuk',
            'permohonan-saya',
            'izin-cuti-atau-sakit',
            'izin-keluar-kantor',
            'izin-dinas-dalam-kota',
            'izin-dinas-luar-kota',
            'form-absensi',
        ];

        foreach ($modules as $slug) {
            $this->actingAs($admin)
                ->get('/modul/'.$slug)
                ->assertOk()
                ->assertSee('id="'.$slug.'"', false)
                ->assertSee('id="nav"', false)
                ->assertDontSee('wire:id', false);
        }
    }

    public function test_permohonan_masuk_lists_ten_latest_requests_per_page(): void
    {
        $approver = User::factory()->create([
            'email' => 'approver@hamana.co.id',
            'nik' => '9111.00.00.22',
            'permissions' => ['dashboard', 'permohonan-masuk'],
        ]);
        $applicant = User::factory()->create([
            'email' => 'applicant@hamana.co.id',
            'nik' => '9111.00.00.23',
        ]);

        for ($i = 1; $i <= 12; $i++) {
            PermohonanRequest::create([
                'user_id' => $applicant->id,
                'approver_id' => $approver->id,
                'form_type' => PermohonanRequest::TYPE_KELUAR,
                'status' => PermohonanRequest::STATUS_MENUNGGU,
                'tanggal_pengajuan' => now()->subDays($i)->toDateString(),
                'form_data' => [],
            ]);
        }

        $this->actingAs($approver)
            ->getJson('/api/permohonan-masuk?page=1')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.total_pages', 2);

        $this->actingAs($approver)
            ->getJson('/api/permohonan-masuk?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.page', 2);
    }
}
