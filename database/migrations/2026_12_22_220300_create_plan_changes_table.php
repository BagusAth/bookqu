<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BQ-181 (FR-SUB-016): the announced move of Small, Medium and Pro subscribers, once per business. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->string('from_plan', 20);
            $table->string('to_plan', 20);
            $table->dateTime('effective_at');
            $table->dateTime('applied_at')->nullable();
            $table->timestamps();
            $table->index(['applied_at', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_changes');
    }
};
