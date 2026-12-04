<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCustomer;
use App\Models\ProjectType;
use App\Services\Project\CreateProjectCustomerService;
use App\Services\Project\DeleteProjectCustomerService;
use App\Services\Project\GetProjectCustomersService;
use App\Services\Project\UpdateProjectCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectCustomerController extends Controller
{
    public function index(
        Project $project,
        ProjectType $type,
        GetProjectCustomersService $getCustomers,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        return response()->json(['data' => $getCustomers->handle($type)]);
    }

    public function store(
        Project $project,
        ProjectType $type,
        Request $request,
        CreateProjectCustomerService $createCustomer,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-create'), 403);

        $this->ensureTypeBelongsToProject($project, $type);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($createCustomer->handle($type, $data)),
        ], 201);
    }

    public function update(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        Request $request,
        UpdateProjectCustomerService $updateCustomer,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-edit'), 403);

        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($updateCustomer->handle($customer, $data)),
        ]);
    }

    public function destroy(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        Request $request,
        DeleteProjectCustomerService $deleteCustomer,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-delete'), 403);

        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $deleteCustomer->handle($customer);

        return response()->json(null, 204);
    }

    public function saveSheet(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        Request $request,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $user = $request->user();
        $full = (bool) $user?->canAccess('project-bom-edit');
        $drawing = (bool) $user?->canAccess('project-bom-engineering');

        abort_unless($full || $drawing, 403, 'Anda hanya dapat melihat BOM Part Fabrikasi.');

        $data = $request->validate([
            'sheet' => ['required', 'array'],
            'sheet.rows' => ['required', 'array', 'max:5000'],
            'sheet.rows.*' => ['array', 'max:30'],
            'sheet.rows.*.*' => ['nullable', 'string', 'max:2000'],
            'sheet.widths' => ['nullable', 'array', 'max:30'],
            'sheet.widths.*' => ['nullable', 'integer', 'min:20', 'max:2000'],
            'sheet.heights' => ['nullable', 'array', 'max:5000'],
            'sheet.heights.*' => ['nullable', 'integer', 'min:20', 'max:500'],
            'sheet.comments' => ['nullable', 'array', 'max:20000'],
            'sheet.comments.*.id' => ['required', 'string', 'max:64', 'distinct'],
            'sheet.comments.*.row' => ['required', 'integer', 'min:1', 'max:5000'],
            'sheet.comments.*.col' => ['required', 'integer', 'in:4,5,6'],
            'sheet.comments.*.text' => ['required', 'string', 'max:2000'],
            'sheet.history' => ['nullable', 'array', 'max:20000'],
            'sheet.history.*.row' => ['required', 'integer', 'min:1', 'max:5000'],
            'sheet.history.*.col' => ['required', 'integer', 'in:5,6,7,8'],
            'sheet.history.*.from' => ['nullable', 'string', 'max:2000'],
            'sheet.history.*.to' => ['nullable', 'string', 'max:2000'],
            'sheet.history.*.user_id' => ['nullable', 'integer'],
            'sheet.history.*.user_name' => ['nullable', 'string', 'max:100'],
            'sheet.history.*.at' => ['nullable', 'string', 'max:40'],
        ]);

        // Engineering hanya boleh mengubah kolom E-G (Kode Drawing, Qty/Unit, Uom).
        if (! $full) {
            $before = $customer->sheet['rows'] ?? [];
            $after = $data['sheet']['rows'];

            for ($i = 0, $rows = max(count($before), count($after)); $i < $rows; $i++) {
                $old = $before[$i] ?? [];
                $new = $after[$i] ?? [];

                for ($c = 0, $cols = max(count($old), count($new)); $c < $cols; $c++) {
                    if (! in_array($c, [4, 5, 6], true)
                        && trim((string) ($old[$c] ?? '')) !== trim((string) ($new[$c] ?? ''))) {
                        abort(403, 'Engineering hanya boleh mengubah Kode Drawing, Qty/Unit, dan Uom.');
                    }
                }
            }
        }

        // Komentar: penulis ditentukan server; pengguna lain hanya boleh melihat.
        $existing = [];

        foreach (($customer->sheet['comments'] ?? []) as $comment) {
            if (is_array($comment) && isset($comment['id'])) {
                $existing[(string) $comment['id']] = $comment;
            }
        }

        $incoming = $data['sheet']['comments'] ?? [];
        $incomingIds = array_map('strval', array_column($incoming, 'id'));
        $kept = [];
        $now = now()->toIso8601String();

        foreach ($incoming as $comment) {
            $id = (string) $comment['id'];
            $previous = $existing[$id] ?? null;

            if ($previous === null) {
                $kept[] = [
                    'id' => $id,
                    'row' => (int) $comment['row'],
                    'col' => (int) $comment['col'],
                    'text' => $comment['text'],
                    'user_id' => $user->id,
                    'user_name' => $user->name ?: $user->email,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                continue;
            }

            $mine = (int) ($previous['user_id'] ?? 0) === (int) $user->id;

            if (! $mine && (
                (int) ($previous['col'] ?? 0) !== (int) $comment['col']
                || trim((string) ($previous['text'] ?? '')) !== trim((string) $comment['text'])
            )) {
                abort(403, 'Komentar milik pengguna lain hanya dapat dilihat.');
            }

            $next = array_merge($previous, [
                'row' => (int) $comment['row'],
                'col' => (int) $comment['col'],
                'text' => $comment['text'],
            ]);

            if ($mine) {
                $next['updated_at'] = $now;
            }

            $kept[] = $next;
        }

        foreach ($existing as $id => $previous) {
            if (! in_array((string) $id, $incomingIds, true)
                && (int) ($previous['user_id'] ?? 0) !== (int) $user->id) {
                abort(403, 'Komentar milik pengguna lain hanya dapat dilihat.');
            }
        }

        $data['sheet']['comments'] = $kept;

        $customer->sheet = $data['sheet'];
        $customer->save();

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }

    private function ensureTypeBelongsToProject(Project $project, ProjectType $type): void
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);
    }

    private function ensureCustomerBelongsToType(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
    ): void {
        $this->ensureTypeBelongsToProject($project, $type);

        abort_unless((int) $customer->project_type_id === (int) $type->id, 404);
    }

    private function payload(ProjectCustomer $customer): array
    {
        return [
            'id' => $customer->id,
            'nama' => $customer->nama,
            'deskripsi' => $customer->deskripsi,
            'created_at' => $customer->created_at?->toIso8601String(),
            'updated_at' => $customer->updated_at?->toIso8601String(),
        ];
    }
}
