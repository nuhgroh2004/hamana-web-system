<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class UndoPermohonanService
{
    /**
     * Kembalikan permohonan yang sudah diputuskan menjadi menunggu lagi.
     * Tenggat 2 hari dihitung ulang agar tidak langsung ditolak sistem.
     */
    public function __invoke(PermohonanRequest $permohonan): PermohonanRequest
    {
        $permohonan->update([
            'status' => PermohonanRequest::STATUS_MENUNGGU,
            'submitted_at' => now(),
            'approved_at' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            'rejected_by_system' => false,
            'signature_approver' => null,
        ]);

        return $permohonan;
    }
}
