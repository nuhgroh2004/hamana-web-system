<?php

namespace Tests\Feature;

use App\Models\Saran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SaranApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_sends_saran_with_attachment_and_sees_only_own_history(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['name' => 'Pengirim Saran']);
        $other = User::factory()->create(['name' => 'Orang Lain']);

        $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->post('/api/saran', [
                'saran' => 'Tolong tambah AC di ruang istirahat.',
                'lampiran' => [UploadedFile::fake()->create('usulan.pdf', 100, 'application/pdf')],
            ])
            ->assertCreated()
            ->assertJsonPath('data.saran', 'Tolong tambah AC di ruang istirahat.')
            ->assertJsonPath('data.nama', 'Pengirim Saran')
            ->assertJsonCount(1, 'data.files');

        Saran::create(['user_id' => $other->id, 'isi' => 'Saran milik orang lain.']);

        $this->actingAs($user)
            ->getJson('/api/saran')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.saran', 'Tolong tambah AC di ruang istirahat.');

        Storage::disk('public')->assertExists(Saran::where('user_id', $user->id)->first()->lampiran[0]['path']);
    }

    public function test_saran_validation_rejects_empty_text_and_unsupported_files(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/saran', ['saran' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('saran');

        $this->actingAs($user)
            ->withHeaders(['Accept' => 'application/json'])
            ->post('/api/saran', [
                'saran' => 'Coba file.',
                'lampiran' => [UploadedFile::fake()->create('virus.exe', 10)],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lampiran.0');
    }

    public function test_saran_masuk_requires_permission_and_lists_every_saran(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create();

        Saran::create(['user_id' => $user->id, 'isi' => 'Saran pertama.']);

        $this->actingAs($user)->getJson('/api/saran/masuk')->assertForbidden();

        $this->actingAs($admin)
            ->getJson('/api/saran/masuk')
            ->assertOk()
            ->assertJsonFragment(['saran' => 'Saran pertama.']);
    }
}
