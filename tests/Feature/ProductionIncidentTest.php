<?php

namespace Tests\Feature;

use App\Models\ProductionProject;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductionIncidentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_create_update_and_delete_incidents(): void
    {
        $project = ProductionProject::query()->create([
            'unit_number' => 'INC-1',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ]);

        $other = ProductionProject::query()->create([
            'unit_number' => 'INC-2',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ]);

        $id = $this->postJson(route('dashboard-produksi.insiden.store'), [
            'project_id' => $project->id,
            'date' => '2026-12-11',
            'title' => 'Rem blong',
            'severity' => 'Tinggi',
            'step' => 2,
            'note' => 'Perlu pengecekan ulang.',
        ])->assertCreated()
            ->assertJsonPath('data.severity', 'Tinggi')
            ->assertJsonPath('data.date', '2026-12-11')
            ->json('data.id');

        $this->get(route('dashboard-produksi.safety'))
            ->assertOk()
            ->assertSee('Rem blong');

        $this->putJson(route('dashboard-produksi.insiden.update', ['incident' => $id]), [
            'project_id' => $other->id,
            'date' => '2026-12-12',
            'title' => 'Rem blong',
            'severity' => 'Rendah',
            'step' => 3,
            'note' => 'Sudah diperbaiki.',
        ])->assertOk()
            ->assertJsonPath('data.project_id', $other->id)
            ->assertJsonPath('data.severity', 'Rendah');

        $this->deleteJson(route('dashboard-produksi.insiden.destroy', ['incident' => $id]))
            ->assertNoContent();

        $this->assertDatabaseMissing('production_incidents', ['id' => $id]);
    }

    public function test_incident_can_be_saved_without_impacted_project(): void
    {
        $id = $this->postJson(route('dashboard-produksi.insiden.store'), [
            'date' => '2026-12-11',
            'title' => 'Tidak terkait proyek',
            'severity' => 'Rendah',
            'step' => 0,
            'note' => '',
        ])->assertCreated()
            ->assertJsonPath('data.project_id', null)
            ->json('data.id');

        $this->get(route('dashboard-produksi.safety'))
            ->assertOk()
            ->assertSee('Tidak terkait proyek');

        $this->deleteJson(route('dashboard-produksi.insiden.destroy', ['incident' => $id]))
            ->assertNoContent();
    }

    public function test_incident_fields_are_validated(): void
    {
        $this->postJson(route('dashboard-produksi.insiden.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date', 'title', 'severity', 'step']);

        $this->postJson(route('dashboard-produksi.insiden.store'), [
            'project_id' => 999999,
            'date' => '2026-12-11',
            'title' => 'Uji',
            'severity' => 'Berat',
            'step' => 8,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['project_id', 'severity', 'step']);
    }
}
