<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('prodi');
            $table->string('event_name');
            $table->text('description');
            $table->unsignedInteger('participant_count');
            $table->text('equipment_needed')->nullable();
            $table->date('booking_date');
            $table->time('start_time');
            $table->unsignedTinyInteger('duration_hours');
            $table->time('end_time');
            $table->enum('status', ['pending', 'revisi', 'approved', 'rejected', 'expired'])->default('pending');
            $table->timestamp('revision_deadline')->nullable();
            $table->text('admin_note')->nullable();
            $table->string('source')->default('pengajuan');
            $table->timestamps();

            $table->index(['room_id', 'booking_date', 'status']);
        });

        // Migrasi data historis logbook BIMA (status approved) ke tabel bookings jika sudah ada
        if (Schema::hasTable('logbook_bookings') && Schema::hasTable('booking_room')) {
            $approvedLogbooks = DB::table('logbook_bookings')
                ->where('status', 'approved')
                ->get();

            foreach ($approvedLogbooks as $logbook) {
                $roomIds = DB::table('booking_room')
                    ->where('logbook_booking_id', $logbook->id)
                    ->pluck('room_id');

                $duration = max(1, (int) round((strtotime($logbook->jam_selesai) - strtotime($logbook->jam_mulai)) / 3600));

                foreach ($roomIds as $roomId) {
                    DB::table('bookings')->insert([
                        'user_id' => $logbook->user_id,
                        'room_id' => $roomId,
                        'approved_by' => $logbook->approved_by,
                        'prodi' => $logbook->organisasi_kegiatan,
                        'event_name' => $logbook->nama_kegiatan,
                        'description' => 'Data historis logbook BIMA (' . $logbook->organisasi_kegiatan . ') — Kontak: ' . $logbook->kontak_peminjam,
                        'participant_count' => 30,
                        'equipment_needed' => null,
                        'booking_date' => $logbook->tanggal_pinjam,
                        'start_time' => $logbook->jam_mulai,
                        'duration_hours' => $duration,
                        'end_time' => $logbook->jam_selesai,
                        'status' => 'approved',
                        'revision_deadline' => null,
                        'admin_note' => $logbook->catatan_admin,
                        'source' => 'bima_logbook',
                        'created_at' => $logbook->created_at ?? now(),
                        'updated_at' => $logbook->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
