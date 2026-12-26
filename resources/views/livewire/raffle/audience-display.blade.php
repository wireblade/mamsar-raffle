<div
    wire:poll.1s="checkForNewDraw"
    wire:ignore.self
    x-data="{
        currentPrizeId: @js($currentPrize?->id),
        lastAnimatedPrizeId: @js($currentPrize?->id),
        prizeName: @js($currentPrize?->name ?: 'Waiting for Draw'),
        sequenceNumber: @js($currentPrize?->sequence?->sequence_number),
        itemNumber: @js($currentPrize?->item_number),
        upcomingPrize: @js($upcomingPrize ? [
    'name' => $upcomingPrize->name ?: 'Unnamed Prize',
    'round' => $upcomingPrize->sequence->sequence_number,
    'item' => $upcomingPrize->item_number,
    'totalItems' => $upcomingPrize->sequence->item_limit,
    'winners' => $upcomingPrize->allocated_winners,
] : null),
        displayedWinners: @js($currentPrize?->winners->pluck('attendee.raffle_number')->values()->all() ?? []),
        spinningNumber: @js($currentPrize?->winners->last()?->attendee?->raffle_number ?? '--------'),
        animating: false,
        falling: false,
        fallingNumber: '',
        fallingStyle: {},
        pendingDraws: [],
        expectedWinners: @js($currentPrize?->winners->count() ?? 0),
        screenWidth: window.innerWidth,
screenHeight: window.innerHeight,

isFullscreen: !!document.fullscreenElement,
voiceEnabled: false,

voiceSupported: 'speechSynthesis' in window,
voiceMode: 'smart',
voiceRate: 1.2,
voiceVolume: 1,
selectedVoice: '',
availableVoices: [],
voiceStatus: '',
audioActivated: false,
lastVoiceCommandVersion: @js($event->voice_command_version),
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
},

        init() {
    const updateSize = () => {
        this.screenWidth = window.innerWidth;
        this.screenHeight = window.innerHeight;
    };

    window.addEventListener('resize', updateSize);
    this.resizeHandler = updateSize;

    // Initialize voice announcer.
    if (this.voiceSupported) {
        this.loadVoices();

        this.voicesChangedHandler = () => {
            this.loadVoices();
        };

        window.speechSynthesis.addEventListener(
            'voiceschanged',
            this.voicesChangedHandler
        );
    }
},

        destroy() {
    window.removeEventListener('resize', this.resizeHandler);

    if (this.voiceSupported) {
        this.stopVoice();

        if (this.voicesChangedHandler) {
            window.speechSynthesis.removeEventListener(
                'voiceschanged',
                this.voicesChangedHandler
            );
        }
    }
},

syncVoiceSettings(settings) {
    if (!this.voiceSupported || !settings) return;

    const wasEnabled = this.voiceEnabled;

    this.voiceEnabled = Boolean(settings.enabled);
    this.voiceMode = settings.mode || 'smart';
    this.voiceRate = Number(settings.rate ?? 1.2);
    this.voiceVolume = Number(settings.volume ?? 1);

    if (settings.voiceUri) {
        this.selectedVoice = settings.voiceUri;
    }

    if (wasEnabled && !this.voiceEnabled) {
        this.stopVoice();
        this.voiceStatus = 'Disabled';
    }

    const commandVersion = Number(settings.commandVersion);

    if (commandVersion > this.lastVoiceCommandVersion) {
        this.lastVoiceCommandVersion = commandVersion;

        if (settings.command === 'stop') {
            this.stopVoice();
        }

        if (settings.command === 'test' && this.audioActivated) {
            this.testVoice();
        }
    }
},

