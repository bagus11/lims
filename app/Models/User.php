<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable,HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        // signature (base64 tanda tangan pengesah PDF) & nik hanya untuk pemakaian
        // server-side; jangan pernah terserialisasi ke response JSON.
        'signature',
        'nik',
    ];

    /**
     * hasPermissionTo() melempar PermissionDoesNotExist (HTTP 500) bila row
     * permission belum ada di DB. Pakai ini di jalur runtime.
     */
    public function hasPermissionSafe(string $permission): bool
    {
        try {
            return $this->hasPermissionTo($permission);
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
            return false;
        }
    }

    /**
     * Scope visibilitas list transaksi berdasarkan permission (presedensi
     * all > location > own):
     *  - 'all'      : get-only_gm-inspection-goods (Super Admin/GM) -> semua lokasi
     *  - 'location' : get-location-transaction (Admin) -> dikunci ke kode_kantor
     *  - 'own'      : default (User) -> hanya record yang dibuat sendiri
     */
    public function transactionScope(): string
    {
        if ($this->hasPermissionSafe('get-only_gm-inspection-goods')) {
            return 'all';
        }
        if ($this->hasPermissionSafe('get-location-transaction')) {
            return 'location';
        }

        return 'own';
    }

    /**
     * Gate mutasi master data & setting approval. Produksi memakai permission
     * pola view-* per menu (view-approval, view-master_laboratory, dst) —
     * mutasi diizinkan untuk pemegang permission modul tsb atau role admin.
     */
    public function canManageModule(string $viewPermission): bool
    {
        if ($this->hasPermissionSafe($viewPermission)) {
            return true;
        }

        return $this->roles->pluck('name')->contains(function ($role) {
            return stripos($role, 'admin') !== false;
        });
    }

    /**
     * Gate khusus tindakan merusak (hapus master) — HANYA role Admin &
     * Super Admin, bukan pemegang permission view-* seperti canManageModule().
     * Nama role di produksi: "Super Admin", "Admin", "User".
     */
    public function isAdministrator(): bool
    {
        return $this->roles->pluck('name')->contains(function ($role) {
            return stripos($role, 'admin') !== false;
        });
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
