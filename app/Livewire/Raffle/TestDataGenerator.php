<?php

namespace App\Livewire\Raffle;

use App\Services\RaffleTestDataService;
use Livewire\Component;

class TestDataGenerator extends Component
{
    private function authorizeTestAccess(): void
    {
        abort_unless(
            app()->environment(['local', 'testing']),
            403
        );
    }

    public function mount(): void
    {
        $this->authorizeTestAccess();
    }

    public function generateTestData(RaffleTestDataService $service): void
    {
        $this->authorizeTestAccess();

        $service->generate();

        session()->flash(
            'generator_success',
            'Test raffle created successfully with all sequences and prizes. Registration is ready.'
        );

        $this->redirectRoute(
            'raffle.events',
            navigate: true
        );
    }

    public function resetTestData(RaffleTestDataService $service): void
    {
        $this->authorizeTestAccess();

        $service->reset();

        session()->flash(
            'generator_success',
            'All raffle events, attendees, sequences, prizes, and winners have been deleted successfully.'
        );

        $this->redirectRoute(
            'raffle.events',
            navigate: true
        );
    }

    public function render()
    {
        return view('livewire.raffle.test-data-generator')
            ->layout('layouts.app.guest');
    }
}
