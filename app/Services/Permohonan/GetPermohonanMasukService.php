<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GetPermohonanMasukService
{
    private const PER_PAGE = 10;

    public function __construct(
        private FormatPermohonanService $format,
        private ExpirePermohonanService $expire,
    ) {}

    public function __invoke(User $user, Request $request): array
    {
        ($this->expire)();

        $viewAll = $user->canViewAllIncomingRequests();

        $base = PermohonanRequest::query()
            ->when(! $viewAll, function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('approver_id', $user->id)
                        ->orWhere(function ($copy) use ($user) {
                            $copy->whereIn('form_type', [PermohonanRequest::TYPE_RESIGN, PermohonanRequest::TYPE_KONTRAK])
                                ->where('form_data->penerima_hrd->id', $user->id);
                        });
                });
            })
            ->where('status', '!=', PermohonanRequest::STATUS_DRAFT);

        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $base->whereHas('user', function ($uq) use ($search) {
                $uq->where('name', 'like', "%{$search}%")
                    ->orWhereHas('employee', fn ($eq) => $eq->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('date')) {
            $base->whereDate('tanggal_pengajuan', Carbon::parse($request->input('date'))->toDateString());
        } else {
            if ($request->filled('month')) {
                $base->whereMonth('tanggal_pengajuan', (int) $request->input('month') + 1);
            }
            if ($request->filled('year')) {
                $base->whereYear('tanggal_pengajuan', (int) $request->input('year'));
            }
        }

        $statusCounts = (clone $base)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'all' => (int) $statusCounts->sum(),
            'menunggu' => (int) ($statusCounts[PermohonanRequest::STATUS_MENUNGGU] ?? 0),
            'disetujui' => (int) ($statusCounts[PermohonanRequest::STATUS_DISETUJUI] ?? 0),
            'ditolak' => (int) ($statusCounts[PermohonanRequest::STATUS_DITOLAK] ?? 0),
        ];

        $query = clone $base;
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        // 10 permohonan teratas, bukan per hari.
        $paginator = $query
            ->with(['user.employee', 'approver.employee', 'attachments'])
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return [
            'items' => collect($paginator->items())->map($this->format)->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'counts' => $counts,
            ],
        ];
    }
}
