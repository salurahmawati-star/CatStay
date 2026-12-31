<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'photo',
        'password',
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
        ];
    }

    // Cabut sesi JWT FastAPI ketika role atau password berubah dari Laravel.
    // Guard tabel karena database unit test Laravel belum menjalankan Alembic.
    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged(['role', 'password'])
                && $user->getConnection()->getSchemaBuilder()->hasTable('mobile_sessions')) {
                $user->getConnection()->table('mobile_sessions')
                    ->where('user_id', $user->id)
                    ->delete();
            }
        });
    }

    // ==========================================
    // HAK AKSES PANEL FILAMENT
    // ==========================================

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && ($this->isAdmin() || $this->isStaff());
    }

    // ==========================================
    // RELASI DATA KUCING
    // ==========================================

    public function cats(): HasMany
    {
        return $this->hasMany(Cat::class);
    }

    // ==========================================
    // RELASI PEMESANAN
    // ==========================================

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    // ==========================================
    // RELASI NOTIFIKASI
    // ==========================================

    public function catstayNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    // ==========================================
    // ROLE PENGGUNA
    // ==========================================

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }
}
