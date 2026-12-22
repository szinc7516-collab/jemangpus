<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const BUFFER_MINUTES = 20;

    private const ALLOWED_DURATIONS = [2, 3, 5, 8, 10];

    /**
     * Status yang dianggap masih mengunci slot ruangan.
     * 'force_cancelled', 'rejected', dan 'expired' tidak lagi mengunci slot.
     */
    private const LOCKING_STATUSES = ['pending', 'approved'];

    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Dashboard utama sesuai role user (mahasiswa / pihak_kampus).
     */
    public function dashboard(Request $request): View
    {
        $this->expireOverdueRevisions();

        $user = Auth::user();

        $notifications = AppNotification::where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get();

        $unreadCount = AppNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        $tanggalDipilih = $request->input('tanggal', now()->toDateString());
        $carbonDate = Carbon::parse($tanggalDipilih);
        $hariKe = $carbonDate->dayOfWeekIso;

        $rooms = Room::orderBy('kode_ruangan')->get();

        $jadwalKuliah = ($hariKe >= 1 && $hariKe <= 6)
            ? ClassSchedule::with('room')
                ->where('hari_ke', $hariKe)
                ->orderBy('jam_mulai')
                ->get()
            : collect();

        $logbookHariIni = Booking::with(['room', 'user'])
            ->whereDate('booking_date', $tanggalDipilih)
            ->whereIn('status', ['pending', 'revisi', 'approved'])
            ->orderBy('start_time')
            ->get();

        if ($user->role === 'pihak_kampus') {
            $statusFilter = $request->input('status', 'all');
            $allowedFilters = ['all', 'pending', 'revisi', 'approved', 'force_cancelled', 'rejected', 'expired'];
            if (! in_array($statusFilter, $allowedFilters, true)) {
                $statusFilter = 'all';
            }

            $bookings = Booking::with(['room', 'user', 'approver'])
                ->when($statusFilter !== 'all', fn ($query) => $query->where('status', $statusFilter))
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'revisi' THEN 1 ELSE 2 END")
                ->latest()
                ->get();

            $stats = [
                'pending' => Booking::where('status', 'pending')->count(),
                'revisi' => Booking::where('status', 'revisi')->count(),
                'approved' => Booking::where('status', 'approved')->count(),
                'force_cancelled' => Booking::where('status', 'force_cancelled')->count(),
                'rejected_expired' => Booking::whereIn('status', ['rejected', 'expired'])->count(),
            ];

            return view('dashboard.pihak_kampus', compact(
                'notifications',
                'unreadCount',
                'bookings',
                'statusFilter',
                'stats',
                'tanggalDipilih',
                'carbonDate',
                'rooms',
                'jadwalKuliah',
                'logbookHariIni'
            ));
        }

        $myBookings = Booking::with(['room', 'approver'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $stats = [
            'total' => $myBookings->count(),
            'pending' => $myBookings->where('status', 'pending')->count(),
            'revisi' => $myBookings->where('status', 'revisi')->count(),
            'approved' => $myBookings->where('status', 'approved')->count(),
        ];

        $startTimeOptions = $this->getStartTimeOptions();
        $durationOptions = self::ALLOWED_DURATIONS;

        return view('dashboard.mahasiswa', compact(
            'notifications',
            'unreadCount',
            'myBookings',
            'stats',
            'tanggalDipilih',
            'carbonDate',
            'rooms',
            'jadwalKuliah',
            'logbookHariIni',
            'startTimeOptions',
            'durationOptions'
        ));
    }

    /**
     * Halaman riwayat peminjaman dengan filter status (FR-09).
     * Mahasiswa hanya melihat miliknya; Pihak Kampus melihat seluruh riwayat.
     */
    public function history(Request $request): View
    {
        $this->expireOverdueRevisions();

        $allowedFilters = ['all', 'pending', 'revisi', 'approved', 'rejected', 'expired'];
        $statusFilter = $request->query('status', 'all');
        if (! in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = 'all';
        }

        $user = Auth::user();

        $bookings = Booking::with(['room', 'user', 'approver'])
            ->when($user->role !== 'pihak_kampus', fn ($query) => $query->where('user_id', $user->id))
            ->when($statusFilter !== 'all', fn ($query) => $query->where('status', $statusFilter))
            ->latest()
            ->get();

        return view('bookings.history', compact('bookings', 'statusFilter'));
    }

    /**
     * Halaman bukti tiket digital untuk booking berstatus approved (FR-09).
     */
    public function ticket(Booking $booking): View
    {
        if ($booking->user_id !== Auth::id() && Auth::user()->role !== 'pihak_kampus') {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka tiket ini.');
        }

        if ($booking->status !== 'approved') {
            abort(404, 'Tiket digital hanya tersedia untuk peminjaman yang telah disetujui.');
        }

        $booking->loadMissing(['room', 'user', 'approver']);

        return view('bookings.ticket', compact('booking'));
    }

    /**
     * Halaman form peminjaman ruangan & daftar riwayat.
     */
    public function index(): View
    {
        $rooms = Room::orderBy('kode_ruangan')->get();
        $startTimeOptions = $this->getStartTimeOptions();
        $durationOptions = self::ALLOWED_DURATIONS;

        $bookings = Auth::user()->role === 'mahasiswa'
            ? Booking::with(['room', 'approver'])
                ->where('user_id', Auth::id())
                ->latest()
                ->get()
            : Booking::with(['room', 'user', 'approver'])
                ->latest()
                ->get();

        return view('bookings.index', compact(
            'rooms',
            'bookings',
            'startTimeOptions',
            'durationOptions'
        ));
    }

    /**
     * Alias form pengajuan peminjaman ruangan.
     */
    public function create(): View
    {
        return $this->index();
    }

    /**
     * Simpan pengajuan baru mahasiswa (Aturan H-3, durasi terstruktur, lapis 1 & 2 + buffer 20 menit).
     */
    public function store(Request $request): RedirectResponse
    {
        $minDate = now()->addDays(3)->toDateString();

        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'prodi' => ['required', 'string', 'max:150'],
            'event_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'equipment_needed' => ['nullable', 'string', 'max:500'],
            'booking_date' => ['required', 'date', 'after_or_equal:' . $minDate],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'in:' . implode(',', self::ALLOWED_DURATIONS)],
        ], [
            'booking_date.after_or_equal' => 'Pengajuan peminjaman ruangan minimal dilakukan H-3 sebelum tanggal kegiatan (paling cepat ' . Carbon::parse($minDate)->translatedFormat('d M Y') . ').',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'duration_hours.in' => 'Durasi peminjaman harus 2, 3, 5, 8, atau 10 jam.',
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if ($room->status_ruangan === 'perbaikan') {
            return back()
                ->withInput()
                ->with('error', "Ruangan {$room->nama_ruangan} sedang dalam perbaikan dan belum dapat dipinjam.");
        }

        $endTime = $this->calculateEndTime($validated['start_time'], (int) $validated['duration_hours']);
        if ($endTime === null) {
            return back()
                ->withInput()
                ->with('error', 'Waktu selesai melebihi batas hari yang sama (maksimal pukul 23:59). Silakan pilih jam mulai lebih awal atau durasi lebih singkat.');
        }

        $startTimeSql = $validated['start_time'] . ':00';

        $conflictError = $this->findConflictError(
            (int) $validated['room_id'],
            $validated['booking_date'],
            $startTimeSql,
            $endTime
        );

        if ($conflictError !== null) {
            return back()
                ->withInput()
                ->with('error', $conflictError);
        }

        $booking = Booking::create([
            'user_id' => Auth::id(),
            'room_id' => $validated['room_id'],
            'prodi' => $validated['prodi'],
            'event_name' => $validated['event_name'],
            'description' => $validated['description'],
            'participant_count' => (int) $validated['participant_count'],
            'equipment_needed' => $validated['equipment_needed'] ?? null,
            'booking_date' => $validated['booking_date'],
            'start_time' => $startTimeSql,
            'duration_hours' => (int) $validated['duration_hours'],
            'end_time' => $endTime,
            'status' => 'pending',
            'source' => 'pengajuan',
        ]);

        $this->notifyKampusUsers(
            $booking,
            'Pengajuan Peminjaman Baru',
            Auth::user()->name . " ({$booking->prodi}) mengajukan peminjaman {$room->nama_ruangan} untuk '{$booking->event_name}' pada " . $booking->booking_date->translatedFormat('d M Y') . ' (' . substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5) . ').',
            'new_booking'
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu verifikasi Pihak Kampus.');
    }

    /**
     * Verifikasi pengajuan oleh Pihak Kampus (approved / rejected / revisi).
     */
    public function verify(Request $request, Booking $booking): RedirectResponse
    {
        if (Auth::user()->role !== 'pihak_kampus') {
            abort(403, 'Anda tidak memiliki hak akses untuk memverifikasi peminjaman.');
        }

        if ($booking->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya (status saat ini: ' . strtoupper($booking->status) . ').');
        }

        if (! $request->has('status') && $request->has('action')) {
            $request->merge(['status' => $request->input('action')]);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,revisi'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['status'];
        $adminNote = $validated['admin_note'] ?? null;
        $booking->loadMissing('room');

        if ($newStatus === 'revisi') {
            $plus48 = now()->addHours(48);
            $minus24 = Carbon::parse($booking->booking_date->toDateString() . ' ' . $booking->start_time)->subHours(24);
            $revisionDeadline = min($plus48, $minus24);

            $booking->update([
                'status' => 'revisi',
                'approved_by' => Auth::id(),
                'admin_note' => $adminNote,
                'revision_deadline' => $revisionDeadline,
            ]);

            $noteText = $adminNote ? " Catatan: {$adminNote}" : '';
            AppNotification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'title' => 'Pengajuan Memerlukan Revisi',
                'message' => "Pengajuan '{$booking->event_name}' (" . ($booking->room?->nama_ruangan ?? 'Ruangan') . ") perlu direvisi sebelum " . $revisionDeadline->translatedFormat('d M Y H:i') . " WIB.{$noteText}",
                'type' => 'revisi',
                'is_read' => false,
            ]);

            return back()->with('success', 'Permintaan revisi berhasil dikirim ke mahasiswa dengan tenggat ' . $revisionDeadline->translatedFormat('d M Y H:i') . ' WIB.');
        }

        $booking->update([
            'status' => $newStatus,
            'approved_by' => Auth::id(),
            'admin_note' => $adminNote,
            'revision_deadline' => null,
        ]);

        $noteText = $adminNote ? " Catatan: {$adminNote}" : '';
        if ($newStatus === 'approved') {
            AppNotification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'title' => 'Pengajuan Peminjaman Disetujui',
                'message' => "Pengajuan '{$booking->event_name}' di " . ($booking->room?->nama_ruangan ?? 'Ruangan') . " pada " . $booking->booking_date->translatedFormat('d M Y') . " telah disetujui.{$noteText}",
                'type' => 'approved',
                'is_read' => false,
            ]);

            return back()->with('success', 'Peminjaman ruangan berhasil disetujui (Approved).');
        }

        AppNotification::create([
            'user_id' => $booking->user_id,
            'booking_id' => $booking->id,
            'title' => 'Pengajuan Peminjaman Ditolak',
            'message' => "Pengajuan '{$booking->event_name}' di " . ($booking->room?->nama_ruangan ?? 'Ruangan') . " pada " . $booking->booking_date->translatedFormat('d M Y') . " ditolak.{$noteText}",
            'type' => 'rejected',
            'is_read' => false,
        ]);

        return back()->with('success', 'Pengajuan peminjaman telah ditolak (Rejected).');
    }

    /**
     * Batalkan sepihak peminjaman berstatus 'approved' oleh Pihak Kampus.
     * Record tidak dihapus agar jejak logbook tetap tercatat.
     */
    public function forceCancel(Request $request, Booking $booking): RedirectResponse
    {
        if (Auth::user()->role !== 'pihak_kampus') {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan peminjaman.');
        }

        if ($booking->status !== 'approved') {
            return back()->with('error', 'Force Cancel hanya dapat dilakukan pada peminjaman berstatus APPROVED (status saat ini: ' . strtoupper($booking->status) . ').');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancel_reason.min' => 'Alasan pembatalan minimal 5 karakter.',
            'cancel_reason.max' => 'Alasan pembatalan maksimal 1000 karakter.',
        ]);

        $reason = trim($validated['cancel_reason']);
        $booking->loadMissing('room');

        // Update bersyarat: cegah pembatalan ganda / menimpa status yang sudah berubah.
        $updated = Booking::where('id', $booking->id)
            ->where('status', 'approved')
            ->update([
                'status' => 'force_cancelled',
                'cancel_reason' => $reason,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return back()->with('error', 'Peminjaman ini sudah tidak berstatus APPROVED sehingga tidak dapat dibatalkan.');
        }

        $booking->refresh()->loadMissing('room');

        AppNotification::create([
            'user_id' => $booking->user_id,
            'booking_id' => $booking->id,
            'title' => 'Peminjaman Dibatalkan oleh Pihak Kampus',
            'message' => "Peminjaman '{$booking->event_name}' di " . ($booking->room?->nama_ruangan ?? 'Ruangan') . " pada " . $booking->booking_date->translatedFormat('d M Y') . " dibatalkan oleh Pihak Kampus. Alasan: {$reason}",
            'type' => 'force_cancelled',
            'is_read' => false,
        ]);

        return back()->with('success', "Peminjaman '{$booking->event_name}' berhasil dibatalkan. Slot ruangan kembali tersedia untuk peminjaman lain.");
    }

    /**
     * Kirim ulang revisi oleh mahasiswa sebelum revision_deadline berakhir.
     */
    public function submitRevision(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk merevisi pengajuan ini.');
        }

        if ($booking->status !== 'revisi') {
            return back()->with('error', 'Pengajuan ini tidak dalam status revisi.');
        }

        if ($booking->revision_deadline && now()->gt($booking->revision_deadline)) {
            $updated = Booking::where('id', $booking->id)
                ->where('status', 'revisi')
                ->update(['status' => 'expired']);

            if ($updated > 0) {
                AppNotification::create([
                    'user_id' => $booking->user_id,
                    'booking_id' => $booking->id,
                    'title' => 'Pengajuan Revisi Hangus (Expired)',
                    'message' => "Batas waktu revisi untuk '{$booking->event_name}' telah berakhir sehingga pengajuan otomatis hangus.",
                    'type' => 'expired',
                    'is_read' => false,
                ]);
            }

            return back()->with('error', 'Batas waktu revisi telah lewat. Pengajuan Anda otomatis berubah menjadi expired.');
        }

        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'prodi' => ['required', 'string', 'max:150'],
            'event_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'equipment_needed' => ['nullable', 'string', 'max:500'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'in:' . implode(',', self::ALLOWED_DURATIONS)],
        ], [
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'duration_hours.in' => 'Durasi peminjaman harus 2, 3, 5, 8, atau 10 jam.',
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if ($room->status_ruangan === 'perbaikan') {
            return back()
                ->withInput()
                ->with('error', "Ruangan {$room->nama_ruangan} sedang dalam perbaikan dan belum dapat dipinjam.");
        }

        $endTime = $this->calculateEndTime($validated['start_time'], (int) $validated['duration_hours']);
        if ($endTime === null) {
            return back()
                ->withInput()
                ->with('error', 'Waktu selesai melebihi batas hari yang sama (maksimal pukul 23:59). Silakan pilih jam mulai lebih awal atau durasi lebih singkat.');
        }

        $startTimeSql = $validated['start_time'] . ':00';

        $conflictError = $this->findConflictError(
            (int) $validated['room_id'],
            $validated['booking_date'],
            $startTimeSql,
            $endTime,
            $booking->id
        );

        if ($conflictError !== null) {
            return back()
                ->withInput()
                ->with('error', $conflictError);
        }

        $booking->update([
            'room_id' => $validated['room_id'],
            'prodi' => $validated['prodi'],
            'event_name' => $validated['event_name'],
            'description' => $validated['description'],
            'participant_count' => (int) $validated['participant_count'],
            'equipment_needed' => $validated['equipment_needed'] ?? null,
            'booking_date' => $validated['booking_date'],
            'start_time' => $startTimeSql,
            'duration_hours' => (int) $validated['duration_hours'],
            'end_time' => $endTime,
            'status' => 'pending',
            'revision_deadline' => null,
        ]);

        $this->notifyKampusUsers(
            $booking,
            'Revisi Pengajuan Dikirim Ulang',
            Auth::user()->name . " telah mengirim ulang revisi pengajuan '{$booking->event_name}' ({$room->nama_ruangan}) pada " . $booking->booking_date->translatedFormat('d M Y') . ' (' . substr($booking->start_time, 0, 5) . ' - ' . substr($booking->end_time, 0, 5) . ').',
            'revision_submitted'
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Revisi pengajuan berhasil dikirim ulang dan menunggu verifikasi Pihak Kampus.');
    }

    /**
     * Halaman khusus daftar seluruh notifikasi milik user yang sedang login.
     */
    public function notifications(): View
    {
        $this->expireOverdueRevisions();

        $notifications = AppNotification::where('user_id', Auth::id())
            ->latest()
            ->get();

        $unreadCount = $notifications->where('is_read', false)->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Tandai satu notifikasi in-app sudah dibaca.
     */
    public function markNotificationRead(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        $notification->update(['is_read' => true]);

        return back();
    }

    /**
     * Tandai seluruh notifikasi milik user sudah dibaca.
     */
    public function markAllNotificationsRead(): RedirectResponse
    {
        AppNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Cek dan ubah otomatis booking berstatus 'revisi' yang melewati revision_deadline menjadi 'expired'.
     */
    private function expireOverdueRevisions(): void
    {
        $overdueBookings = Booking::where('status', 'revisi')
            ->whereNotNull('revision_deadline')
            ->where('revision_deadline', '<', now())
            ->get();

        foreach ($overdueBookings as $booking) {
            $updated = Booking::where('id', $booking->id)
                ->where('status', 'revisi')
                ->update(['status' => 'expired']);

            if ($updated > 0) {
                AppNotification::create([
                    'user_id' => $booking->user_id,
                    'booking_id' => $booking->id,
                    'title' => 'Pengajuan Revisi Hangus (Expired)',
                    'message' => "Pengajuan peminjaman '{$booking->event_name}' pada " . $booking->booking_date->translatedFormat('d M Y') . ' telah melewati batas waktu revisi dan otomatis hangus.',
                    'type' => 'expired',
                    'is_read' => false,
                ]);
            }
        }
    }

    /**
     * Hitung end_time dari start_time + duration_hours (harus masih pada hari yang sama).
     */
    private function calculateEndTime(string $startTime, int $durationHours): ?string
    {
        $start = Carbon::createFromFormat('H:i', substr($startTime, 0, 5));
        $end = $start->copy()->addHours($durationHours);

        if ($end->format('Y-m-d') !== $start->format('Y-m-d')) {
            return null;
        }

        return $end->format('H:i:s');
    }

    /**
     * Validasi bentrok Lapis 1 (ClassSchedule Senin-Sabtu) & Lapis 2 (Bookings + buffer 20 menit).
     */
    private function findConflictError(
        int $roomId,
        string $bookingDate,
        string $startTimeSql,
        string $endTimeSql,
        ?int $excludeBookingId = null
    ): ?string {
        $carbonDate = Carbon::parse($bookingDate);
        $hariKe = $carbonDate->dayOfWeekIso;

        // Lapis 1: Jadwal Kuliah Reguler (Senin-Sabtu)
        if ($hariKe >= 1 && $hariKe <= 6) {
            $bentrokKuliah = ClassSchedule::where('room_id', $roomId)
                ->where('hari_ke', $hariKe)
                ->where('jam_mulai', '<', $endTimeSql)
                ->where('jam_selesai', '>', $startTimeSql)
                ->orderBy('jam_mulai')
                ->first();

            if ($bentrokKuliah) {
                $hariNama = self::DAY_NAMES[$hariKe] ?? $carbonDate->translatedFormat('l');
                $jamKuliah = substr($bentrokKuliah->jam_mulai, 0, 5) . ' - ' . substr($bentrokKuliah->jam_selesai, 0, 5);

                return "Bentrok dengan kelas reguler {$bentrokKuliah->nama_mk} pada hari {$hariNama} ({$jamKuliah}). Silakan sesuaikan kembali waktu peminjaman.";
            }
        }

        // Lapis 2: Tabel bookings pada tanggal & ruangan yang sama + buffer 20 menit di akhir peminjaman
        $existingBookings = Booking::with('room')
            ->whereDate('booking_date', $bookingDate)
            ->where('room_id', $roomId)
            ->whereIn('status', self::LOCKING_STATUSES)
            ->when($excludeBookingId !== null, fn ($query) => $query->where('id', '!=', $excludeBookingId))
            ->orderBy('start_time')
            ->get();

        $newStart = Carbon::parse($bookingDate . ' ' . $startTimeSql);
        $newEndWithBuffer = Carbon::parse($bookingDate . ' ' . $endTimeSql)->addMinutes(self::BUFFER_MINUTES);

        foreach ($existingBookings as $existing) {
            $existingStart = Carbon::parse($bookingDate . ' ' . $existing->start_time);
            $existingEndWithBuffer = Carbon::parse($bookingDate . ' ' . $existing->end_time)->addMinutes(self::BUFFER_MINUTES);

            if ($existingStart->lt($newEndWithBuffer) && $existingEndWithBuffer->gt($newStart)) {
                $roomName = $existing->room?->nama_ruangan ?? 'Ruangan';
                $existStartStr = substr($existing->start_time, 0, 5);
                $existEndStr = substr($existing->end_time, 0, 5);
                $bufferEndStr = $existingEndWithBuffer->format('H:i');

                return "Ruangan {$roomName} sudah dibooking untuk kegiatan '{$existing->event_name}' pada pukul {$existStartStr} - {$existEndStr} (termasuk jeda buffer 20 menit hingga {$bufferEndStr}). Silakan pilih waktu atau ruangan lain.";
            }
        }

        return null;
    }

    /**
     * Kirim notifikasi in-app ke seluruh user ber-role pihak_kampus.
     */
    private function notifyKampusUsers(Booking $booking, string $title, string $message, string $type): void
    {
        $kampusUsers = User::where('role', 'pihak_kampus')->get();

        foreach ($kampusUsers as $admin) {
            AppNotification::create([
                'user_id' => $admin->id,
                'booking_id' => $booking->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'is_read' => false,
            ]);
        }
    }

    /**
     * Generate opsi jam mulai per 30 menit dari 07:00 sampai 19:00.
     *
     * @return array<int, string>
     */
    private function getStartTimeOptions(): array
    {
        $options = [];
        $current = Carbon::createFromFormat('H:i', '07:00');
        $end = Carbon::createFromFormat('H:i', '19:00');

        while ($current->lte($end)) {
            $options[] = $current->format('H:i');
            $current->addMinutes(30);
        }

        return $options;
    }
}
