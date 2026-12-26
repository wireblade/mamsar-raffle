<?php

namespace App\Livewire\Raffle;

use App\Models\RaffleEvent;
use App\Models\RaffleReservedPool;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ReservedParticipants extends Component
{
    public RaffleEvent $event;

    public string $poolName = '';

    public array $eligibleRounds = [];

    public string $raffleNumbers = '';

    public ?int $selectedPoolId = null;

    public function mount(RaffleEvent $event): void
    {
        $this->event = $event;
    }

    private function ensureEditable(): void
    {
        $this->event = RaffleEvent::query()
            ->lockForUpdate()
            ->findOrFail($this->event->id);

        if (! in_array(
            $this->event->status,
            ['draft', 'registration'],
            true
        )) {
            throw ValidationException::withMessages([
                'poolName' => 'Reserved pools can only be modified before registration is closed.',
            ]);
        }
    }

    private function getPool(int $poolId): RaffleReservedPool
    {
        return $this->event->reservedPools()
            ->findOrFail($poolId);
    }

    
public function generateReservedPools(): void
{
    $this->resetValidation();

    $configuredPools = config('raffle_reserved', []);

    if (empty($configuredPools)) {
        throw ValidationException::withMessages([
            'poolName' => 'No configured reserved pools found.',
        ]);
    }

    $addedCount = 0;
    $poolCount = 0;

    DB::transaction(function () use (
        $configuredPools,
        &$addedCount,
        &$poolCount
    ) {
        $this->ensureEditable();

        if ($this->event->status !== 'registration') {
            throw ValidationException::withMessages([
                'poolName' => 'Registration must be open before generating reserved pools.',
            ]);
        }

        foreach ($configuredPools as $configuredPool) {

            $numbers = collect($configuredPool['numbers'])
                ->unique()
                ->values();

            $attendees = $this->event->attendees()
                ->whereIn('raffle_number', $numbers->all())
                ->get()
                ->keyBy('raffle_number');

            $missingNumbers = $numbers->filter(
                fn ($number) => ! $attendees->has($number)
            );

            if ($missingNumbers->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'poolName' => 'Unregistered raffle numbers: '
                        . $missingNumbers->implode(', '),
                ]);
            }

            $pool = $this->event->reservedPools()->firstOrCreate(
                [
                    'name' => $configuredPool['name'],
                ],
                [
                    'eligible_rounds' => $configuredPool['eligible_rounds'],
                ]
            );

            $expectedRounds = collect($configuredPool['eligible_rounds'])
                ->map(fn ($round) => (int) $round)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $existingRounds = collect($pool->eligible_rounds ?? [])
                ->map(fn ($round) => (int) $round)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($existingRounds !== $expectedRounds) {
                throw ValidationException::withMessages([
                    'poolName' => 'An existing pool has different eligible rounds: '
                        . $pool->name,
                ]);
            }

            $conflicts = $this->event->reservedParticipants()
                ->whereIn(
                    'raffle_attendee_id',
                    $attendees->pluck('id')->all()
                )
                ->where(function ($query) use ($pool) {
                    $query->where('raffle_reserved_pool_id', '!=', $pool->id)
                        ->orWhereNull('raffle_reserved_pool_id');
                })
                ->with('attendee')
                ->get();

            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'poolName' => 'Already reserved in another pool: '
                        . $conflicts
                            ->pluck('attendee.raffle_number')
                            ->implode(', '),
                ]);
            }

            foreach ($attendees as $attendee) {

                $participant = $pool->participants()->firstOrCreate([
                    'raffle_event_id' => $this->event->id,
                    'raffle_attendee_id' => $attendee->id,
                ]);

                if ($participant->wasRecentlyCreated) {
                    $addedCount++;
                }
            }

            $poolCount++;

            $this->selectedPoolId = $pool->id;
        }
    });

    if ($this->selectedPoolId !== null) {
        $this->selectPool($this->selectedPoolId);
    }

    $this->resetValidation();

    session()->flash(
        'reserved_message',
        "{$poolCount} configured pool(s) processed successfully. "
        . "{$addedCount} new reserved participants added."
    );
}

