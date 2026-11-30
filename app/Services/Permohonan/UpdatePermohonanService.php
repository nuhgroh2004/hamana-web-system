<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class UpdatePermohonanService
{
    /**
     * Simpan perubahan tanggal & keperluan. Untuk permohonan yang masih
     * menunggu, tenggat 2 hari mulai dihitung ulang dari sekarang.
     */
    public function __invoke(PermohonanRequest $permohonan, array $data): PermohonanRequest
    {
        $formData = $permohonan->form_data ?: [];

        if (array_key_exists('keperluan', $data) && $data['keperluan'] !== null) {
            $formData['keperluan'] = $data['keperluan'];
        }

        $attributes = ['form_data' => $formData];

        if (! empty($data['tanggal_pengajuan'])) {
            $attributes['tanggal_pengajuan'] = $data['tanggal_pengajuan'];
        }

        if ($permohonan->status === PermohonanRequest::STATUS_MENUNGGU) {
            $attributes['submitted_at'] = now();
        }

        $permohonan->update($attributes);

        return $permohonan;
    }
}
