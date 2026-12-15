<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RaffleReservedParticipant extends Model
{
    protected $fillable = [
        'raffle_event_id',
        'raffle_attendee_id',
        'raffle_reserved_pool_id',
        'assigned_prize_id',
        'assigned_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(
            RaffleEvent::class,
            'raffle_event_id'
        );
    }

    public function attendee()
    {
        return $this->belongsTo(
            RaffleAttendee::class,
            'raffle_attendee_id'
        );
    }

    public function pool()
    {
        return $this->belongsTo(
            RaffleReservedPool::class,
            'raffle_reserved_pool_id'
        );
    }

    public function assignedPrize()
    {
        return $this->belongsTo(
            RafflePrize::class,
            'assigned_prize_id'
        );
    }
}