<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->boolean('voice_enabled')->default(false);
            $table->string('voice_mode')->default('smart');
            $table->decimal('voice_rate', 3, 1)->default(1.2);
            $table->decimal('voice_volume', 3, 2)->default(1.00);
            $table->string('voice_uri')->nullable();

            $table->string('voice_command')->nullable();
            $table->unsignedBigInteger('voice_command_version')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('raffle_events', function (Blueprint $table) {
            $table->dropColumn([
                'voice_enabled',
                'voice_mode',
                'voice_rate',
                'voice_volume',
                'voice_uri',
                'voice_command',
                'voice_command_version',
            ]);
        });
    }
};