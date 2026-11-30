<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class ExpirePermohonanService
{
    /**
     * Tolak otomatis permohonan yang masih menunggu lebih dari 2 hari.
     */
    public function __invoke(): int
    {
        $cutoff = now()->subDays(PermohonanRequest::EXPIRY_DAYS);

        return PermohonanRequest::query()
            ->where('status', PermohonanRequest::STATUS_MENUNGGU)
            ->where(function ($query) use ($cutoff) {
                $query->where(function ($q) use ($cutoff) {
                    $q->whereNotNull('submitted_at')->where('submitted_at', '<=', $cutoff);
                })->orWhere(function ($q) use ($cutoff) {
                    $q->whereNull('submitted_at')->where('created_at', '<=', $cutoff);
                });
            })
            ->update([
                'status' => PermohonanRequest::STATUS_DITOLAK,
                'rejected_at' => now(),
                'rejected_by_system' => true,
                'rejection_reason' => 'Ditolak otomatis oleh sistem karena tidak diproses dalam 2 hari.',
                'updated_at' => now(),
            ]);
    }
}
