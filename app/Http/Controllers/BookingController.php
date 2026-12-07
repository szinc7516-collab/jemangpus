<?php

namespace App\Http\Controllers;
use App\Models\Room; 
use App\Models\ClassSchedule;
use App\Models\LogbookBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class BookingController extends Controller
{
    public function index()
    {
        $rooms = Room::all();

        // Kalau yang login mahasiswa, ambil riwayat pengajuan dia sendiri
        // Kalau pihak_kampus, ambil semua pengajuan terbaru biar bisa di-ACC/ditolak
        $bookings = Auth::user()->role === 'mahasiswa'
            ? LogbookBooking::with(['rooms', 'penyetuju'])
                ->where('user_id', Auth::id())
                ->latest()
                ->get()
            : LogbookBooking::with(['rooms', 'peminjam', 'penyetuju'])
                ->latest()
                ->get();

        return view('bookings.index', compact('rooms', 'bookings'));
    }
    // 1. Proses Pengajuan Peminjaman oleh Mahasiswa
    public function store(Request $request)
    {
        // Validasi format input form
        $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'organisasi_kegiatan' => 'required|string|max:100',
            'kontak_peminjam' => 'required|string|max:20',
            'tanggal_pinjam' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
            'room_ids' => 'required|array|min:1',
            'room_ids.*' => 'exists:rooms,id',
        ], [
            'tanggal_pinjam.after_or_equal' => 'Tanggal peminjaman tidak boleh tanggal yang sudah lewat.',
            'jam_selesai.after' => 'Jam selesai harus lebih akhir daripada jam mulai.',
            'room_ids.required' => 'Pilih minimal satu ruangan.',
        ]);

        $tanggal = $request->tanggal_pinjam;
        $hariKe = Carbon::parse($tanggal)->dayOfWeekIso;
        $jamMulai = $request->jam_mulai;
        $jamSelesai = $request->jam_selesai;
        $roomIds = $request->room_ids;

        // Cek Bentrok 1: Tabrakan dengan Jadwal Kuliah Reguler
        $bentrokKuliah = ClassSchedule::with('room')
            ->whereIn('room_id', $roomIds)
            ->where('hari_ke', $hariKe)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->first();

        if ($bentrokKuliah) {
            return back()
                ->withInput()
                ->with('error', "Jadwal bentrok dengan mata kuliah {$bentrokKuliah->nama_mk} ({$bentrokKuliah->nama_kelas}) di {$bentrokKuliah->room->nama_ruangan} pukul " . substr($bentrokKuliah->jam_mulai, 0, 5) . " - " . substr($bentrokKuliah->jam_selesai, 0, 5) . ".");
        }

        // Cek Bentrok 2: Tabrakan dengan Peminjaman Lain di Logbook (Approved / Pending)
        $bentrokLogbook = LogbookBooking::with('rooms')
            ->whereDate('tanggal_pinjam', $tanggal)
            ->whereIn('status', ['approved', 'pending'])
            ->whereHas('rooms', function ($query) use ($roomIds) {
                $query->whereIn('rooms.id', $roomIds);
            })
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->first();

        if ($bentrokLogbook) {
            $namaRuangBentrok = $bentrokLogbook->rooms->whereIn('id', $roomIds)->pluck('nama_ruangan')->join(', ');
            return back()
                ->withInput()
                ->with('error', "Ruangan ({$namaRuangBentrok}) sudah dipesan untuk kegiatan '{$bentrokLogbook->nama_kegiatan}' pada pukul " . substr($bentrokLogbook->jam_mulai, 0, 5) . " - " . substr($bentrokLogbook->jam_selesai, 0, 5) . ".");
        }

        // Jika aman dari bentrok, simpan ke tabel logbook_bookings
        $booking = LogbookBooking::create([
            'user_id' => Auth::id(),
            'nama_kegiatan' => $request->nama_kegiatan,
            'organisasi_kegiatan' => $request->organisasi_kegiatan,
            'kontak_peminjam' => $request->kontak_peminjam,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'status' => 'pending',
        ]);

        // Simpan pilihan ruangan ke tabel pivot booking_room
        $booking->rooms()->attach($roomIds);

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan lagi nunggu persetujuan Pihak Kampus.');
    }

    // 2. Proses Persetujuan / Penolakan oleh Pihak Kampus
    public function updateStatus(Request $request, LogbookBooking $booking)
    {
        // Pastikan hanya role pihak_kampus yang bisa memproses approval
        if (Auth::user()->role !== 'pihak_kampus') {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui peminjaman.');
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'catatan_admin' => 'nullable|string|max:255',
        ]);

        $booking->update([
            'status' => $request->status,
            'approved_by' => Auth::id(),
            'catatan_admin' => $request->catatan_admin,
        ]);

        $pesan = $request->status === 'approved'
            ? 'Peminjaman ruangan berhasil disetujui (Approved).'
            : 'Pengajuan peminjaman telah ditolak (Rejected).';

        return back()->with('success', $pesan);
    }
}