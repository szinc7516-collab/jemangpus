<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForceCancelTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;
    private User $otherMahasiswa;
    private User $kampus;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta'));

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
            'nama_ruangan' => 'Ruang 1',
            'gedung_lantai' => 'Kampus Utama',
            'kapasitas' => 40,
            'fasilitas' => 'Proyektor, AC',
            'status_ruangan' => 'tersedia',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeBooking(string $status = 'approved', string $date = '2026-12-15'): Booking
    {
        return Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Seminar Tech',
            'description' => 'Seminar mahasiswa.',
            'participant_count' => 30,
            'booking_date' => $date,
            'start_time' => '09:00:00',
            'duration_hours' => 2,
            'end_time' => '11:00:00',
            'status' => $status,
        ]);
    }

    public function test_only_pihak_kampus_can_force_cancel(): void
    {
        $booking = $this->makeBooking();

        // Guest diarahkan ke halaman login.
        $this->patch("/bookings/{$booking->id}/force-cancel", [
            'cancel_reason' => 'Ruangan dialihkan untuk rektorat.',
        ])->assertRedirect('/login');

        $this->actingAs($this->mahasiswa)
            ->patch("/bookings/{$booking->id}/force-cancel", [
                'cancel_reason' => 'Ruangan dialihkan untuk rektorat.',
            ])
            ->assertForbidden();

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->cancel_reason);

        $this->actingAs($this->otherMahasiswa)
            ->patch("/bookings/{$booking->id}/force-cancel", [
                'cancel_reason' => 'Ruangan dialihkan untuk rektorat.',
            ])
            ->assertForbidden();
    }

    public function test_force_cancel_requires_approved_status(): void
    {
        $pending = $this->makeBooking('pending');

        $this->actingAs($this->kampus)
            ->from('/dashboard')
            ->patch("/bookings/{$pending->id}/force-cancel", [
                'cancel_reason' => 'Ruangan dialihkan untuk rektorat.',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_force_cancel_requires_reason_with_minimum_length(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->kampus)
            ->from('/dashboard')
            ->patch("/bookings/{$booking->id}/force-cancel")
            ->assertSessionHasErrors('cancel_reason');

        $this->actingAs($this->kampus)
            ->from('/dashboard')
            ->patch("/bookings/{$booking->id}/force-cancel", ['cancel_reason' => 'abc'])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->cancel_reason);
    }

    public function test_kampus_can_force_cancel_approved_booking_and_notify_student(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->kampus)
            ->from('/dashboard')
            ->patch("/bookings/{$booking->id}/force-cancel", [
                'cancel_reason' => 'Ruangan dialihkan untuk agenda insidental rektorat.',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('force_cancelled', $booking->status);
        $this->assertSame('Ruangan dialihkan untuk agenda insidental rektorat.', $booking->cancel_reason);

        // Record tetap ada (tidak dihapus)
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'force_cancelled',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->mahasiswa->id,
            'booking_id' => $booking->id,
            'type' => 'force_cancelled',
        ]);
    }

    public function test_force_cancelled_slot_is_released_for_new_booking(): void
    {
        $cancelled = $this->makeBooking('approved');

        // Sebelum dibatalkan, slot 09:00-11:00 terkunci.
        $this->actingAs($this->otherMahasiswa)
            ->from('/peminjaman')
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'PSM',
                'event_name' => 'Latihan Paduan Suara',
                'description' => 'Latihan rutin.',
                'participant_count' => 20,
                'booking_date' => '2026-12-15',
                'start_time' => '09:00',
                'duration_hours' => 2,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('bookings', 1);

        $this->actingAs($this->kampus)
            ->patch("/bookings/{$cancelled->id}/force-cancel", [
                'cancel_reason' => 'Ruangan dialihkan untuk rektorat.',
            ])
            ->assertSessionHas('success');

        // Setelah force cancel, slot yang sama dapat dipinjam lagi.
        $this->actingAs($this->otherMahasiswa)
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'PSM',
                'event_name' => 'Latihan Paduan Suara',
                'description' => 'Latihan rutin.',
                'participant_count' => 20,
                'booking_date' => '2026-12-15',
                'start_time' => '09:00',
                'duration_hours' => 2,
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_cancelled_badge_and_reason_are_visible_to_student_and_kampus(): void
    {
        $booking = $this->makeBooking();
        $booking->update([
            'status' => 'force_cancelled',
            'cancel_reason' => 'Ruangan dialihkan untuk agenda rektorat.',
        ]);

        $this->actingAs($this->mahasiswa)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dibatalkan Kampus')
            ->assertSee('Ruangan dialihkan untuk agenda rektorat.');

        $this->actingAs($this->kampus)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dibatalkan Kampus')
            ->assertSee('Alasan Pembatalan Kampus')
            ->assertSee('Ruangan dialihkan untuk agenda rektorat.');
    }

    public function test_force_cancel_button_only_appears_for_approved_booking_on_kampus_side(): void
    {
        $approved = $this->makeBooking('approved');
        $pending = $this->makeBooking('pending', '2026-12-16');

        $this->actingAs($this->kampus)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Force Cancel')
            ->assertSee(route('bookings.forceCancel', $approved->id), false)
            ->assertDontSee(route('bookings.forceCancel', $pending->id), false);

        // Halaman /peminjaman juga menampilkan tombol untuk baris approved.
        $this->actingAs($this->kampus)
            ->get('/peminjaman')
            ->assertOk()
            ->assertSee('Force Cancel')
            ->assertSee(route('bookings.forceCancel', $approved->id), false)
            ->assertDontSee(route('bookings.forceCancel', $pending->id), false);

        // Mahasiswa tidak melihat tombol Force Cancel.
        $this->actingAs($this->mahasiswa)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Force Cancel');
    }
}
