<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanRequest extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_BATAL = 'batal';

    public const EXPIRY_DAYS = 2;

    public const TYPE_CUTI = 'izin-cuti-atau-sakit';

    public const TYPE_KELUAR = 'izin-keluar-kantor';

    public const TYPE_DINAS_DALAM = 'izin-dinas-dalam-kota';

    public const TYPE_DINAS_LUAR = 'izin-dinas-luar-kota';

    public const TYPE_ABSENSI = 'form-absensi';

    public const TYPE_RESIGN = 'permohonan-resign';

    public const TYPE_KONTRAK = 'permohonan-tidak-memperpanjang-kontrak';

    protected $fillable = [
        'user_id',
        'approver_id',
        'form_type',
        'nomor',
        'status',
        'tanggal_pengajuan',
        'submitted_at',
        'form_data',
        'signature_applicant',
        'signature_approver',
        'rejection_reason',
        'rejected_by_system',
        'approved_at',
        'rejected_at',
    ];

    protected $casts = [
        'form_data' => 'array',
        'tanggal_pengajuan' => 'date',
        'submitted_at' => 'datetime',
        'rejected_by_system' => 'boolean',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PermohonanAttachment::class);
    }

    /**
     * User HRD yang dipilih sebagai penerima salinan formulir.
     */
    public function hrdRecipientId(): ?int
    {
        $id = $this->form_data['penerima_hrd']['id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    public function isHrdRecipient(int $userId): bool
    {
        return $this->hrdRecipientId() === $userId;
    }

    /**
     * Jenis permohonan yang perlu ditinjau satpam.
     */
    public function isSatpamVisible(): bool
    {
        if (in_array($this->form_type, [self::TYPE_KELUAR, self::TYPE_DINAS_DALAM], true)) {
            return true;
        }

        return $this->form_type === self::TYPE_CUTI
            && in_array('Cuti Halfday', (array) ($this->form_data['jenis'] ?? []), true);
    }

    // Tenggat 2 hari dihitung dari saat dikirim (submitted_at), dengan data
    // lama yang belum punya submitted_at memakai created_at.
    public function isExpired(): bool
    {
        if ($this->status !== self::STATUS_MENUNGGU) {
            return false;
        }

        $since = $this->submitted_at ?? $this->created_at;

        return $since !== null && $since->lte(now()->subDays(self::EXPIRY_DAYS));
    }

    public static function getFormTitle(?string $formType = null): string
    {
        return match ($formType) {
            self::TYPE_CUTI => 'Izin Cuti atau Sakit',
            self::TYPE_KELUAR => 'Izin Keluar Kantor',
            self::TYPE_DINAS_DALAM => 'Izin Dinas Dalam Kota',
            self::TYPE_DINAS_LUAR => 'Izin Dinas Luar Kota',
            self::TYPE_ABSENSI => 'Form Pengajuan Absensi',
            self::TYPE_RESIGN => 'Permohonan Resign',
            self::TYPE_KONTRAK => 'Permohonan Tidak Memperpanjang Kontrak',
            default => 'Permohonan',
        };
    }
}
