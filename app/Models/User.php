<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'jabatan', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_DIREKTUR = 'direktur';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_MARKETING = 'marketing';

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
        ];
    }

    public function isDirektur(): bool
    {
        return $this->role === self::ROLE_DIREKTUR;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isMarketing(): bool
    {
        return $this->role === self::ROLE_MARKETING;
    }

    /**
     * Direktur & Admin boleh mengelola data master, transaksi, dan melihat detail kriteria AHP.
     */
    public function canManageData(): bool
    {
        return in_array($this->role, [self::ROLE_DIREKTUR, self::ROLE_ADMIN], true);
    }

    /**
     * Hanya Pengambil Keputusan & Penilai Pakar (Direktur Utama / Direktur Pemasaran)
     * yang berhak mengubah matriks perbandingan berpasangan AHP & mereset default.
     */
    public function canEditAhpMatrix(): bool
    {
        return $this->isDirektur();
    }

    /**
     * Hanya Direktur yang memiliki akses penuh terhadap Manajemen Pengguna RBAC.
     */
    public function canManageUsers(): bool
    {
        return $this->isDirektur();
    }

    /**
     * Label peran formal sesuai Subbab 2.3 (User Analysis).
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_DIREKTUR => 'Pengambil Keputusan & Penilai Pakar',
            self::ROLE_ADMIN => 'Administrator Sistem',
            self::ROLE_MARKETING => 'Pengguna Operasional (Read-Only)',
            default => ucfirst((string) $this->role),
        };
    }

    /**
     * Badge ringkas untuk tampilan header & manajemen pengguna.
     */
    public function roleBadge(): string
    {
        return match ($this->role) {
            self::ROLE_DIREKTUR => 'Full Access',
            self::ROLE_ADMIN => 'CRUD Data',
            self::ROLE_MARKETING => 'Read-Only',
            default => 'User',
        };
    }
}
