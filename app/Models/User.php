<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN_KEUANGAN = 'admin_keuangan';
    public const ROLE_PENGURUS_SANTRI = 'pengurus_santri';
    public const ROLE_KASIR_KOPERASI = 'kasir_koperasi';
    public const ROLE_WALI_DONATUR = 'wali_donatur';
    public const ROLE_SANTRI = 'santri';

    public const ROLES = [
        self::ROLE_ADMIN_KEUANGAN => 'Admin Keuangan',
        self::ROLE_PENGURUS_SANTRI => 'Pengurus Santri',
        self::ROLE_KASIR_KOPERASI => 'Kasir Koperasi',
        self::ROLE_WALI_DONATUR => 'Donatur / Wali Santri',
        self::ROLE_SANTRI => 'Santri',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function santriProfile(): HasOne
    {
        return $this->hasOne(SantriProfile::class, 'user_id');
    }

    public function anakAsuh(): HasMany
    {
        return $this->hasMany(SantriProfile::class, 'wali_user_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_KEUANGAN => 'admin.dashboard',
            self::ROLE_PENGURUS_SANTRI => 'pengurus.dashboard',
            self::ROLE_KASIR_KOPERASI => 'kasir.pos',
            self::ROLE_SANTRI => 'santri.dashboard',
            default => 'wali.dashboard',
        };
    }
}
