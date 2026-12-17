<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menentukan ruangan yang kosong untuk sebuah slot waktu.
 * Aturan disamakan dengan BookingController::findConflictError (jadwal kuliah + booking aktif + buffer 20 menit).
 */
class RoomAvailabilityService
{
    public const BUFFER_MINUTES = 20;

    public const ALLOWED_DURATIONS = [2, 3, 5, 8, 10];

    /** Status booking yang masih mengunci slot ruangan. */
    private const LOCKING_STATUSES = ['pending', 'approved'];

    private const FACILITY_GROUPS = [
        'Proyektor' => ['proyektor', 'projector', 'infokus'],
        'Sound System' => ['sound system', 'soundsystem', 'speaker', 'pengeras suara', 'mic', 'mikrofon', 'microphone'],
        'Smart TV' => ['smart tv', 'televisi', 'tv'],
        'Whiteboard' => ['whiteboard', 'white board', 'papan tulis'],
        'AC' => ['ac', 'pendingin ruangan'],
    ];
    /**
     * @return Collection<int, Room>
     */
    public function availableRooms(string $date, string $startTime, int $durationHours, ?int $minCapacity = null): Collection
    {
        $start = Carbon::parse($date . ' ' . substr($startTime, 0, 5));
        $end = $start->copy()->addHours($durationHours);

        if ($end->toDateString() !== $start->toDateString()) {
            return collect();
        }

        $startSql = $start->format('H:i:s');
        $endSql = $end->format('H:i:s');
        $hariKe = $start->dayOfWeekIso;

        $busyRoomIds = collect();

        if ($hariKe >= 1 && $hariKe <= 6) {
            $busyRoomIds = $busyRoomIds->merge(
                ClassSchedule::where('hari_ke', $hariKe)
                    ->where('jam_mulai', '<', $endSql)
                    ->where('jam_selesai', '>', $startSql)
                    ->pluck('room_id')
            );
        }

        $startWithoutBuffer = $start;
        $endWithBuffer = $end->copy()->addMinutes(self::BUFFER_MINUTES);

        $bookedRoomIds = Booking::whereDate('booking_date', $date)
            ->whereIn('status', self::LOCKING_STATUSES)
            ->get(['room_id', 'start_time', 'end_time'])
            ->filter(function (Booking $existing) use ($date, $startWithoutBuffer, $endWithBuffer) {
                $existingStart = Carbon::parse($date . ' ' . $existing->start_time);
                $existingEndWithBuffer = Carbon::parse($date . ' ' . $existing->end_time)->addMinutes(self::BUFFER_MINUTES);

                return $existingStart->lt($endWithBuffer) && $existingEndWithBuffer->gt($startWithoutBuffer);
            })
            ->pluck('room_id');

        $busyRoomIds = $busyRoomIds->merge($bookedRoomIds)->unique()->values();

        return Room::where('status_ruangan', 'tersedia')
            ->whereNotIn('id', $busyRoomIds)
            ->when($minCapacity !== null, fn ($query) => $query->where('kapasitas', '>=', $minCapacity))
            ->orderBy('kode_ruangan')
            ->get();
    }

    public function requestedFacilities(string $kebutuhan): array
    {
        return array_keys(array_filter(
            self::FACILITY_GROUPS,
            fn (array $keywords) => $this->mentionsAny($kebutuhan, $keywords)
        ));
    }

    public function filterByFacilities(Collection $rooms, array $facilities): Collection
    {
        if ($facilities === []) {
            return $rooms;
        }

        return $rooms->filter(function (Room $room) use ($facilities) {
            foreach ($facilities as $group) {
                if (! $this->mentionsAny((string) $room->fasilitas, self::FACILITY_GROUPS[$group])) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private function mentionsAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/iu', $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
