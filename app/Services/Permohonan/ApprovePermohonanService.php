<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;
use App\Models\User;
use App\Services\Notifikasi\SendPermohonanNotificationService;

class ApprovePermohonanService
{
    public function __invoke(PermohonanRequest $permohonan, User $approver): PermohonanRequest
    {
        $data = $permohonan->form_data ?? [];
        if ($permohonan->form_type === PermohonanRequest::TYPE_CUTI) {
            $data['atasan_tanggal'] = now()->toDateString();
        }

        $permohonan->update([
            'status' => PermohonanRequest::STATUS_DISETUJUI,
            'approved_at' => now(),
            'signature_approver' => $approver->signature?->signature_data,
            'form_data' => $data,
        ]);

        app(SendPermohonanNotificationService::class)->handle($permohonan, 'disetujui');

        return $permohonan;
    }
}
