<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PengaturanBpjsTkApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kelola_pengaturan_bpjs_tenaga_kerja(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $data = [
            'jkk' => 0.24,
            'jkm_c' => 0.3,
            'jht_c' => 2,
            'jht_e' => 3.7,
            'jp_c' => 1,
            'jp_e' => 2,
            'batas_upah' => 10000000,
            'bulan_mulai' => 1,
            'tahun_mulai' => 2026,
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/pengaturan-bpjs-tenaga-kerja', $data)
            ->assertCreated()
            ->json('data');

        $this->assertDatabaseHas('pengaturan_bpjs_tk', [
            'id' => $created['id'],
            'tahun_mulai' => 2026,
            'bulan_mulai' => 1,
            'batas_upah' => 10000000,
        ]);

        $this->actingAs($admin)
            ->getJson('/api/pengaturan-bpjs-tenaga-kerja')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created['id'])
            ->assertJsonPath('data.0.jht_e', 3.7);

        // Data langsung dirender di server agar tidak ada jeda memuat.
        $this->actingAs($admin)
            ->get('/modul/master-data-bpjs-tenaga-kerja')
            ->assertOk()
            ->assertSee('value="0,24"', false);

        $this->actingAs($admin)
            ->putJson('/api/pengaturan-bpjs-tenaga-kerja/'.$created['id'], ['batas_upah' => 11000000] + $data)
            ->assertOk()
            ->assertJsonPath('data.batas_upah', 11000000);

        // Periode yang sama tidak boleh ganda.
        $this->actingAs($admin)
            ->postJson('/api/pengaturan-bpjs-tenaga-kerja', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('bulan_mulai');

        $this->actingAs($admin)
            ->deleteJson('/api/pengaturan-bpjs-tenaga-kerja/'.$created['id'])
            ->assertNoContent();
        $this->assertDatabaseMissing('pengaturan_bpjs_tk', ['id' => $created['id']]);
    }
}
