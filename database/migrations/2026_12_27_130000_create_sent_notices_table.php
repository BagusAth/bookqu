<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-202: one table for "this message was already sent" instead of one per message. The earlier receipts are copied
 * so nothing is sent twice; their tables stay for one release (ADR-0015) and are dropped by BQ-203.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sent_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->string('kind', 40);
            $table->string('reference', 100);
            $table->timestamp('created_at')->nullable();
            $table->unique(['idtenant', 'kind', 'reference']);
        });

        $columns = ['idtenant', 'kind', 'reference', 'created_at'];
        DB::table('sent_notices')->insertUsing($columns, DB::table('booking_quota_notices')
            ->selectRaw("idtenant, 'booking-quota', CONCAT(month, ':', level), created_at"));
        DB::table('sent_notices')->insertUsing($columns, DB::table('subscription_reminders')
            ->selectRaw("idtenant, 'subscription-reminder', CONCAT(subscription_id, ':', period_end_at, ':', days_before), created_at"));
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_notices');
    }
};
