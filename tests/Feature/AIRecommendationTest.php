<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AIRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/ai/recommend-room';

    // 2026-12-15 adalah hari Selasa (hari_ke = 2).
    private const DATE = '2026-12-15';

    private User $mahasiswa;
    private Room $kecil;
    private Room $besar;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta'));

        $this->mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->kecil = $this->makeRoom('R.01', 'Ruang Rapat B-201', 30, 'Proyektor, Papan Tulis');
        $this->besar = $this->makeRoom('R.02', 'Aula Utama', 200, 'Sound System, Panggung');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeRoom(string $kode, string $nama, int $kapasitas, string $fasilitas, string $status = 'tersedia'): Room
    {
        return Room::create([
            'kode_ruangan' => $kode,
            'nama_ruangan' => $nama,
            'gedung_lantai' => 'Kampus Utama',
            'kapasitas' => $kapasitas,
            'fasilitas' => $fasilitas,
            'status_ruangan' => $status,
        ]);
    }

    private function makeBooking(Room $room, string $status, string $start, string $end): Booking
    {
        return Booking::create([
            'user_id' => $this->mahasiswa->id,
            'room_id' => $room->id,
            'prodi' => 'HMTIF',
            'event_name' => 'Kegiatan Lain',
            'description' => 'Deskripsi.',
            'participant_count' => 20,
            'booking_date' => self::DATE,
            'start_time' => $start,
            'duration_hours' => 2,
            'end_time' => $end,
            'status' => $status,
            'source' => 'pengajuan',
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'tanggal' => self::DATE,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'kebutuhan' => 'Rapat koordinasi sekitar 25 orang',
        ], $override);
    }

    private function fakeOllama(int $roomId, string $reason = 'Kapasitas dan fasilitas sesuai.'): void
    {
        Http::fake([
            '*/api/generate' => Http::response([
                'response' => json_encode(['room_id' => $roomId, 'reason' => $reason]),
            ]),
        ]);
    }

    public function test_returns_recommendation_for_available_room(): void
    {
        $this->fakeOllama($this->kecil->id, 'B-201 cukup untuk 25 orang dan punya proyektor.');

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertExactJson([
                'status' => 'success',
                'recommended_room_id' => $this->kecil->id,
                'room_name' => 'Ruang Rapat B-201',
                'reason' => 'B-201 cukup untuk 25 orang dan punya proyektor.',
            ]);

        Http::assertSent(function (HttpRequest $request) {
            return str_ends_with($request->url(), '/api/generate')
                && $request['format'] === 'json'
                && $request['stream'] === false
                && $request['model'] === config('services.ollama.model');
        });
    }

    public function test_room_with_class_schedule_conflict_is_not_sent_to_ai(): void
    {
        ClassSchedule::create([
            'room_id' => $this->besar->id,
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma',
            'nama_kelas' => 'A',
            'hari_ke' => 2,
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '14:00:00',
        ]);

        $this->fakeOllama($this->kecil->id);

        $this->actingAs($this->mahasiswa)->postJson(self::URL, $this->payload())->assertOk();

        Http::assertSent(fn (HttpRequest $request) => str_contains($request['prompt'], 'Ruang Rapat B-201')
            && ! str_contains($request['prompt'], 'Aula Utama'));
    }

    public function test_class_schedule_on_another_day_does_not_block_room(): void
    {
        ClassSchedule::create([
            'room_id' => $this->besar->id,
            'kode_mk' => 'IF101',
            'nama_mk' => 'Algoritma',
            'nama_kelas' => 'A',
            'hari_ke' => 3,
            'jam_mulai' => '12:00:00',
            'jam_selesai' => '14:00:00',
        ]);

        $this->fakeOllama($this->besar->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['kebutuhan' => 'Seminar besar dengan sound system']))
            ->assertOk()
            ->assertJsonPath('recommended_room_id', $this->besar->id);
    }

    public function test_pending_and_approved_bookings_block_rooms(): void
    {
        $this->makeBooking($this->besar, 'pending', '13:00:00', '15:00:00');
        $this->makeBooking($this->kecil, 'approved', '13:00:00', '15:00:00');

        Http::fake();

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('code', 'no_rooms');

        Http::assertNothingSent();
    }

    public function test_rejected_and_force_cancelled_bookings_do_not_block_rooms(): void
    {
        $this->makeBooking($this->besar, 'rejected', '13:00:00', '15:00:00');
        $this->makeBooking($this->kecil, 'force_cancelled', '13:00:00', '15:00:00');

        $this->fakeOllama($this->kecil->id);

        $this->actingAs($this->mahasiswa)->postJson(self::URL, $this->payload())->assertOk();

        Http::assertSent(fn (HttpRequest $request) => str_contains($request['prompt'], 'Ruang Rapat B-201')
            && str_contains($request['prompt'], 'Aula Utama'));
    }

    public function test_twenty_minute_buffer_after_existing_booking_blocks_room(): void
    {
        // Booking existing selesai 13:00, buffer s/d 13:20 -> permintaan mulai 13:10 harus bentrok.
        $this->makeBooking($this->besar, 'approved', '11:00:00', '13:00:00');
        $this->makeBooking($this->kecil, 'approved', '11:00:00', '13:00:00');

        $this->fakeOllama($this->kecil->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['jam_mulai' => '13:00']))
            ->assertJsonPath('code', 'no_rooms');

        Http::assertNothingSent();

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['jam_mulai' => '13:30', 'jam_selesai' => '15:30']))
            ->assertJsonPath('status', 'success');
    }

    public function test_room_under_maintenance_is_excluded(): void
    {
        $this->besar->update(['status_ruangan' => 'perbaikan']);

        $this->fakeOllama($this->kecil->id);

        $this->actingAs($this->mahasiswa)->postJson(self::URL, $this->payload())->assertOk();

        Http::assertSent(fn (HttpRequest $request) => ! str_contains($request['prompt'], 'Aula Utama'));
    }

    public function test_rooms_smaller_than_participant_count_are_excluded(): void
    {
        $this->fakeOllama($this->besar->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['jumlah_peserta' => 100]))
            ->assertOk();

        Http::assertSent(fn (HttpRequest $request) => str_contains($request['prompt'], 'Aula Utama')
            && ! str_contains($request['prompt'], 'Ruang Rapat B-201'));
    }

    public function test_falls_back_gracefully_when_ollama_is_offline(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('code', 'ai_unavailable');
    }

    public function test_falls_back_when_ollama_returns_server_error(): void
    {
        Http::fake(['*/api/generate' => Http::response('boom', 500)]);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertJsonPath('code', 'ai_unavailable');
    }

    public function test_falls_back_when_ai_returns_invalid_json(): void
    {
        Http::fake(['*/api/generate' => Http::response(['response' => 'bukan json sama sekali'])]);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertJsonPath('code', 'ai_unavailable');
    }

    public function test_rejects_room_chosen_by_ai_outside_candidate_list(): void
    {
        $busy = $this->makeRoom('R.03', 'Ruang Sibuk', 50, 'Proyektor');
        $this->makeBooking($busy, 'approved', '13:00:00', '15:00:00');

        $this->fakeOllama($busy->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload())
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('code', 'ai_unavailable');
    }

    public function test_returns_no_match_when_ai_says_no_room_fits(): void
    {
        Http::fake([
            '*/api/generate' => Http::response([
                'response' => json_encode(['room_id' => null, 'reason' => 'Semua ruangan lebih kecil dari 900 orang.']),
            ]),
        ]);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['kebutuhan' => 'Rapat koordinasi untuk 900 orang']))
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('code', 'no_match');
    }

    public function test_only_rooms_with_requested_facility_are_sent_to_ai(): void
    {
        $this->fakeOllama($this->besar->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['kebutuhan' => 'Seminar butuh speaker dan mic']))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        Http::assertSent(fn (HttpRequest $request) => str_contains($request['prompt'], 'Aula Utama')
            && ! str_contains($request['prompt'], 'Ruang Rapat B-201'));
    }

    public function test_returns_no_match_without_calling_ai_when_no_room_has_requested_facility(): void
    {
        Http::fake();

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload([
                'kebutuhan' => 'Rapat besar butuh proyektor',
                'jumlah_peserta' => 100,
            ]))
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('code', 'no_match');

        Http::assertNothingSent();
    }

    public function test_tv_keyword_matches_smart_tv_room(): void
    {
        $tv = $this->makeRoom('R.04', 'Ruang TV', 45, 'Smart TV, AC, Whiteboard');

        $this->fakeOllama($tv->id);

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['kebutuhan' => 'Rapat 20 orang butuh tv']))
            ->assertOk()
            ->assertJsonPath('recommended_room_id', $tv->id);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request['prompt'], 'Ruang TV')
            && ! str_contains($request['prompt'], 'Aula Utama'));
    }

    public function test_validates_input(): void
    {
        Http::fake();

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['tanggal' => '2026-12-11']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('tanggal');

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['kebutuhan' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('kebutuhan');

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['jam_selesai' => '17:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('jam_selesai');

        $this->actingAs($this->mahasiswa)
            ->postJson(self::URL, $this->payload(['jam_selesai' => '12:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('jam_selesai');

        Http::assertNothingSent();
    }

    public function test_pihak_kampus_cannot_use_endpoint(): void
    {
        Http::fake();
        $kampus = User::factory()->create(['role' => 'pihak_kampus']);

        $this->actingAs($kampus)->postJson(self::URL, $this->payload())->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_guest_cannot_use_endpoint(): void
    {
        Http::fake();

        $this->postJson(self::URL, $this->payload())->assertUnauthorized();

        Http::assertNothingSent();
    }
}
