<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-199: the lists, reports and the minute sweep read by business, state and date, but only `idtenant` had an
 * index. The new indexes start with `idtenant`, so they also serve the foreign key and replace the single ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->index(['idtenant', 'status', 'tanggalbooking', 'jam'], 'bookings_tenant_status_date_idx');
            $table->index(['idtenant', 'tanggalbooking', 'jam'], 'bookings_tenant_date_idx');
            $table->index(['idtenant', 'created_at'], 'bookings_tenant_created_idx');
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['idtenant', 'tipe', 'status', 'created_at'], 'payments_tenant_type_status_created_idx');
            $table->index(['idtenant', 'tipe', 'created_at'], 'payments_tenant_type_created_idx');
            $table->index(['tipe', 'status', 'created_at'], 'payments_type_status_created_idx');
            $table->index(['status', 'expired_at'], 'payments_status_expired_idx');
            $table->index('external_id');
        });
        Schema::table('schedules', function (Blueprint $table): void {
            $table->index(['idtenant', 'tanggal', 'jam_mulai'], 'schedules_tenant_date_idx');
        });

        foreach (['bookings', 'payments'] as $name) {
            if (Schema::hasIndex($name, $name.'_idtenant_foreign')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropIndex($name.'_idtenant_foreign'));
            }
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'payments'] as $name) {
            if (! Schema::hasIndex($name, $name.'_idtenant_foreign')) {
                Schema::table($name, fn (Blueprint $table) => $table->index('idtenant', $name.'_idtenant_foreign'));
            }
        }

        Schema::table('schedules', fn (Blueprint $table) => $table->dropIndex('schedules_tenant_date_idx'));
        Schema::table('payments', function (Blueprint $table): void {
            foreach (['payments_tenant_type_status_created_idx', 'payments_tenant_type_created_idx', 'payments_type_status_created_idx', 'payments_status_expired_idx', 'payments_external_id_index'] as $index) {
                $table->dropIndex($index);
            }
        });
        Schema::table('bookings', function (Blueprint $table): void {
            foreach (['bookings_tenant_status_date_idx', 'bookings_tenant_date_idx', 'bookings_tenant_created_idx'] as $index) {
                $table->dropIndex($index);
            }
        });
    }
};
