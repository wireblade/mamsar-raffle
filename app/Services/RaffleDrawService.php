<?php

namespace App\Services;

use App\Models\RaffleAttendee;
use App\Models\RaffleEvent;
use App\Models\RafflePrize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;


class RaffleDrawService
{
    public function selectRandomAttendees(
        RaffleEvent $event,
        int $quantity
    ): Collection {
        if (! in_array($event->status, ['ready', 'ongoing'], true)) {
            throw ValidationException::withMessages([
                'draw' => 'This raffle event is not ready for drawing.',
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'draw' => 'The number of winners must be greater than zero.',
            ]);
        }

       $eligibleAttendees = RaffleAttendee::query()
    ->where('raffle_event_id', $event->id)
    ->whereDoesntHave('sequenceWinner')
    ->whereDoesntHave('reservedParticipant')
    ->inRandomOrder()
    ->limit($quantity)
    ->get();

        if ($eligibleAttendees->count() !== $quantity) {
            throw ValidationException::withMessages([
                'draw' => 'Not enough eligible attendees remain.',
            ]);
        }

        return $eligibleAttendees;
    }

    private function selectReservedAttendees(
    RaffleEvent $event,
    RafflePrize $prize
): Collection {

    $participants = $event->reservedParticipants()
        ->where('assigned_prize_id', $prize->id)
        ->with('attendee.sequenceWinner')
        ->get();

    foreach ($participants as $participant) {

        if (
            ! $participant->attendee ||
            (int) $participant->attendee->raffle_event_id !== (int) $event->id ||
            $participant->attendee->sequenceWinner
        ) {
            throw ValidationException::withMessages([
                'draw' => 'An invalid or previously awarded reserved participant was found.',
            ]);
        }
    }

    return $participants
        ->pluck('attendee')
        ->values();
}

public function drawPrize(
    RaffleEvent $event,
    RafflePrize $prize
): int {
    return DB::transaction(function () use ($event, $prize) {

        // Lock the event to serialize draw requests.
        $lockedEvent = RaffleEvent::query()
            ->lockForUpdate()
            ->findOrFail($event->id);

            if ($lockedEvent->status === 'completed') {
    throw ValidationException::withMessages([
        'draw' => 'This raffle event is already completed. No additional draws are allowed.',
    ]);
}

        if (! in_array($lockedEvent->status, ['ready', 'ongoing'], true)) {
            throw ValidationException::withMessages([
                'draw' => 'This event is not ready for drawing.',
            ]);
        }

        // Load the prize and its sequence.
        $lockedPrize = RafflePrize::query()
            ->with('sequence')
            ->findOrFail($prize->id);

        $sequence = $lockedPrize->sequence;

        if ($sequence->raffle_event_id !== $lockedEvent->id) {
            throw ValidationException::withMessages([
                'draw' => 'This prize does not belong to the selected event.',
            ]);
        }

        // Only allow drawing the earliest unfinished prize.
        $nextPrize = RafflePrize::query()
            ->whereHas('sequence', function ($query) use ($lockedEvent) {
                $query->where('raffle_event_id', $lockedEvent->id);
            })
            ->where('raffle_prizes.status', 'pending')
            ->join(
                'raffle_sequences',
                'raffle_prizes.raffle_sequence_id',
                '=',
                'raffle_sequences.id'
            )
            ->orderBy('raffle_sequences.sequence_number')
            ->orderBy('raffle_prizes.item_number')
            ->select('raffle_prizes.id')
            ->first();

        if (! $nextPrize || $nextPrize->id !== $lockedPrize->id) {
            throw ValidationException::withMessages([
                'draw' => 'Please complete earlier prize items first.',
            ]);
        }

        
$quantity = (int) $lockedPrize->allocated_winners;

// Ensure all reserved participants have assigned prizes.
if (
    $lockedEvent->reservedParticipants()
        ->whereNull('assigned_prize_id')
        ->exists()
) {
    throw ValidationException::withMessages([
        'draw' => 'Some reserved participants do not have assigned prizes.',
    ]);
}

// Get guaranteed recipients for this prize.
$reservedWinners = $this->selectReservedAttendees(
    $lockedEvent,
    $lockedPrize
);

if ($reservedWinners->count() > $quantity) {
    throw ValidationException::withMessages([
        'draw' => 'Reserved winners exceed the allocated prize quantity.',
    ]);
}

// Handle prize items that received zero winners.

if ($quantity === 0) {
    $lockedPrize->update(['status' => 'completed']);

    $hasPendingPrizes = $sequence->prizes()
        ->where('status', 'pending')
        ->exists();

    if (! $hasPendingPrizes) {
        $sequence->update(['status' => 'completed']);
    }

    $lockedEvent->update(['status' => 'ongoing']);

    return 0;
}


// Calculate remaining slots for the ordinary random draw.
$randomQuantity = $quantity - $reservedWinners->count();

// Select ordinary random winners.
$randomWinners = $randomQuantity > 0
    ? $this->selectRandomAttendees(
        $lockedEvent,
        $randomQuantity
    )
    : collect();

// Combine guaranteed recipients and random winners.
$winners = $reservedWinners
    ->concat($randomWinners)
    ->values();


        foreach ($winners as $attendee) {
            $lockedPrize->winners()->create([
                'raffle_event_id' => $lockedEvent->id,
                'raffle_sequence_id' => $sequence->id,
                'raffle_attendee_id' => $attendee->id,
                'selected_at' => now(),
                'prize_assigned_at' => now(),
            ]);
        }

        
$lockedPrize->update(['status' => 'completed']);

$hasPendingPrizes = $sequence->prizes()
    ->where('status', 'pending')
    ->exists();

if (! $hasPendingPrizes) {
    $sequence->update(['status' => 'completed']);
}

$hasPendingSequences = $lockedEvent->sequences()
    ->where('status', '!=', 'completed')
    ->exists();

$lockedEvent->update([
    'status' => $hasPendingSequences ? 'ongoing' : 'completed',
]);


        return $winners->count();
    });
}

}
