<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raffle_reserved_pools', function (Blueprint $table) {
            $table->json('configured_numbers')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('raffle_reserved_pools', function (Blueprint $table) {
            $table->dropColumn('configured_numbers');
        });
    }
};