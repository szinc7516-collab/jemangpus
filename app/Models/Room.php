<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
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

    // Relasi Many-to-Many: 1 Ruangan bisa dipakai di banyak transaksi peminjaman
    public function bookings()
    {
        return $this->belongsToMany(LogbookBooking::class, 'booking_room', 'room_id', 'logbook_booking_id');
    }
}