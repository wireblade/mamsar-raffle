
<div
wire:poll.3s.keep-alive="followLatestDraw"
    x-data="{
        isFullscreen: !!document.fullscreenElement,

        async toggleFullscreen() {
            try {
                if (!document.fullscreenElement) {
                    await document.documentElement.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            } catch (error) {
                console.error('Fullscreen error:', error);
            }
        }
    }"
    @fullscreenchange.document="isFullscreen = !!document.fullscreenElement"
    x-on:follow-latest-draw.window="
    $nextTick(() => {
        document.getElementById(
            'summary-prize-' + $event.detail.prizeId
        )?.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    });
"
    class="mx-auto w-full max-w-[1920px] space-y-6 p-4 sm:p-6 lg:p-8">

    {{-- Navigation --}}
<div class="flex flex-wrap items-center justify-between gap-3">

    <a href="{{ route('raffle.events') }}"
        wire:navigate
        x-show="!isFullscreen"
        class="inline-flex items-center gap-2 text-sm font-medium text-zinc-500 transition hover:text-orange-600 dark:text-zinc-400 dark:hover:text-orange-400">

        <flux:icon.arrow-left class="size-4" />

        Back to Events

    </a>

    <div class="ml-auto flex flex-wrap items-center gap-2">

        <a href="{{ route('raffle.winners.print', [
        'event' => $event->id,
        'sequence' => $selectedSequence,
    ]) }}"
    target="_blank"
    rel="noopener noreferrer"
    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:border-orange-500 hover:text-orange-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:text-orange-400">

    <flux:icon.printer class="size-5" />

    Print Round {{ $selectedSequence }}

</a>

        <button
    type="button"
    wire:click="toggleAutoFollow"
    wire:loading.attr="disabled"
    wire:target="toggleAutoFollow"
    @class([
        'inline-flex cursor-pointer items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition-colors',

        'border-orange-600 bg-orange-600 text-white hover:bg-orange-700' => $autoFollow,

        'border-zinc-200 bg-white text-zinc-700 hover:border-orange-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' => ! $autoFollow,
    ])>

    <flux:icon.arrow-path class="size-5" />

    Auto Follow: {{ $autoFollow ? 'ON' : 'OFF' }}

</button>

        <button
            type="button"
            @click="toggleFullscreen()"
            class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:border-orange-500 hover:text-orange-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:text-orange-400">

            <span x-show="!isFullscreen">
                <flux:icon.arrows-pointing-out class="size-5" />
            </span>

            <span x-show="isFullscreen" x-cloak>
                <flux:icon.arrows-pointing-in class="size-5" />
            </span>

            <span x-text="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"></span>

        </button>

    </div>

