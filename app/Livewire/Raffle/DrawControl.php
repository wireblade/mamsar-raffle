<?php

namespace App\Livewire\Raffle;

use Livewire\Attributes\Url;
use App\Models\RafflePrize;
use App\Services\RaffleDrawService;
use Illuminate\Validation\ValidationException;
use App\Models\RaffleEvent;
use Livewire\Component;

class DrawControl extends Component
{
    public bool $voiceEnabled = false;

public string $voiceMode = 'smart';

public float $voiceRate = 1.2;

public float $voiceVolume = 1.0;
    public RaffleEvent $event;

    #[Url(as: 'sequence')]
public int $selectedSequence = 1;


private function loadVoiceSettings(): void
{
    $this->event->refresh();

    $this->voiceEnabled = $this->event->voice_enabled;
    $this->voiceMode = $this->event->voice_mode;
    $this->voiceRate = $this->event->voice_rate;
    $this->voiceVolume = $this->event->voice_volume;
}

public function mount(RaffleEvent $event): void
    {
        $this->event = $event;

        if (! in_array($event->status, ['ready', 'ongoing', 'completed'], true)) {
            abort(403, 'This raffle event is not ready for drawing.');
        }

        $this->loadVoiceSettings();
    }

    public function saveVoiceSettings(): void
{
    $this->validate([
        'voiceEnabled' => ['required', 'boolean'],
        'voiceMode' => ['required', 'in:smart,prize,full'],
        'voiceRate' => ['required', 'numeric', 'min:0.5', 'max:2'],
        'voiceVolume' => ['required', 'numeric', 'min:0', 'max:1'],
    ]);

    $this->event->update([
        'voice_enabled' => $this->voiceEnabled,
        'voice_mode' => $this->voiceMode,
        'voice_rate' => $this->voiceRate,
        'voice_volume' => $this->voiceVolume,
    ]);
}

public function toggleVoice(): void
{
    $this->voiceEnabled = ! $this->voiceEnabled;

    $this->saveVoiceSettings();
}

public function testVoice(): void
{
    $this->event->increment('voice_command_version', 1, [
        'voice_command' => 'test',
    ]);
}

public function stopVoice(): void
{
    $this->event->increment('voice_command_version', 1, [
        'voice_command' => 'stop',
    ]);
}

    public function selectSequence(int $sequenceNumber): void
    {
        if ($sequenceNumber < 1 || $sequenceNumber > 9) {
            return;
        }

        $this->selectedSequence = $sequenceNumber;
    }

    public function startDraw(
    int $prizeId,
    RaffleDrawService $drawService
): void {
    $prize = RafflePrize::findOrFail($prizeId);

    try {
        $count = $drawService->drawPrize(
    $this->event,
    $prize
);

$this->event->refresh();


if ($count === 0) {
    session()->flash(
        'draw_success',
        'This prize has no allocated winners and was automatically marked as completed.'
    );

    return;
}


$winningNumbers = $prize->fresh()
    ->winners()
    ->with('attendee')
    ->get()
    ->pluck('attendee.raffle_number')
    ->values()
    ->all();

$this->dispatch(
    'raffle-prize-drawn',
    prizeId: $prize->id,
    numbers: $winningNumbers
);

        session()->flash(
            'draw_success',
            "Successfully drawn {$count} winners!"
        );

    } catch (ValidationException $e) {
        $this->addError(
            'draw',
            $e->validator->errors()->first()
        );
    }
}

public function recoverAnnouncement(int $prizeId): void
{
    $prize = RafflePrize::query()
        ->whereHas('sequence', function ($query) {
            $query->where('raffle_event_id', $this->event->id);
        })
        ->where('status', 'completed')
        ->whereNull('announced_at')
        ->whereHas('winners')
        ->findOrFail($prizeId);

    $prize->update([
        'announced_at' => now(),
    ]);

    session()->flash(
        'draw_success',
        'Winner announcement recovered successfully.'
    );
}

    public function render()
    {
        $sequences = $this->event->sequences()
            ->with(['prizes' => function ($query) {
    $query->orderBy('item_number')
        ->with('winners.attendee');
}])
            ->orderBy('sequence_number')
            ->get();

        return view('livewire.raffle.draw-control', [
            'sequences' => $sequences,
            'currentSequence' => $sequences->firstWhere(
                'sequence_number',
                $this->selectedSequence
            ),
        ])->layout('layouts.app.guest');
    }
}