activateAudio() {
    if (!this.voiceSupported) return;

    this.loadVoices();

    const speech = new SpeechSynthesisUtterance(
        'Audience audio activated.'
    );

    const voice = window.speechSynthesis.getVoices()
        .find(voice => voice.voiceURI === this.selectedVoice);

    if (voice) {
        speech.voice = voice;
    }

    speech.lang = voice?.lang || 'en-US';
    speech.rate = this.voiceRate;
    speech.volume = 0;

    speech.onstart = () => {
        this.audioActivated = true;
        this.voiceStatus = 'Ready';
    };

    speech.onerror = () => {
        this.audioActivated = false;
        this.voiceStatus = 'Audio activation failed';
    };

    window.speechSynthesis.speak(speech);
},

        loadVoices() {
    if (!this.voiceSupported) return;

    this.availableVoices = window.speechSynthesis
        .getVoices()
        .filter(voice => voice.lang.startsWith('en'))
        .map(voice => ({
            name: voice.name,
            uri: voice.voiceURI,
            lang: voice.lang,
            local: voice.localService
        }));

   if (!this.selectedVoice && this.availableVoices.length) {
    const preferred = this.availableVoices.find(
        voice => voice.local &&
            /zira|jenny|aria|samantha|female/i.test(voice.name)
    ) || this.availableVoices.find(
        voice => /zira|jenny|aria|samantha|female/i.test(voice.name)
    ) || this.availableVoices.find(
        voice => voice.local && voice.lang === 'en-US'
    ) || this.availableVoices[0];

    this.selectedVoice = preferred.uri;
}
},

speak(text, force = false) {
    if (!this.voiceSupported || !this.audioActivated) return;

    if (!this.voiceEnabled && !force) return;
    try {
        const speech = new SpeechSynthesisUtterance(
            String(text)
        );

        const voice = window.speechSynthesis
            .getVoices()
            .find(voice => voice.voiceURI === this.selectedVoice);

        if (voice) {
            speech.voice = voice;
        }

        speech.lang = voice?.lang || 'en-US';
        speech.rate = Number(this.voiceRate);
        speech.volume = Number(this.voiceVolume);
        speech.pitch = 1;

        speech.onstart = () => {
            this.voiceStatus = 'Announcing...';
        };

        speech.onend = () => {
            this.voiceStatus = window.speechSynthesis.pending
                ? 'Announcing...'
                : 'Ready';
        };

        speech.onerror = (event) => {
            this.voiceStatus = 'Ready';
            console.warn('Voice announcement:', event.error);
        };

        window.speechSynthesis.speak(speech);

    } catch (error) {
        console.error('Voice announcer error:', error);
    }
},

stopVoice() {
    if (!this.voiceSupported) return;

    window.speechSynthesis.cancel();
    this.voiceStatus = 'Ready';
},


formatSpokenNumber(number) {
    const value = String(number).trim();

    if (!/^\d+$/.test(value)) return value;

    const n = Number(value);

    if (!Number.isSafeInteger(n) || n > 999999999) {
        return value;
    }

    const ones = [
        'zero', 'one', 'two', 'three', 'four',
        'five', 'six', 'seven', 'eight', 'nine',
        'ten', 'eleven', 'twelve', 'thirteen',
        'fourteen', 'fifteen', 'sixteen',
        'seventeen', 'eighteen', 'nineteen'
    ];

    const tens = [
        '', '', 'twenty', 'thirty', 'forty',
        'fifty', 'sixty', 'seventy',
        'eighty', 'ninety'
    ];

    const toWords = (num) => {
        if (num < 20) {
            return ones[num];
        }

        if (num < 100) {
            return tens[Math.floor(num / 10)] +
                (num % 10 ? '-' + toWords(num % 10) : '');
        }

        if (num < 1000) {
            return toWords(Math.floor(num / 100)) +
                ' hundred' +
                (num % 100 ? ' ' + toWords(num % 100) : '');
        }

        if (num < 1000000) {
            return toWords(Math.floor(num / 1000)) +
                ' thousand' +
                (num % 1000 ? ' ' + toWords(num % 1000) : '');
        }

        return toWords(Math.floor(num / 1000000)) +
            ' million' +
            (num % 1000000 ? ' ' + toWords(num % 1000000) : '');
    };

    return toWords(n);
},

testVoice() {
    if (!this.voiceSupported || !this.audioActivated) return;

    this.stopVoice();

    this.speak(
        'Welcome to the Mamsar year end raffle celebration. ' +
        'Our lucky winning raffle number is ' +
        this.formatSpokenNumber('0256') +
        '. Congratulations!',
        true
    );
},

announcePrize(draw) {
    if (!this.voiceEnabled) return;

    this.stopVoice();

    const count = draw.numbers.length;
    const winnerText = count === 1 ? 'winner' : 'winners';

    this.speak(
        `Our current prize is ${draw.prizeName}. ` +
        `We have ${count} lucky ${winnerText}.`
    );
},

