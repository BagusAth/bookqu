<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-181 (D-032 points 8 and 18, ADR-0025 decisions 6 and 7): the fees frozen when a booking payment is credited to
 * the owner's balance, and the fees given back with a refund. Payments credited before keep fee 0; their
 * `net_amount` stays null and means the full amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->integer('provider_fee')->default(0);
            $table->integer('platform_fee')->default(0);
            $table->decimal('net_amount', 12, 2)->nullable();
        });

        Schema::table('refunds', function (Blueprint $table): void {
            $table->integer('fees_returned')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropColumn('fees_returned');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['provider_fee', 'platform_fee', 'net_amount']);
        });
    }
};
