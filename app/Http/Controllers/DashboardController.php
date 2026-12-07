<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\ClassSchedule;
use App\Models\LogbookBooking;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil tanggal dari filter URL (?tanggal=...), jika kosong pakai tanggal hari ini
        $tanggalDipilih = $request->input('tanggal', now()->toDateString());
        
        // 2. Ubah teks tanggal menjadi objek Carbon agar kita tahu hari ke berapa (1=Senin ... 7=Minggu)
        $carbonDate = Carbon::parse($tanggalDipilih);
        $hariKe = $carbonDate->dayOfWeekIso;

        // 3. Ambil semua daftar ruangan
        $rooms = Room::all();

        // 4. Ambil jadwal kuliah reguler di hari tersebut beserta data ruangannya (with)
        $jadwalKuliah = ClassSchedule::with('room')
            ->where('hari_ke', $hariKe)
            ->orderBy('jam_mulai')
            ->get();

        // 5. Ambil data logbook peminjaman pada tanggal tersebut (status approved/pending)
        $logbookHariIni = LogbookBooking::with(['rooms', 'peminjam'])
            ->whereDate('tanggal_pinjam', $tanggalDipilih)
            ->whereIn('status', ['approved', 'pending'])
            ->orderBy('jam_mulai')
            ->get();

        // 6. Kirim semua variabel ke tampilan dashboard.blade.php menggunakan compact()
        return view('dashboard', compact(
            'tanggalDipilih',
            'carbonDate',
            'rooms',
            'jadwalKuliah',
            'logbookHariIni'
        ));
    }
}