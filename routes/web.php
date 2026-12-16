<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Raffle\AudienceDisplay;
use App\Livewire\Raffle\Events;
use App\Livewire\Raffle\Registration;
use App\Livewire\Raffle\DrawControl;
use App\Livewire\Raffle\PrizeManagement;
use App\Livewire\Raffle\TestDataGenerator;
use App\Livewire\Raffle\ResultsSummary;
use App\Livewire\Raffle\WinnerSummary;
use App\Livewire\Raffle\ReservedParticipants;

use App\Models\RaffleEvent;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::get('/', Events::class)
    ->name('raffle.events');
    Route::get('/events/{event}/registration', Registration::class)
    ->name('raffle.registration');
    Route::get('/events/{event}/draw', DrawControl::class)
    ->name('raffle.draw');
    Route::get('/events/{event}/audience', AudienceDisplay::class)
    ->name('raffle.audience');
    Route::get('/events/{event}/prizes', PrizeManagement::class)
    ->name('raffle.prizes');
    Route::get('/test-data-generator', TestDataGenerator::class)
    ->name('raffle.test-data-generator');

    Route::get('/events/{event}/results', ResultsSummary::class)
    ->name('raffle.results');

    Route::get('/events/{event}/winners', WinnerSummary::class)
    ->name('raffle.winners');

    Route::get('/raffle/{event}/reserved-participants', ReservedParticipants::class)
    ->name('raffle.reserved-participants');

    Route::get('/raffle/{event}/winners/print/{sequence}', function (
    RaffleEvent $event,
    int $sequence
) {
    abort_unless(
        in_array($event->status, [
            'ready',
            'ongoing',
            'completed',
        ], true),
        403
    );

    $currentSequence = $event->sequences()
        ->where('sequence_number', $sequence)
        ->with([
            'prizes' => function ($query) {
                $query->where('status', 'completed')
                    ->whereNotNull('announced_at')
                    ->whereHas('winners')
                    ->orderBy('item_number')
                    ->with([
                        'winners' => function ($query) {
                            $query->orderBy('id')
                                ->with('attendee');
                        },
                    ]);
            },
        ])
        ->firstOrFail();

    $totalWinners = $currentSequence->prizes->sum(
        fn ($prize) => $prize->winners->count()
    );

    return view('raffle.print-winners', [
        'event' => $event,
        'currentSequence' => $currentSequence,
        'totalWinners' => $totalWinners,
    ]);
})
    ->where('sequence', '[1-9]')
    ->name('raffle.winners.print');

require __DIR__.'/settings.php';
