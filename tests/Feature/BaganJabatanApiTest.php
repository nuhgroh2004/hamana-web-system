<?php

namespace Tests\Feature;

use App\Models\BaganJabatan;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BaganJabatanApiTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_manage_bagan_jabatan_tree_and_employees(): void
    {
        $admin = $this->admin();
        $root = BaganJabatan::query()->whereNull('parent_id')->firstOrFail();
        $employee = Employee::create([
            'nik' => 'TEST.99.00.01',
            'nama' => 'Pegawai Bagan',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);

        $tree = $this->actingAs($admin)
            ->postJson('/api/data-admin/bagan-jabatan', [
                'parent_id' => $root->id,
                'nama' => 'Manajer Test',
            ])
            ->assertCreated()
            ->json('data');

        $child = collect($tree['children'])->firstWhere('nama', 'Manajer Test');
        $this->assertNotNull($child);

        $renamed = $this->actingAs($admin)
            ->putJson('/api/data-admin/bagan-jabatan/'.$child['id'], ['nama' => 'Manajer Ubah'])
            ->assertOk()
            ->json('data');
        $this->assertContains('Manajer Ubah', array_column($renamed['children'], 'nama'));

        $placed = $this->actingAs($admin)
            ->postJson('/api/data-admin/bagan-jabatan/'.$child['id'].'/pegawai', ['employee_id' => $employee->id])
            ->assertOk()
            ->json('data');
        $placedChild = collect($placed['children'])->firstWhere('id', $child['id']);
        $this->assertSame($employee->id, $placedChild['employees'][0]['id']);
        $this->assertDatabaseHas('bagan_jabatan_employees', [
            'bagan_jabatan_id' => $child['id'],
            'employee_id' => $employee->id,
        ]);

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/bagan-jabatan/'.$child['id'].'/pegawai/'.$employee->id)
            ->assertOk();
        $this->assertDatabaseMissing('bagan_jabatan_employees', ['employee_id' => $employee->id]);

        $withGrandchild = $this->actingAs($admin)
            ->postJson('/api/data-admin/bagan-jabatan', [
                'parent_id' => $child['id'],
                'nama' => 'Staf Test',
            ])
            ->assertCreated()
            ->json('data');
        $grandchild = collect(collect($withGrandchild['children'])->firstWhere('id', $child['id'])['children'])
            ->firstWhere('nama', 'Staf Test');

        $deleted = $this->actingAs($admin)
            ->deleteJson('/api/data-admin/bagan-jabatan/'.$child['id'])
            ->assertOk()
            ->json('data');
        $this->assertNotNull(collect($deleted['children'])->firstWhere('id', $grandchild['id']));
        $this->assertDatabaseHas('bagan_jabatans', ['id' => $grandchild['id'], 'parent_id' => $root->id]);
        $this->assertDatabaseMissing('bagan_jabatans', ['id' => $child['id']]);
    }

    public function test_root_is_protected_and_moves_cannot_form_cycles(): void
    {
        $admin = $this->admin();
        $root = BaganJabatan::query()->whereNull('parent_id')->firstOrFail();

        $this->actingAs($admin)
            ->deleteJson('/api/data-admin/bagan-jabatan/'.$root->id)
            ->assertStatus(422);

        $tree = $this->actingAs($admin)
            ->postJson('/api/data-admin/bagan-jabatan', [
                'parent_id' => $root->id,
                'nama' => 'Atasan Test',
            ])
            ->assertCreated()
            ->json('data');
        $parent = collect($tree['children'])->firstWhere('nama', 'Atasan Test');

        $child = $this->actingAs($admin)
            ->postJson('/api/data-admin/bagan-jabatan', [
                'parent_id' => $parent['id'],
                'nama' => 'Bawahan Test',
            ])
            ->assertCreated()
            ->assertJsonPath('data.children.0.children.0.nama', 'Bawahan Test')
            ->json('data');
        $childNode = collect($child['children'])->firstWhere('id', $parent['id'])['children'][0];

        $this->actingAs($admin)
            ->putJson('/api/data-admin/bagan-jabatan/'.$parent['id'].'/pindah', ['parent_id' => $parent['id']])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/bagan-jabatan/'.$parent['id'].'/pindah', ['parent_id' => $childNode['id']])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/bagan-jabatan/'.$root->id.'/pindah', ['parent_id' => $parent['id']])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/data-admin/bagan-jabatan/'.$parent['id'].'/pindah', ['parent_id' => $root->id])
            ->assertOk();
    }

    public function test_page_initial_data_includes_tree_and_active_employees(): void
    {
        $admin = $this->admin();
        $active = Employee::create([
            'nik' => 'TEST.99.00.02',
            'nama' => 'Pegawai Awal',
            'status_pegawai' => Employee::STATUS_AKTIF,
        ]);
        Employee::create([
            'nik' => 'TEST.99.00.03',
            'nama' => 'Pegawai Nonaktif',
            'status_pegawai' => Employee::STATUS_TIDAK_AKTIF,
        ]);

        $content = $this->actingAs($admin)->get('/modul/data-bagan-jabatan')->assertOk()->getContent();
        $matched = preg_match(
            '~<script type="application/json" id="data-bagan-jabatan-initial-data">(.*?)</script>~s',
            $content,
            $matches,
        );

        $this->assertSame(1, $matched);
        $data = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Presiden Direktur', $data['tree']['nama']);
        $names = array_column($data['employees'], 'nama');
        $this->assertContains($active->nama, $names);
        $this->assertNotContains('PEGAWAI NONAKTIF', $names);
    }
}
