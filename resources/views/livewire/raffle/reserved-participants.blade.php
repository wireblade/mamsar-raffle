<div @if (! $canEdit) wire:poll.3s @endif class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">

@php
    $deferredEnabled = (bool) $event->deferred_round_one_enabled;

    $effectiveRounds = function (array $rounds) use ($deferredEnabled) {
        $rounds = array_map('intval', $rounds);

        if ($deferredEnabled) {
            $rounds = array_diff($rounds, [1]);
        }

        return array_values(array_unique($rounds));
    };
@endphp

    {{-- Back to Events --}}
    <a href="{{ route('raffle.events') }}"
        wire:navigate
        class="inline-flex items-center gap-2 text-sm font-medium text-zinc-500 transition hover:text-orange-600 dark:text-zinc-400 dark:hover:text-orange-400">

        <flux:icon.arrow-left class="size-4" />

        Back to Events
    </a>

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">
                Reserved Pools
            </h1>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $event->name }}
            </p>
        </div>
       
@if ($canEdit)
    <div class="flex flex-wrap items-center gap-3">

        {{-- Generate Configured Reserved Pools --}}
        @if ($event->status === 'registration')
            <button
                type="button"
                wire:click="generateReservedPools"
                wire:confirm="Generate the configured reserved pools using the registered raffle numbers?"
                wire:loading.attr="disabled"
                wire:target="generateReservedPools"
                class="inline-flex items-center gap-2 rounded-lg
                       border border-orange-600 px-4 py-2.5
                       text-sm font-semibold text-orange-600
                       transition hover:bg-orange-50
                       dark:border-orange-500 dark:text-orange-400
                       dark:hover:bg-orange-950/30
                       disabled:cursor-not-allowed disabled:opacity-50">

                <flux:icon.users
                    class="size-4"
                    wire:loading.remove
                    wire:target="generateReservedPools" />

                <span wire:loading.remove
                      wire:target="generateReservedPools">
                    Generate Reserved Pools
                </span>

                <span wire:loading
                      wire:target="generateReservedPools">
                    Generating...
                </span>

            </button>
        @endif

        {{-- Manual Create Pool --}}
        <button
            type="button"
            wire:click="resetForm"
            class="rounded-lg bg-orange-600 px-4 py-2.5
                   text-sm font-semibold text-white
                   transition hover:bg-orange-700">
            + Create Pool
        </button>

    </div>
