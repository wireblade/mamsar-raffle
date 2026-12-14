<?php

namespace App\Livewire\Raffle;

use App\Models\RaffleEvent;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Models\RafflePrize;

class WinnerSummary extends Component
{
    public RaffleEvent $event;

    #[Url(as: 'sequence')]
    public int $selectedSequence = 1;
    public bool $autoFollow = true;

public ?int $lastFollowedPrizeId = null;

    public function mount(RaffleEvent $event): void
    {
        $this->event = $event;

        if (! in_array($event->status, [
            'ready',
            'ongoing',
            'completed',
        ], true)) {
            abort(403, 'This raffle event is not ready.');
        }

        if ($this->selectedSequence < 1 ||
            $this->selectedSequence > 9) {
            $this->selectedSequence = 1;
        }
    }

    public function selectSequence(int $sequenceNumber): void
    {
        if ($sequenceNumber < 1 || $sequenceNumber > 9) {
            return;
        }

        $this->selectedSequence = $sequenceNumber;
    }


    public function toggleAutoFollow(): void
{
    $this->autoFollow = ! $this->autoFollow;

    if ($this->autoFollow) {
        $this->lastFollowedPrizeId = null;

        $this->followLatestDraw();
    }
}


    public function followLatestDraw(): void
{
    if (! $this->autoFollow) {
        return;
    }

    $prize = RafflePrize::query()
        ->whereHas('sequence', function ($query) {
            $query->where('raffle_event_id', $this->event->id);
        })
        ->where('raffle_prizes.status', 'completed')
        ->whereNotNull('raffle_prizes.announced_at')
        ->whereHas('winners')
        ->with('sequence')
        ->join(
            'raffle_sequences',
            'raffle_prizes.raffle_sequence_id',
            '=',
            'raffle_sequences.id'
        )
        ->orderByDesc('raffle_sequences.sequence_number')
        ->orderByDesc('raffle_prizes.item_number')
        ->select('raffle_prizes.*')
        ->first();

    if (! $prize || $prize->id === $this->lastFollowedPrizeId) {
        return;
    }

    $this->lastFollowedPrizeId = $prize->id;

    $this->selectedSequence = $prize->sequence->sequence_number;

    $this->dispatch(
        'follow-latest-draw',
        prizeId: $prize->id
    );
}

    public function render()
    {
        $this->event->refresh();

       $sequences = $this->event->sequences()
    ->with([
        'prizes' => function ($query) {
            $query->orderBy('item_number')
                ->with([
                    'winners' => function ($query) {
    $query->whereHas('prize', function ($query) {
        $query->whereNotNull('announced_at');
    })
    ->orderBy('id')
    ->with('attendee');
},
                ]);
        },
    ])
    ->orderBy('sequence_number')
    ->get();

        $currentSequence = $sequences->firstWhere(
            'sequence_number',
            $this->selectedSequence
        );

        $totalWinners = $sequences->sum(
            fn ($sequence) => $sequence->prizes->sum(
                fn ($prize) => $prize->winners->count()
            )
        );

        $sequenceWinners = $currentSequence
            ? $currentSequence->prizes->sum(
                fn ($prize) => $prize->winners->count()
            )
            : 0;

        $totalAllocatedWinners = $sequences->sum(
            fn ($sequence) => $sequence->prizes->sum(
                'allocated_winners'
            )
        );

        return view('livewire.raffle.winner-summary', [
            'sequences' => $sequences,
            'currentSequence' => $currentSequence,
            'totalWinners' => $totalWinners,
            'sequenceWinners' => $sequenceWinners,
            'totalAllocatedWinners' => $totalAllocatedWinners,
            'attendeeCount' => $this->event->attendees()->count(),
        ])->layout('layouts.app.guest');
    }
}
