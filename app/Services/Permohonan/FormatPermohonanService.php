<?php

namespace App\Services\Permohonan;

use App\Models\PermohonanAttachment;
use App\Models\PermohonanRequest;

class FormatPermohonanService
{
    public function __invoke(PermohonanRequest $r): array
    {
        $applicant = $r->user;
        $emp = $applicant?->employee;
        $applicantName = $emp?->nama ?: ($applicant?->name ?: '-');
        $applicantJabatan = $emp?->jabatan ?: ($applicant?->position ?: '-');
        $applicantNik = $emp?->nik ?: ($applicant?->nik ?: '-');

        $approver = $r->approver;
        $approverEmp = $approver?->employee;
        $approverName = $approverEmp?->nama ?: ($approver?->name ?: '-');
        $approverJabatan = $approverEmp?->jabatan ?: ($approver?->position ?: 'Atasan Langsung');

        $formData = $r->form_data ?: [];

        $files = $r->attachments
            ->where('kind', '!=', PermohonanAttachment::KIND_SURAT_DOKTER)
            ->map(function ($att) {
                return [
                    'id' => $att->id,
                    'name' => $att->file_name,
                    'size' => $att->file_size,
                    'url' => $att->url,
                    'type' => $att->mime_type,
                ];
            })->values()->toArray();

        $surat = $r->attachments
            ->where('kind', PermohonanAttachment::KIND_SURAT_DOKTER)
            ->map(function ($att) {
                return [
                    'id' => $att->id,
                    'name' => $att->file_name,
                    'size' => $att->file_size,
                    'url' => $att->url,
                    'type' => $att->mime_type,
                ];
            })->values()->toArray();

        $keperluan = $formData['keperluan']
            ?? $formData['alasan']
            ?? $formData['tujuan']
            ?? $formData['keterangan_lain']
            ?? '-';

        $hrdData = is_array($formData['penerima_hrd'] ?? null) ? $formData['penerima_hrd'] : [];
        $hrdId = isset($hrdData['id']) && is_numeric($hrdData['id']) ? (int) $hrdData['id'] : null;
        $hrdName = $hrdData['nama'] ?? ($formData['nama_hrd'] ?? null);
        $hrd = ($hrdId || $hrdName)
            ? [
                'id' => $hrdId,
                'n' => $hrdName ?: '-',
                'r' => $hrdData['jabatan'] ?? null,
            ]
            : null;

        $jam = [
            $formData['jam_keluar'] ?? $formData['waktu_mulai'] ?? $formData['jam'] ?? '',
            $formData['jam_masuk'] ?? $formData['waktu_sampai'] ?? '',
        ];

        return [
            'id' => (string) $r->id,
            'form_type' => $r->form_type,
            'jenis' => PermohonanRequest::getFormTitle($r->form_type),
            'nama' => $applicantName,
            'jabatan' => $applicantJabatan,
            'nik' => $applicantNik,
            'tgl' => $r->tanggal_pengajuan ? $r->tanggal_pengajuan->format('Y-m-d') : $r->created_at->format('Y-m-d'),
            'dibuat' => $r->created_at->toISOString(),
            'st' => $r->status,
            'status' => $r->status,
            'kep' => $keperluan,
            'ket' => $keperluan,
            'jam' => $jam,
            'files' => $files,
            'surat' => $surat,
            'alasan' => $r->rejection_reason,
            'auto' => (bool) $r->rejected_by_system,
            'ap' => [
                'id' => $approver?->id,
                'n' => $approverName,
                'r' => $approverJabatan,
            ],
            'hrd' => $hrd,
            'form_data' => $formData,
            'signature_applicant' => $r->signature_applicant,
            'signature_approver' => $r->signature_approver,
            'approved_at' => $r->approved_at?->toISOString(),
            'rejected_at' => $r->rejected_at?->toISOString(),
        ];
    }
}
