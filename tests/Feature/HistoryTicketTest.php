<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;
    private User $otherMahasiswa;
    private User $kampus;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kampus = User::factory()->create([
            'name' => 'Admin Kampus',
            'email' => 'kampus@bakrie.ac.id',
            'role' => 'pihak_kampus',
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Anas Mahasiswa',
            'email' => 'anas@student.bakrie.ac.id',
            'organisasi_unit' => 'HMTIF',
            'role' => 'mahasiswa',
        ]);

        $this->otherMahasiswa = User::factory()->create([
            'name' => 'Budi Mahasiswa',
            'email' => 'budi@student.bakrie.ac.id',
            'role' => 'mahasiswa',
        ]);

        $this->room = Room::create([
            'kode_ruangan' => 'R.01',
            'nama_ruangan' => 'Ruang Seminar Utama',
            'gedung_lantai' => 'Gedung B Lantai 3',
            'kapasitas' => 80,
            'fasilitas' => 'Proyektor, AC',
            'status_ruangan' => 'tersedia',
        ]);
    }

    private function createBooking(User $user, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'user_id' => $user->id,
            'room_id' => $this->room->id,
            'prodi' => 'Teknik Informatika',
            'event_name' => 'Seminar Teknologi',
            'description' => 'Seminar rutin mahasiswa tentang teknologi informasi.',
            'participant_count' => 50,
            'equipment_needed' => 'Proyektor, Mic',
            'booking_date' => '2026-12-20',
            'start_time' => '09:00:00',
            'duration_hours' => 3,
            'end_time' => '12:00:00',
            'status' => 'approved',
            'approved_by' => $this->kampus->id,
            'admin_note' => null,
        ], $overrides));
    }

    public function test_mahasiswa_history_only_shows_own_bookings_and_filters_by_status(): void
    {
        $this->createBooking($this->mahasiswa, [
            'event_name' => 'Kegiatan Approved Saya',
            'status' => 'approved',
        ]);
        $this->createBooking($this->mahasiswa, [
            'event_name' => 'Kegiatan Revisi Saya',
            'status' => 'revisi',
            'admin_note' => 'Mohon lengkapi rundown kegiatan.',
            'approved_by' => $this->kampus->id,
        ]);
        $this->createBooking($this->mahasiswa, [
            'event_name' => 'Kegiatan Ditolak Saya',
            'status' => 'rejected',
            'admin_note' => 'Ruangan dipakai agenda rektorat.',
        ]);
        $this->createBooking($this->otherMahasiswa, [
            'event_name' => 'Kegiatan Milik Mahasiswa Lain',
            'status' => 'approved',
        ]);

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.history'))
            ->assertOk()
            ->assertViewIs('bookings.history')
            ->assertSee('Kegiatan Approved Saya')
            ->assertSee('Kegiatan Revisi Saya')
            ->assertSee('Kegiatan Ditolak Saya')
            ->assertDontSee('Kegiatan Milik Mahasiswa Lain')
            ->assertSee('Lihat Tiket Digital')
            ->assertSee('Ruang Seminar Utama');

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.history', ['status' => 'revisi']))
            ->assertOk()
            ->assertSee('Kegiatan Revisi Saya')
            ->assertSee('Mohon lengkapi rundown kegiatan.')
            ->assertDontSee('Kegiatan Approved Saya')
            ->assertDontSee('Kegiatan Ditolak Saya');

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.history', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Kegiatan Ditolak Saya')
            ->assertSee('Ruangan dipakai agenda rektorat.')
            ->assertDontSee('Kegiatan Revisi Saya');

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.history', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Kegiatan Approved Saya')
            ->assertSee('Lihat Tiket Digital')
            ->assertDontSee('Kegiatan Revisi Saya');
    }

    public function test_kampus_history_shows_all_bookings(): void
    {
        $this->createBooking($this->mahasiswa, ['event_name' => 'Kegiatan Mahasiswa A']);
        $this->createBooking($this->otherMahasiswa, ['event_name' => 'Kegiatan Mahasiswa B']);

        $this->actingAs($this->kampus)
            ->get(route('bookings.history'))
            ->assertOk()
            ->assertSee('Kegiatan Mahasiswa A')
            ->assertSee('Kegiatan Mahasiswa B')
            ->assertSee('Anas Mahasiswa')
            ->assertSee('Budi Mahasiswa');
    }

    public function test_owner_and_kampus_can_open_approved_digital_ticket(): void
    {
        $booking = $this->createBooking($this->mahasiswa, [
            'event_name' => 'Seminar Teknologi Informasi',
            'description' => 'Membahas tren kecerdasan buatan terbaru.',
        ]);

        $expectedCode = $booking->ticketCode();

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.ticket', $booking))
            ->assertOk()
            ->assertViewIs('bookings.ticket')
            ->assertSee('APPROVED / DISETUJUI')
            ->assertSee($expectedCode)
            ->assertSee('Anas Mahasiswa')
            ->assertSee('anas@student.bakrie.ac.id')
            ->assertSee('Ruang Seminar Utama')
            ->assertSee('Gedung B Lantai 3')
            ->assertSee('09:00 - 12:00 WIB')
            ->assertSee('Durasi 3 jam')
            ->assertSee('Membahas tren kecerdasan buatan terbaru.')
            ->assertSee('Admin Kampus')
            ->assertSee('Kembali ke Riwayat Peminjaman');

        $this->actingAs($this->kampus)
            ->get(route('bookings.ticket', $booking))
            ->assertOk()
            ->assertSee($expectedCode);
    }

    public function test_ticket_access_is_forbidden_for_other_users_and_unavailable_for_non_approved(): void
    {
        $approved = $this->createBooking($this->mahasiswa, ['status' => 'approved']);
        $pending = $this->createBooking($this->mahasiswa, ['status' => 'pending']);

        $this->actingAs($this->otherMahasiswa)
            ->get(route('bookings.ticket', $approved))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->get(route('bookings.ticket', $pending))
            ->assertNotFound();

        auth()->logout();
        $this->get(route('bookings.ticket', $approved))
            ->assertRedirect(route('login'));
    }
}
