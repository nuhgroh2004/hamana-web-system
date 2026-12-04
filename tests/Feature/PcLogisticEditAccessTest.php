<?php

namespace Tests\Feature;

use App\Livewire\Pengaturan;
use App\Models\Project;
use App\Models\ProjectCustomer;
use App\Models\ProjectType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class PcLogisticEditAccessTest extends TestCase
{
    use DatabaseTransactions;

    private function customer(): ProjectCustomer
    {
        $project = Project::create(['nama' => 'Proyek Uji']);
        $type = ProjectType::create(['project_id' => $project->id, 'nama' => 'Fabrikasi']);

        return ProjectCustomer::create([
            'project_type_id' => $type->id,
            'nama' => 'Customer Uji',
            'sheet' => [
                'rows' => [
                    ['', '', 'Kode Sage', 'Nama Part', 'Kode Drawing'],
                    ['', '', 'SB.1', 'Part satu (DRW-1)', 'DRW-1'],
                ],
                'widths' => [],
                'heights' => [],
            ],
            'pr_sheet' => [['h'], ['r']],
        ]);
    }

    private function user(array $permissions): User
    {
        return User::factory()->create(['permissions' => $permissions]);
    }

    private function sheetRoute(ProjectCustomer $customer): string
    {
        return route('api.project.customers.sheet', [
            'project' => $customer->type->project_id,
            'type' => $customer->project_type_id,
            'customer' => $customer->id,
        ]);
    }

    private function prRoute(ProjectCustomer $customer): string
    {
        return route('api.pr-list.customers.sheet', $customer);
    }

    private function payload(?string $name = null, ?string $drawing = null): array
    {
        return ['sheet' => [
            'rows' => [
                ['', '', 'Kode Sage', 'Nama Part', 'Kode Drawing'],
                ['', '', 'SB.1', $name ?? 'Part satu (DRW-1)', $drawing ?? 'DRW-1'],
            ],
            'widths' => ['c0' => 50],
            'heights' => [],
        ]];
    }

    private function commentPayload(string $id, string $text, int $row = 3): array
    {
        $payload = $this->payload();
        $payload['sheet']['comments'] = [[
            'id' => $id,
            'row' => $row,
            'col' => 4,
            'text' => $text,
        ]];

        return $payload;
    }

    public function test_user_without_edit_right_can_only_view_the_bom(): void
    {
        $customer = $this->customer();

        $this->actingAs($this->user(['project']))
            ->putJson($this->sheetRoute($customer), $this->payload('Nama lain', 'DRW-9'))
            ->assertForbidden();
    }

    public function test_engineering_user_can_only_change_the_drawing_column(): void
    {
        $customer = $this->customer();
        $user = $this->user(['project', 'project-bom-engineering']);

        $this->actingAs($user)
            ->putJson($this->sheetRoute($customer), $this->payload(null, 'DRW-9'))
            ->assertOk();

        $this->assertSame('DRW-9', $customer->fresh()->sheet['rows'][1][4]);

        $this->actingAs($user)
            ->putJson($this->sheetRoute($customer), $this->payload('Nama diubah', 'DRW-9'))
            ->assertForbidden();
    }

    public function test_engineering_user_can_change_drawing_qty_and_uom(): void
    {
        $customer = $this->customer();
        $user = $this->user(['project', 'project-bom-engineering']);
        $payload = $this->payload();
        $payload['sheet']['rows'][1][4] = 'DRW-9';
        $payload['sheet']['rows'][1][5] = '12';
        $payload['sheet']['rows'][1][6] = 'PCS';

        $this->actingAs($user)
            ->putJson($this->sheetRoute($customer), $payload)
            ->assertOk();

        $this->assertSame(['DRW-9', '12', 'PCS'], array_slice($customer->fresh()->sheet['rows'][1], 4, 3));
    }

    public function test_comment_is_saved_with_its_author(): void
    {
        $customer = $this->customer();
        $user = $this->user(['project', 'project-bom-engineering']);

        $this->actingAs($user)
            ->putJson($this->sheetRoute($customer), $this->commentPayload('c1', 'Tolong cek gambar'))
            ->assertOk();

        $comment = $customer->fresh()->sheet['comments'][0];
        $this->assertSame($user->id, $comment['user_id']);
        $this->assertSame('Tolong cek gambar', $comment['text']);
    }

    public function test_only_the_author_can_change_or_delete_a_comment(): void
    {
        $customer = $this->customer();
        $author = $this->user(['project', 'project-bom-edit']);
        $other = $this->user(['project', 'project-bom-edit']);

        $this->actingAs($author)
            ->putJson($this->sheetRoute($customer), $this->commentPayload('c1', 'Awal'))
            ->assertOk();

        $this->actingAs($other)
            ->putJson($this->sheetRoute($customer), $this->commentPayload('c1', 'Diubah'))
            ->assertForbidden();

        // Komentar yang hilang dari payload berarti dihapus: bukan hak pengguna lain.
        $this->actingAs($other)
            ->putJson($this->sheetRoute($customer), $this->payload())
            ->assertForbidden();

        $this->actingAs($author)
            ->putJson($this->sheetRoute($customer), $this->commentPayload('c1', 'Diubah'))
            ->assertOk();

        $this->assertSame('Diubah', $customer->fresh()->sheet['comments'][0]['text']);
    }

    public function test_full_bom_editor_and_admin_can_change_any_column(): void
    {
        $customer = $this->customer();

        $this->actingAs($this->user(['project', 'project-bom-edit']))
            ->putJson($this->sheetRoute($customer), $this->payload('Nama baru', 'DRW-9'))
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->putJson($this->sheetRoute($customer), $this->payload('Nama admin', 'DRW-10'))
            ->assertOk();
    }

    public function test_pr_edit_requires_its_own_permission(): void
    {
        $customer = $this->customer();
        $payload = ['pr_sheet' => [[['h']], [['r']]]];

        $this->actingAs($this->user(['pr-list']))
            ->putJson($this->prRoute($customer), $payload)
            ->assertForbidden();

        $this->actingAs($this->user(['pr-list', 'pr-list-fabrikasi-edit']))
            ->putJson($this->prRoute($customer), $payload)
            ->assertOk();
    }

    public function test_pr_status_requires_its_own_permission(): void
    {
        $customer = $this->customer();
        $route = route('api.pr-list.customers.status', $customer);

        $this->actingAs($this->user(['pr-list']))
            ->patchJson($route, ['status' => 'sudah'])
            ->assertForbidden();

        $this->actingAs($this->user(['pr-list', 'pr-list-status-edit']))
            ->patchJson($route, ['status' => 'sudah'])
            ->assertOk();

        $this->assertSame('sudah', $customer->fresh()->pr_status);

        $this->actingAs($this->user(['pr-list', 'pr-list-status-edit']))
            ->patchJson($route, ['status' => 'bukan-status'])
            ->assertUnprocessable();
    }

    public function test_pr_status_dropdown_only_renders_for_editors(): void
    {
        $this->customer();

        $this->actingAs($this->user(['pr-list']))
            ->get(route('pr-list.index'))
            ->assertOk()
            ->assertSee('pr-status-view', false)
            ->assertDontSee('pr-status-btn', false);

        $this->actingAs($this->user(['pr-list', 'pr-list-status-edit']))
            ->get(route('pr-list.index'))
            ->assertOk()
            ->assertSee('pr-status-btn', false);
    }

    public function test_pr_viewer_can_export_the_sheets_as_xlsx(): void
    {
        $customer = $this->customer();
        $customer->pr_sheet = [
            [['RQNHSEQ', 'DATE'], ['1', '2026-01-01']],
            [['RQNHSEQ', 'RQNLREV'], ['1', 'A']],
            [['RQNHSEQ', 'OPTFIELD', 'VALUE'], ['1', 'Proyek', 'Asian STD']],
        ];
        $customer->save();

        $response = $this->actingAs($this->user(['pr-list']))
            ->post(route('api.pr-list.customers.sheet.export', $customer), [
                'pr_sheet' => $customer->pr_sheet,
            ]);

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));

        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;

        $this->assertTrue($zip->open($path) === true);

        $workbook = $zip->getFromName('xl/workbook.xml');

        $names = [
            'Requisitions',
            'Requisition_Lines',
            'Requisition_Comments',
            'Requisition_Header_Opt__Fields',
            'Requisition_Detail_Opt__Fields',
            'Requisition_Vendors',
        ];

        foreach ($names as $name) {
            $this->assertStringContainsString('name="'.$name.'"', $workbook);
            $this->assertStringContainsString('<definedName name="'.$name.'">', $workbook);
        }

        $zip->close();

        // Sheet tanpa data tetap berisi judul kolom template.
        $reader = new Reader;
        $reader->open($path);
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];

            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }

            $sheets[$sheet->getName()] = $rows;
        }

        $reader->close();
        @unlink($path);

        $this->assertSame(
            ['RQNHSEQ', 'DATE', 'RQNNUMBER', 'EXPARRIVAL', 'DESCRIPTIO', 'COMMENT', 'REQUESTBY', 'STCODE'],
            $sheets['Requisitions'][0],
        );
        $this->assertSame(['RQNHSEQ', 'VDCODE', 'CURRENCY', 'RATE', 'SPREAD', 'RATETYPE', 'RATEMATCH', 'RATEDATE', 'RATEOPER'], $sheets['Requisition_Vendors'][0]);
        $this->assertCount(1, $sheets['Requisition_Vendors']);
        $this->assertSame(['RQNHSEQ', 'DATE'], array_slice($sheets['Requisitions'][0], 0, 2));
        $this->assertSame('1', (string) $sheets['Requisitions'][1][0]);
        $this->assertSame('1', (string) $sheets['Requisition_Lines'][1][0]);
        $this->assertSame('Asian STD', $sheets['Requisition_Header_Opt__Fields'][1][2]);
    }

    public function test_group_switch_grants_pages_but_not_edit_rights(): void
    {
        $user = $this->user([]);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(Pengaturan::class)
            ->call('toggleGroup', $user->id, 2, true);

        $permissions = $user->fresh()->permissionList();

        $this->assertContains('project', $permissions);
        $this->assertContains('pr-list', $permissions);
        $this->assertNotContains('project-bom-edit', $permissions);
        $this->assertNotContains('project-bom-engineering', $permissions);
        $this->assertNotContains('pr-list-fabrikasi-edit', $permissions);
        $this->assertNotContains('pr-list-status-edit', $permissions);
    }

    public function test_page_attribute_reflects_the_granted_edit_level(): void
    {
        $customer = $this->customer();
        $route = route('project.part-fabrikasi', [
            'project' => $customer->type->project_id,
            'type' => $customer->project_type_id,
            'customer' => $customer->id,
        ]);

        $this->actingAs($this->user(['project', 'project-bom-engineering']))
            ->get($route)
            ->assertOk()
            ->assertSee('data-bom-access="drawing"', false);

        $this->actingAs($this->user(['project']))
            ->get($route)
            ->assertOk()
            ->assertSee('data-bom-access="view"', false);
    }
}
