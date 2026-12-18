<?php

namespace Tests\Feature;

use App\Models\PermohonanRequest;
use App\Models\User;
use App\Notifications\PermohonanNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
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

    public function test_pengajuan_resign_mengirim_notifikasi_ke_atasan_dan_hrd(): void
    {
        $pemohon = User::factory()->create();
        $atasan = User::factory()->create();
        $hrd = User::factory()->create();

        $this->actingAs($pemohon)->postJson('/api/permohonan', [
            'form_type' => PermohonanRequest::TYPE_RESIGN,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'approver_id' => $atasan->id,
            'form_data' => ['alasan' => 'Uji', 'penerima_hrd' => ['id' => $hrd->id, 'nama' => $hrd->name]],
        ])->assertOk();

        $this->assertSame(1, $atasan->notifications()->count());
        $this->assertSame(1, $hrd->notifications()->count());
        $this->assertSame(0, $pemohon->notifications()->count());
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
        $this->postJson('/api/notifikasi/subscribe', [])->assertUnauthorized();
        $this->postJson('/api/notifikasi/unsubscribe', [])->assertUnauthorized();
    }

    public function test_navbar_merender_lonceng_dan_jumlah_notifikasi(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $admin->notifyNow(new PermohonanNotification('Pesan uji', '/'));

        $this->actingAs($admin)->get('/pengaturan')
            ->assertOk()
            ->assertSee('id="notif-badge"', false)
            ->assertSee('id="notif-panel"', false)
            ->assertSee('id="notif-aktifkan"', false)
            ->assertSee('name="vapid-public-key"', false);
    }

    public function test_langganan_push_disimpan_sekali_dan_bisa_dihapus(): void
    {
        $user = User::factory()->create();
        $endpoint = 'https://push.example.test/abc123';
        $data = [
            'endpoint' => $endpoint,
            'keys' => ['p256dh' => 'kunci-publik', 'auth' => 'token-auth'],
            'contentEncoding' => 'aes128gcm',
        ];

        $this->actingAs($user)->postJson('/api/notifikasi/subscribe', $data)->assertOk();
        $this->actingAs($user)->postJson('/api/notifikasi/subscribe', $data)->assertOk();

        $this->assertSame(1, $user->pushSubscriptions()->count());
        $this->assertSame('kunci-publik', $user->pushSubscriptions()->first()->public_key);

        $this->actingAs($user)
            ->postJson('/api/notifikasi/unsubscribe', ['endpoint' => $endpoint])
            ->assertOk();

        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_langganan_push_menolak_data_tidak_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/notifikasi/subscribe', [
            'endpoint' => 'http://push.example.test/abc',
            'keys' => ['p256dh' => 'kunci-publik', 'auth' => 'token-auth'],
        ])->assertStatus(422);

        $this->actingAs($user)->postJson('/api/notifikasi/subscribe', [
            'endpoint' => 'https://push.example.test/abc',
            'keys' => [],
        ])->assertStatus(422);

        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_notifikasi_permohonan_dikirim_lewat_kanal_database_dan_web_push(): void
    {
        $pemohon = User::factory()->create(['name' => 'Pemohon Kanal']);
        $approver = User::factory()->create(['name' => 'Approver Kanal']);

        Notification::fake();

        $this->actingAs($pemohon)->postJson('/api/permohonan', [
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'approver_id' => $approver->id,
            'form_data' => ['keperluan' => 'Kontrol dokter'],
        ])->assertOk();

        Notification::assertSentTo($approver, PermohonanNotification::class, function ($notification, $channels) {
            return in_array('database', $channels, true);
        });

        Notification::assertSentTo($approver, PermohonanNotification::class, function ($notification, $channels) {
            return in_array(WebPushChannel::class, $channels, true);
        });
    }

    public function test_pesan_push_membawa_judul_isi_dan_tautan(): void
    {
        $user = User::factory()->create();
        $pesan = new PermohonanNotification('Pesan uji', '/modul/permohonan-saya');

        $payload = $pesan->toWebPush($user)->toArray();

        $this->assertSame('Hamana', $payload['title']);
        $this->assertSame('Pesan uji', $payload['body']);
        $this->assertSame('/modul/permohonan-saya', $payload['data']['url']);
    }

    public function test_gagal_push_tidak_membatalkan_notifikasi_lonceng(): void
    {
        $pemohon = User::factory()->create();
        $approver = User::factory()->create();

        // Endpoint mati: pengiriman push gagal, notifikasi database harus tetap tersimpan.
        $approver->updatePushSubscription(
            'https://127.0.0.1:1/push',
            'kunci-publik',
            'token-auth',
            'aes128gcm',
        );

        $permohonan = $this->buatPermohonan($pemohon, $approver);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$permohonan->id.'/approve')
            ->assertOk();

        $this->assertSame(1, $pemohon->notifications()->count());
    }

    public function test_dua_pengguna_saling_mengirim_dan_menyetujui_permohonan(): void
    {
        $pemohon = User::factory()->create(['name' => 'Pemohon Dua Arah']);
        $approver = User::factory()->create(['name' => 'Approver Dua Arah']);

        // 1. Pemohon mengirim permohonan.
        $this->actingAs($pemohon)->postJson('/api/permohonan', [
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'approver_id' => $approver->id,
            'form_data' => ['keperluan' => 'Kontrol dokter'],
        ])->assertOk();

        $permohonan = PermohonanRequest::query()->latest('id')->firstOrFail();

        // 2. Badge approver bertambah dan berisi tautan ke permohonan masuk.
        $this->actingAs($approver)->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('daftar.0.url', '/modul/permohonan-masuk')
            ->assertJsonPath('daftar.0.dibaca', false);

        // 3. Approver membuka lonceng: semua notifikasi ditandai dibaca.
        $this->actingAs($approver)->postJson('/api/notifikasi/read')->assertOk();
        $this->actingAs($approver)->getJson('/api/notifikasi')
            ->assertJsonPath('jumlah', 0)
            ->assertJsonPath('daftar.0.dibaca', true);

        // 4. Approver menyetujui permohonan.
        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$permohonan->id.'/approve')
            ->assertOk();

        // 5. Pemohon menerima hasil keputusan.
        $this->actingAs($pemohon)->getJson('/api/notifikasi')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('daftar.0.url', '/modul/permohonan-saya')
            ->assertJsonPath('daftar.0.dibaca', false);

        $pesan = $pemohon->notifications()->first()->data['pesan'];
        $this->assertStringContainsString('disetujui', $pesan);
        $this->assertStringContainsString('Approver Dua Arah', $pesan);

        // 6. Pemohon membaca notifikasi, badge kembali nol.
        $this->actingAs($pemohon)->postJson('/api/notifikasi/read')->assertOk();
        $this->assertSame(0, $pemohon->notifications()->whereNull('read_at')->count());
    }
}
