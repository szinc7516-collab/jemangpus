<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassSchedule extends Model
{
    protected $fillable = [
        'room_id',
        'kode_mk',
        'nama_mk',
        'nama_kelas',
        'hari_ke',
        'jam_mulai',
        'jam_selesai',
    ];

    // Relasi: Jadwal kuliah ini menempati 1 Ruangan tertentu
    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}