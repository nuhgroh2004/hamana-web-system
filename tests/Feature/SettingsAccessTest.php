<?php

namespace Tests\Feature;

use App\Livewire\Pengaturan;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsAccessTest extends TestCase
{
    use DatabaseTransactions;

    private const SETTINGS = ['bahasa', 'hak-akses', 'absensi-by-foto', 'daftar-hitam-presensi', 'ubah-password'];

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    public function test_settings_slugs_replace_pengaturan_permission(): void
    {
        $all = Modules::all();

        foreach (self::SETTINGS as $slug) {
            $this->assertArrayHasKey($slug, $all);
        }

        $this->assertArrayNotHasKey('pengaturan', $all);
    }

    public function test_default_user_gets_the_requested_modules_and_password_settings(): void
    {
        $user = $this->makeUser([
            'email' => 'settings-default@hamana.co.id',
            'nik' => '9111.00.00.01',
            'permissions' => null,
        ]);

        $this->assertSame([
            'dashboard',
            'profil-data-pribadi',
            'profil-riwayat-pendidikan',
            'profil-anggota-keluarga',
            'profil-ciri-fisik',
            'profil-kelola-file',
            'permohonan-masuk',
            'permohonan-saya',
            'permohonan-resign',
            'permohonan-tidak-memperpanjang-kontrak',
            'izin-cuti-atau-sakit',
            'izin-keluar-kantor',
            'izin-dinas-dalam-kota',
            'izin-dinas-luar-kota',
            'form-absensi',
            'slip-gaji',
            'buku-hamana',
            'saran',
            'tanda-tangan',
            'bahasa',
            'ubah-password',
        ], $user->permissionList());

        $this->actingAs($user)->get('/pengaturan')->assertOk();
        $this->actingAs($user)->get('/pengaturan/ubah-password')->assertOk();
        $this->actingAs($user)->get('/pengaturan/bahasa')->assertOk();
        $this->actingAs($user)->get('/pengaturan/hak-akses')->assertForbidden();
        $this->actingAs($user)->get('/pengaturan/absensi-by-foto')->assertForbidden();
        $this->actingAs($user)->get('/pengaturan/daftar-hitam-presensi')->assertForbidden();
    }

    public function test_custom_user_gets_only_the_granted_settings_pages(): void
    {
        $user = $this->makeUser([
            'email' => 'settings-custom@hamana.co.id',
            'nik' => '9111.00.00.02',
            'permissions' => ['dashboard', 'bahasa', 'hak-akses'],
        ]);

        $this->actingAs($user)->get('/pengaturan/hak-akses')->assertOk();
        $this->actingAs($user)->get('/pengaturan/bahasa')->assertOk();
        $this->actingAs($user)->get('/pengaturan/ubah-password')->assertForbidden();
        $this->actingAs($user)->get('/pengaturan/absensi-by-foto')->assertForbidden();

        Livewire::actingAs($user)
            ->test(Pengaturan::class)
            ->assertSet('panel', 'bahasa');

        $this->assertSame(
            ['bahasa', 'hak-akses'],
            array_values(array_intersect(self::SETTINGS, $user->permissionList())),
        );
    }

    public function test_user_without_settings_access_cannot_open_settings(): void
    {
        $user = $this->makeUser([
            'email' => 'settings-none@hamana.co.id',
            'nik' => '9111.00.00.03',
            'permissions' => ['dashboard'],
        ]);

        $this->actingAs($user)->get('/pengaturan')->assertForbidden();
        $this->actingAs($user)->get('/pengaturan/bahasa')->assertForbidden();

        $nav = collect(Modules::menuFor($user))->flatMap(fn ($g) => $g['items'] ?? []);
        $this->assertFalse($nav->contains(fn ($item) => ($item['slug'] ?? null) === 'pengaturan'));
    }

    public function test_admin_has_full_settings_access(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-admin@hamana.co.id',
            'nik' => '9111.00.00.04',
            'role' => 'admin',
        ]);

        foreach (self::SETTINGS as $slug) {
            $this->actingAs($admin)->get('/pengaturan/'.$slug)->assertOk();
        }

        $this->actingAs($admin)
            ->get('/pengaturan/hak-akses')
            ->assertOk()
            ->assertSee('Setting')
            ->assertDontSee('Lainnya')
            ->assertSee('Bahasa')
            ->assertSee('Daftar Hitam Presensi');
    }

    public function test_language_choice_is_saved_on_the_account(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-bahasa@hamana.co.id',
            'nik' => '9111.00.00.17',
            'role' => 'admin',
        ]);

        Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'bahasa'])
            ->assertSet('language', 'ID')
            ->call('setBahasa', 'JP')
            ->assertSet('language', 'JP')
            ->call('setBahasa', 'XX')
            ->assertSet('language', 'JP');

        $this->assertSame('JP', $admin->fresh()->language);

        Livewire::actingAs($admin->fresh())
            ->test(Pengaturan::class, ['panel' => 'bahasa'])
            ->assertSet('language', 'JP');
    }

    public function test_default_user_still_sees_the_settings_nav_entry(): void
    {
        $user = $this->makeUser([
            'email' => 'settings-nav@hamana.co.id',
            'nik' => '9111.00.00.05',
            'permissions' => null,
        ]);

        $groups = Modules::menuFor($user);
        $nav = collect($groups)->flatMap(fn ($g) => $g['items'] ?? []);

        $this->assertTrue($nav->contains(fn ($item) => ($item['slug'] ?? null) === 'pengaturan'));
        $this->assertFalse(collect($groups)->contains(fn ($g) => ($g['label'] ?? null) === 'Setting'));
    }

    public function test_settings_sidebar_only_lists_accessible_panels(): void
    {
        $user = $this->makeUser([
            'email' => 'settings-sidebar@hamana.co.id',
            'nik' => '9111.00.00.06',
            'permissions' => null,
        ]);

        $this->actingAs($user)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Ubah Password')
            ->assertSee('Bahasa')
            ->assertDontSee('Hak Akses')
            ->assertDontSee('Absensi by Foto')
            ->assertDontSee('Daftar Hitam Presensi');
    }

    public function test_non_admin_with_hak_akses_can_toggle_page_access(): void
    {
        $manager = $this->makeUser([
            'email' => 'settings-readonly@hamana.co.id',
            'nik' => '9111.00.00.07',
            'permissions' => ['bahasa', 'hak-akses'],
        ]);
        $user = $this->makeUser([
            'email' => 'settings-readonly-target@hamana.co.id',
            'nik' => '9111.00.00.16',
            'permissions' => null,
        ]);

        Livewire::actingAs($manager)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->assertDontSee('Hanya admin yang dapat mengubah')
            ->assertDontSee('Tambah Pengguna')
            ->call('selectUser', $user->id)
            ->call('toggleAccess', $user->id, 'data-pegawai')
            ->call('saveAccess')
            ->assertHasNoErrors();

        $this->assertContains('data-pegawai', $user->fresh()->permissions);
    }

    public function test_hak_akses_page_shows_setting_group_for_admin(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-group@hamana.co.id',
            'nik' => '9111.00.00.08',
            'role' => 'admin',
        ]);

        Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->assertSee('Setting')
            ->assertDontSee('Lainnya')
            ->assertDontSee('Tambah Pengguna')
            ->assertDontSeeHtml('wire:click="activateAll"')
            ->assertDontSeeHtml('wire:click="deactivateAll"')
            ->assertSee('Daftar Hitam Presensi');
    }

    public function test_access_mode_cards_are_read_only_status_labels(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-mode@hamana.co.id',
            'nik' => '9111.00.00.09',
            'role' => 'admin',
        ]);

        $user = $this->makeUser([
            'email' => 'settings-mode-user@hamana.co.id',
            'nik' => '9111.00.00.10',
            'permissions' => null,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->call('selectUser', $user->id)
            ->assertSeeHtml('<div class="ha-mode on"')
            ->assertSeeHtml('<div class="ha-mode"')
            ->assertDontSeeHtml('<button class="ha-mode')
            ->assertDontSeeHtml('wire:click="useDefaultAccess(')
            ->assertDontSeeHtml('wire:click="useCustomAccess(')
            ->assertSee('Default User')
            ->assertDontSeeHtml('type="radio"');

        $component->call('toggleAccess', $user->id, 'data-pegawai')
            ->call('saveAccess')
            ->assertSeeHtml('<div class="ha-mode on"')
            ->assertSee('Custom User');
        $this->assertNotNull($user->fresh()->permissions);
    }

    public function test_access_toggles_stay_in_draft_until_saved(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-draft-admin@hamana.co.id',
            'nik' => '9111.00.00.17',
            'role' => 'admin',
        ]);
        $user = $this->makeUser([
            'email' => 'settings-draft-user@hamana.co.id',
            'nik' => '9111.00.00.18',
            'permissions' => null,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->call('selectUser', $user->id)
            ->call('toggleAccess', $user->id, 'data-pegawai')
            ->assertSee('Ada perubahan yang belum disimpan.');

        $this->assertNull($user->fresh()->permissions);

        // Pindah pengguna membuang draf, jadi saat kembali tampil lagi sesuai data tersimpan.
        $component->call('selectUser', $admin->id)
            ->call('selectUser', $user->id)
            ->assertSet('accessDraft', null)
            ->assertDontSee('Ada perubahan yang belum disimpan.');

        $this->assertNull($user->fresh()->permissions);

        $component->call('toggleAccess', $user->id, 'data-pegawai')
            ->call('saveAccess');

        $this->assertContains('data-pegawai', $user->fresh()->permissions);
    }

    public function test_access_returns_to_default_when_toggles_match_the_baseline(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-reset-admin@hamana.co.id',
            'nik' => '9111.00.00.14',
            'role' => 'admin',
        ]);
        $user = $this->makeUser([
            'email' => 'settings-reset-user@hamana.co.id',
            'nik' => '9111.00.00.15',
            'permissions' => null,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->call('selectUser', $user->id)
            ->call('toggleAccess', $user->id, 'data-pegawai')
            ->call('saveAccess');

        $this->assertContains('data-pegawai', $user->fresh()->permissions);
        $this->assertNotNull($user->fresh()->permissions);

        $component->call('toggleAccess', $user->id, 'data-pegawai')
            ->call('saveAccess')
            ->assertSee('Default User')
            ->assertSeeHtml('class="ha-mode on"');

        $this->assertNull($user->fresh()->permissions);
    }

    public function test_access_changes_are_saved_to_the_user_and_enforced_on_module_routes(): void
    {
        $admin = $this->makeUser([
            'email' => 'settings-toggle-admin@hamana.co.id',
            'nik' => '9111.00.00.11',
            'role' => 'admin',
        ]);
        $user = $this->makeUser([
            'email' => 'settings-toggle-user@hamana.co.id',
            'nik' => '9111.00.00.12',
            'permissions' => null,
        ]);
        $grantUser = $this->makeUser([
            'email' => 'settings-toggle-grant@hamana.co.id',
            'nik' => '9111.00.00.13',
            'permissions' => ['dashboard'],
        ]);

        Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->call('selectUser', $user->id)
            ->call('toggleAccess', $user->id, 'permohonan-masuk')
            ->call('saveAccess')
            ->assertHasNoErrors();

        $this->assertNotNull($user->fresh()->permissions);
        $this->assertFalse($user->fresh()->canAccess('permohonan-masuk'));
        $this->actingAs($user->fresh())->get('/modul/permohonan-masuk')->assertForbidden();

        Livewire::actingAs($admin)
            ->test(Pengaturan::class, ['panel' => 'hak-akses'])
            ->call('selectUser', $grantUser->id)
            ->call('toggleAccess', $grantUser->id, 'data-pegawai')
            ->call('saveAccess')
            ->assertHasNoErrors();

        $this->assertContains('data-pegawai', $grantUser->fresh()->permissions);
        $this->actingAs($grantUser->fresh())->get('/modul/data-pegawai')->assertOk();
    }
}
