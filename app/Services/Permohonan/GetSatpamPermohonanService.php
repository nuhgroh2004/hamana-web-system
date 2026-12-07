<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;

class GetSatpamPermohonanService
{
    public function __construct(
        private FormatPermohonanService $format,
        private ExpirePermohonanService $expire,
    ) {}

    /**
     * Permohonan yang ditinjau satpam: izin keluar kantor, dinas dalam kota,
     * dan cuti hanya bila memilih Cuti Halfday.
     */
    public function __invoke(): array
    {
        ($this->expire)();

        return PermohonanRequest::query()
            ->where('status', '!=', PermohonanRequest::STATUS_DRAFT)
            ->whereIn('form_type', [
                PermohonanRequest::TYPE_CUTI,
                PermohonanRequest::TYPE_KELUAR,
                PermohonanRequest::TYPE_DINAS_DALAM,
            ])
            ->with(['user.employee', 'approver.employee', 'attachments'])
            ->latest('tanggal_pengajuan')
            ->latest('id')
            ->get()
            ->filter(fn (PermohonanRequest $r) => $r->isSatpamVisible())
            ->map($this->format)
            ->values()
            ->all();
    }
}
