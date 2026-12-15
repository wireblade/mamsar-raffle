<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->json('reserved_eligible_rounds')->nullable();
        });

        Schema::create('raffle_reserved_participants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('raffle_event_id')
                ->constrained('raffle_events')
                ->cascadeOnDelete();

            $table->foreignId('raffle_attendee_id')
                ->constrained('raffle_attendees')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique([
                'raffle_event_id',
                'raffle_attendee_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raffle_reserved_participants');

        Schema::table('raffle_events', function (Blueprint $table) {
            $table->dropColumn('reserved_eligible_rounds');
        });
    }
};