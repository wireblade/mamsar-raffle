<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_reserved_participants', function (Blueprint $table) {

            $table->foreignId('assigned_prize_id')
                ->nullable()
                ->constrained('raffle_prizes')
                ->nullOnDelete();

            $table->timestamp('assigned_at')
                ->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('raffle_reserved_participants', function (Blueprint $table) {

            $table->dropConstrainedForeignId('assigned_prize_id');

            $table->dropColumn('assigned_at');

        });
    }
};