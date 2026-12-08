<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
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

    public function test_h3_rule_rejects_booking_less_than_3_days_from_today(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->from('/peminjaman')
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Rapat Mendadak',
                'description' => 'Rapat koordinasi divisi.',
                'participant_count' => 20,
                'booking_date' => '2026-12-12', // H-2 (today is 2026-12-10)
                'start_time' => '09:00',
                'duration_hours' => 2,
            ]);

        $response->assertRedirect('/peminjaman');
        $response->assertSessionHasErrors('booking_date');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_student_can_submit_valid_booking_and_notify_kampus(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Seminar Tech',
                'description' => 'Seminar mahasiswa teknik informatika.',
                'participant_count' => 35,
                'equipment_needed' => 'Proyektor, Mic',
                'booking_date' => '2026-12-13', // H-3
                'start_time' => '09:00',
                'duration_hours' => 3,
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'event_name' => 'Seminar Tech',
            'start_time' => '09:00:00',
            'duration_hours' => 3,
            'end_time' => '12:00:00',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->kampus->id,
            'type' => 'new_booking',
            'is_read' => false,
        ]);
    }

    public function test_layer1_conflict_with_regular_class_schedule_returns_expected_message(): void
    {
        // 2026-12-14 is Monday (hari_ke = 1)
        ClassSchedule::create([
            'room_id' => $this->room->id,
            'kode_mk' => 'INF306',
            'nama_mk' => 'Kecerdasan Buatan',
            'nama_kelas' => 'INF31',
            'hari_ke' => 1,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
        ]);

        $response = $this->actingAs($this->mahasiswa)
            ->from('/peminjaman')
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Workshop AI',
                'description' => 'Workshop bersama.',
                'participant_count' => 25,
                'booking_date' => '2026-12-14',
                'start_time' => '09:00',
                'duration_hours' => 2,
            ]);

        $response->assertRedirect('/peminjaman');
        $response->assertSessionHas(
            'error',
            'Bentrok dengan kelas reguler Kecerdasan Buatan pada hari Senin (08:00 - 10:30). Silakan sesuaikan kembali waktu peminjaman.'
        );
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_layer2_conflict_enforces_20_minute_buffer_before_and_after(): void
    {
        // Existing approved booking: 10:00 - 12:00 (buffered until 12:20)
        Booking::create([
            'user_id' => $this->otherMahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'PSM',
            'event_name' => 'Latihan Paduan Suara',
            'description' => 'Latihan rutin.',
            'participant_count' => 30,
            'booking_date' => '2026-12-15',
            'start_time' => '10:00:00',
            'duration_hours' => 2,
            'end_time' => '12:00:00',
            'status' => 'approved',
        ]);

        // 12:00 - 14:00 must fail (inside 20-min end buffer of 10:00-12:00)
        $resConflictAfter = $this->actingAs($this->mahasiswa)
            ->from('/peminjaman')
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Rapat A',
                'description' => 'Rapat divisi.',
                'participant_count' => 15,
                'booking_date' => '2026-12-15',
                'start_time' => '12:00',
                'duration_hours' => 2,
            ]);
        $resConflictAfter->assertSessionHas('error');

        // 08:00 - 10:00 must fail (its own +20 min buffer 10:00-10:20 overlaps 10:00-12:00)
        $resConflictBefore = $this->actingAs($this->mahasiswa)
            ->from('/peminjaman')
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Rapat B',
                'description' => 'Rapat divisi.',
                'participant_count' => 15,
                'booking_date' => '2026-12-15',
                'start_time' => '08:00',
                'duration_hours' => 2,
            ]);
        $resConflictBefore->assertSessionHas('error');

        // 12:30 - 14:30 must succeed (starts after 12:20)
        $resOk = $this->actingAs($this->mahasiswa)
            ->post('/bookings', [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Rapat C',
                'description' => 'Rapat divisi.',
                'participant_count' => 15,
                'booking_date' => '2026-12-15',
                'start_time' => '12:30',
                'duration_hours' => 2,
            ]);
        $resOk->assertRedirect('/dashboard');
        $resOk->assertSessionHas('success');
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_kampus_verify_revisi_sets_dynamic_deadline_and_prevents_double_verify(): void
    {
        // Booking 36 hours ahead (2026-12-11 21:00) -> event - 24h (2026-12-10 21:00) < now + 48h (2026-12-12 09:00)
        $booking = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Rapat Malam',
            'description' => 'Rapat evaluasi.',
            'participant_count' => 20,
            'booking_date' => '2026-12-11',
            'start_time' => '21:00:00',
            'duration_hours' => 2,
            'end_time' => '23:00:00',
            'status' => 'pending',
        ]);

        // Mahasiswa cannot verify
        $this->actingAs($this->mahasiswa)
            ->patch("/bookings/{$booking->id}/verify", ['status' => 'approved'])
            ->assertForbidden();

        // Kampus requests revision
        $this->actingAs($this->kampus)
            ->patch("/bookings/{$booking->id}/verify", [
                'status' => 'revisi',
                'admin_note' => 'Lengkapi rundown acara.',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('revisi', $booking->status);
        $this->assertSame('2026-12-10 21:00:00', $booking->revision_deadline->format('Y-m-d H:i:s'));

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->mahasiswa->id,
            'booking_id' => $booking->id,
            'type' => 'revisi',
        ]);

        // Double verify must be blocked
        $this->actingAs($this->kampus)
            ->patch("/bookings/{$booking->id}/verify", ['status' => 'approved'])
            ->assertSessionHas('error');
        $this->assertSame('revisi', $booking->fresh()->status);
    }

    public function test_student_can_submit_revision_excluding_own_booking_slot(): void
    {
        $booking = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Rapat Awal',
            'description' => 'Deskripsi awal.',
            'participant_count' => 20,
            'booking_date' => '2026-12-14',
            'start_time' => '13:00:00',
            'duration_hours' => 2,
            'end_time' => '15:00:00',
            'status' => 'revisi',
            'revision_deadline' => now()->addHours(24),
        ]);

        // Other student gets 403
        $this->actingAs($this->otherMahasiswa)
            ->patch("/bookings/{$booking->id}/revision", [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Hack',
                'description' => 'Hack.',
                'participant_count' => 10,
                'booking_date' => '2026-12-14',
                'start_time' => '13:00',
                'duration_hours' => 2,
            ])
            ->assertForbidden();

        // Owner resubmits same slot (must not conflict with itself)
        $response = $this->actingAs($this->mahasiswa)
            ->patch("/bookings/{$booking->id}/revision", [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Rapat Revisi Lengkap',
                'description' => 'Deskripsi diperjelas beserta rundown.',
                'participant_count' => 25,
                'equipment_needed' => 'Proyektor',
                'booking_date' => '2026-12-14',
                'start_time' => '13:00',
                'duration_hours' => 2,
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('pending', $booking->status);
        $this->assertNull($booking->revision_deadline);
        $this->assertSame('Rapat Revisi Lengkap', $booking->event_name);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->kampus->id,
            'booking_id' => $booking->id,
            'type' => 'revision_submitted',
        ]);
    }

    public function test_overdue_revision_auto_expires_on_dashboard_and_blocks_submit_revision(): void
    {
        $overdue = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Rapat Terlambat',
            'description' => 'Deskripsi.',
            'participant_count' => 20,
            'booking_date' => '2026-12-14',
            'start_time' => '13:00:00',
            'duration_hours' => 2,
            'end_time' => '15:00:00',
            'status' => 'revisi',
            'revision_deadline' => now()->subMinute(),
        ]);

        // Visiting dashboard auto-expires overdue revision and sends notification
        $this->actingAs($this->mahasiswa)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard.mahasiswa')
            ->assertViewHas('unreadCount', 1);

        $this->assertSame('expired', $overdue->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->mahasiswa->id,
            'booking_id' => $overdue->id,
            'type' => 'expired',
            'is_read' => false,
        ]);

        // Submitting revision on expired booking fails
        $overdue2 = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Rapat Terlambat 2',
            'description' => 'Deskripsi.',
            'participant_count' => 20,
            'booking_date' => '2026-12-15',
            'start_time' => '13:00:00',
            'duration_hours' => 2,
            'end_time' => '15:00:00',
            'status' => 'revisi',
            'revision_deadline' => now()->subMinutes(5),
        ]);

        $this->actingAs($this->mahasiswa)
            ->patch("/bookings/{$overdue2->id}/revision", [
                'room_id' => $this->room->id,
                'prodi' => 'HMTIF',
                'event_name' => 'Coba Lagi',
                'description' => 'Deskripsi.',
                'participant_count' => 20,
                'booking_date' => '2026-12-15',
                'start_time' => '13:00',
                'duration_hours' => 2,
            ])
            ->assertSessionHas('error');

        $this->assertSame('expired', $overdue2->fresh()->status);
    }

    public function test_user_can_mark_own_notification_as_read_and_cannot_mark_others(): void
    {
        $notif = AppNotification::create([
            'user_id' => $this->mahasiswa->id,
            'title' => 'Info',
            'message' => 'Test notifikasi.',
            'type' => 'info',
            'is_read' => false,
        ]);

        $this->actingAs($this->otherMahasiswa)
            ->patch("/notifications/{$notif->id}/read")
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->patch("/notifications/{$notif->id}/read")
            ->assertRedirect();

        $this->assertTrue($notif->fresh()->is_read);
    }

    public function test_kampus_dashboard_renders_pihak_kampus_view_and_approves_booking(): void
    {
        $booking = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Rapat Tahunan',
            'description' => 'Rapat kerja tahunan.',
            'participant_count' => 30,
            'booking_date' => '2026-12-16',
            'start_time' => '10:00:00',
            'duration_hours' => 2,
            'end_time' => '12:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($this->kampus)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewIs('dashboard.pihak_kampus')
            ->assertSee('Rapat Tahunan');

        $this->actingAs($this->kampus)
            ->patch("/bookings/{$booking->id}/verify", [
                'status' => 'approved',
                'admin_note' => 'Silakan gunakan ruangan sesuai jadwal.',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->mahasiswa->id,
            'booking_id' => $booking->id,
            'type' => 'approved',
        ]);
    }

    public function test_booking_pages_render_and_kampus_can_reject_booking(): void
    {
        $this->actingAs($this->mahasiswa)
            ->get('/booking')
            ->assertOk()
            ->assertViewIs('bookings.index')
            ->assertSee('07:00')
            ->assertSee('19:00')
            ->assertSee('10 Jam');

        $this->actingAs($this->mahasiswa)
            ->get('/peminjaman')
            ->assertOk()
            ->assertViewIs('bookings.index');

        $booking = Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $this->room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Acara Ditolak',
            'description' => 'Acara internal.',
            'participant_count' => 25,
            'booking_date' => '2026-12-17',
            'start_time' => '14:00:00',
            'duration_hours' => 2,
            'end_time' => '16:00:00',
            'status' => 'pending',
        ]);

        $this->actingAs($this->kampus)
            ->patch("/bookings/{$booking->id}/verify", [
                'status' => 'rejected',
                'admin_note' => 'Ruangan dipakai agenda rektorat.',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $this->mahasiswa->id,
            'booking_id' => $booking->id,
            'type' => 'rejected',
        ]);
    }

    public function test_notifications_page_and_navbar_composer_work_across_pages(): void
    {
        AppNotification::create([
            'user_id' => $this->mahasiswa->id,
            'title' => 'Notif Lama',
            'message' => 'Pesan lama.',
            'type' => 'info',
            'is_read' => false,
        ]);

        Carbon::setTestNow(now()->addMinute());

        AppNotification::create([
            'user_id' => $this->mahasiswa->id,
            'title' => 'Notif Terbaru',
            'message' => 'Pesan terbaru.',
            'type' => 'approved',
            'is_read' => false,
        ]);

        // Profile page uses layouts.navigation and must receive $unreadCount via View::composer
        $this->actingAs($this->mahasiswa)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Notifikasi (2 belum dibaca)')
            ->assertDontSee('+ Ajukan Peminjaman Ruangan');

        // Notifications page displays all notifications newest-first & supports read-all
        $notifResponse = $this->actingAs($this->mahasiswa)
            ->get('/notifications')
            ->assertOk()
            ->assertViewIs('notifications.index')
            ->assertSeeInOrder(['Notif Terbaru', 'Notif Lama'])
            ->assertSee('Tandai dibaca')
            ->assertSee('Tandai semua sudah dibaca');

        $this->actingAs($this->mahasiswa)
            ->from('/notifications')
            ->patch('/notifications/read-all')
            ->assertRedirect('/notifications')
            ->assertSessionHas('success');

        $this->assertSame(0, AppNotification::where('user_id', $this->mahasiswa->id)->where('is_read', false)->count());

        // Dashboard places availability checker before booking summary & retains header CTA for mahasiswa
        $this->actingAs($this->mahasiswa)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'Cek Ketersediaan &amp; Jadwal Ruangan per Tanggal',
                'Agenda Peminjaman &amp; Logbook BIMA',
                'Jadwal Perkuliahan Reguler',
                'Riwayat Pengajuan Peminjaman Saya',
            ], false)
            ->assertSee('+ Ajukan Peminjaman Ruangan');
    }
}
