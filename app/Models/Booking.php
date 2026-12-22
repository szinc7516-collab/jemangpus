<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'user_id',
        'room_id',
        'approved_by',
        'prodi',
        'event_name',
        'description',
        'participant_count',
        'equipment_needed',
        'booking_date',
        'start_time',
        'duration_hours',
        'end_time',
        'status',
        'revision_deadline',
        'admin_note',
        'cancel_reason',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'revision_deadline' => 'datetime',
            'duration_hours' => 'integer',
            'participant_count' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id')->withTrashed();
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function notifications()
    {
        return $this->hasMany(AppNotification::class, 'booking_id');
    }

    /**
     * Kode tiket digital yang konsisten dan unik untuk booking approved.
     */
    public function ticketCode(): string
    {
        $datePart = $this->booking_date?->format('Ymd') ?? now()->format('Ymd');

        return 'JMP-' . $datePart . '-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}
