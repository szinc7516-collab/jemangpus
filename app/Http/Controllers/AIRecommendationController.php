<?php

namespace App\Http\Controllers;

use App\Services\OllamaService;
use App\Services\RoomAvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AIRecommendationController extends Controller
{
    public function __construct(
        private readonly RoomAvailabilityService $availability,
        private readonly OllamaService $ollama,
    ) {
    }

    /**
     * Rekomendasi ruangan: ketersediaan ditentukan database, AI hanya memilih dari ruangan yang sudah kosong.
     */
    public function recommend(Request $request): JsonResponse
    {
        if (Auth::user()->role !== 'mahasiswa') {
            abort(403, 'Fitur rekomendasi AI hanya untuk mahasiswa.');
        }

        $minDate = now()->addDays(3)->toDateString();

        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:' . $minDate],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kebutuhan' => ['required', 'string', 'min:5', 'max:500'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:1'],
        ], [
            'tanggal.after_or_equal' => 'Pengajuan peminjaman ruangan minimal dilakukan H-3 sebelum tanggal kegiatan (paling cepat ' . Carbon::parse($minDate)->translatedFormat('d M Y') . ').',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'kebutuhan.required' => 'Deskripsi kebutuhan acara wajib diisi.',
            'kebutuhan.min' => 'Deskripsi kebutuhan minimal 5 karakter.',
        ]);

        $menit = Carbon::createFromFormat('H:i', $validated['jam_mulai'])
            ->diffInMinutes(Carbon::createFromFormat('H:i', $validated['jam_selesai']));
        $durasi = $menit / 60;

        if (! in_array($durasi, RoomAvailabilityService::ALLOWED_DURATIONS)) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Durasi peminjaman harus 2, 3, 5, 8, atau 10 jam.',
            ]);
        }

        $rooms = $this->availability->availableRooms(
            $validated['tanggal'],
            $validated['jam_mulai'],
            (int) $durasi,
            isset($validated['jumlah_peserta']) ? (int) $validated['jumlah_peserta'] : null
        );

        if ($rooms->isEmpty()) {
            return response()->json([
                'status' => 'unavailable',
                'code' => 'no_rooms',
                'message' => 'Tidak ada ruangan kosong yang sesuai pada waktu tersebut. Silakan ubah tanggal/jam atau pilih ruangan secara manual.',
            ]);
        }

        $fasilitas = $this->availability->requestedFacilities($validated['kebutuhan']);
        $rooms = $this->availability->filterByFacilities($rooms, $fasilitas);

        if ($rooms->isEmpty()) {
            return response()->json([
                'status' => 'unavailable',
                'code' => 'no_match',
                'message' => 'Tidak ada ruangan kosong yang memiliki ' . implode(' dan ', $fasilitas) . ' pada waktu tersebut. Silakan ubah kebutuhan atau pilih ruangan secara manual.',
            ]);
        }

        $result = $this->ollama->recommendRoom(trim($validated['kebutuhan']), $rooms);

        if ($result === null) {
            return response()->json([
                'status' => 'unavailable',
                'code' => 'ai_unavailable',
                'message' => 'Asisten AI sedang tidak aktif atau tidak dapat memberi rekomendasi. Silakan pilih ruangan secara manual.',
            ]);
        }

        if ($result['room_id'] === null) {
            return response()->json([
                'status' => 'unavailable',
                'code' => 'no_match',
                'message' => 'AI menilai belum ada ruangan yang cocok dengan kebutuhanmu. ' . $result['reason'] . ' Silakan ubah kebutuhan atau pilih ruangan secara manual.',
            ]);
        }

        $room = $rooms->firstWhere('id', $result['room_id']);

        return response()->json([
            'status' => 'success',
            'recommended_room_id' => $room->id,
            'room_name' => $room->nama_ruangan,
            'reason' => $result['reason'],
            'equipment_list' => $result['equipment_list'] ?? [],
        ]);
    }

}

