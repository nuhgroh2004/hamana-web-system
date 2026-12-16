<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductionProjectTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_create_update_and_delete_production_projects(): void
    {
        $this->get(route('dashboard-produksi.index'))
            ->assertOk()
            ->assertSee('id="steps"', false);

        $id = $this->postJson(route('dashboard-produksi.proyek.store'), [
            'unit_number' => 'TEST-1',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ])->assertCreated()
            ->assertJsonPath('data.pickup_date', '2026-12-20')
            ->json('data.id');

        $this->get(route('dashboard-produksi.index'))
            ->assertOk()
            ->assertSee('TEST-1');

        $this->putJson(route('dashboard-produksi.proyek.update', ['project' => $id]), [
            'unit_number' => 'TEST-1',
            'model' => 'Car Carrier Baru',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-21',
        ])->assertOk()->assertJsonPath('data.model', 'Car Carrier Baru');

        $this->deleteJson(route('dashboard-produksi.proyek.destroy', ['project' => $id]))
            ->assertNoContent();

        $this->assertDatabaseMissing('production_projects', ['id' => $id]);
    }

    public function test_project_fields_are_required_and_unit_number_is_unique(): void
    {
        $this->postJson(route('dashboard-produksi.proyek.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit_number', 'model', 'type', 'customer']);

        $data = [
            'unit_number' => 'TEST-2',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ];

        $this->postJson(route('dashboard-produksi.proyek.store'), $data)->assertCreated();
        $this->postJson(route('dashboard-produksi.proyek.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('unit_number');
    }

    public function test_project_can_be_created_without_pickup_date_for_a_process(): void
    {
        $this->postJson(route('dashboard-produksi.proyek.store'), [
            'unit_number' => 'TEST-4',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'step' => 3,
        ])->assertCreated()
            ->assertJsonPath('data.pickup_date', null)
            ->assertJsonPath('data.step', 3);
    }

    public function test_guest_can_update_process_progress(): void
    {
        $id = $this->postJson(route('dashboard-produksi.proyek.store'), [
            'unit_number' => 'TEST-3',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ])->assertCreated()->json('data.id');

        $this->putJson(route('dashboard-produksi.proyek.progress', ['project' => $id]), [
            'step' => 2,
            'percent' => 55,
        ])->assertOk()
            ->assertJsonPath('data.progress.2', 55)
            ->assertJsonPath('data.progress.0', 0)
            ->assertJsonStructure(['data' => ['progress_at']]);

        $this->assertDatabaseHas('production_projects', ['id' => $id]);

        $this->putJson(route('dashboard-produksi.proyek.progress', ['project' => $id]), [
            'step' => 8,
            'percent' => 101,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['step', 'percent']);
    }
}
