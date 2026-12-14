<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_prizes', function (Blueprint $table) {
            $table->timestamp('announced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('raffle_prizes', function (Blueprint $table) {
            $table->dropColumn('announced_at');
        });
    }
};