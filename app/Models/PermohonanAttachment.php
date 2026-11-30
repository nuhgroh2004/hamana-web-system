<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanAttachment extends Model
{
    public const KIND_LAMPIRAN = 'lampiran';
    public const KIND_SURAT_DOKTER = 'surat_dokter';

    protected $fillable = [
        'permohonan_request_id',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'kind',
    ];

    protected $appends = ['url'];

    public function permohonanRequest(): BelongsTo
    {
        return $this->belongsTo(PermohonanRequest::class);
    }

    // URL relatif: host/port aplikasi bisa berbeda dari APP_URL (mis. diakses
    // lewat IP LAN), dan URL absolut membuat lampiran 404.
    public function getUrlAttribute(): string
    {
        return '/storage/'.ltrim($this->file_path, '/');
    }
}

