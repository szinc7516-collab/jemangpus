<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogbookBooking extends Model
{
    protected $fillable = [
        'user_id',
        'approved_by',
        'nama_kegiatan',
        'organisasi_kegiatan',
        'kontak_peminjam',
        'tanggal_pinjam',
        'jam_mulai',
        'jam_selesai',
        'status',
        'catatan_admin',
    ];

    // Relasi: Peminjaman ini diajukan oleh 1 User (Mahasiswa)
    public function peminjam()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi: Peminjaman ini disetujui oleh 1 User (Pihak Kampus)
    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Relasi Many-to-Many: 1 Peminjaman bisa mencakup 1 atau lebih ruangan (misal: Ruang 1 & 2)
    public function rooms()
    {
        return $this->belongsToMany(Room::class, 'booking_room', 'logbook_booking_id', 'room_id');
    }
}