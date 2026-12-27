<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-194: how a service is sold (`private` = one party per slot, `shared` = seats per person) and the series of a
 * weekly booking. A service that already takes more than one participant keeps `booking_mode` null, so it works as
 * before until the owner chooses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->string('booking_mode', 10)->nullable();
            $table->unsignedSmallInteger('max_people')->nullable();
        });
        DB::table('services')->where(fn ($query) => $query->whereNull('kapasitas')->orWhere('kapasitas', '<=', 1))->update(['booking_mode' => 'private']);

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('series_id', 26)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['series_id']);
            $table->dropColumn('series_id');
        });
        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn(['booking_mode', 'max_people']);
        });
    }
};
