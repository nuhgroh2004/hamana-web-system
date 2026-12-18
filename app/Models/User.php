<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Modules;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KARYAWAN = 'karyawan';

    public const ROLE_SATPAM = 'satpam';

    /** @var list<string> */
    public const DEFAULT_PERMISSIONS = [
        'dashboard',
        'profil-data-pribadi',
        'profil-riwayat-pendidikan',
        'profil-anggota-keluarga',
        'profil-ciri-fisik',
        'profil-kelola-file',
        'permohonan-masuk',
        'permohonan-saya',
        'permohonan-resign',
        'permohonan-tidak-memperpanjang-kontrak',
        'izin-cuti-atau-sakit',
        'izin-keluar-kantor',
        'izin-dinas-dalam-kota',
        'izin-dinas-luar-kota',
        'form-absensi',
        'slip-gaji',
        'buku-hamana',
        'saran',
        'tanda-tangan',
        'bahasa',
        'ubah-password',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nik',
        'name',
        'email',
        'password',
        'role',
        'language',
        'is_active',
        'position',
        'permissions',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function signature(): HasOne
    {
        return $this->hasOne(UserSignature::class);
    }

    public function permohonanRequests(): HasMany
    {
        return $this->hasMany(PermohonanRequest::class);
    }

    public function sarans(): HasMany
    {
        return $this->hasMany(Saran::class);
    }

    public function incomingRequests(): HasMany
    {
        return $this->hasMany(PermohonanRequest::class, 'approver_id');
    }

    /**
     * All page slugs the user is allowed to open.
     *
     * @return list<string>
     */
    public function permissionList(): array
    {
        $all = array_keys(Modules::all());

        if ($this->isAdmin()) {
            return $all;
        }

        $permissions = is_array($this->permissions)
            ? $this->permissions
            : static::DEFAULT_PERMISSIONS;

        return array_values(array_intersect($permissions, $all));
    }

    public function canAccess(?string $slug): bool
    {
        if (! $slug) {
            return false;
        }

        $list = $this->permissionList();

        // Akses semua permohonan masuk juga membuka halaman Permohonan Masuk.
        if ($slug === 'permohonan-masuk' && in_array('permohonan-masuk-semua', $list, true)) {
            return true;
        }

        return in_array($slug, $list, true);
    }

    public function canViewAllIncomingRequests(): bool
    {
        return in_array('permohonan-masuk-semua', $this->permissionList(), true);
    }
}
