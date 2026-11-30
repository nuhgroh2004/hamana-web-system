<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class CanCancelPermohonanService
{
    /**
     * Boleh dibatalkan saat masih menunggu, atau maksimal 2 hari setelah
     * disetujui.
     */
    public function __invoke(PermohonanRequest $permohonan): bool
    {
        if ($permohonan->status === PermohonanRequest::STATUS_MENUNGGU) {
            return true;
        }

        return $permohonan->status === PermohonanRequest::STATUS_DISETUJUI
            && $permohonan->approved_at !== null
            && $permohonan->approved_at->gte(now()->subDays(PermohonanRequest::EXPIRY_DAYS));
    }
}
