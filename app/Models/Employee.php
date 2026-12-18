<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    public const STATUS_AKTIF = 'Aktif';

    public const STATUS_TIDAK_AKTIF = 'Tidak Aktif';

    /**
     * Nama lengkap selalu disimpan dalam huruf kapital.
     */
    protected function nama(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => mb_strtoupper(trim((string) $value)),
        );
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'ref_id',
        'nik',
        'nama',
        'jabatan',
        'divisi',
        'status_pegawai',
        'tingkat',
        'golongan',
        'durasi_pkwt',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'durasi_pkwt' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForDataPegawai(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('user_id')
                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('role', User::ROLE_KARYAWAN));
        });
    }

    public function profile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function payroll(): HasOne
    {
        return $this->hasOne(EmployeePayroll::class);
    }

    public function leaveRecords(): HasMany
    {
        return $this->hasMany(LeaveRecord::class);
    }

    public function leaveGrants(): HasMany
    {
        return $this->hasMany(LeaveGrant::class)->orderBy('tanggal');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class)->orderBy('jenjang')->orderBy('id');
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(EmployeeFamilyMember::class)->orderBy('hubungan')->orderBy('urutan');
    }

    public function physical(): HasOne
    {
        return $this->hasOne(EmployeePhysical::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class)->latest('diunggah_pada');
    }

    public function documentNumbers(): HasMany
    {
        return $this->hasMany(EmployeeDocumentNumber::class);
    }

    public function isAktif(): bool
    {
        return $this->status_pegawai === self::STATUS_AKTIF;
    }
}
