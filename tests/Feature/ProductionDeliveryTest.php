<?php

namespace Tests\Feature;

use App\Models\ProductionProject;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductionDeliveryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_create_update_and_delete_pickup_schedules(): void
    {
        $project = ProductionProject::query()->create([
            'unit_number' => 'DEL-1',
            'model' => 'Car Carrier',
            'type' => 'Open Deck',
            'customer' => 'PT Uji',
            'pickup_date' => '2026-12-20',
        ]);

        $id = $this->postJson(route('dashboard-produksi.pengiriman.store'), [
            'project_id' => $project->id,
            'pickup_date' => '2026-12-20',
            'pickup_time' => '09:00',
            'picker' => 'Driver A',
            'status' => 'sched',
        ])->assertCreated()
            ->assertJsonPath('data.pickup_date', '2026-12-20')
            ->assertJsonPath('data.status', 'sched')
            ->json('data.id');

        $this->get(route('dashboard-produksi.delivery'))
            ->assertOk()
            ->assertSee('DEL-1')
            ->assertSee('"status":"sched"', false);

        $this->putJson(route('dashboard-produksi.pengiriman.update', ['delivery' => $id]), [
            'project_id' => $project->id,
            'pickup_date' => '2026-12-21',
            'pickup_time' => '10:30',
            'picker' => 'Driver B',
            'status' => 'done',
        ])->assertOk()
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.picker', 'Driver B');

        $this->deleteJson(route('dashboard-produksi.pengiriman.destroy', ['delivery' => $id]))
            ->assertNoContent();

        $this->assertDatabaseMissing('production_deliveries', ['id' => $id]);
    }

    public function test_pickup_schedule_fields_are_validated(): void
    {
        $this->postJson(route('dashboard-produksi.pengiriman.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['project_id', 'status']);

        $this->postJson(route('dashboard-produksi.pengiriman.store'), [
            'project_id' => 999999,
            'pickup_date' => 'bukan-tanggal',
            'pickup_time' => '25:00',
            'status' => 'hilang',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['project_id', 'pickup_date', 'pickup_time', 'status']);
    }
}
