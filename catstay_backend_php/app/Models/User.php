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
