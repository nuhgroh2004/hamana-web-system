<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PengaturanBpjsKesehatanApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kelola_pengaturan_bpjs_kesehatan(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $data = [
            'reguler_c' => 1,
            'reguler_e' => 4,
            'dependent_1' => 1,
            'dependent_2' => 2,
            'dependent_3' => 2.5,
            'batas_upah' => 12000000,
            'bulan_mulai' => 1,
            'tahun_mulai' => 2026,
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/pengaturan-bpjs-kesehatan', $data)
            ->assertCreated()
            ->json('data');

        $this->assertDatabaseHas('pengaturan_bpjs_kesehatan', [
            'id' => $created['id'],
            'tahun_mulai' => 2026,
            'bulan_mulai' => 1,
            'batas_upah' => 12000000,
        ]);

        $this->actingAs($admin)
            ->getJson('/api/pengaturan-bpjs-kesehatan')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created['id'])
            ->assertJsonPath('data.0.dependent_3', 2.5);

        $this->actingAs($admin)
            ->putJson('/api/pengaturan-bpjs-kesehatan/'.$created['id'], ['batas_upah' => 13000000] + $data)
            ->assertOk()
            ->assertJsonPath('data.batas_upah', 13000000);

        // Periode yang sama tidak boleh ganda.
        $this->actingAs($admin)
            ->postJson('/api/pengaturan-bpjs-kesehatan', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('bulan_mulai');

        $this->actingAs($admin)
            ->deleteJson('/api/pengaturan-bpjs-kesehatan/'.$created['id'])
            ->assertNoContent();
        $this->assertDatabaseMissing('pengaturan_bpjs_kesehatan', ['id' => $created['id']]);
    }
}
