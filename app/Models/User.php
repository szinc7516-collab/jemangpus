<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    // $fillable = daftar kolom yang diizinkan untuk diisi secara massal (Mass Assignment) demi keamanan
    protected $fillable = [
        'name',
        'email',
        'password',
        'nim_nip',
        'organisasi_unit',
        'no_hp',
        'role',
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

    // Relasi: 1 User (Mahasiswa) bisa memiliki banyak pengajuan peminjaman
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    // Relasi: Notifikasi in-app milik user
    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class, 'user_id');
    }
}