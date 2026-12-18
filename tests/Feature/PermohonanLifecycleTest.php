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
                'form_data' => ['keperluan' => 'Kontrol ulang', 'tgl_mulai' => '2026-12-01'],
            ])
            ->assertOk()
            ->assertJsonPath('data.kep', 'Kontrol ulang')
            ->assertJsonPath('data.tgl', '2026-12-01');

        $fresh = $request->fresh();

        $this->assertTrue($fresh->submitted_at->gte(now()->subMinute()));
        $this->assertFalse($fresh->isExpired());
    }

    public function test_owner_can_load_a_single_request_for_the_edit_form(): void
    {
        $user = User::factory()->create();
        $request = $this->makeRequest($user, [
            'form_data' => ['keperluan' => 'Kontrol dokter', 'tgl_mulai' => '2026-12-02'],
        ]);

        $this->actingAs($user)
            ->getJson('/api/permohonan/'.$request->id)
            ->assertOk()
            ->assertJsonPath('data.id', (string) $request->id)
            ->assertJsonPath('data.form_data.tgl_mulai', '2026-12-02');

        $other = User::factory()->create();

        $this->actingAs($other)
            ->getJson('/api/permohonan/'.$request->id)
            ->assertForbidden();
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

    public function test_owner_can_cancel_pending_request_and_approver_sees_it_cancelled(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $request = $this->makeRequest($owner, ['approver_id' => $approver->id]);

        $this->actingAs($owner)
            ->postJson('/api/permohonan/'.$request->id.'/batal')
            ->assertOk()
            ->assertJsonPath('data.st', PermohonanRequest::STATUS_BATAL);

        $this->actingAs($approver)
            ->getJson('/api/permohonan-masuk')
            ->assertOk()
            ->assertJsonPath('data.0.st', PermohonanRequest::STATUS_BATAL);
    }

    public function test_approver_can_undo_decision_within_two_days_by_date(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $request = $this->makeRequest($owner, [
            'approver_id' => $approver->id,
            'status' => PermohonanRequest::STATUS_DISETUJUI,
            'approved_at' => now()->subDays(2),
        ]);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$request->id.'/undo')
            ->assertOk()
            ->assertJsonPath('data.st', PermohonanRequest::STATUS_MENUNGGU);

        $fresh = $request->fresh();

        $this->assertNull($fresh->approved_at);
        $this->assertTrue($fresh->submitted_at->gte(now()->subMinute()));
    }

    public function test_approver_cannot_undo_decision_after_two_days(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $request = $this->makeRequest($owner, [
            'approver_id' => $approver->id,
            'status' => PermohonanRequest::STATUS_DITOLAK,
            'rejected_at' => now()->subDays(3),
            'rejection_reason' => 'Berkas kurang',
        ]);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$request->id.'/undo')
            ->assertStatus(422);
    }

    public function test_approver_can_undo_rejection_and_request_returns_to_pending(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $request = $this->makeRequest($owner, [
            'approver_id' => $approver->id,
            'status' => PermohonanRequest::STATUS_DITOLAK,
            'rejected_at' => now()->subDay(),
            'rejection_reason' => 'Berkas kurang',
        ]);

        $this->actingAs($approver)
            ->postJson('/api/permohonan-masuk/'.$request->id.'/undo')
            ->assertOk()
            ->assertJsonPath('data.st', PermohonanRequest::STATUS_MENUNGGU);

        $fresh = $request->fresh();

        $this->assertNull($fresh->rejected_at);
        $this->assertNull($fresh->rejection_reason);
    }

    public function test_surat_dokter_upload_allows_multiple_attachments(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $request = $this->makeRequest($user);

        $this->actingAs($user)
            ->post('/api/permohonan/'.$request->id.'/lampiran', [
                'file' => UploadedFile::fake()->image('surat-1.jpg'),
                'kind' => PermohonanAttachment::KIND_SURAT_DOKTER,
            ])
            ->assertOk()
            ->assertJsonPath('data.surat.0.name', 'surat-1.jpg')
            ->assertJsonPath('data.files', []);

        $this->actingAs($user)
            ->post('/api/permohonan/'.$request->id.'/lampiran', [
                'file' => UploadedFile::fake()->image('surat-2.png'),
                'kind' => PermohonanAttachment::KIND_SURAT_DOKTER,
            ])
            ->assertOk()
            ->assertJsonPath('data.surat.1.name', 'surat-2.png');

        $this->assertSame(2, $request->attachments()->where('kind', PermohonanAttachment::KIND_SURAT_DOKTER)->count());
    }

    public function test_cuti_sakit_attachment_is_stored_as_surat_dokter(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $res = $this->actingAs($user)
            ->post('/api/permohonan', [
                'form_type' => PermohonanRequest::TYPE_CUTI,
                'status' => PermohonanRequest::STATUS_DRAFT,
                'lampiran_kind' => 'surat_dokter',
                'form_data' => json_encode(['keperluan' => 'Sakit']),
                'lampiran' => [UploadedFile::fake()->image('surat.jpg')],
            ])
            ->assertOk();

        $request = PermohonanRequest::findOrFail($res->json('data.id'));

        $this->assertSame(
            PermohonanAttachment::KIND_SURAT_DOKTER,
            $request->attachments()->firstOrFail()->kind,
        );
    }

    public function test_view_all_permission_sees_every_request_but_cannot_decide_for_others(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $viewer = User::factory()->create([
            'permissions' => ['dashboard', 'permohonan-masuk-semua'],
        ]);
        $request = $this->makeRequest($owner, ['approver_id' => $approver->id]);

        $this->actingAs($viewer)
            ->getJson('/api/permohonan-masuk')
            ->assertOk()
            ->assertJsonPath('data.0.id', (string) $request->id)
            ->assertJsonPath('data.0.mine', false);

        $this->actingAs($viewer)
            ->postJson('/api/permohonan-masuk/'.$request->id.'/approve')
            ->assertForbidden();

        $this->actingAs($approver)
            ->getJson('/api/permohonan-masuk')
            ->assertOk()
            ->assertJsonPath('data.0.mine', true);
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

    public function test_resign_and_non_renewal_requests_render_pdf(): void
    {
        $user = User::factory()->create();

        foreach ([PermohonanRequest::TYPE_RESIGN, PermohonanRequest::TYPE_KONTRAK] as $type) {
            $request = $this->makeRequest($user, [
                'form_type' => $type,
                'form_data' => [
                    'nama' => 'Karyawan Uji',
                    'alasan' => 'Alasan Uji',
                    'inventaris' => ['ID Card'],
                    'penerima_hrd' => ['id' => $user->id, 'nama' => 'HRD Uji', 'jabatan' => 'HRD'],
                ],
            ]);

            $this->actingAs($user)
                ->get('/permohonan/'.$request->id.'/pdf')
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_hrd_recipient_sees_resign_request_as_copy_and_can_download_pdf(): void
    {
        $owner = User::factory()->create();
        $approver = User::factory()->create();
        $hrd = User::factory()->create();
        $request = $this->makeRequest($owner, [
            'form_type' => PermohonanRequest::TYPE_RESIGN,
            'approver_id' => $approver->id,
            'form_data' => [
                'nama' => 'Karyawan Uji',
                'alasan' => 'Alasan Uji',
                'penerima_hrd' => ['id' => $hrd->id, 'nama' => 'HRD Uji', 'jabatan' => 'HRD'],
            ],
        ]);

        $this->actingAs($hrd)
            ->getJson('/api/permohonan-masuk')
            ->assertOk()
            ->assertJsonPath('data.0.id', (string) $request->id)
            ->assertJsonPath('data.0.mine', false)
            ->assertJsonPath('data.0.hrd.n', 'HRD Uji');

        $this->actingAs($hrd)
            ->get('/permohonan/'.$request->id.'/pdf')
            ->assertOk();

        $this->assertTrue($request->isHrdRecipient($hrd->id));
        $this->assertFalse($request->isHrdRecipient($approver->id));
    }
}
