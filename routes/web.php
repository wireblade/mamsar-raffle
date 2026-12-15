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

require __DIR__.'/settings.php';
