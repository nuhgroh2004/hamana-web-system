<?php

namespace App\Services\BukuHamana;

use App\Models\HamanaDocument;
use Illuminate\Support\Collection;

class GetHamanaDocumentsService
{
    public function __invoke(): Collection
    {
        return HamanaDocument::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (HamanaDocument $document) => $this->item($document));
    }

    public function item(HamanaDocument $document): array
    {
        return [
            'id' => $document->id,
            'judul' => $document->judul,
            'ket' => $document->keterangan,
            'file' => [
                'name' => $document->nama_file,
                'size' => $document->ukuran,
                'type' => $document->mime_type,
            ],
            'dibuat' => ($document->created_at ?? now())->toDateString(),
        ];
    }
}