announceWinner(number) {
    if (!this.voiceEnabled) return;

    const shouldAnnounce =
        this.voiceMode === 'full' ||
        (this.voiceMode === 'smart' && this.expectedWinners <= 10);

    if (!shouldAnnounce) return;

    this.speak(
        this.formatSpokenNumber(number) + '.'
    );
},

announceCongratulations() {
    if (!this.voiceEnabled) return;

    const winnerText = this.expectedWinners === 1
        ? 'winner'
        : 'winners';

    this.speak(
        `Congratulations to our lucky ${winnerText}!`
    );

    if (this.upcomingPrize) {
        const count = this.upcomingPrize.winners;
        const nextWinnerText = count === 1
            ? 'winner'
            : 'winners';

        this.speak(
            `Up next, ${this.upcomingPrize.name}, ` +
            `with ${count} lucky ${nextWinnerText}. ` +
            `Good luck, everyone!`
        );
    } else {
        this.speak(
            'That concludes our raffle draw. ' +
            'Congratulations to all our lucky winners, ' +
            'and thank you everyone for participating!'
        );
    }
},

        sleep(ms) {
            return new Promise(resolve => setTimeout(resolve, ms));
        },

        get columns() {
            const count = Math.max(this.expectedWinners, this.displayedWinners.length);
            const narrow = this.screenWidth < 750;
            if (count > 36) return narrow ? 5 : 10;
            if (count > 20) return narrow ? 4 : 8;
            if (count > 10) return narrow ? 3 : 6;
            if (count > 4) return narrow ? 2 : 5;
            return narrow ? 2 : 4;
        },

        get rows() {
            return Math.max(1, Math.ceil(Math.max(this.expectedWinners, this.displayedWinners.length, 1) / this.columns));
        },

        receiveDraw(detail) {
            const prizeId = Number(detail.prizeId);
            if (!prizeId || prizeId === this.lastAnimatedPrizeId || this.pendingDraws.some(d => d.prizeId === prizeId)) return;

            const draw = {
                prizeId,
                numbers: Array.isArray(detail.numbers) ? detail.numbers.map(String) : [],
                prizeName: detail.prizeName || 'Waiting for Draw',
                sequenceNumber: detail.sequenceNumber,
                itemNumber: detail.itemNumber
            };

            if (this.animating) {
                this.pendingDraws.push(draw);
                return;
            }
            this.startDrawAnimation(draw);
        },

        async startDrawAnimation(draw) {
    this.currentPrizeId = draw.prizeId;
    this.lastAnimatedPrizeId = draw.prizeId;
    this.prizeName = draw.prizeName;
    this.sequenceNumber = draw.sequenceNumber;
    this.itemNumber = draw.itemNumber;
    this.expectedWinners = draw.numbers.length;

    // Announce the current prize.
    this.announcePrize(draw);

    await this.animateWinners(draw.numbers);
},

        async dropWinner(number) {
            const source = this.$refs.spinner;
            const target = this.$refs.winnerGrid;
            if (!source || !target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.displayedWinners.push(number);
                return;
            }

            const start = source.getBoundingClientRect();
            const end = target.getBoundingClientRect();
            this.fallingNumber = number;
            this.fallingStyle = {
                position: 'fixed',
                left: `${start.left}px`,
                top: `${start.top}px`,
                width: `${start.width}px`,
                zIndex: 9999,
                pointerEvents: 'none',
                opacity: 1
            };
            this.falling = true;
            await this.$nextTick();
            await this.sleep(30);
            this.fallingStyle = {
                ...this.fallingStyle,
                left: `${end.left + (end.width - start.width) / 2}px`,
                top: `${end.top + Math.min(end.height / 3, 60)}px`,
                transform: 'scale(0.65)',
                opacity: 0.45
            };
            await this.sleep(300);
            this.displayedWinners.push(number);
            await this.$nextTick();
            this.falling = false;
            this.fallingNumber = '';
        },

        async animateWinners(numbers) {
    if (this.animating) return;

    this.animating = true;
    this.displayedWinners = [];
    this.spinningNumber = '--------';
    this.falling = false;
    this.fallingNumber = '';

    // Continuously shuffle the main number.
    const shuffleInterval = setInterval(() => {
        this.spinningNumber =
            numbers[Math.floor(Math.random() * numbers.length)]
            ?? '--------';
    }, 40);

    try {
        await this.$nextTick();

    
        // Reveal winners using the falling animation.
for (const winner of numbers) {
    await this.dropWinner(winner);

    // Announce the revealed winning number.
    this.announceWinner(winner);

    await this.sleep(40);
}

    } finally {
        // Stop shuffling after all winners have landed.
        clearInterval(shuffleInterval);

        this.spinningNumber = numbers.at(-1) ?? '--------';
    }

    // Announce congratulations.
this.announceCongratulations();

    // Record the announcement.
    try {
        await this.$wire.markPrizeAsAnnounced(this.currentPrizeId);
    } catch (error) {
        console.error('Failed to record prize announcement:', error);
    }

    this.animating = false;

    // Process the next queued draw.
    const next = this.pendingDraws.shift();

    if (next && next.prizeId !== this.currentPrizeId) {
        await this.startDrawAnimation(next);
    }
}
    }"
    x-on:audience-draw-detected.window="receiveDraw($event.detail)"
    x-on:audience-upcoming-prize.window="upcomingPrize = $event.detail.prize"
    x-on:audience-voice-settings.window="syncVoiceSettings($event.detail.settings)"
    x-on:fullscreenchange.document="isFullscreen = !!document.fullscreenElement"
    class="raffle-audience bg-slate-950 text-white"
