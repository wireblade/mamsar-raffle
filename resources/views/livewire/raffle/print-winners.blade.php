<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
    Round {{ $currentSequence->sequence_number }} - Winners
</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: Arial, sans-serif;
            color: #18181b;
            background: #f4f4f5;
        }

        .document {
            max-width: 210mm;
            margin: 0 auto;
            padding: 24px;
            background: white;
        }

        .toolbar {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            max-width: 210mm;
            margin: 0 auto 16px;
        }

        .button {
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: #ea580c;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .button-secondary {
            background: #52525b;
        }

        .header {
            text-align: center;
            padding-bottom: 16px;
            border-bottom: 2px solid #18181b;
        }

        .company-name {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .event-name {
            margin: 8px 0;
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .report-title {
            margin: 6px 0;
            font-size: 17px;
            font-weight: bold;
        }

        .statistics {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 0;
            font-size: 12px;
            border-bottom: 1px solid #a1a1aa;
        }

        .prize-section {
            margin-top: 18px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .prize-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 10px;
            border: 1px solid #71717a;
            background: #f4f4f5;
        }

        .prize-name {
            font-size: 13px;
            font-weight: bold;
        }

        .winner-count {
            font-size: 11px;
            white-space: nowrap;
        }

        .winner-grid {
            display: grid;
            grid-template-columns: repeat(10, minmax(0, 1fr));
            gap: 4px;
            margin-top: 6px;
        }

        .winner-number {
            padding: 7px 2px;
            border: 1px solid #d4d4d8;
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            font-variant-numeric: tabular-nums;
        }

        .empty-state {
            padding: 40px 10px;
            text-align: center;
            font-size: 14px;
            color: #71717a;
        }

        .footer {
            margin-top: 24px;
            padding-top: 12px;
            border-top: 1px solid #a1a1aa;
            text-align: center;
            font-size: 10px;
            color: #52525b;
        }

        @media screen and (max-width: 600px) {
            body {
                padding: 10px;
            }

            .document {
                padding: 12px;
            }

            .winner-grid {
                grid-template-columns: repeat(5, minmax(0, 1fr));
            }
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .toolbar {
                display: none !important;
            }

            .document {
                width: 100%;
                max-width: none;
                padding: 0;
                margin: 0;
            }

            .prize-header {
                background: white;
            }

            .winner-grid {
                grid-template-columns: repeat(10, minmax(0, 1fr));
            }

            .winner-number {
                color: black;
            }
        }
    </style>
</head>

<body>

    {{-- Print Controls --}}
    <div class="toolbar">

        <button
            type="button"
            class="button button-secondary"
            onclick="window.location.href = @js(route('raffle.winners', ['event' => $event->id, 'sequence' => $currentSequence->sequence_number]))">

            Back to Winners

        </button>

        <button
            type="button"
            class="button"
            onclick="window.print()">

            Print Winners

        </button>

    </div>

    <main class="document">

        {{-- Report Header --}}
        <header class="header">

            <div class="company-name">
                MAMSAR Construction & Industrial Corporation
            </div>

            <div class="event-name">
                {{ $event->name }}
            </div>

            <div class="report-title">
    ROUND {{ str_pad(
        $currentSequence->sequence_number,
        2,
        '0',
        STR_PAD_LEFT
    ) }} — LIST OF WINNERS
</div>

        </header>

        {{-- Report Statistics --}}
        <div class="statistics">

            <span>
                <strong>Total Winners:</strong>
                {{ number_format($totalWinners) }}
            </span>

            <span>
                <strong>Prize Items:</strong>
                {{ $currentSequence->prizes->count() }}
            </span>

            <span>
                <strong>Printed:</strong>
                {{ now()->timezone('Asia/Manila')->format('M d, Y h:i A') }}
            </span>

        </div>

        {{-- Prize Winners --}}
        @forelse ($currentSequence->prizes as $prize)

            <section class="prize-section">

                <div class="prize-header">

                    <div class="prize-name">
                        Item {{ str_pad(
                            $prize->item_number,
                            2,
                            '0',
                            STR_PAD_LEFT
                        ) }} — {{ $prize->name }}
                    </div>

                    <div class="winner-count">
                        {{ $prize->winners->count() }} Winners
                    </div>

                </div>

                <div class="winner-grid">

                    @foreach ($prize->winners as $winner)

                        <div class="winner-number">

                            {{ str_pad(
                                (string) $winner->attendee->raffle_number,
                                4,
                                '0',
                                STR_PAD_LEFT
                            ) }}

                        </div>

                    @endforeach

                </div>

            </section>

        @empty

            <div class="empty-state">
                No announced winners for this round yet.
            </div>

        @endforelse

        {{-- Footer --}}
        <footer class="footer">

            MAMSAR Raffle Management System

            <br>

            This report contains announced winners
            as of the indicated report time.

        </footer>

    </main>

</body>

</html>