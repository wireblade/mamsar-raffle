<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RaffleEvent extends Model
{
    protected $fillable = [
        'name',
        'event_date',
        'status',
        'total_attendees',
        'registration_closed_at',
        'reserved_eligible_rounds',
        'voice_enabled',
'voice_mode',
'voice_rate',
'voice_volume',
'voice_uri',
'voice_command',
'voice_command_version',
'deferred_round_one_enabled',
'deferred_round_one_numbers',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'registration_closed_at' => 'datetime',
            'total_attendees' => 'integer',
            'reserved_eligible_rounds' => 'array',
            'voice_enabled' => 'boolean',
'voice_rate' => 'float',
'voice_volume' => 'float',
'voice_command_version' => 'integer',
'deferred_round_one_enabled' => 'boolean',
'deferred_round_one_numbers' => 'array',
        ];
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(RaffleAttendee::class);
    }

    public function sequences(): HasMany
    {
        return $this->hasMany(RaffleSequence::class);
    }

    public function winners(): HasMany
    {
        return $this->hasMany(RaffleSequenceWinner::class);
    }

    public function reservedParticipants()
{
    return $this->hasMany(RaffleReservedParticipant::class);
}

public function reservedPools()
{
    return $this->hasMany(
        RaffleReservedPool::class,
        'raffle_event_id'
    );
}

}