@endif

    </div>
    {{-- Flash Message --}}
    @if (session()->has('reserved_message'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 4000)"
            x-show="show"
            x-transition
            class="rounded-xl border border-green-200
                   bg-green-50 p-4 text-sm text-green-700
                   dark:border-green-900 dark:bg-green-950/40
                   dark:text-green-400">
            {{ session('reserved_message') }}
        </div>
    @endif
    {{-- Notice --}}
    <div class="rounded-xl border border-orange-200
                bg-orange-50 p-4 text-sm text-orange-800
                dark:border-orange-900 dark:bg-orange-950/30
                dark:text-orange-300">
        Reserved pools are optional guaranteed-prize groups.
        Each pool has independent eligible rounds.
        Each reserved participant may receive only one prize.
        Prizes are assigned in advance when registration closes. The results columns show recorded awards only. Guaranteed selections must be disclosed and auditable.
    </div>


@if ($deferredEnabled)
    <div class="rounded-xl border border-blue-200
                bg-blue-50 p-4 text-sm text-blue-800
                dark:border-blue-900 dark:bg-blue-950/30
                dark:text-blue-300">

        <p class="font-semibold">
            Deferred Round 1 is enabled
        </p>

        <p class="mt-1">
            Round 1 is exclusively allocated to
            {{ count($event->deferred_round_one_numbers ?? []) }}
            predefined participants.
            Regular reserved pools cannot receive Round 1 prizes.
            Original pool configurations are preserved.
        </p>

    </div>
@endif


    @unless ($canEdit)
        <div class="rounded-xl border border-amber-200
                    bg-amber-50 p-4 text-sm text-amber-700
                    dark:border-amber-900 dark:bg-amber-950/30
                    dark:text-amber-400">
            Registration is closed. Reserved pools are now locked.
        </div>
    @endunless
    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200
                    bg-white p-5 dark:border-zinc-800
                    dark:bg-zinc-900">
            <p class="text-sm text-zinc-500">
                Total Pools
            </p>
            <p class="mt-2 text-3xl font-bold
                      text-zinc-900 dark:text-white">
                {{ $pools->count() }}
            </p>
        </div>
        <div class="rounded-xl border border-zinc-200
                    bg-white p-5 dark:border-zinc-800
                    dark:bg-zinc-900">
            <p class="text-sm text-zinc-500">
                Reserved Participants
            </p>
            <p class="mt-2 text-3xl font-bold text-orange-500">
                {{ $totalReserved }}
            </p>
        </div>
        <div class="rounded-xl border border-zinc-200
                    bg-white p-5 dark:border-zinc-800
                    dark:bg-zinc-900">
            <p class="text-sm text-zinc-500">
                Registered Attendees
            </p>
            <p class="mt-2 text-3xl font-bold
                      text-zinc-900 dark:text-white">
                {{ $event->attendees()->count() }}
            </p>
        </div>
    </div>
    {{-- Main Layout --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        {{-- Left: Pool List --}}
        <div class="space-y-4 lg:col-span-1">
            <h2 class="font-semibold text-zinc-900 dark:text-white">
                Available Pools
            </h2>
            @forelse ($pools as $pool)
                <div
                    wire:key="reserved-pool-{{ $pool->id }}"
                    @class([
                        'rounded-xl border p-4 transition',
                        'border-orange-500 bg-orange-50 dark:bg-orange-950/20'
                            => $selectedPoolId === $pool->id,
                        'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900'
                            => $selectedPoolId !== $pool->id,
                    ])>
                    <button
                        type="button"
                        wire:click="selectPool({{ $pool->id }})"
                        class="w-full text-left">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="break-all font-semibold
                                       text-zinc-900 dark:text-white">
                                {{ $pool->name }}
                            </h3>
                            <span class="rounded-full bg-orange-100
                                         px-2.5 py-1 text-xs font-bold
                                         text-orange-700
                                         dark:bg-orange-950
                                         dark:text-orange-400">
                                {{ $pool->participants_count }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-500">
                            Reserved participants
                        </p>
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @forelse ($effectiveRounds($pool->eligible_rounds ?? []) as $round)
                                <span class="rounded-md bg-orange-100
                                             px-2 py-1 text-xs font-medium
                                             text-orange-700
                                             dark:bg-orange-950
                                             dark:text-orange-400">
                                    Round {{ $round }}
                                </span>
                            @empty
                                <span class="text-xs text-amber-500">
                                    No eligible rounds
                                </span>
                            @endforelse
                        </div>
                    </button>
                    @if ($canEdit)
                        <div class="mt-4 flex justify-end border-t
                                    border-zinc-200 pt-3
                                    dark:border-zinc-800">
                            <button
                                type="button"
                                wire:click="deletePool({{ $pool->id }})"
                                wire:confirm="Delete this pool and all its reservations?"
                                class="text-xs font-medium text-red-500
                                       hover:text-red-600">
                                Delete Pool
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-xl border border-dashed
                            border-zinc-300 p-8 text-center
                            dark:border-zinc-700">
                    <p class="text-sm font-medium
                              text-zinc-700 dark:text-zinc-300">
                        No reserved pools yet
                    </p>
                    <p class="mt-1 text-xs text-zinc-500">
                        Create a pool to get started.
                    </p>
                </div>
            @endforelse
        </div>
        {{-- Right: Management Panel --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Pool Configuration --}}
            <div class="rounded-xl border border-zinc-200
                        bg-white p-5 dark:border-zinc-800
                        dark:bg-zinc-900">
                <h2 class="text-lg font-semibold
                           text-zinc-900 dark:text-white">
                    {{ $selectedPool ? 'Pool Configuration' : 'Create New Pool' }}
                </h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Configure the pool name and eligible rounds.
                </p>
                <form
                    wire:submit="{{ $selectedPool ? 'updatePool' : 'createPool' }}"
                    class="mt-5 space-y-5">
                    {{-- Pool Name --}}
                    <div>
                        <label class="mb-2 block text-sm font-medium
                                      text-zinc-700 dark:text-zinc-300">
                            Pool Name
                        </label>
                        <input
                            type="text"
                            wire:model="poolName"
                            placeholder="Enter pool name"
                            @disabled(! $canEdit)
                            class="w-full rounded-lg border border-zinc-300
                                   bg-white px-4 py-2.5 text-sm
                                   text-zinc-900 focus:border-orange-500
                                   focus:outline-none focus:ring-1
                                   focus:ring-orange-500
                                   dark:border-zinc-700 dark:bg-zinc-950
                                   dark:text-white disabled:opacity-50">
                        @error('poolName')
                            <p class="mt-1 text-xs text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                    {{-- Eligible Rounds --}}
                    <div>
                        <div class="mb-3 flex flex-wrap items-center
                                    justify-between gap-2">
                            <label class="text-sm font-medium
                                          text-zinc-700 dark:text-zinc-300">
                                Configured Eligible Rounds
                            </label>
                            @if ($canEdit)
                                <div class="flex gap-3">
                                    <button
                                        type="button"
                                        wire:click="selectAllRounds"
                                        class="text-xs font-medium text-orange-500">
                                        Select All
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deselectAllRounds"
                                        class="text-xs font-medium text-zinc-500">
                                        Clear All
                                    </button>
                                </div>
                            @endif
                        </div>


@if ($deferredEnabled)
    <div class="mb-3 rounded-lg bg-blue-50 p-3
                text-xs text-blue-700
                dark:bg-blue-950/30 dark:text-blue-300">

        Round 1 is temporarily excluded from prize allocation.
        Your original round selections will be preserved.

        <p class="mt-2 font-semibold">
            Effective eligible rounds:
            {{ implode(', ', $effectiveRounds($eligibleRounds)) ?: 'None' }}
        </p>

    </div>
@endif

                        <div class="grid grid-cols-3 gap-3">
                            @foreach ($sequences as $sequence)
                                <label
                                    wire:key="pool-round-{{ $sequence->id }}"
                                    @class([
                                        'flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition',
                                        'border-orange-500 bg-orange-50 dark:bg-orange-950/30'
                                            => in_array($sequence->sequence_number, $eligibleRounds),
                                        'border-zinc-200 dark:border-zinc-700'
                                            => ! in_array($sequence->sequence_number, $eligibleRounds),
                                    ])>
                                    <input
                                        type="checkbox"
                                        wire:model.live="eligibleRounds"
                                        value="{{ $sequence->sequence_number }}"
                                        @disabled(! $canEdit)
                                        class="rounded border-zinc-300
                                               text-orange-600
                                               focus:ring-orange-500
                                               dark:border-zinc-600
                                               dark:bg-zinc-800">
                                    <span class="text-sm font-medium
                                                 text-zinc-800
                                                 dark:text-zinc-200">
                                        Round {{ $sequence->sequence_number }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('eligibleRounds')
                            <p class="mt-2 text-xs text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                        @error('eligibleRounds.*')
                            <p class="mt-2 text-xs text-red-500">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                    @if ($canEdit)
                        <div class="flex justify-end gap-3">
                            <button
                                type="button"
                                wire:click="resetForm"
                                class="rounded-lg border border-zinc-300
                                       px-4 py-2.5 text-sm font-medium
                                       text-zinc-700 dark:border-zinc-700
                                       dark:text-zinc-300">
                                Clear Form
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-orange-600
                                       px-5 py-2.5 text-sm font-semibold
                                       text-white hover:bg-orange-700
                                       disabled:opacity-50">
                                {{ $selectedPool ? 'Save Changes' : 'Create Pool' }}
                            </button>
                        </div>
                    @endif
                </form>
            </div>
            {{-- Selected Pool Participants --}}
            @if ($selectedPool)
                {{-- Add Participants --}}
                @if ($canEdit)
                    <div class="rounded-xl border border-zinc-200
                                bg-white p-5 dark:border-zinc-800
                                dark:bg-zinc-900">
                        <h2 class="text-lg font-semibold
                                   text-zinc-900 dark:text-white">
                            Add Reserved Participants
                        </h2>
                        <p class="mt-1 text-sm text-zinc-500">
                            Adding numbers to:
                            <span class="font-semibold text-orange-500">
                                {{ $selectedPool->name }}
                            </span>
                        </p>
                        <form
                            wire:submit="addParticipants"
                            class="mt-4 space-y-4">
                            <textarea
                                wire:model="raffleNumbers"
                                rows="4"
                                placeholder="0001, 0025, 0128"
                                class="w-full rounded-lg border
                                       border-zinc-300 bg-white p-3
                                       font-mono text-sm text-zinc-900
                                       focus:border-orange-500
                                       focus:outline-none
                                       focus:ring-1 focus:ring-orange-500
                                       dark:border-zinc-700
                                       dark:bg-zinc-950 dark:text-white"></textarea>
                            <p class="text-xs text-zinc-500">
                                Separate raffle numbers using commas,
                                spaces, or new lines.
                            </p>
                            @error('raffleNumbers')
                                <p class="text-sm text-red-500">
                                    {{ $message }}
                                </p>
                            @enderror
                            @error('selectedPoolId')
                                <p class="text-sm text-red-500">
                                    {{ $message }}
                                </p>
                            @enderror
                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="rounded-lg bg-orange-600
                                           px-5 py-2.5 text-sm
                                           font-semibold text-white
                                           hover:bg-orange-700
                                           disabled:opacity-50">
                                    Add Participants
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
                {{-- Participants Table --}}
                <div class="overflow-hidden rounded-xl border
                            border-zinc-200 bg-white
                            dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="flex items-center justify-between
                                gap-3 border-b border-zinc-200
                                p-5 dark:border-zinc-800">
                        <div>
                            <h2 class="font-semibold
                                       text-zinc-900 dark:text-white">
                                {{ $selectedPool->name }}
                            </h2>
                            <p class="mt-1 text-xs text-zinc-500">
                                Reserved Participants
                            </p>
                        </div>
                        <span class="rounded-full bg-orange-100
                                     px-3 py-1 text-sm font-bold
                                     text-orange-700 dark:bg-orange-950
                                     dark:text-orange-400">
                            {{ $selectedPool->participants_count }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-zinc-50 text-xs uppercase
                                          text-zinc-500 dark:bg-zinc-950">
                                <tr>
                                    <th class="px-4 py-3">#</th>
                                    <th class="px-4 py-3">Raffle Number</th>
                                    <th class="px-4 py-3">Eligible Rounds</th>
                                    <th class="px-4 py-3">Awarded Round</th>
                                    <th class="px-4 py-3">Awarded Item</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200
                                          dark:divide-zinc-800">
                                @forelse ($selectedPool->participants as $participant)
                                    @php
                                        $winner = $participant->attendee?->sequenceWinner;
                                        $isAwarded = $winner && $participant->assigned_prize_id
                                            && (int) $winner->raffle_prize_id === (int) $participant->assigned_prize_id;
                                    @endphp
                                    <tr
                                        wire:key="reserved-participant-{{ $participant->id }}"
                                        class="hover:bg-zinc-50
                                               dark:hover:bg-zinc-800/50">
                                        <td class="px-4 py-4 text-zinc-500">
                                            {{ $loop->iteration }}
                                        </td>
                                        <td class="px-4 py-4 font-mono
                                                   text-base font-bold
                                                   text-orange-500">
                                            {{ $participant->attendee->raffle_number }}
                                        </td>
                                        
<td class="px-4 py-4">
    <div class="flex flex-wrap gap-1">
        @forelse ($effectiveRounds($selectedPool->eligible_rounds ?? []) as $round)
            <span class="rounded-md
                         bg-orange-100
                         px-2 py-1 text-xs
                         text-orange-700
                         dark:bg-orange-950
                         dark:text-orange-400">
                {{ $round }}
            </span>
        @empty
            <span class="text-xs text-amber-500">
                No eligible rounds
            </span>
        @endforelse
    </div>
</td>


                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($isAwarded)
                                                Round {{ $participant->assignedPrize?->sequence?->sequence_number }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-4">
                                            @if ($isAwarded)
                                                {{ $participant->assignedPrize?->name }}
                                                <p class="text-xs text-zinc-500">Item {{ $participant->assignedPrize?->item_number }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($isAwarded)
                                                <span class="text-xs font-semibold text-green-600 dark:text-green-400">Awarded</span>
                                            @elseif ($winner)
                                                <span class="text-xs font-semibold text-red-500">Mismatch</span>
                                            @else
                                                <span class="text-xs text-zinc-500">Awaiting Draw</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4">
                                            @if ($canEdit)
                                                <button
                                                    type="button"
                                                    wire:click="removeParticipant({{ $participant->id }})"
                                                    wire:confirm="Remove this reserved participant?"
                                                    class="text-xs font-medium
                                                           text-red-500
                                                           hover:text-red-600">
                                                    Remove
                                                </button>
                                            @else
                                                <span class="text-xs text-zinc-500">
                                                    Locked
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td
                                            colspan="7"
                                            class="px-4 py-10 text-center
                                                   text-sm text-zinc-500">
                                            No reserved participants in this pool.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @unless ($canEdit)
                        <details class="border-t border-zinc-200 p-5 dark:border-zinc-800">
                            <summary class="cursor-pointer text-sm font-medium text-zinc-500">Pre-assignment audit (admin)</summary>
                            <div class="mt-3 space-y-2 text-sm text-zinc-600 dark:text-zinc-300">
                                @foreach ($selectedPool->participants as $participant)
                                    <div wire:key="assignment-audit-{{ $participant->id }}">
                                        {{ $participant->attendee?->raffle_number }} —
                                        @if ($participant->assignedPrize)
                                            Round {{ $participant->assignedPrize->sequence?->sequence_number }} · {{ $participant->assignedPrize->name }}
                                        @else
                                            Unassigned
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endunless

                </div>
            @endif
        </div>
    </div>
</div>