>
    <div wire:ignore class="raffle-stage mx-auto w-full max-w-[1920px]">
        {{-- Compact event header --}}
        <header class="raffle-header flex min-w-0 items-center justify-between gap-4 border-b border-slate-700/60">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-orange-400 sm:text-xs">MAMSAR RAFFLE EVENT</p>
                <h1 class="truncate text-lg font-black tracking-tight sm:text-2xl xl:text-3xl">{{ $event->name }}</h1>
            </div>
            <div class="flex shrink-0 items-center gap-3">

    {{-- Live Draw Badge --}}
    <div class="flex items-center gap-2 rounded-full border border-orange-500/25 bg-orange-500/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-orange-300 sm:text-xs">

        <span class="size-2 rounded-full bg-orange-400"></span>

        Live Draw

    </div>

    {{-- Activate Audience Audio --}}
<button
    type="button"
    x-show="voiceSupported && !audioActivated"
    x-cloak
    @click="activateAudio()"
    title="Activate Audience Audio"
    class="inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg border border-orange-500/30 bg-orange-500/10 px-3 text-xs font-bold text-orange-400 transition hover:bg-orange-500/20"
>
    <flux:icon.speaker-wave class="size-5" />

    <span>Activate Audio</span>
</button>

    {{-- Fullscreen Button --}}
    <button
        type="button"
        @click="toggleFullscreen()"
        :class="isFullscreen
            ? 'opacity-0 hover:opacity-100 focus:opacity-100'
            : 'opacity-100'"
        :title="isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'"
        :aria-label="isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'"
        class="inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-slate-700 bg-slate-800 text-slate-300 transition-all hover:border-orange-500/50 hover:bg-slate-700 hover:text-orange-400">

        <span x-show="!isFullscreen">
            <flux:icon.arrows-pointing-out class="size-5" />
        </span>

        <span x-show="isFullscreen" x-cloak>
            <flux:icon.arrows-pointing-in class="size-5" />
        </span>

    </button>

