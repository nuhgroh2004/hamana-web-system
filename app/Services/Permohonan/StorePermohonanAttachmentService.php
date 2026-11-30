<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanAttachment;
use App\Models\PermohonanRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StorePermohonanAttachmentService
{
    /**
     * Simpan satu berkas lampiran. Surat dokter hanya disimpan satu: berkas
     * lama diganti agar tidak menumpuk.
     */
    public function __invoke(PermohonanRequest $permohonan, UploadedFile $file, string $kind): PermohonanAttachment
    {
        if ($kind === PermohonanAttachment::KIND_SURAT_DOKTER) {
            foreach ($permohonan->attachments()->where('kind', $kind)->get() as $old) {
                Storage::disk('public')->delete($old->file_path);
                $old->delete();
            }
        }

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
