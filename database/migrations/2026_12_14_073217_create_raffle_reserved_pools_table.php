<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raffle_reserved_pools', function (Blueprint $table) {
            $table->id();

            $table->foreignId('raffle_event_id')
                ->constrained('raffle_events')
                ->cascadeOnDelete();

            $table->string('name');

            $table->json('eligible_rounds')->nullable();

            $table->timestamps();
        });

        Schema::table('raffle_reserved_participants', function (Blueprint $table) {
            $table->foreignId('raffle_reserved_pool_id')
                ->nullable()
                ->constrained('raffle_reserved_pools')
                ->cascadeOnDelete();
        });

        // Preserve existing reserved participants and settings.
        $events = DB::table('raffle_events')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('raffle_reserved_participants')
                    ->whereColumn(
                        'raffle_reserved_participants.raffle_event_id',
                        'raffle_events.id'
                    );
            })
            ->get();

        foreach ($events as $event) {
            $poolId = DB::table('raffle_reserved_pools')
                ->insertGetId([
                    'raffle_event_id' => $event->id,
                    'name' => 'Default Pool',
                    'eligible_rounds' => $event->reserved_eligible_rounds,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('raffle_reserved_participants')
                ->where('raffle_event_id', $event->id)
                ->update([
                    'raffle_reserved_pool_id' => $poolId,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('raffle_reserved_participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'raffle_reserved_pool_id'
            );
        });

        Schema::dropIfExists('raffle_reserved_pools');
    }
};