</div>
            
        </header>

        {{-- Prize and number: intentionally compact to leave room for winners --}}
        <section class="raffle-prize relative min-h-0 overflow-hidden rounded-2xl border border-orange-500/25 bg-slate-900/95">
            <div class="pointer-events-none absolute -right-20 -top-24 h-48 w-48 rounded-full bg-orange-500/10 blur-3xl"></div>
            <div class="relative flex h-full min-h-0 flex-col items-center justify-center gap-2 px-3 py-2 text-center sm:px-6">
                <div class="flex flex-wrap items-center justify-center gap-2 text-[10px] font-bold uppercase tracking-wider sm:text-xs">
                    <span class="rounded-full border border-orange-500/30 bg-orange-500/10 px-3 py-1 text-orange-300"
                          x-text="sequenceNumber ? `Round ${sequenceNumber}` : 'Awaiting Draw'"</span>
                    <span x-show="itemNumber" x-cloak
                          class="rounded-full border border-slate-600 bg-slate-800 px-3 py-1 text-slate-300"
                          x-text="`Prize ${itemNumber}`"></span>
                </div>

                <h2 class="raffle-prize-name max-w-full font-black leading-tight text-white" x-text="prizeName"></h2>

                <div class="raffle-number-panel flex w-full max-w-4xl min-h-0 flex-col items-center justify-center rounded-xl border border-orange-500/30 bg-slate-950/90 px-3 py-2">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400 sm:text-xs">Winning Raffle Number</p>
                    <div x-ref="spinner" x-text="spinningNumber"
                         :class="animating && !falling ? 'raffle-number-spinning' : ''"
                         class="raffle-main-number max-w-full font-black leading-none tracking-wider text-orange-400"></div>
                    <p class="mt-1 text-[10px] font-semibold uppercase tracking-widest text-slate-400 sm:text-xs"
                       x-text="animating ? 'Drawing Winners...' : 'Ready for Next Draw'"></p>
                </div>
            </div>
        </section>

        {{-- Floating winning number: stays outside clipping containers --}}
        <template x-teleport="body">
            <div x-show="falling" x-cloak :style="fallingStyle" x-text="fallingNumber"
                 class="raffle-floating-winner rounded-xl border border-orange-400 bg-orange-100 px-4 py-3 text-center text-2xl font-black text-orange-900 shadow-2xl"></div>
        </template>

        {{-- Winner board: takes remaining screen height --}}
        <section class="raffle-results flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-700/70 bg-slate-900/95">
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-700/60 px-3 py-2 sm:px-5">
                <div class="min-w-0">
                    <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-orange-400 sm:text-[10px]">Official Raffle Results</p>
                    <h3 class="truncate text-base font-black sm:text-xl">Winning Numbers</h3>
                </div>
                <div class="shrink-0 rounded-xl border border-orange-500/20 bg-orange-500/10 px-3 py-1.5 text-center">
                    <p class="text-[9px] uppercase tracking-wider text-slate-400">Winners</p>
                    <p class="text-lg font-black leading-none text-orange-400 sm:text-xl" x-text="displayedWinners.length"></p>
                </div>
            </div>

            <div class="relative min-h-0 flex-1 p-2 sm:p-3">
                <div x-ref="winnerGrid"
                     :style="`grid-template-columns: repeat(${columns}, minmax(0, 1fr)); grid-template-rows: repeat(${rows}, minmax(0, 1fr));`"
                     class="raffle-winner-grid grid h-full min-h-0 w-full gap-1.5 sm:gap-2">
                    <template x-for="(number, index) in displayedWinners" :key="`${currentPrizeId}-${index}`">
                        <div class="raffle-winner-land flex min-h-0 min-w-0 items-center justify-center overflow-hidden rounded-lg border border-orange-500/25 bg-slate-950 px-1 text-center shadow-md">
                            <span x-text="number" class="raffle-grid-number block max-w-full truncate font-black leading-none tracking-wide text-orange-300"></span>
                        </div>
                    </template>
                </div>

                <div x-show="displayedWinners.length === 0 && !animating" x-cloak
                     class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-2 text-center">
                    <p class="text-lg font-bold text-slate-300">Waiting for Winning Numbers</p>
                    <p class="text-xs text-slate-500">Winners will appear automatically</p>
                </div>
            </div>
        </section>

        <footer class="raffle-footer flex min-w-0 flex-col gap-1">

    {{-- Upcoming Prize --}}
    <div
        x-show="!animating && upcomingPrize !== null"
        x-cloak
        class="flex min-w-0 items-center gap-3 rounded-xl border border-orange-500/30 bg-orange-500/5 px-3 py-2 sm:gap-4 sm:px-5"
    >
        {{-- Gift Icon --}}
        <div class="flex shrink-0 items-center justify-center rounded-xl border border-orange-500/20 bg-orange-500/10 p-2.5 text-orange-400 sm:p-3">
            <flux:icon.gift class="size-6 sm:size-8" />
        </div>

        {{-- Upcoming Prize Information --}}
        <div class="min-w-0 flex-1">
            <p
                class="text-[9px] font-bold uppercase tracking-widest text-orange-400 sm:text-xs"
                x-text="upcomingPrize
                    ? `Up Next · Round ${upcomingPrize.round} · Prize ${upcomingPrize.item} of ${upcomingPrize.totalItems}`
                    : ''"
            ></p>

            <h3
                class="raffle-upcoming-name truncate font-black leading-tight text-white"
                x-text="upcomingPrize?.name ?? ''"
            ></h3>
        </div>

        {{-- Number of Lucky Winners --}}
        <div class="shrink-0 border-l border-orange-500/20 pl-3 text-center sm:pl-5">
            <p
                class="raffle-upcoming-count font-black leading-none text-orange-400"
                x-text="upcomingPrize?.winners ?? 0"
            ></p>

            <p class="mt-1 text-[9px] font-bold uppercase tracking-wider text-slate-400 sm:text-xs">
                Lucky Winners
            </p>
        </div>
    </div>

    {{-- Raffle Completed --}}
    <div
        x-show="!animating && upcomingPrize === null && currentPrizeId !== null"
        x-cloak
        class="rounded-xl border border-emerald-500/25 bg-emerald-500/5 px-4 py-3 text-center"
    >
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-400">
            Raffle Completed
        </p>

        <p class="text-lg font-black text-white sm:text-xl">
            Congratulations to All Our Lucky Winners!
        </p>
    </div>

    {{-- Footer Branding --}}
    <div class="text-center text-[10px] text-slate-500 sm:text-xs">
        MAMSAR Raffle Management System
    </div>

