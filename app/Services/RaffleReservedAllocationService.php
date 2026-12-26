<?php

namespace App\Services;
use Illuminate\Support\Facades\DB;
use App\Models\RaffleEvent;
use Illuminate\Validation\ValidationException;

class RaffleReservedAllocationService
{


private function effectiveEligibleRounds(
    RaffleEvent $event,
    array $rounds
): array {
    $rounds = array_map('intval', $rounds);

    if ($event->deferred_round_one_enabled) {
        $rounds = array_diff($rounds, [1]);
    }

    return array_values(array_unique($rounds));
}


    public function validateCapacity(RaffleEvent $event): void
    {
        $pools = $event->reservedPools()
            ->withCount('participants')
            ->get()
            ->filter(fn ($pool) => $pool->participants_count > 0)
            ->values();

        // Skip validation when there are no reserved participants.
        if ($pools->isEmpty()) {
            return;
        }

        $capacities = $event->sequences()
            ->pluck('allocated_winners', 'sequence_number')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();

        // Validate each pool's eligible rounds.
        foreach ($pools as $pool) {
            $rounds = $this->effectiveEligibleRounds(
    $event,
    $pool->eligible_rounds ?? []
);

            if (empty($rounds)) {
                throw ValidationException::withMessages([
                    'eventStatus' =>
                        "Pool {$pool->name} has no eligible rounds.",
                ]);
            }

            foreach ($rounds as $round) {
                if (! array_key_exists($round, $capacities)) {
                    throw ValidationException::withMessages([
                        'eventStatus' =>
                            "Pool {$pool->name} contains an invalid round.",
                    ]);
                }
            }
        }

        // Check every possible combination of the nine rounds.
        for ($mask = 1; $mask < 512; $mask++) {

            $rounds = [];

            for ($round = 1; $round <= 9; $round++) {
                if ($mask & (1 << ($round - 1))) {
                    $rounds[] = $round;
                }
            }

            $availableSlots = collect($rounds)->sum(
                fn ($round) => $capacities[$round] ?? 0
            );

           
$requiredSlots = $pools
    ->filter(function ($pool) use ($rounds, $event) {
        return empty(array_diff(
            $this->effectiveEligibleRounds(
                $event,
                $pool->eligible_rounds ?? []
            ),
            $rounds
        ));
    })
    ->sum('participants_count');


            if ($requiredSlots > $availableSlots) {

                $roundList = implode(', ', $rounds);

                throw ValidationException::withMessages([
                    'eventStatus' =>
                        "Reserved pool capacity exceeded for Rounds "
                        . "{$roundList}. "
                        . "{$requiredSlots} reserved participants require "
                        . "prizes, but only {$availableSlots} slots are available.",
                ]);
            }
        }
    }

    public function assignReservedParticipants(RaffleEvent $event): void
{
    DB::transaction(function () use ($event) {

        $event = RaffleEvent::query()
            ->lockForUpdate()
            ->findOrFail($event->id);

        if ($event->status !== 'registration') {
            throw ValidationException::withMessages([
                'eventStatus' =>
                    'Reserved prizes can only be assigned during registration.',
            ]);
        }

        $participants = $event->reservedParticipants()
            ->with(['pool', 'attendee'])
            ->get()
            ->shuffle()
            ->values();

        if ($participants->isEmpty()) {
            return;
        }

        foreach ($participants as $participant) {
            if (
                ! $participant->pool ||
                ! $participant->attendee ||
                (int) $participant->pool->raffle_event_id !== (int) $event->id ||
                (int) $participant->attendee->raffle_event_id !== (int) $event->id
            ) {
                throw ValidationException::withMessages([
                    'eventStatus' =>
                        'An invalid reserved participant was found.',
                ]);
            }
        }


// Prevent conflicting Deferred Round 1 assignments.
if ($event->deferred_round_one_enabled) {

    $deferredNumbers = $event->deferred_round_one_numbers ?? [];

    $conflicts = $participants->filter(
        fn ($participant) => in_array(
            (string) $participant->attendee->raffle_number,
            $deferredNumbers,
            true
        )
    );

    if ($conflicts->isNotEmpty()) {
        throw ValidationException::withMessages([
            'eventStatus' =>
                'The following Deferred Round 1 participants '
                . 'are also included in reserved pools: '
                . $conflicts->pluck('attendee.raffle_number')->implode(', '),
        ]);
    }
}


        $this->validateCapacity($event);

        $sequences = $event->sequences()
            ->with('prizes')
            ->get();

        $slots = [];

        // Create one slot for every allocated prize.
        foreach ($sequences as $sequence) {
            foreach ($sequence->prizes as $prize) {

                for ($i = 0; $i < (int) $prize->allocated_winners; $i++) {
                    $slots[] = [
                        'prize_id' => $prize->id,
                        'round' => (int) $sequence->sequence_number,
                    ];
                }
            }
        }

        // Randomize the available prize slots.
        shuffle($slots);

        $slotOwners = [];
        $assignments = [];
        $eligibleSlots = [];

        // Determine which slots each participant may receive.
        foreach ($participants as $participant) {

           $rounds = $this->effectiveEligibleRounds(
    $event,
    $participant->pool->eligible_rounds ?? []
);

            $eligibleSlots[$participant->id] = [];

            foreach ($slots as $slotIndex => $slot) {

                if (in_array($slot['round'], $rounds, true)) {
                    $eligibleSlots[$participant->id][] = $slotIndex;
                }
            }

            shuffle($eligibleSlots[$participant->id]);
        }

        // Find a valid assignment, rearranging earlier
        // assignments when necessary.
        $findSlot = function (
            int $participantId,
            array &$visited
        ) use (
            &$findSlot,
            &$slotOwners,
            &$assignments,
            $eligibleSlots
        ): bool {

            foreach ($eligibleSlots[$participantId] as $slotIndex) {

                if (isset($visited[$slotIndex])) {
                    continue;
                }

                $visited[$slotIndex] = true;

                if (
                    ! isset($slotOwners[$slotIndex]) ||
                    $findSlot($slotOwners[$slotIndex], $visited)
                ) {
                    $slotOwners[$slotIndex] = $participantId;
                    $assignments[$participantId] = $slotIndex;

                    return true;
                }
            }

            return false;
        };

        foreach ($participants as $participant) {

            $visited = [];

            if (! $findSlot($participant->id, $visited)) {
                throw ValidationException::withMessages([
                    'eventStatus' =>
                        'Unable to assign all reserved participants '
                        . 'within their eligible rounds.',
                ]);
            }
        }

        // Save assignments only after everyone has a valid slot.
        foreach ($participants as $participant) {

            $slot = $slots[$assignments[$participant->id]];

            $participant->update([
                'assigned_prize_id' => $slot['prize_id'],
                'assigned_at' => now(),
            ]);
        }
    });
}
}