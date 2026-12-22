<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookable staff (BQ-181 part 5, D-032 points 9 and 13): the people customers can book, the services they do
 * and the staff member of each booking. The index on (`active_idstaff`, `idschedule`) is the database guard
 * against booking one person twice on a slot; overlaps across services are refused under the tenant lock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            // ISO weekday => {start, end}; null follows every open slot.
            $table->json('working_hours')->nullable();
            $table->timestamps();

            $table->index(['idtenant', 'is_active', 'position']);
        });

        Schema::create('service_staff', function (Blueprint $table): void {
            $table->foreignId('idservice')->constrained('services')->cascadeOnDelete();
            $table->foreignId('idstaff')->constrained('staff')->cascadeOnDelete();

            $table->primary(['idservice', 'idstaff']);
            $table->index('idstaff');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('idstaff')->nullable()->constrained('staff')->nullOnDelete();
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->unsignedBigInteger('active_idstaff')->nullable()
                ->virtualAs("CASE WHEN status IN ('pending', 'paid', 'completed', 'no_show') THEN idstaff ELSE NULL END");
            $table->unique(['active_idstaff', 'idschedule'], 'bookings_active_staff_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropUnique('bookings_active_staff_slot_unique');
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('active_idstaff');
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('idstaff');
        });
        Schema::dropIfExists('service_staff');
        Schema::dropIfExists('staff');
    }
};