public function createPool(): void

    {
        $this->validate([
            'poolName' => ['required', 'string', 'max:100'],
            'eligibleRounds' => ['required', 'array', 'min:1', 'max:9'],
            'eligibleRounds.*' => ['integer', 'between:1,9', 'distinct'],
        ]);

        DB::transaction(function () {
            $this->ensureEditable();

            $pool = $this->event->reservedPools()->create([
                'name' => trim($this->poolName),
                'eligible_rounds' => $this->normalizedRounds(),
            ]);

            $this->selectedPoolId = $pool->id;
        });

        $this->selectPool($this->selectedPoolId);

        $this->resetValidation();

        session()->flash(
            'reserved_message',
            'Reserved pool created successfully.'
        );
    }

    public function selectPool(int $poolId): void
    {
        $pool = $this->getPool($poolId);

        $this->selectedPoolId = $pool->id;

        $this->poolName = $pool->name;

        $this->eligibleRounds = $pool->eligible_rounds ?? [];

        $this->reset('raffleNumbers');

        $this->resetValidation();
    }

    public function updatePool(): void
    {
        $this->validate([
            'selectedPoolId' => ['required', 'integer'],
            'poolName' => ['required', 'string', 'max:100'],
            'eligibleRounds' => ['required', 'array', 'min:1', 'max:9'],
            'eligibleRounds.*' => ['integer', 'between:1,9', 'distinct'],
        ]);

        DB::transaction(function () {
            $this->ensureEditable();

            $pool = $this->getPool($this->selectedPoolId);

            $pool->update([
                'name' => trim($this->poolName),
                'eligible_rounds' => $this->normalizedRounds(),
            ]);
        });

        session()->flash(
            'reserved_message',
            'Reserved pool updated successfully.'
        );
    }

    public function deletePool(int $poolId): void
    {
        DB::transaction(function () use ($poolId) {
            $this->ensureEditable();

            $this->getPool($poolId)->delete();
        });

        if ($this->selectedPoolId === $poolId) {
            $this->resetForm();
        }

        session()->flash(
            'reserved_message',
            'Reserved pool deleted successfully.'
        );
    }

    public function addParticipants(): void
    {
        $this->validate([
            'selectedPoolId' => ['required', 'integer'],
            'raffleNumbers' => ['required', 'string', 'max:20000'],
        ]);

        $numbers = collect(
            preg_split('/[\s,;]+/', trim($this->raffleNumbers))
        )
            ->filter(fn ($number) => $number !== '')
            ->unique()
            ->values();

        DB::transaction(function () use ($numbers) {
            $this->ensureEditable();

            $pool = $this->getPool($this->selectedPoolId);

            $attendees = $this->event->attendees()
                ->whereIn('raffle_number', $numbers->all())
                ->get()
                ->keyBy('raffle_number');

            $missingNumbers = $numbers->filter(
                fn ($number) => ! $attendees->has($number)
            );

            if ($missingNumbers->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'raffleNumbers' => 'Unregistered raffle numbers: '
                        . $missingNumbers->implode(', '),
                ]);
            }

            $existingParticipants = $this->event
                ->reservedParticipants()
                ->whereIn(
                    'raffle_attendee_id',
                    $attendees->pluck('id')->all()
                )
                ->with('attendee')
                ->get();

            $conflicts = $existingParticipants->filter(
                fn ($participant) =>
                    (int) $participant->raffle_reserved_pool_id
                    !== (int) $pool->id
            );

            if ($conflicts->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'raffleNumbers' =>
                        'Already reserved in another pool: '
                        . $conflicts
                            ->pluck('attendee.raffle_number')
                            ->implode(', '),
                ]);
            }

            foreach ($attendees as $attendee) {
                $pool->participants()->firstOrCreate([
                    'raffle_event_id' => $this->event->id,
                    'raffle_attendee_id' => $attendee->id,
                ]);
            }
        });

        $this->reset('raffleNumbers');

        $this->resetValidation();

        session()->flash(
            'reserved_message',
            'Reserved participants added successfully.'
        );
    }

    public function removeParticipant(int $participantId): void
    {
        DB::transaction(function () use ($participantId) {
            $this->ensureEditable();

            $this->event->reservedParticipants()
                ->whereKey($participantId)
                ->delete();
        });

        session()->flash(
            'reserved_message',
            'Reserved participant removed successfully.'
        );
    }

    public function selectAllRounds(): void
    {
        $this->eligibleRounds = range(1, 9);
    }

    public function deselectAllRounds(): void
    {
        $this->eligibleRounds = [];
    }

    private function normalizedRounds(): array
    {
        return collect($this->eligibleRounds)
            ->map(fn ($round) => (int) $round)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    public function resetForm(): void
    {
        $this->reset([
            'poolName',
            'eligibleRounds',
            'raffleNumbers',
            'selectedPoolId',
        ]);

        $this->resetValidation();
    }

    public function render()
    {
        $this->event->refresh();
        
        $pools = $this->event->reservedPools()
    ->with([
        'participants.attendee.sequenceWinner',
        'participants.assignedPrize.sequence',
    ])
    ->withCount('participants')
    ->orderBy('id')
    ->get();

        $sequences = $this->event->sequences()
            ->orderBy('sequence_number')
            ->get();

        return view(
            'livewire.raffle.reserved-participants',
            [
                'pools' => $pools,

                'sequences' => $sequences,

                'selectedPool' => $pools->firstWhere(
                    'id',
                    $this->selectedPoolId
                ),

                'totalReserved' => $pools->sum(
                    'participants_count'
                ),

                'canEdit' => in_array(
                    $this->event->status,
                    ['draft', 'registration'],
                    true
                ),
            ]
        )->layout('layouts.app.guest');
    }
}