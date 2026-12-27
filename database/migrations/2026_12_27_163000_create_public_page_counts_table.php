<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visits to BookQu's own public pages, as totals per day only. Nothing in a row points to a person. No tenant column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_page_counts', function (Blueprint $table): void {
            $table->id();
            $table->date('day');
            $table->string('event', 32);
            $table->string('source', 32);
            $table->unsignedInteger('total')->default(0);
            $table->unique(['day', 'event', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_page_counts');
    }
};
