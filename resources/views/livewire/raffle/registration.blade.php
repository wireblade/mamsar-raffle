
<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">

    {{-- Navigation --}}
    <a href="{{ route('raffle.events') }}" wire:navigate
        class="inline-flex items-center gap-2 text-sm font-medium text-zinc-500 transition hover:text-orange-600 dark:text-zinc-400 dark:hover:text-orange-400">

        <flux:icon.arrow-left class="size-4" />
        Back to Events
    </a>

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">

        <div class="space-y-2">

            <div class="flex flex-wrap items-center gap-3">

                <flux:heading size="xl">
                    Raffle Number Registration
                </flux:heading>

                @if ($event->status === 'registration')
                    <flux:badge color="green" size="lg">
                        Registration Open
                    </flux:badge>
                @else
                    <flux:badge color="zinc" size="lg">
                        {{ ucfirst($event->status) }}
                    </flux:badge>
                @endif

            </div>

            <flux:text>
                {{ $event->name }}

                @if ($event->event_date)
                    &bull; {{ $event->event_date->format('M d, Y') }}
                @endif
            </flux:text>

        </div>

        @if (in_array($event->status, ['ready', 'ongoing', 'completed'], true))

            <div class="flex flex-wrap items-center gap-2">

                <flux:button size="sm" variant="primary" icon="play"
                    :href="route('raffle.draw', $event->id)" wire:navigate>
                    Draw Control
                </flux:button>

                <flux:button size="sm" variant="outline" icon="computer-desktop"
                    :href="route('raffle.audience', $event->id)" target="_blank">
                    Audience Display
                </flux:button>

            </div>

        @endif

    </div>

    {{-- Success Message --}}
    @if (session()->has('registration_success'))

        <div x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 5000)"
            x-show="show"
            x-transition.opacity
            x-cloak
            class="flex items-start justify-between gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">

            <div class="flex items-center gap-2">

                <flux:icon.check-circle class="size-5 shrink-0" />

                <span>{{ session('registration_success') }}</span>

            </div>

            <button type="button"
                x-on:click="show = false"
                aria-label="Dismiss notification"
                class="shrink-0 text-lg leading-none">
                &times;
            </button>

        </div>

    @endif

    {{-- Raffle Number Generator --}}
    <section
        class="overflow-hidden rounded-2xl border border-orange-200 bg-white shadow-sm dark:border-orange-900/60 dark:bg-zinc-900">

        {{-- Generator Header --}}
        <div
            class="border-b border-orange-100 bg-orange-50/70 px-5 py-4 dark:border-orange-900/40 dark:bg-orange-950/20 sm:px-6">

            <div class="flex items-center gap-3">

                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300">

                    <flux:icon.ticket class="size-5" />

                </div>

                <div>

                    <flux:heading size="lg">
                        Generate Raffle Numbers
                    </flux:heading>

                    <flux:text class="mt-1 text-sm">
                        Automatically register raffle numbers using a specified number range.
                    </flux:text>

                </div>

            </div>

        </div>

        <div class="p-5 sm:p-6">

            @if ($event->status === 'registration')

                <form
                    wire:submit="generateAttendees"
                    wire:confirm="Are you sure you want to generate raffle numbers for this event?"
                    class="space-y-5"
                    x-data="{
                        start: $wire.entangle('startNumber'),
                        end: $wire.entangle('endNumber'),

                        get validRange() {
                            return /^[0-9]{1,4}$/.test(String(this.start))
                                && /^[0-9]{1,4}$/.test(String(this.end))
                                && Number(this.start) >= 1
                                && Number(this.end) >= Number(this.start);
                        },

                        get total() {
                            return this.validRange
                                ? Number(this.end) - Number(this.start) + 1
                                : 0;
                        },

                        formatNumber(value) {
                            return String(value).padStart(4, '0');
                        }
                    }">

                    {{-- Range Inputs --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        {{-- Starting Number --}}
                        <div>

                            <label for="start-number"
                                class="mb-2 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">

                                Starting Number

                            </label>

                            <input
                                id="start-number"
                                type="text"
                                inputmode="numeric"
                                maxlength="4"
                                autocomplete="off"
                                x-model="start"
                                placeholder="0001"
                                class="block w-full rounded-xl border border-zinc-300 bg-white px-4 py-3 text-lg font-semibold tracking-widest text-zinc-900 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white" />

                            @error('startNumber')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                        {{-- Ending Number --}}
                        <div>

                            <label for="end-number"
                                class="mb-2 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">

                                Ending Number

                            </label>

                            <input
                                id="end-number"
                                type="text"
                                inputmode="numeric"
                                maxlength="4"
                                autocomplete="off"
                                x-model="end"
                                placeholder="1100"
                                class="block w-full rounded-xl border border-zinc-300 bg-white px-4 py-3 text-lg font-semibold tracking-widest text-zinc-900 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white" />

                            @error('endNumber')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror

                        </div>

                    </div>

                    {{-- Generation Preview --}}
                    <div
                        class="grid grid-cols-1 gap-4 rounded-xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-800/50 sm:grid-cols-2">

                        <div>

                            <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Selected Number Range
                            </p>

                            <p
                                class="mt-2 text-2xl font-bold tracking-wide text-zinc-900 dark:text-white"
                                x-text="validRange
                                    ? formatNumber(start) + ' – ' + formatNumber(end)
                                    : '—'">
                            </p>

                        </div>

                        <div>

                            <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                Total Numbers in Range
                            </p>

                            <p
                                class="mt-2 text-3xl font-bold tabular-nums text-orange-600 dark:text-orange-400"
                                x-text="total.toLocaleString()">
                            </p>

                        </div>

                    </div>

                    {{-- Information --}}
                    <div
                        class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-900/50 dark:bg-blue-950/20 dark:text-blue-300">

                        <flux:icon.information-circle class="mt-0.5 size-5 shrink-0" />

                        <div>

                            <p class="font-semibold">
                                Automatic Number Generation
                            </p>

                            <p class="mt-1">
                                Raffle numbers will be formatted using four digits.
                                Existing raffle numbers will be automatically skipped
                                to prevent duplicate registrations.
                            </p>

                        </div>

                    </div>

                    {{-- Generate Button --}}
                    {{-- Registration Actions --}}
<div class="space-y-4">

    @error('resetRegistration')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/20 dark:text-red-400">
            {{ $message }}
        </div>
    @enderror

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

        {{-- Status Message --}}
        <div class="text-xs text-zinc-500 dark:text-zinc-400">

            <span wire:loading.remove
                wire:target="generateAttendees, resetRegistration">
                Verify the number range before generating.
            </span>

            <span wire:loading
                wire:target="generateAttendees"
                class="font-medium text-orange-600 dark:text-orange-400">
                Generating raffle numbers...
            </span>

            <span wire:loading
                wire:target="resetRegistration"
                class="font-medium text-red-600 dark:text-red-400">
                Resetting registration...
            </span>

        </div>

        {{-- Action Buttons --}}
        <div class="flex flex-col gap-2 sm:flex-row">

            @if ($attendeeCount > 0)

                <flux:button
                    type="button"
                    variant="danger"
                    icon="trash"
                    wire:click="resetRegistration"
                    wire:confirm="Are you sure you want to reset registration? All {{ number_format($attendeeCount) }} registered raffle numbers will be permanently removed. Your event, prizes, and raffle sequences will not be affected."
                    wire:loading.attr="disabled"
                    wire:target="generateAttendees, resetRegistration"
                    class="w-full sm:w-auto">

                    Reset Registration

                </flux:button>

            @endif

            <flux:button
                type="submit"
                variant="primary"
                icon="plus"
                x-bind:disabled="!validRange"
                wire:loading.attr="disabled"
                wire:target="generateAttendees, resetRegistration"
                class="w-full sm:w-auto">

                Generate Raffle Numbers

            </flux:button>

        </div>

    </div>

</div>

                </form>

            @else

                {{-- Registration Closed --}}
                <div
                    class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-300">

                    <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0" />

                    <div>

                        <p class="font-semibold">
                            Registration is currently closed
                        </p>

                        <p class="mt-1">
                            Raffle numbers can only be generated while this event
                            is in registration status.
                        </p>

                    </div>

                </div>

            @endif

        </div>

    </section>

    {{-- Event Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

        {{-- Registered Attendees --}}
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex items-center justify-between gap-2">

                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Registered Attendees
                </p>

                <flux:icon.users class="size-5 text-orange-500" />

            </div>

            <p class="mt-3 text-3xl font-bold tabular-nums text-zinc-900 dark:text-white">
                {{ number_format($attendeeCount) }}
            </p>

            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                Total raffle numbers registered for this event
            </p>

        </div>

        {{-- Fixed Winner Slots --}}
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex items-center justify-between gap-2">

                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Reserved Winner Slots
                </p>

                <flux:icon.lock-closed class="size-5 text-zinc-400" />

            </div>

            <p class="mt-3 text-3xl font-bold tabular-nums text-zinc-900 dark:text-white">
                {{ number_format($fixedWinnerSlots) }}
            </p>

            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                Fixed allocations for Sequences 3–9
            </p>

        </div>

        {{-- Allocated Winners --}}
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex items-center justify-between gap-2">

                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Total Allocated Winners
                </p>

                <flux:icon.trophy class="size-5 text-zinc-400" />

            </div>

            <p class="mt-3 text-3xl font-bold tabular-nums text-zinc-900 dark:text-white">
                {{ number_format($totalAllocatedWinners) }}
            </p>

            <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">

                @if (in_array($event->status, ['ready', 'ongoing', 'completed'], true))
                    Final allocation across all 9 sequences
                @else
                    Final allocation is calculated when registration closes
                @endif

            </p>

        </div>

    </div>

    {{-- Registered Attendees --}}
    <section
        class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

        {{-- Table Header --}}
        <div
            class="flex flex-col gap-4 border-b border-zinc-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 dark:border-zinc-700">

            <div>

                <flux:heading size="lg">
                    Registered Raffle Numbers
                </flux:heading>

                <flux:text class="mt-1 text-sm">
                    Review all raffle numbers registered for this event.
                </flux:text>

            </div>

            <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">

                <div class="w-full sm:w-72">

                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Search raffle number..."
                        clearable />

                </div>

                <flux:badge color="zinc">
                    {{ number_format($attendeeCount) }} Registered
                </flux:badge>

            </div>

        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">

            <table class="w-full text-left text-sm">

                <thead
                    class="bg-zinc-50 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/70 dark:text-zinc-400">

                    <tr>

                        <th scope="col" class="px-5 py-3 sm:px-6">
                            Raffle Number
                        </th>

                        <th scope="col" class="px-5 py-3">
                            Registered At
                        </th>

                    </tr>

                </thead>

                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                    @forelse ($attendees as $attendee)

                        <tr
                            wire:key="attendee-{{ $attendee->id }}"
                            class="transition hover:bg-zinc-50 dark:hover:bg-zinc-800/40">

                            <td
                                class="px-5 py-4 font-semibold tracking-widest text-zinc-900 dark:text-white sm:px-6">

                                {{ $attendee->raffle_number }}

                            </td>

                            <td class="px-5 py-4 text-zinc-500 dark:text-zinc-400">

                                {{ $attendee->created_at->format('M d, Y h:i A') }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="2" class="px-5 py-12 text-center sm:px-6">

                                <div class="mx-auto flex max-w-sm flex-col items-center gap-2">

                                    <flux:icon.users class="size-8 text-zinc-400" />

                                    <p class="font-medium text-zinc-800 dark:text-zinc-200">

                                        @if (trim($search) !== '')
                                            No matching raffle numbers
                                        @else
                                            No raffle numbers registered yet
                                        @endif

                                    </p>

                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">

                                        @if (trim($search) !== '')
                                            Try searching for another raffle number.
                                        @else
                                            Generated raffle numbers will appear here.
                                        @endif

                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        @if ($attendees->hasPages())

            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700 sm:px-6">

                {{ $attendees->links() }}

            </div>

        @endif

    </section>

</div>
