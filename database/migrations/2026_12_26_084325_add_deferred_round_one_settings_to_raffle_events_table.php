<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->boolean('deferred_round_one_enabled')
                ->default(false);

            $table->string('deferred_round_one_start', 50)
                ->nullable();

            $table->string('deferred_round_one_end', 50)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->dropColumn([
                'deferred_round_one_enabled',
                'deferred_round_one_start',
                'deferred_round_one_end',
            ]);
        });
    }
};
