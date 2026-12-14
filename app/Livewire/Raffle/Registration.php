<?php

namespace App\Livewire\Raffle;

use App\Models\RaffleAttendee;
use App\Models\RaffleEvent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Registration extends Component
{
    use WithPagination;

    public RaffleEvent $event;

    public string $startNumber = '0001';
    public string $endNumber = '';
    public string $search = '';

    public function mount(RaffleEvent $event): void
    {
        $this->event = $event;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function generateAttendees(): void
    {
        $this->resetValidation();

        $this->startNumber = trim($this->startNumber);
        $this->endNumber = trim($this->endNumber);

        $this->validate([
            'startNumber' => [
                'required',
                'regex:/^[0-9]{1,4}$/',
            ],
            'endNumber' => [
                'required',
                'regex:/^[0-9]{1,4}$/',
            ],
        ], [
            'startNumber.required' => 'Please enter the starting number.',
            'endNumber.required' => 'Please enter the ending number.',
            'startNumber.regex' => 'Enter a valid starting raffle number.',
            'endNumber.regex' => 'Enter a valid ending raffle number.',
        ]);

        $start = (int) $this->startNumber;
        $end = (int) $this->endNumber;

        if ($start < 1 || $end < $start) {
            $this->addError(
                'endNumber',
                'Please enter a valid raffle number range.'
            );

            return;
        }

        $generatedCount = 0;
        $skippedCount = 0;

        try {
            DB::transaction(function () use (
                $start,
                $end,
                &$generatedCount,
                &$skippedCount
            ) {
                $event = RaffleEvent::query()
                    ->lockForUpdate()
                    ->findOrFail($this->event->id);

                if ($event->status !== 'registration') {
                    $this->addError(
                        'endNumber',
                        'Registration is closed for this event.'
                    );

                    return;
                }

                $existingNumbers = $event->attendees()
                    ->pluck('raffle_number')
                    ->map(fn ($number) => (int) $number)
                    ->flip();

                $attendees = [];
                $now = now();

                for ($number = $start; $number <= $end; $number++) {

                    if ($existingNumbers->has($number)) {
                        $skippedCount++;

                        continue;
                    }

                    $attendees[] = [
                        'raffle_event_id' => $event->id,
                        'raffle_number' => str_pad(
                            (string) $number,
                            4,
                            '0',
                            STR_PAD_LEFT
                        ),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($attendees, 500) as $chunk) {
                    RaffleAttendee::insert($chunk);
                }

                $generatedCount = count($attendees);
            });

        } catch (QueryException $exception) {

            if ($exception->getCode() === '23505') {
                $this->addError(
                    'endNumber',
                    'Duplicate raffle numbers were detected.'
                );

                return;
            }

            throw $exception;
        }

        if ($this->getErrorBag()->has('endNumber')) {
            return;
        }

        $this->startNumber = str_pad(
            (string) $start,
            4,
            '0',
            STR_PAD_LEFT
        );

        $this->endNumber = str_pad(
            (string) $end,
            4,
            '0',
            STR_PAD_LEFT
        );

        $this->resetValidation();
        $this->resetPage();
        $this->event->refresh();

        if ($generatedCount === 0) {
            session()->flash(
                'registration_success',
                'All raffle numbers in this range are already registered.'
            );

            return;
        }

        $message = "{$generatedCount} raffle numbers generated successfully.";

        if ($skippedCount > 0) {
            $message .= " {$skippedCount} existing raffle numbers were skipped.";
        }

        session()->flash(
            'registration_success',
            $message
        );
    }

    public function resetRegistration(): void
{
    $this->resetValidation();

    $deletedCount = DB::transaction(function () {

        $event = RaffleEvent::query()
            ->lockForUpdate()
            ->findOrFail($this->event->id);

        if ($event->status !== 'registration') {
            $this->addError(
                'resetRegistration',
                'Registration must be open before resetting.'
            );

            return null;
        }

        $hasWinners = $event->attendees()
            ->whereHas('sequenceWinner')
            ->exists();

        if ($hasWinners) {
            $this->addError(
                'resetRegistration',
                'Registration cannot be reset because winners have already been drawn.'
            );

            return null;
        }

        return $event->attendees()->delete();
    });

    if ($deletedCount === null) {
        return;
    }

    $this->reset([
        'startNumber',
        'endNumber',
        'search',
    ]);

    $this->resetPage();
    $this->resetValidation();

    $this->event->refresh();

    session()->flash(
        'registration_success',
        "Registration reset successfully. {$deletedCount} raffle numbers removed."
    );
}

    public function render()
    {
        $fixedWinnerSlots = $this->event->sequences()
            ->whereBetween('sequence_number', [3, 9])
            ->with('prizes')
            ->get()
            ->sum(fn ($sequence) => $sequence->prizes->sum('target_winners'));

        $totalAllocatedWinners = $this->event->sequences()
            ->with('prizes')
            ->get()
            ->sum(fn ($sequence) => $sequence->prizes->sum('allocated_winners'));

        $attendees = $this->event
            ->attendees()
            ->when(trim($this->search) !== '', function ($query) {
                $query->where(
                    'raffle_number',
                    'ilike',
                    '%' . trim($this->search) . '%'
                );
            })
            ->orderBy('raffle_number', 'asc')
            ->paginate(20);

        return view('livewire.raffle.registration', [
            'attendees' => $attendees,
            'fixedWinnerSlots' => $fixedWinnerSlots,
            'totalAllocatedWinners' => $totalAllocatedWinners,
            'attendeeCount' => $this->event
                ->attendees()
                ->count(),
        ])->layout('layouts.app.guest');
    }
}
