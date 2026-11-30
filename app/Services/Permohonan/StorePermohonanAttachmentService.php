<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanAttachment;
use App\Models\PermohonanRequest;
use Illuminate\Http\UploadedFile;

class StorePermohonanAttachmentService
{
    /**
     * Simpan satu berkas lampiran. Surat dokter boleh lebih dari satu.
     */
    public function __invoke(PermohonanRequest $permohonan, UploadedFile $file, string $kind): PermohonanAttachment
    {
        $path = $file->store('permohonan-lampiran', 'public');

        return $permohonan->attachments()->create([
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'kind' => $kind,
        ]);
    }
}
