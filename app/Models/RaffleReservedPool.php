<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RaffleReservedPool extends Model
{
    protected $fillable = [
        'raffle_event_id',
        'name',
        'eligible_rounds',
        'configured_numbers',
    ];

    protected $casts = [
        'eligible_rounds' => 'array',
        'configured_numbers' => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(
            RaffleEvent::class,
            'raffle_event_id'
        );
    }

    public function participants()
    {
        return $this->hasMany(
            RaffleReservedParticipant::class,
            'raffle_reserved_pool_id'
        );
    }
}