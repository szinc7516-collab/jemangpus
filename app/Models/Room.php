<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'kode_ruangan',
        'nama_ruangan',
        'gedung_lantai',
        'kapasitas',
        'fasilitas',
        'status_ruangan',
    ];

    // Relasi: 1 Ruangan memiliki banyak jadwal kuliah mingguan
    public function classSchedules()
    {
        return $this->hasMany(ClassSchedule::class, 'room_id');
    }

    // Relasi: 1 Ruangan bisa dipakai di banyak transaksi peminjaman
    public function bookings()
    {
        return $this->hasMany(Booking::class, 'room_id');
    }
}