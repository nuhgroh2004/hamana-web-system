<?php

namespace Tests\Feature;

use App\Models\PermohonanAttachment;
use App\Models\PermohonanRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermohonanLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    private function makeRequest(User $user, array $attributes = []): PermohonanRequest
    {
        return PermohonanRequest::create(array_merge([
            'user_id' => $user->id,
            'form_type' => PermohonanRequest::TYPE_CUTI,
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'tanggal_pengajuan' => now()->toDateString(),
            'form_data' => ['keperluan' => 'Kontrol dokter'],
        ], $attributes));
    }

    public function test_expired_pending_request_is_rejected_automatically(): void
    {
        $user = User::factory()->create();
        $request = $this->makeRequest($user, ['submitted_at' => now()->subDays(3)]);

        $this->actingAs($user)
            ->getJson('/api/permohonan-saya')
            ->assertOk()
            ->assertJsonPath('data.0.id', (string) $request->id)
            ->assertJsonPath('data.0.st', PermohonanRequest::STATUS_DITOLAK)
            ->assertJsonPath('data.0.auto', true);

        $this->assertTrue($request->fresh()->rejected_by_system);
    }

    public function test_editing_pending_request_resets_the_two_day_deadline(): void
    {
        $user = User::factory()->create();
        $request = $this->makeRequest($user, ['submitted_at' => now()->subDay()]);

        $this->actingAs($user)
            ->putJson('/api/permohonan/'.$request->id, [
                'tanggal_pengajuan' => '2026-12-01',
                'keperluan' => 'Kontrol ulang',
            ])
            ->assertOk()
            ->assertJsonPath('data.kep', 'Kontrol ulang')
            ->assertJsonPath('data.tgl', '2026-12-01');

        $fresh = $request->fresh();

        $this->assertTrue($fresh->submitted_at->gte(now()->subMinute()));
        $this->assertFalse($fresh->isExpired());
    }

    public function test_cancel_is_only_allowed_within_two_days_after_approval(): void
    {
        $user = User::factory()->create();

        $fresh = $this->makeRequest($user, [
            'status' => PermohonanRequest::STATUS_DISETUJUI,
            'approved_at' => now()->subDay(),
        ]);

        $this->actingAs($user)
            ->postJson('/api/permohonan/'.$fresh->id.'/batal')
            ->assertOk()
            ->assertJsonPath('data.st', PermohonanRequest::STATUS_BATAL);

        $stale = $this->makeRequest($user, [
            'status' => PermohonanRequest::STATUS_DISETUJUI,
            'approved_at' => now()->subDays(3),
        ]);

        $this->actingAs($user)
            ->postJson('/api/permohonan/'.$stale->id.'/batal')
            ->assertStatus(422);
    }

    public function test_surat_dokter_upload_is_stored_as_a_single_replaced_attachment(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $request = $this->makeRequest($user);

        $this->actingAs($user)
            ->post('/api/permohonan/'.$request->id.'/lampiran', [
                'file' => UploadedFile::fake()->image('surat-lama.jpg'),
                'kind' => PermohonanAttachment::KIND_SURAT_DOKTER,
            ])
            ->assertOk()
            ->assertJsonPath('data.surat.name', 'surat-lama.jpg')
            ->assertJsonPath('data.files', []);

        $this->actingAs($user)
            ->post('/api/permohonan/'.$request->id.'/lampiran', [
                'file' => UploadedFile::fake()->image('surat-baru.jpg'),
                'kind' => PermohonanAttachment::KIND_SURAT_DOKTER,
            ])
            ->assertOk()
            ->assertJsonPath('data.surat.name', 'surat-baru.jpg');

        $this->assertSame(1, $request->attachments()->where('kind', PermohonanAttachment::KIND_SURAT_DOKTER)->count());
    }

    public function test_owner_can_download_the_request_pdf(): void
    {
        $user = User::factory()->create();
        $request = $this->makeRequest($user);

        $this->actingAs($user)
            ->get('/permohonan/'.$request->id.'/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
