<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;
use App\Models\User;
use App\Services\Notifikasi\SendPermohonanNotificationService;

class SubmitDraftService
{
    public function __invoke(PermohonanRequest $permohonan, User $user, int $approverId): PermohonanRequest
    {
        $applicantSig = $permohonan->signature_applicant ?: $user->signature?->signature_data;
        $sebelumMenunggu = $permohonan->status === PermohonanRequest::STATUS_MENUNGGU;

        $permohonan->update([
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'approver_id' => $approverId,
            'signature_applicant' => $applicantSig,
            'tanggal_pengajuan' => now()->toDateString(),
            'submitted_at' => now(),
        ]);

        if (! $sebelumMenunggu) {
            app(SendPermohonanNotificationService::class)->handle($permohonan, 'baru');
        }

        return $permohonan;
    }
}
