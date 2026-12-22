<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BQ-181 (FR-SUB-015): trials for early access sign-ups and through promo codes of the team. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('early_access_signups', function (Blueprint $table): void {
            $table->timestamp('invited_at')->nullable();
        });

        Schema::create('trial_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedSmallInteger('trial_days');
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('expires_at');
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->foreignId('trial_code_id')->nullable()->constrained('trial_codes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('trial_code_id');
        });
        Schema::dropIfExists('trial_codes');
        Schema::table('early_access_signups', function (Blueprint $table): void {
            $table->dropColumn('invited_at');
        });
    }
};
