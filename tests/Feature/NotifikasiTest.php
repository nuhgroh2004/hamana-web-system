<?php

namespace Tests\Feature;

use App\Models\PermohonanRequest;
use App\Models\User;
use App\Notifications\PermohonanNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use DatabaseTransactions;

    private function buatPermohonan(User $pemohon, User $approver, array $attributes = []): PermohonanRequest
    {
        return PermohonanRequest::create(array_merge([
            'user_id' => $pemohon->id,
            'approver_id' => $approver->id,
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'tanggal_pengajuan' => now()->toDateString(),
            'submitted_at' => now(),
            'form_data' => ['keperluan' => 'Kontrol dokter'],
        ], $attributes));
    }

    public function test_pengajuan_baru_mengirim_notifikasi_ke_approver(): void
    {
        $pemohon = User::factory()->create(['name' => 'Budi Santoso']);
        $approver = User::factory()->create(['name' => 'Atasan Satu']);

        $this->actingAs($pemohon)->postJson('/api/permohonan', [
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'approver_id' => $approver->id,
            'form_data' => ['keperluan' => 'Kontrol dokter'],
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, $approver->notifications()->count());
        $this->assertSame(0, $pemohon->notifications()->count());

        $data = $approver->notifications()->first()->data;

        $this->assertSame('/modul/permohonan-masuk', $data['url']);
        $this->assertStringContainsString('Budi Santoso', $data['pesan']);
        $this->assertStringContainsString('Izin Cuti atau Sakit', $data['pesan']);
    }

    public function test_mengirim_draft_menghasilkan_satu_notifikasi_saja(): void
    {
        $pemohon = User::factory()->create();
        $approver = User::factory()->create();

        $draft = $this->buatPermohonan($pemohon, $approver, [
            'status' => PermohonanRequest::STATUS_DRAFT,
            'submitted_at' => null,
        ]);

        $this->actingAs($pemohon)
            ->postJson('/api/permohonan/'.$draft->id.'/kirim', ['approver_id' => $approver->id])
            ->assertOk();

        $this->assertSame(1, $approver->notifications()->count());

        $this->actingAs($pemohon)
            ->postJson('/api/permohonan/'.$draft->id.'/kirim', ['approver_id' => $approver->id])
            ->assertOk();

        $this->assertSame(1, $approver->notifications()->count());
    }

    public function test_menyimpan_ulang_permohonan_menunggu_tidak_mengirim_notifikasi_ganda(): void
    {
        $pemohon = User::factory()->create();
        $approver = User::factory()->create();

        $permohonan = $this->buatPermohonan($pemohon, $approver);

        $this->actingAs($pemohon)
            ->putJson('/api/permohonan/'.$permohonan->id, [
                'status' => PermohonanRequest::STATUS_MENUNGGU,
                'form_data' => ['keperluan' => 'Kontrol ulang'],
            ])
            ->assertOk();

        $this->assertSame(0, $approver->notifications()->count());

        $draft = $this->buatPermohonan($pemohon, $approver, [
            'status' => PermohonanRequest::STATUS_DRAFT,
            'submitted_at' => null,
        ]);

        $this->actingAs($pemohon)
            ->putJson('/api/permohonan/'.$draft->id, [
                'status' => PermohonanRequest::STATUS_MENUNGGU,
                'form_data' => ['keperluan' => 'Kontrol ulang'],
            ])
            ->assertOk();

        $this->assertSame(1, $approver->notifications()->count());
    }

    public function test_approve_mengirim_notifikasi_ke_pemohon(): void
    {
        $pemohon = User::factory()->create();
        $approver = User::factory()->create(['name' => 'Atasan Dua']);

        $permohonan = $this->buatPermohonan($pemohon, $approver);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$permohonan->id.'/approve')
            ->assertOk();

        $this->assertSame(1, $pemohon->notifications()->count());

        $data = $pemohon->notifications()->first()->data;

        $this->assertSame('/modul/permohonan-saya', $data['url']);
        $this->assertStringContainsString('disetujui', $data['pesan']);
        $this->assertStringContainsString('Atasan Dua', $data['pesan']);
    }

    public function test_reject_mengirim_notifikasi_ke_pemohon(): void
    {
        $pemohon = User::factory()->create();
        $approver = User::factory()->create(['name' => 'Atasan Tiga']);

        $permohonan = $this->buatPermohonan($pemohon, $approver);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$permohonan->id.'/reject', ['alasan' => 'Kuota tidak cukup'])
            ->assertOk();

        $this->assertSame(1, $pemohon->notifications()->count());

        $data = $pemohon->notifications()->first()->data;

        $this->assertSame('/modul/permohonan-saya', $data['url']);
        $this->assertStringContainsString('ditolak', $data['pesan']);
        $this->assertStringContainsString('Atasan Tiga', $data['pesan']);
    }

    public function test_endpoint_notifikasi_menampilkan_daftar_dan_menandai_dibaca(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonPath('jumlah', 0)
            ->assertJsonPath('daftar', []);

        $user->notifyNow(new PermohonanNotification('Pesan uji', '/modul/permohonan-saya'));

        $this->actingAs($user)->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('daftar.0.pesan', 'Pesan uji')
            ->assertJsonPath('daftar.0.url', '/modul/permohonan-saya')
            ->assertJsonPath('daftar.0.dibaca', false);

        $this->actingAs($user)->postJson('/api/notifikasi/read')->assertOk();

        $this->assertSame(0, $user->notifications()->whereNull('read_at')->count());
    }

    public function test_endpoint_notifikasi_butuh_login(): void
    {
        $this->getJson('/api/notifikasi')->assertUnauthorized();
        $this->postJson('/api/notifikasi/read')->assertUnauthorized();
    }

    public function test_navbar_merender_lonceng_dan_jumlah_notifikasi(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $admin->notifyNow(new PermohonanNotification('Pesan uji', '/'));

        $this->actingAs($admin)->get('/pengaturan')
            ->assertOk()
            ->assertSee('id="notif-badge"', false)
            ->assertSee('id="notif-panel"', false);
    }
}
