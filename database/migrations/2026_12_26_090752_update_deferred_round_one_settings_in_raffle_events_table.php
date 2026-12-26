
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->dropColumn([
                'deferred_round_one_start',
                'deferred_round_one_end',
            ]);

            $table->json('deferred_round_one_numbers')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->dropColumn('deferred_round_one_numbers');

            $table->string('deferred_round_one_start', 50)
                ->nullable();

            $table->string('deferred_round_one_end', 50)
                ->nullable();
        });
    }
};
