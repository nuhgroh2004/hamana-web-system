<?php

namespace Tests\Feature;

use App\Models\ProjectCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BomProjectTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_manage_projects_types_and_customers(): void
    {
        $this->actingAs($this->admin());

        $project = $this->postJson(route('api.project.projects.store'), [
            'nama' => 'Panel Listrik',
            'deskripsi' => 'Daftar komponen panel.',
        ])->assertCreated()->json('data');

        $this->get('/pc-logistic/project')->assertOk()->assertSee('Project');

        $type = $this->postJson(route('api.project.types.store', ['project' => $project['id']]), [
            'nama' => 'Elektrikal',
        ])->assertCreated()->json('data');

        $this->get(route('project.types', ['project' => $project['id']]))
            ->assertOk()
            ->assertSee('Nama Type');

        $customer = $this->postJson(route('api.project.customers.store', [
            'project' => $project['id'],
            'type' => $type['id'],
        ]), [
            'nama' => 'PT Maju Bersama',
            'deskripsi' => 'Customer proyek.',
        ])->assertCreated()->json('data');

        $this->get(route('project.customers', ['project' => $project['id'], 'type' => $type['id']]))
            ->assertOk()
            ->assertSee('Nama Customer');

        $this->get(route('project.part-fabrikasi', [
            'project' => $project['id'],
            'type' => $type['id'],
            'customer' => $customer['id'],
        ]))->assertOk()
            ->assertSee('BOM Part Fabrikasi PT Maju Bersama')
            ->assertSee('id="bom-pr-grid"', false);

        $sheetRoute = route('api.project.customers.sheet', [
            'project' => $project['id'],
            'type' => $type['id'],
            'customer' => $customer['id'],
        ]);

        $this->putJson($sheetRoute, [
            'sheet' => [
                'rows' => [['', '', 'No'], ['1', 'SB.1', 'Part']],
                'widths' => ['c0' => 60, 'c1' => 60],
                'heights' => ['1' => 40],
            ],
        ])->assertOk();

        $this->assertSame('No', ProjectCustomer::find($customer['id'])->sheet['rows'][0][2]);

        $this->putJson($sheetRoute, ['sheet' => ['rows' => 'bukan array']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sheet.rows');

        $this->getJson(route('api.project.projects.index'))
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Panel Listrik']);
        $this->getJson(route('api.project.types.index', ['project' => $project['id']]))
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Elektrikal']);
        $this->getJson(route('api.project.customers.index', [
            'project' => $project['id'],
            'type' => $type['id'],
        ]))->assertOk()->assertJsonFragment(['nama' => 'PT Maju Bersama']);

        $this->putJson(route('api.project.projects.update', ['project' => $project['id']]), [
            'nama' => 'Panel Baru',
        ])->assertOk()->assertJsonPath('data.nama', 'Panel Baru');

        $this->putJson(route('api.project.types.update', [
            'project' => $project['id'],
            'type' => $type['id'],
        ]), ['nama' => 'Mekanikal'])->assertOk()->assertJsonPath('data.nama', 'Mekanikal');

        $this->putJson(route('api.project.customers.update', [
            'project' => $project['id'],
            'type' => $type['id'],
            'customer' => $customer['id'],
        ]), ['nama' => 'PT Baru', 'deskripsi' => ''])->assertOk()->assertJsonPath('data.nama', 'PT Baru');

        $this->deleteJson(route('api.project.customers.destroy', [
            'project' => $project['id'],
            'type' => $type['id'],
            'customer' => $customer['id'],
        ]))->assertNoContent();

        $this->deleteJson(route('api.project.types.destroy', [
            'project' => $project['id'],
            'type' => $type['id'],
        ]))->assertNoContent();

        $this->deleteJson(route('api.project.projects.destroy', ['project' => $project['id']]))
            ->assertNoContent();

        $this->assertDatabaseMissing('projects', ['id' => $project['id']]);
    }

    public function test_project_name_is_required(): void
    {
        $this->actingAs($this->admin());

        $this->postJson(route('api.project.projects.store'), ['nama' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');
    }

    public function test_user_without_access_is_forbidden(): void
    {
        $user = User::factory()->create(['permissions' => ['dashboard']]);

        $this->actingAs($user)->get('/pc-logistic/project')->assertForbidden();
        $this->actingAs($user)
            ->postJson(route('api.project.projects.store'), ['nama' => 'Panel'])
            ->assertForbidden();
    }
}

