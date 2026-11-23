<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'no_telepon', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // otomatis di-hash saat disimpan
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class);
    }

    public function notifikasiWa(): HasMany
    {
        return $this->hasMany(NotifikasiWa::class);
    }

    /** True bila akun pernah dipakai bertransaksi (tidak boleh dihapus permanen karena riwayatnya harus utuh). */
    public function punyaRiwayat(): bool
    {
        return $this->transaksi()->exists()
            || $this->pembayaran()->exists()
            || $this->riwayatStatus()->exists()
            || $this->notifikasiWa()->exists();
    }

}
