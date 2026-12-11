<?php

namespace Tests\Feature;

use App\Models\GolonganBpjs;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GolonganBpjsApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kelola_golongan_bpjs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $data = [
            'kode' => 'T-91',
            'nama' => 'Golongan Uji',
            'jkk' => true,
            'jkm' => false,
            'jht' => true,
            'jp' => false,
            'reg' => true,
            'keterangan' => 'Dipotong JKK, JHT dan BPJS Regular',
        ];

        $created = $this->actingAs($admin)
            ->postJson('/api/golongan-bpjs', $data)
            ->assertCreated()
            ->json('data');

        $this->assertDatabaseHas('golongan_bpjs', [
            'id' => $created['id'],
            'kode' => 'T-91',
            'nama' => 'Golongan Uji',
            'jkk' => true,
            'jkm' => false,
        ]);

        $baris = collect($this->actingAs($admin)->getJson('/api/golongan-bpjs')->json('data'))
            ->firstWhere('id', $created['id']);

        $this->assertTrue($baris['jkk']);
        $this->assertFalse($baris['jkm']);
        $this->assertSame('Dipotong JKK, JHT dan BPJS Regular', $baris['keterangan']);

        $this->actingAs($admin)
            ->putJson('/api/golongan-bpjs/'.$created['id'], ['nama' => 'Golongan Satu', 'reg' => false] + $data)
            ->assertOk()
            ->assertJsonPath('data.nama', 'Golongan Satu')
            ->assertJsonPath('data.reg', false);

        // Kode yang sama tidak boleh ganda.
        $this->actingAs($admin)
            ->postJson('/api/golongan-bpjs', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('kode');

        $this->actingAs($admin)
            ->deleteJson('/api/golongan-bpjs/'.$created['id'])
            ->assertNoContent();
        $this->assertDatabaseMissing('golongan_bpjs', ['id' => $created['id']]);
    }

    public function test_halaman_menyertakan_data_awal_tanpa_menunggu_api(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        GolonganBpjs::create([
            'kode' => '77',
            'nama' => 'Golongan Awal',
        ]);

        $this->actingAs($admin)
            ->get('/modul/master-data-aturan-potongan-bpjs')
            ->assertOk()
            ->assertSee('id="golongan-bpjs-awal"', false)
            ->assertSee('Aturan Potongan BPJS')
            ->assertSee('Golongan Awal');
    }

    public function test_karyawan_tanpa_akses_tidak_bisa_membuka_golongan_bpjs(): void
    {
        $karyawan = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $this->actingAs($karyawan)->getJson('/api/golongan-bpjs')->assertForbidden();
        $this->actingAs($karyawan)->postJson('/api/golongan-bpjs', [
            'kode' => '99',
            'nama' => 'Golongan Uji',
        ])->assertForbidden();
    }
}
