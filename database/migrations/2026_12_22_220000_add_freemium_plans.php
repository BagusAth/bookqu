<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** BQ-181 (D-032, ADR-0025): the paid plans Basic+ and Premium. Basic is free and has no row. */
return new class extends Migration
{
    private const PLANS = ['basic-plus' => 149000, 'premium' => 349000];

    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->string('namapaket', 20)->change();
        });

        foreach (self::PLANS as $key => $price) {
            if (! DB::table('plans')->where('namapaket', $key)->exists()) {
                DB::table('plans')->insert([
                    'namapaket' => $key, 'hargabulanan' => $price, 'maxlayanan' => 0, 'maxbooking' => 0, 'isunlimited' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Point 15: the monthly Premium price promised to a former Medium subscriber, and until when.
        Schema::table('tenants', function (Blueprint $table): void {
            $table->decimal('premium_price', 12, 2)->nullable();
            $table->dateTime('premium_price_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['premium_price', 'premium_price_until']);
        });
        // The wider plan name column stays compatible with the previous release; used plans are kept.
        DB::table('plans')->whereIn('namapaket', array_keys(self::PLANS))
            ->whereNotIn('id', DB::table('subscriptions')->select('idplan'))
            ->whereNotIn('id', DB::table('payments')->whereNotNull('idplan')->select('idplan'))
            ->delete();
    }
};
