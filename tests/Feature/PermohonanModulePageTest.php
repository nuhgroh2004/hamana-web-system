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
            'permohonan-resign',
            'permohonan-tidak-memperpanjang-kontrak',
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

    public function test_satpam_lists_exit_and_dinas_dalam_and_only_halfday_cuti(): void
    {
        $satpam = User::factory()->create([
            'email' => 'satpam@hamana.co.id',
            'nik' => '9111.00.00.24',
            'permissions' => ['dashboard', 'page-satpam'],
        ]);
        $applicant = User::factory()->create();

        $make = fn (string $type, array $data = [], string $status = PermohonanRequest::STATUS_MENUNGGU) => PermohonanRequest::create([
            'user_id' => $applicant->id,
            'form_type' => $type,
            'status' => $status,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => $data,
        ]);

        $keluar = $make(PermohonanRequest::TYPE_KELUAR);
        $dinas = $make(PermohonanRequest::TYPE_DINAS_DALAM);
        $halfday = $make(PermohonanRequest::TYPE_CUTI, ['jenis' => ['Cuti Halfday']]);
        $fullday = $make(PermohonanRequest::TYPE_CUTI, ['jenis' => ['Cuti Fullday']]);
        $luar = $make(PermohonanRequest::TYPE_DINAS_LUAR);
        $draft = $make(PermohonanRequest::TYPE_KELUAR, [], PermohonanRequest::STATUS_DRAFT);

        $this->actingAs($satpam)
            ->getJson('/api/satpam-permohonan')
            ->assertOk()
            ->assertJsonFragment(['id' => (string) $keluar->id])
            ->assertJsonFragment(['id' => (string) $dinas->id])
            ->assertJsonFragment(['id' => (string) $halfday->id])
            ->assertJsonMissing(['id' => (string) $fullday->id])
            ->assertJsonMissing(['id' => (string) $luar->id])
            ->assertJsonMissing(['id' => (string) $draft->id]);

        $this->actingAs($satpam)
            ->get('/permohonan/'.$halfday->id.'/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($satpam)
            ->get('/permohonan/'.$luar->id.'/pdf')
            ->assertForbidden();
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
