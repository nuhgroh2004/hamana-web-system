<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;
use App\Services\Notifikasi\SendPermohonanNotificationService;

class UpdatePermohonanService
{
    /**
     * Simpan perubahan formulir. Menunggu yang diedit tetap menunggu dan
     * tenggat 2 hari dihitung ulang dari sekarang.
     */
    public function __invoke(PermohonanRequest $permohonan, array $data): PermohonanRequest
    {
        $attributes = [];

        if (array_key_exists('form_data', $data)) {
            $attributes['form_data'] = $data['form_data'];
        }

        if (! empty($data['tanggal_pengajuan'])) {
            $attributes['tanggal_pengajuan'] = $data['tanggal_pengajuan'];
        }

        $wantsSubmit = ($data['status'] ?? null) === PermohonanRequest::STATUS_MENUNGGU;
        $sebelumMenunggu = $permohonan->status === PermohonanRequest::STATUS_MENUNGGU;

        if ($wantsSubmit) {
            $attributes['status'] = PermohonanRequest::STATUS_MENUNGGU;
            $attributes['submitted_at'] = now();

            if (! empty($data['approver_id'])) {
                $attributes['approver_id'] = $data['approver_id'];
            }
        } elseif ($permohonan->status === PermohonanRequest::STATUS_MENUNGGU) {
            // Menyimpan perubahan pada permohonan yang sedang menunggu tidak
            // menurunkannya menjadi draft, tetapi tenggatnya dimulai ulang.
            $attributes['submitted_at'] = now();
        }

        $permohonan->update($attributes);

        if ($wantsSubmit && ! $sebelumMenunggu) {
            app(SendPermohonanNotificationService::class)->handle($permohonan, 'baru');
        }

        return $permohonan;
    }
}
