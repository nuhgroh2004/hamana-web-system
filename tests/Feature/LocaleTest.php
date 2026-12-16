<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_and_sidebar_follow_account_language(): void
    {
        $user = User::factory()->create(['language' => 'GB', 'role' => 'karyawan', 'permissions' => null]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('Quick Access')
            ->assertSee('Logout');
    }

    public function test_permohonan_pages_follow_account_language(): void
    {
        $user = User::factory()->create(['language' => 'GB', 'role' => 'karyawan', 'permissions' => null]);

        $this->actingAs($user)->get('/modul/permohonan-saya')
            ->assertOk()
            ->assertSee('My Requests')
            ->assertSee('Request status and history');

        $this->actingAs($user)->get('/modul/izin-cuti-atau-sakit')
            ->assertOk()
            ->assertSee('LEAVE / SICK LEAVE REQUEST FORM')
            ->assertSee('Save Draft');
    }

    public function test_japanese_account_gets_translated_module_page(): void
    {
        $user = User::factory()->create(['language' => 'JP', 'role' => 'karyawan', 'permissions' => null]);

        $this->actingAs($user)->get('/modul/profil-ciri-fisik')
            ->assertOk()
            ->assertSee('<html lang="ja">', false)
            ->assertSee('身体的特徴を編集')
            ->assertSee('ログアウト');
    }
}
