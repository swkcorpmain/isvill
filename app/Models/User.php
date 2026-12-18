<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use InvalidArgumentException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN_KEUANGAN = 'admin_keuangan';
    public const ROLE_PENGURUS_SANTRI = 'pengurus_santri';
    public const ROLE_KASIR_KOPERASI = 'kasir_koperasi';
    public const ROLE_WALI_DONATUR = 'wali_donatur';
    public const ROLE_SANTRI = 'santri';
    public const ROLE_ADMIN_WEBSITE = 'admin_website';

    public const ROLES = [
        self::ROLE_ADMIN_KEUANGAN => 'Admin Keuangan',
        self::ROLE_PENGURUS_SANTRI => 'Pengurus Santri',
        self::ROLE_KASIR_KOPERASI => 'Kasir Koperasi',
        self::ROLE_WALI_DONATUR => 'Donatur / Wali Santri',
        self::ROLE_SANTRI => 'Santri',
        self::ROLE_ADMIN_WEBSITE => 'Admin Website',
    ];

    public const ROLE_DESCRIPTIONS = [
        self::ROLE_ADMIN_KEUANGAN => 'Mengelola keuangan, kas donasi umum, pencairan, jadwal penyaluran, dan buku besar.',
        self::ROLE_PENGURUS_SANTRI => 'Mengelola profil santri serta menyetujui atau menolak pengajuan pencairan.',
        self::ROLE_KASIR_KOPERASI => 'Menjalankan POS koperasi serta mengelola produk dan stok.',
        self::ROLE_WALI_DONATUR => 'Mengirim titipan dana atau donasi dan melihat riwayat transaksi terkait.',
        self::ROLE_SANTRI => 'Melihat saldo, mengelola tujuan e-wallet, dan mengajukan pencairan.',
        self::ROLE_ADMIN_WEBSITE => 'Mengelola parameter biaya transaksi, membuat akun, melihat role, dan mendelegasikan role ke user non-Santri.',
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
            'assigned_roles' => 'array',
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
        return count(array_intersect((array) $roles, $this->roleKeys())) > 0;
    }

    public function roleKeys(): array
    {
        $roles = array_merge([$this->role], $this->assigned_roles ?? []);

        return array_values(array_unique(array_filter(
            $roles,
            fn ($role) => is_string($role) && array_key_exists($role, self::ROLES)
        )));
    }

    public function assignRoles(array $roles): void
    {
        $roles = array_values(array_unique($roles));
        if ($roles === [] || array_diff($roles, array_keys(self::ROLES)) !== []) {
            throw new InvalidArgumentException('Minimal satu role aplikasi yang valid harus dipilih.');
        }

        $primaryRole = in_array($this->role, $roles, true) ? $this->role : $roles[0];
        $this->forceFill([
            'role' => $primaryRole,
            'assigned_roles' => $roles,
        ])->save();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst($this->role);
    }

    public function rolesLabel(): string
    {
        return implode(', ', array_map(
            fn ($role) => self::ROLES[$role] ?? ucfirst($role),
            $this->roleKeys()
        ));
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN_KEUANGAN => 'admin.dashboard',
            self::ROLE_PENGURUS_SANTRI => 'pengurus.dashboard',
            self::ROLE_KASIR_KOPERASI => 'kasir.pos',
            self::ROLE_SANTRI => 'santri.dashboard',
            self::ROLE_ADMIN_WEBSITE => 'website.dashboard',
            default => 'wali.dashboard',
        };
    }
}