</div>

    {{-- Header --}}
    <div class="space-y-3 py-4 text-center">

        <p class="text-sm font-bold uppercase tracking-[0.3em] text-orange-600 dark:text-orange-400">
            {{ $event->name }}
        </p>

        <h1 class="text-4xl font-black uppercase tracking-tight text-zinc-900 dark:text-white sm:text-5xl lg:text-6xl">
            Winners Summary
        </h1>

        <p class="text-base text-zinc-500 dark:text-zinc-400 sm:text-lg">
            Congratulations to all our lucky winners!
        </p>

    </div>

    {{-- Event Statistics --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">

        {{-- Total Attendees --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Total Attendees
            </p>

            <p class="mt-2 text-3xl font-black tabular-nums text-zinc-900 dark:text-white sm:text-4xl">
                {{ number_format($attendeeCount) }}
            </p>

        </div>

        {{-- Total Winners --}}
        <div class="rounded-2xl border border-orange-200 bg-orange-50 p-5 text-center shadow-sm dark:border-orange-900/50 dark:bg-orange-950/20">

            <p class="text-xs font-semibold uppercase tracking-wider text-orange-700 dark:text-orange-400">
                Total Winners
            </p>

            <p class="mt-2 text-3xl font-black tabular-nums text-orange-600 dark:text-orange-400 sm:text-4xl">
                {{ number_format($totalWinners) }}
            </p>

        </div>

        {{-- Remaining Winners --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Remaining Winners
            </p>

            <p class="mt-2 text-3xl font-black tabular-nums text-zinc-900 dark:text-white sm:text-4xl">
                {{ number_format(max(0, $totalAllocatedWinners - $totalWinners)) }}
            </p>

        </div>

        {{-- Selected Sequence --}}
        <div class="rounded-2xl border border-zinc-200 bg-white p-5 text-center shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Selected Sequence
            </p>

            <p class="mt-2 text-3xl font-black tabular-nums text-zinc-900 dark:text-white sm:text-4xl">
                {{ str_pad($selectedSequence, 2, '0', STR_PAD_LEFT) }}
                <span class="text-lg text-zinc-400">/ 09</span>
            </p>

        </div>

    </div>

    {{-- Sequence Navigation --}}
    <div class="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-9">

            @foreach ($sequences as $sequence)

                @php
                    $drawnCount = $sequence->prizes->sum(
                        fn ($prize) => $prize->winners->count()
                    );

                    $allocatedCount = $sequence->prizes->sum(
                        'allocated_winners'
                    );
                @endphp

                <button
                    type="button"
                    wire:key="summary-sequence-{{ $sequence->id }}"
                    wire:click="selectSequence({{ $sequence->sequence_number }})"
                    wire:loading.attr="disabled"
                    wire:target="selectSequence"
                    @class([
                        'rounded-xl border px-3 py-4 text-center transition',
                        'border-orange-600 bg-orange-600 text-white shadow-sm' =>
                            $selectedSequence === $sequence->sequence_number,
                        'border-zinc-200 bg-zinc-50 text-zinc-700 hover:border-orange-400 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' =>
                            $selectedSequence !== $sequence->sequence_number,
                    ])>

                    <p class="text-xs font-semibold uppercase tracking-wider opacity-80">
                        Sequence
                    </p>

                    <p class="mt-1 text-2xl font-black">
                        {{ str_pad($sequence->sequence_number, 2, '0', STR_PAD_LEFT) }}
                    </p>

                    <p class="mt-2 text-xs font-medium tabular-nums opacity-80">
                        {{ $drawnCount }} / {{ $allocatedCount }}
                    </p>

                </button>

            @endforeach

        </div>

    </div>

    @if ($currentSequence)

        {{-- Current Sequence Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-orange-200 bg-orange-50 p-5 dark:border-orange-900/50 dark:bg-orange-950/20 sm:flex-row sm:items-center sm:justify-between">

            <div>

                <p class="text-xs font-bold uppercase tracking-widest text-orange-600 dark:text-orange-400">
                    Winning Raffle Numbers
                </p>

                <h2 class="mt-1 text-3xl font-black text-zinc-900 dark:text-white sm:text-4xl">
                    Sequence {{ str_pad($currentSequence->sequence_number, 2, '0', STR_PAD_LEFT) }}
                </h2>

            </div>

            <div class="sm:text-right">

                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">
                    Sequence Winners
                </p>

                <p class="mt-1 text-3xl font-black tabular-nums text-orange-600 dark:text-orange-400">
                    {{ number_format($sequenceWinners) }}

                    <span class="text-lg font-semibold text-zinc-400">
                        / {{ number_format($currentSequence->prizes->sum('allocated_winners')) }}
                    </span>
                </p>

            </div>

        </div>

        {{-- Prize Winners --}}
        <div class="space-y-5">

            @forelse ($currentSequence->prizes as $prize)

                <section
    id="summary-prize-{{ $prize->id }}"
    wire:key="summary-prize-{{ $prize->id }}"
    class="scroll-mt-6 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                    {{-- Prize Header --}}
                    <div class="flex flex-col gap-3 border-b border-zinc-200 bg-zinc-50 px-5 py-5 dark:border-zinc-700 dark:bg-zinc-800/50 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                        <div class="flex items-center gap-4">

                            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-lg font-black text-orange-700 dark:bg-orange-900/40 dark:text-orange-300">

                                {{ str_pad($prize->item_number, 2, '0', STR_PAD_LEFT) }}

                            </div>

                            <div>

                                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                    Prize Item {{ $prize->item_number }}
                                </p>

                                <h3 class="mt-1 text-xl font-bold text-zinc-900 dark:text-white sm:text-2xl">
                                    {{ $prize->name }}
                                </h3>

                            </div>

                        </div>

                        <div class="flex flex-wrap items-center gap-2">

                            <flux:badge color="zinc" size="lg">
                                {{ $prize->winners->count() }} / {{ $prize->allocated_winners }} Winners
                            </flux:badge>

                           @if ($prize->announced_at || ($prize->status === 'completed' && $prize->allocated_winners == 0))

    <flux:badge color="green" size="lg">
        Completed
    </flux:badge>

@elseif ($prize->status === 'completed')

    <flux:badge color="orange" size="lg">
        Announcing
    </flux:badge>

@else

    <flux:badge color="amber" size="lg">
        Pending
    </flux:badge>

@endif

                        </div>

                    </div>

                    {{-- Winning Numbers --}}
                    <div class="p-5 sm:p-6">

                        @if ($prize->winners->isNotEmpty())

                            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10">

                                @foreach ($prize->winners as $winner)
                                    <div
                                        wire:key="summary-winner-{{ $winner->id }}"
                                        class="flex min-h-16 items-center justify-center rounded-xl border border-orange-200 bg-orange-50 px-2 py-4 dark:border-orange-900/40 dark:bg-orange-950/20">

                                        <span class="text-2xl font-black tabular-nums tracking-wider text-orange-700 dark:text-orange-300 sm:text-3xl">

                                            {{ str_pad(
                                                (string) $winner->attendee->raffle_number,
                                                4,
                                                '0',
                                                STR_PAD_LEFT
                                            ) }}

                                        </span>

                                    </div>

                                @endforeach

                            </div>

                       @elseif ($prize->status === 'completed' && $prize->allocated_winners == 0)

                            <div class="flex flex-col items-center gap-2 py-8 text-center">

                                <flux:icon.check-circle class="size-8 text-zinc-400" />

                                <p class="font-semibold text-zinc-600 dark:text-zinc-300">
                                    No allocated winners
                                </p>

                            </div>

                        @else

                            <div class="flex flex-col items-center gap-2 py-8 text-center">

                                <flux:icon.clock class="size-8 text-zinc-400" />

                                <p class="font-semibold text-zinc-600 dark:text-zinc-300">
                                    Waiting for raffle draw
                                </p>

                                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                    Winning numbers will appear after the draw.
                                </p>

                            </div>

                        @endif

                    </div>

                </section>

            @empty

                <div class="rounded-2xl border border-zinc-200 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-900">

                    <p class="text-zinc-500 dark:text-zinc-400">
                        No prize items available for this sequence.
                    </p>

                </div>

            @endforelse

        </div>

    @else

        <div class="rounded-2xl border border-zinc-200 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-900">

            <p class="text-zinc-500 dark:text-zinc-400">
                Please select an available sequence.
            </p>

        </div>

    @endif

    {{-- Footer --}}
    <div class="border-t border-zinc-200 py-6 text-center dark:border-zinc-800">

        <p class="text-sm font-semibold uppercase tracking-widest text-zinc-500 dark:text-zinc-400">
            MAMSAR Raffle Management System
        </p>

        <p class="mt-2 text-xs text-zinc-400">
            Congratulations to all our winners.
        </p>

    </div>

</div>
