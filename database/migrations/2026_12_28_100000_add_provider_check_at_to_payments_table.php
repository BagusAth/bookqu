<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** When the provider is asked again about a payment it has not answered for (BQ-211, ADR-0027). */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->timestamp('provider_check_at')->nullable()->after('expired_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['provider_check_at']);
            $table->dropColumn('provider_check_at');
        });
    }
};
