<?php

namespace Tests\Feature;

use App\Livewire\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class ProfilDataPribadiAccessTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $nik, ?array $permissions): User
    {
        return User::factory()->create([
            'nik' => $nik,
            'name' => 'Karyawan Akses',
            'email' => strtolower($nik).'@example.test',
            'position' => null,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Payload non-kepegawaian yang valid.
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Karyawan Akses Baru',
            'tempat_lahir' => 'Tegal',
            'tgl_lahir' => '1995-01-10',
            'status_nikah' => 'Menikah',
            'divisi' => 'Staff Test',
            'email' => 'akses@example.test',
            'hp1' => '08123456789',
            'alamat_ktp' => 'Jl. Contoh',
            'faskes_terpilih' => false,
        ], $overrides);
    }

    public function test_user_without_permission_cannot_change_kepegawaian_fields(): void
    {
        $user = $this->makeUser('TEST.00.00.21', ['profil-data-pribadi']);

        $this->actingAs($user)
            ->putJson('/api/profil/data-pribadi', $this->payload([
                'nik' => 'HACK.00.00.21',
                'jabatan' => 'Direktur',
                'tingkat' => 'Tingkat Hack',
                'status_pegawai' => 'Tidak Aktif',
                'durasi_pkwt' => 12,
                'departemen' => 'HRD',
                'tgl_gabung' => '2020-01-01',
                'tgl_keluar' => '2024-12-31',
                'ktp' => '1234567890123456',
                'npwp' => '99.999.999.9-999.000',
                'code_pajak' => 'A1',
                'code_nikah' => 'K1',
                'code_status' => 'TK0',
            ]))
            ->assertOk()
            ->assertJsonPath('nik', 'TEST.00.00.21')
            ->assertJsonPath('jabatan', null)
            ->assertJsonPath('tingkat', null)
            ->assertJsonPath('divisi', null)
            ->assertJsonPath('departemen', null)
            ->assertJsonPath('durasi_pkwt', null)
            ->assertJsonPath('tgl_keluar', null)
            ->assertJsonPath('ktp', null)
            ->assertJsonPath('code_pajak', null)
            ->assertJsonPath('nama', 'KARYAWAN AKSES BARU');

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'nik' => 'TEST.00.00.21',
            'nama' => 'KARYAWAN AKSES BARU',
            'jabatan' => null,
            'status_pegawai' => 'Aktif',
        ]);
    }

    public function test_user_with_permission_can_change_kepegawaian_fields(): void
    {
        $user = $this->makeUser('TEST.00.00.22', ['profil-data-pribadi', 'edit-data-kepegawaian']);

        $this->actingAs($user)
            ->putJson('/api/profil/data-pribadi', $this->payload([
                'nik' => 'TEST.00.00.23',
                'jabatan' => 'Officer',
                'tingkat' => 'Tingkat Akses',
                'status_pegawai' => 'Tidak Aktif',
                'durasi_pkwt' => 6,
                'departemen' => 'HRD',
                'tgl_gabung' => '2020-01-01',
                'tgl_keluar' => '2024-12-31',
                'ktp' => '1234567890123456',
                'npwp' => '99.999.999.9-999.000',
                'code_pajak' => 'a1',
                'code_nikah' => 'k1',
                'code_status' => 'tk0',
            ]))
            ->assertOk()
            ->assertJsonPath('nik', 'TEST.00.00.23')
            ->assertJsonPath('jabatan', 'Officer')
            ->assertJsonPath('tingkat', 'Tingkat Akses')
            ->assertJsonPath('departemen', 'HRD')
            ->assertJsonPath('durasi_pkwt', 6)
            ->assertJsonPath('tgl_keluar', '2024-12-31')
            ->assertJsonPath('code_pajak', 'A1');

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'nik' => 'TEST.00.00.23',
            'jabatan' => 'Officer',
            'tingkat' => 'Tingkat Akses',
            'status_pegawai' => 'Tidak Aktif',
            'durasi_pkwt' => 6,
        ]);
    }

    public function test_permission_is_listed_in_hak_akses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeUser('TEST.00.00.24', ['profil-data-pribadi']);

        Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->assertSee('Edit Data Kepegawaian');
    }
}
