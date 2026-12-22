<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BQ-181 (D-032 point 16): one receipt per business, month and level, so each quota message is sent once. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_quota_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->char('month', 7);
            $table->string('level', 10);
            $table->timestamp('created_at')->nullable();
            $table->unique(['idtenant', 'month', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_quota_notices');
    }
};
