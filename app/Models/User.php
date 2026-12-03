<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_MARKETING = 'marketing';
    public const ROLE_FINANCE = 'finance';
    public const ROLE_MANAGEMENT = 'management';
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [
        self::ROLE_MARKETING => 'Marketing',
        self::ROLE_FINANCE => 'Finance / Keuangan',
        self::ROLE_MANAGEMENT => 'Manajemen',
        self::ROLE_ADMIN => 'Administrator',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'jabatan',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'created_by');
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isMarketing(): bool
    {
        return $this->role === self::ROLE_MARKETING;
    }

    public function isFinance(): bool
    {
        return $this->role === self::ROLE_FINANCE;
    }

    public function isManagement(): bool
    {
        return $this->role === self::ROLE_MANAGEMENT;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
    }

    /**
     * Hak melihat angka internal (harga beli, biaya operasional, margin, untung bersih, break-even)
     * diatur per peran di Pengaturan (default: marketing, finance, management, admin boleh).
     */
    public function canViewInternalNumbers(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $allowedRoles = Setting::internalViewRoles();

        return in_array($this->role, $allowedRoles, true);
    }

    public function canManageFuelReferences(): bool
    {
        return $this->isRole(self::ROLE_ADMIN, self::ROLE_MANAGEMENT);
    }

    public function canManageSettings(): bool
    {
        return $this->isRole(self::ROLE_ADMIN, self::ROLE_MANAGEMENT);
    }
}
