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
            'production_number' => 'TEST-1',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'started_at' => '2026-12-16T08:00',
            'defect_status' => 'Ada defect',
            'notes' => 'Catatan uji',
        ])->assertCreated()
            ->assertJsonPath('data.started_at', '2026-12-16T08:00')
            ->assertJsonPath('data.finished_at', null)
            ->assertJsonPath('data.defect_status', 'Ada defect')
            ->assertJsonPath('data.notes', 'Catatan uji')
            ->json('data.id');

        $this->get(route('dashboard-produksi.index'))
            ->assertOk()
            ->assertSee('TEST-1');

        $this->putJson(route('dashboard-produksi.proyek.update', ['project' => $id]), [
            'production_number' => 'TEST-1',
            'model' => 'Car Carrier Baru',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'finished_at' => '2026-12-17T16:30',
        ])->assertOk()
            ->assertJsonPath('data.model', 'Car Carrier Baru')
            ->assertJsonPath('data.finished_at', '2026-12-17T16:30');

        $this->deleteJson(route('dashboard-produksi.proyek.destroy', ['project' => $id]))
            ->assertNoContent();

        $this->assertDatabaseMissing('production_projects', ['id' => $id]);
    }

    public function test_project_fields_are_required_and_production_number_is_unique(): void
    {
        $this->postJson(route('dashboard-produksi.proyek.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['production_number', 'model', 'type', 'customer']);

        $data = [
            'production_number' => 'TEST-2',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
        ];

        $this->postJson(route('dashboard-produksi.proyek.store'), $data)->assertCreated();
        $this->postJson(route('dashboard-produksi.proyek.store'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('production_number');
    }

    public function test_project_can_be_created_without_dates_for_a_process(): void
    {
        $this->postJson(route('dashboard-produksi.proyek.store'), [
            'production_number' => 'TEST-4',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'step' => 3,
        ])->assertCreated()
            ->assertJsonPath('data.started_at', null)
            ->assertJsonPath('data.finished_at', null)
            ->assertJsonPath('data.step', 3);
    }

    public function test_guest_can_update_process_progress(): void
    {
        $id = $this->postJson(route('dashboard-produksi.proyek.store'), [
            'production_number' => 'TEST-3',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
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
