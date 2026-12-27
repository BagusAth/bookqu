<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-200: a service has one slot per date and start time, and a booking one review. Stops before changing anything
 * when duplicates are left; `php artisan data:find-duplicates` lists them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $slots = DB::table('schedules')->select('idlayanan')->groupBy('idlayanan', 'tanggal', 'jam_mulai')->havingRaw('COUNT(*) > 1')->exists();
        $reviews = DB::table('reviews')->select('idbooking')->groupBy('idbooking')->havingRaw('COUNT(*) > 1')->exists();
        if ($slots || $reviews) {
            throw new RuntimeException('Masih ada slot atau ulasan ganda. Jalankan: php artisan data:find-duplicates');
        }

        // Both start with the column of a foreign key, so they replace its single index.
        Schema::table('schedules', fn (Blueprint $table) => $table->unique(['idlayanan', 'tanggal', 'jam_mulai'], 'schedules_service_start_unique'));
        Schema::table('reviews', fn (Blueprint $table) => $table->unique('idbooking'));
        foreach (['schedules' => 'schedules_idlayanan_foreign', 'reviews' => 'reviews_idbooking_foreign'] as $name => $index) {
            if (Schema::hasIndex($name, $index)) {
                Schema::table($name, fn (Blueprint $table) => $table->dropIndex($index));
            }
        }
    }

    public function down(): void
    {
        foreach (['schedules' => ['idlayanan', 'schedules_idlayanan_foreign'], 'reviews' => ['idbooking', 'reviews_idbooking_foreign']] as $name => [$column, $index]) {
            if (! Schema::hasIndex($name, $index)) {
                Schema::table($name, fn (Blueprint $table) => $table->index($column, $index));
            }
        }
        Schema::table('schedules', fn (Blueprint $table) => $table->dropUnique('schedules_service_start_unique'));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropUnique(['idbooking']));
    }
};
