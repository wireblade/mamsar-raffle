<div class="mx-auto w-full max-w-4xl space-y-6 p-4 sm:p-6 lg:p-8">

    {{-- Navigation --}}
    <a href="{{ route('raffle.events') }}" wire:navigate
        class="inline-flex items-center gap-2 text-sm font-medium text-zinc-500 transition hover:text-orange-600 dark:text-zinc-400 dark:hover:text-orange-400">

        <flux:icon.arrow-left class="size-4" />

        Back to Events

    </a>

    {{-- Header --}}
    <div>
        <flux:heading size="xl">
            Raffle Test Data Generator
        </flux:heading>

        <flux:text class="mt-2">
            Generate a test raffle event with predefined sequences
            and prize items, ready for raffle number registration.
        </flux:text>
    </div>

    {{-- Generator Card --}}
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">

        <flux:heading size="lg">
            Generate Test Event
        </flux:heading>

        <flux:text class="mt-2">
            Automatically create a raffle event with all configured
            sequences and prizes. No attendees will be generated.
        </flux:text>

        <form wire:submit="generateTestData" class="mt-6 space-y-5">

            {{-- Event Statistics --}}
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">

                {{-- Sequences --}}
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">

                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        Sequences
                    </p>

                    <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                        {{ count(config('raffle_test.sequences', [])) }}
                    </p>

                </div>

                {{-- Prize Items --}}
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">

                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        Prize Items
                    </p>

                    <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                        {{ collect(config('raffle_test.sequences', []))->sum(fn ($prizes) => count($prizes)) }}
                    </p>

                </div>

                {{-- Fixed Winner Slots --}}
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">

                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        Fixed Winner Slots
                    </p>

                    <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">
                        {{ number_format(
                            collect(config('raffle_test.sequences', []))
                                ->filter(fn ($prizes, $number) => (int) $number >= 3)
                                ->flatten(1)
                                ->sum('winners')
                        ) }}
                    </p>

                </div>

                {{-- Attendees --}}
                <div class="rounded-lg bg-zinc-50 p-4 dark:bg-zinc-800">

                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        Initial Attendees
                    </p>

                    <p class="mt-1 text-2xl font-semibold text-orange-600 dark:text-orange-400">
                        0
                    </p>

                </div>

            </div>

            {{-- Registration Information --}}
            <div class="flex items-start gap-3 rounded-xl border border-orange-200 bg-orange-50 px-4 py-4 text-sm text-orange-800 dark:border-orange-900/50 dark:bg-orange-950/20 dark:text-orange-300">

                <flux:icon.information-circle class="mt-0.5 size-5 shrink-0" />

                <div>

                    <p class="font-semibold">
                        Attendee Registration
                    </p>

                    <p class="mt-1">
                        The event will be created with registration already open.
                        Generate your desired raffle number range from the
                        Registration page after creating the event.
                    </p>

                </div>

            </div>

            {{-- Generator Error --}}
            @error('generator')
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600 dark:border-red-900 dark:bg-red-950/20 dark:text-red-400">
                    {{ $message }}
                </div>
            @enderror

            {{-- Generate Button --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                <div class="text-xs text-zinc-500 dark:text-zinc-400">

                    <span wire:loading.remove wire:target="generateTestData">
                        Event, sequences, and prizes only.
                    </span>

                    <span wire:loading
                        wire:target="generateTestData"
                        class="font-medium text-orange-600 dark:text-orange-400">
                        Generating test event...
                    </span>

                </div>

                <flux:button
                    type="submit"
                    variant="primary"
                    icon="plus"
                    wire:loading.attr="disabled"
                    wire:target="generateTestData, resetTestData">

                    Generate Test Event

                </flux:button>

            </div>

        </form>

    </div>

    {{-- Reset Card --}}
    <div class="rounded-xl border border-red-200 bg-red-50 p-6 dark:border-red-900 dark:bg-red-950/20">

        <flux:heading size="lg">
            Reset All Raffle Data
        </flux:heading>

        <flux:text class="mt-2">
            Permanently delete all raffle events, attendees,
            prizes, sequences, and winners from the database.
        </flux:text>

        {{-- Warning --}}
        <div class="mt-4 flex items-start gap-3 rounded-lg border border-red-200 bg-red-100/60 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-400">

            <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />

            <div>

                <p class="font-semibold">
                    Permanent Data Deletion
                </p>

                <p class="mt-1">
                    This action removes both test and regular raffle events.
                    Deleted records cannot be recovered through this application.
                </p>

            </div>

        </div>

        <div class="mt-5 flex justify-end">

            <flux:button
                type="button"
                variant="danger"
                icon="trash"
                wire:click="resetTestData"
                wire:confirm="WARNING: This will permanently delete ALL raffle events, attendees, winners, prizes, and sequences. This action cannot be undone. Are you sure you want to continue?"
                wire:loading.attr="disabled"
                wire:target="generateTestData, resetTestData">

                Reset All Raffle Data

            </flux:button>

        </div>

        <p class="mt-3 text-xs text-red-600 dark:text-red-400">
            Available only in local and testing environments.
        </p>

    </div>

</div>