</footer>
    </div>
</div>

<style>
    [x-cloak] { display: none !important; }

    /* The stage fits the browser viewport, not a presumed LED pixel resolution. */
    .raffle-audience {
        height: 100vh;
        height: 100dvh;
        overflow: hidden;
        padding: clamp(6px, 1.1vh, 14px) clamp(8px, 1.3vw, 24px);
    }
    .raffle-stage {
        display: grid;
        grid-template-rows: auto minmax(0, 32fr) minmax(0, 68fr) auto;
        gap: clamp(5px, 0.9vh, 12px);
        height: 100%;
        min-height: 0;
    }
    .raffle-header { padding: 0 2px clamp(5px, 0.7vh, 10px); }
    .raffle-footer { min-height: 12px; }
    .raffle-upcoming-name {
    font-size: clamp(14px, min(2.2vw, 3vh), 32px);
}

.raffle-upcoming-count {
    font-size: clamp(20px, min(3vw, 4vh), 42px);
}
    .raffle-prize-name { font-size: clamp(17px, min(2.8vw, 3.7vh), 42px); }
    .raffle-number-panel { flex: 1; max-height: 65%; }
    .raffle-main-number { font-size: clamp(28px, min(5.5vw, 8vh), 90px); }
    .raffle-grid-number { font-size: clamp(10px, min(1.65vw, 2.7vh), 27px); }

    .raffle-floating-winner {
        transition: left 300ms cubic-bezier(0.35, 0, 0.75, 0.75),
                    top 300ms cubic-bezier(0.35, 0, 0.75, 0.75),
                    transform 300ms ease-in, opacity 300ms ease-in;
    }
    @keyframes raffleWinnerLand {
        0% { opacity: 0; transform: translateY(-18px) scale(1.1); }
        60% { opacity: 1; transform: translateY(3px) scale(0.96); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .raffle-winner-land { animation: raffleWinnerLand 250ms ease-out both; }
    @keyframes raffleNumberSpin {
        0%, 100% { transform: translateY(-3px) scale(0.98); opacity: 0.7; }
        50% { transform: translateY(3px) scale(1.03); opacity: 1; }
    }
    .raffle-number-spinning { animation: raffleNumberSpin 150ms ease-in-out infinite; }

    /* Very short browser windows: give the grid even more space. */
    @media (max-height: 650px) {
        .raffle-stage { grid-template-rows: auto minmax(0, 27fr) minmax(0, 73fr) auto; }
        .raffle-prize-name { font-size: clamp(14px, 3vh, 26px); }
        .raffle-main-number { font-size: clamp(24px, 6vh, 55px); }
    }
    @media (prefers-reduced-motion: reduce) {
        .raffle-floating-winner { transition: none; }
        .raffle-winner-land, .raffle-number-spinning { animation: none; }
    }
</style>
