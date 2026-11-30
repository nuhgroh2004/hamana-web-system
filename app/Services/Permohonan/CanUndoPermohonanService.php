<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class CanUndoPermohonanService
{
    /**
     * Approver boleh membatalkan keputusannya maksimal 2 hari setelah aksi,
     * dihitung per tanggal: aksi Jumat masih bisa dibatalkan sampai Minggu.
     */
    public function __invoke(PermohonanRequest $permohonan): bool
    {
        if ($permohonan->rejected_by_system) {
            return false;
        }

        $at = match ($permohonan->status) {
            PermohonanRequest::STATUS_DISETUJUI => $permohonan->approved_at,
            PermohonanRequest::STATUS_DITOLAK => $permohonan->rejected_at,
            default => null,
        };

        if ($at === null) {
            return false;
        }

        return $at->toDateString() >= now()->subDays(PermohonanRequest::EXPIRY_DAYS)->toDateString();
    }
}
