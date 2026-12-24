<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The header pattern the owner chose; null follows the business type (App\Support\HeaderPattern). */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('header_pattern', 20)->nullable()->after('card_style');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('header_pattern');
        });
    }
};
