<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class GeneratePermohonanPdfService
{
    public function __construct(private FormatPermohonanService $format) {}

    public function __invoke(PermohonanRequest $permohonan): Response
    {
        $permohonan->load(['user.employee', 'approver.employee', 'attachments']);
        $data = ($this->format)($permohonan);

        $logoPath = public_path('assets/logo-hamana-forms.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        // Ikon centang yang sama dengan <x-master-komponen::icon name="check" />.
        $check = 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="2 3.5 12 9.5">'
            .'<path d="M3 8.5l3.5 3.5L13 4.5" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'
            .'</svg>'
        );

        $filename = Str::slug(($data['jenis'] ?? 'permohonan').'-'.($data['nama'] ?? $permohonan->id)).'.pdf';

        return Pdf::loadView('permohonan.pdf', [
            'r' => $data,
            'logo' => $logo,
            'check' => $check,
        ])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }
}
