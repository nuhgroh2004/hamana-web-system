<?php

namespace App\Http\Controllers\Permohonan;

use App\Http\Controllers\Controller;
use App\Models\PermohonanAttachment;
use App\Models\PermohonanRequest;
use App\Services\Permohonan\ApprovePermohonanService;
use App\Services\Permohonan\CanCancelPermohonanService;
use App\Services\Permohonan\CanUndoPermohonanService;
use App\Services\Permohonan\CancelPermohonanService;
use App\Services\Permohonan\DeleteDraftService;
use App\Services\Permohonan\FormatPermohonanService;
use App\Services\Permohonan\GeneratePermohonanPdfService;
use App\Services\Permohonan\GetActiveEmployeesService;
use App\Services\Permohonan\GetPermohonanMasukService;
use App\Services\Permohonan\GetPermohonanSayaService;
use App\Services\Permohonan\GetSatpamPermohonanService;
use App\Services\Permohonan\GetUserContextService;
use App\Services\Permohonan\GetSignatureService;
use App\Services\Permohonan\RejectPermohonanService;
use App\Services\Permohonan\StorePermohonanAttachmentService;
use App\Services\Permohonan\StorePermohonanService;
use App\Services\Permohonan\SubmitDraftService;
use App\Services\Permohonan\UndoPermohonanService;
use App\Services\Permohonan\UpdatePermohonanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermohonanController extends Controller
{
    public function __construct(
        private GetUserContextService $getUserContext,
        private GetSignatureService $getSignature,
        private GetActiveEmployeesService $getActiveEmployees,
        private FormatPermohonanService $format,
        private StorePermohonanService $storePermohonan,
        private UpdatePermohonanService $updatePermohonan,
        private StorePermohonanAttachmentService $storeAttachment,
        private SubmitDraftService $submitDraft,
        private CanCancelPermohonanService $canCancel,
        private CancelPermohonanService $cancelPermohonan,
        private CanUndoPermohonanService $canUndo,
        private UndoPermohonanService $undoPermohonan,
        private DeleteDraftService $deleteDraft,
        private GetPermohonanSayaService $getPermohonanSaya,
        private GetPermohonanMasukService $getPermohonanMasuk,
        private ApprovePermohonanService $approvePermohonan,
        private RejectPermohonanService $rejectPermohonan,
    ) {}

    public function getUserContext(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => ($this->getUserContext)($request->user()),
            'signature' => ($this->getSignature)($request->user()),
        ]);
    }

    public function getActiveEmployees(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ($this->getActiveEmployees)($request->user()->id),
        ]);
    }

    public function indexSaya(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ($this->getPermohonanSaya)($request->user()),
        ]);
    }

    public function show(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json(['success' => true, 'data' => ($this->format)($permohonan)]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'form_type' => ['required', 'string'],
            'status' => ['required', 'in:draft,menunggu'],
            'approver_id' => ['nullable', 'exists:users,id'],
            'lampiran_kind' => ['nullable', 'in:lampiran,surat_dokter'],
        ]);

        if ($request->input('status') === PermohonanRequest::STATUS_MENUNGGU && ! $request->input('approver_id')) {
            return response()->json(['success' => false, 'message' => 'Pilih atasan / approver.'], 422);
        }

        $permohonan = ($this->storePermohonan)($request->user(), $request);
        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json([
            'success' => true,
            'message' => $permohonan->status === PermohonanRequest::STATUS_DRAFT ? 'Draft disimpan.' : 'Permohonan dikirim.',
            'data' => ($this->format)($permohonan),
        ]);
    }

    public function submitDraft(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate(['approver_id' => ['required', 'exists:users,id']]);

        $permohonan = ($this->submitDraft)($permohonan, $request->user(), (int) $request->input('approver_id'));
        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json(['success' => true, 'message' => 'Permohonan dikirim.', 'data' => ($this->format)($permohonan)]);
    }

    public function update(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! in_array($permohonan->status, [PermohonanRequest::STATUS_DRAFT, PermohonanRequest::STATUS_MENUNGGU], true)) {
            return response()->json(['success' => false, 'message' => 'Permohonan yang sudah diproses tidak dapat diubah.'], 422);
        }

        $data = $request->validate([
            'form_data' => ['nullable', 'array'],
            'tanggal_pengajuan' => ['nullable', 'date'],
            'status' => ['nullable', 'in:draft,menunggu'],
            'approver_id' => ['nullable', 'exists:users,id'],
        ]);

        if (($data['status'] ?? null) === PermohonanRequest::STATUS_MENUNGGU
            && empty($data['approver_id'])
            && ! $permohonan->approver_id) {
            return response()->json(['success' => false, 'message' => 'Pilih atasan / approver.'], 422);
        }

        $permohonan = ($this->updatePermohonan)($permohonan, $data);
        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json([
            'success' => true,
            'message' => 'Permohonan berhasil diperbarui.',
            'data' => ($this->format)($permohonan),
        ]);
    }

    public function uploadAttachment(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kind' => ['nullable', 'in:'.PermohonanAttachment::KIND_LAMPIRAN.','.PermohonanAttachment::KIND_SURAT_DOKTER],
        ]);

        $kind = $request->input('kind', PermohonanAttachment::KIND_LAMPIRAN);

        if ($kind === PermohonanAttachment::KIND_LAMPIRAN
            && $permohonan->attachments()->where('kind', $kind)->count() >= 5) {
            return response()->json(['success' => false, 'message' => 'Maksimal 5 berkas lampiran.'], 422);
        }

        ($this->storeAttachment)($permohonan, $request->file('file'), $kind);
        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json([
            'success' => true,
            'message' => 'Lampiran berhasil diunggah.',
            'data' => ($this->format)($permohonan),
        ]);
    }

    public function cancel(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! ($this->canCancel)($permohonan)) {
            return response()->json([
                'success' => false,
                'message' => 'Permohonan ini tidak dapat dibatalkan lagi.',
            ], 422);
        }

        $permohonan = ($this->cancelPermohonan)($permohonan);
        $permohonan->load(['approver.employee', 'user.employee', 'attachments']);

        return response()->json(['success' => true, 'message' => 'Permohonan dibatalkan.', 'data' => ($this->format)($permohonan)]);
    }

    public function destroy(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($permohonan->status !== PermohonanRequest::STATUS_DRAFT) {
            return response()->json(['success' => false, 'message' => 'Hanya draft yang bisa dihapus.'], 422);
        }

        ($this->deleteDraft)($permohonan);

        return response()->json(['success' => true, 'message' => 'Draft dihapus.']);
    }

    public function indexMasuk(Request $request): JsonResponse
    {
        $result = ($this->getPermohonanMasuk)($request->user(), $request);
        $userId = $request->user()->id;

        $items = $result['items']->map(function (array $item) use ($userId) {
            $item['mine'] = ($item['ap']['id'] ?? null) === $userId;

            return $item;
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => $result['meta'],
        ]);
    }

    public function indexSatpam(GetSatpamPermohonanService $getPermohonan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $getPermohonan(),
        ]);
    }

    public function pdf(
        Request $request,
        PermohonanRequest $permohonan,
        GeneratePermohonanPdfService $pdfService,
    ) {
        $user = $request->user();
        $allowed = $user->isAdmin()
            || $permohonan->user_id === $user->id
            || $permohonan->approver_id === $user->id
            || $permohonan->isHrdRecipient($user->id)
            || $user->canViewAllIncomingRequests()
            || ($user->canAccess('page-satpam') && $permohonan->isSatpamVisible());

        abort_unless($allowed, 403);

        return ($pdfService)($permohonan);
    }

    public function approve(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->approver_id !== $request->user()->id) {
            abort(403);
        }

        if ($permohonan->status !== PermohonanRequest::STATUS_MENUNGGU || $permohonan->isExpired()) {
            return response()->json(['success' => false, 'message' => 'Permohonan sudah diproses.'], 422);
        }

        $permohonan = ($this->approvePermohonan)($permohonan, $request->user());
        $permohonan->load(['user.employee', 'approver.employee', 'attachments']);

        return response()->json(['success' => true, 'message' => 'Disetujui.', 'data' => ($this->format)($permohonan)]);
    }

    public function reject(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->approver_id !== $request->user()->id) {
            abort(403);
        }

        if ($permohonan->status !== PermohonanRequest::STATUS_MENUNGGU || $permohonan->isExpired()) {
            return response()->json(['success' => false, 'message' => 'Permohonan sudah diproses.'], 422);
        }

        $request->validate(['alasan' => ['required', 'string', 'max:500']]);

        $permohonan = ($this->rejectPermohonan)($permohonan, $request->input('alasan'));
        $permohonan->load(['user.employee', 'approver.employee', 'attachments']);

        return response()->json(['success' => true, 'message' => 'Ditolak.', 'data' => ($this->format)($permohonan)]);
    }

    public function undo(Request $request, PermohonanRequest $permohonan): JsonResponse
    {
        if ($permohonan->approver_id !== $request->user()->id) {
            abort(403);
        }

        if (! ($this->canUndo)($permohonan)) {
            return response()->json([
                'success' => false,
                'message' => 'Keputusan hanya bisa dibatalkan maksimal 2 hari setelah aksi.',
            ], 422);
        }

        $permohonan = ($this->undoPermohonan)($permohonan);
        $permohonan->load(['user.employee', 'approver.employee', 'attachments']);

        return response()->json([
            'success' => true,
            'message' => 'Keputusan dibatalkan, permohonan kembali menunggu.',
            'data' => ($this->format)($permohonan),
        ]);
    }
}

