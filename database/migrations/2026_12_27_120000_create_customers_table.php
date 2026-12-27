<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-201 (ADR-0026): customers get rows of their own, filled from the existing bookings and notes, and
 * `bookings.idpayment` becomes the only link between a payment and its bookings. `customer_notes` and
 * `payments.idbooking` stay for one release so the previous code still works after a rollback.
 */
return new class extends Migration
{
    /** The identity rule of App\Domain\Customer\CustomerIdentity on the day of this migration. */
    private const IDENTITY = "LOWER(TRIM(COALESCE(NULLIF(TRIM(bookings.email), ''), NULLIF(TRIM(bookings.nomorhp), ''), CONCAT('guest-', bookings.id))))";

    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->string('identity', 190);
            $table->string('name', 150);
            $table->string('email', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['idtenant', 'identity']);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('idcustomer')->nullable()->constrained('customers')->nullOnDelete();
            // Holds every column the customer list and spending need, so they never open the booking rows.
            $table->index(['idtenant', 'idcustomer', 'tanggalbooking', 'status', 'created_at', 'idpayment'], 'bookings_tenant_customer_idx');
        });

        $identities = DB::table('bookings')->select(['id', 'idtenant', 'created_at'])->selectRaw(self::IDENTITY.' AS identity');
        $latest = DB::query()->fromSub($identities, 'identities')->select(['idtenant', 'identity'])
            ->selectRaw('MAX(id) AS last_id, MIN(created_at) AS first_seen')->groupBy('idtenant', 'identity');
        DB::table('customers')->insertUsing(
            ['idtenant', 'identity', 'name', 'email', 'phone', 'notes', 'created_at', 'updated_at'],
            DB::table('bookings')->joinSub($latest, 'latest', 'latest.last_id', '=', 'bookings.id')
                ->leftJoin('customer_notes', fn ($join) => $join->on('customer_notes.idtenant', '=', 'latest.idtenant')->on('customer_notes.customer_identifier', '=', 'latest.identity'))
                ->select(['bookings.idtenant', 'latest.identity', 'bookings.namapelanggan', 'bookings.email', 'bookings.nomorhp', 'customer_notes.notes', 'latest.first_seen', 'bookings.updated_at']),
        );
        // Notes whose bookings are gone are kept too; the list shows only customers with bookings.
        DB::table('customers')->insertUsing(
            ['idtenant', 'identity', 'name', 'notes', 'created_at', 'updated_at'],
            DB::table('customer_notes')->whereNotExists(fn ($known) => $known->selectRaw('1')->from('customers as known')
                ->whereColumn('known.idtenant', 'customer_notes.idtenant')->whereColumn('known.identity', 'customer_notes.customer_identifier'))
                ->select(['idtenant', 'customer_identifier', 'customer_identifier as name', 'notes', 'created_at', 'updated_at']),
        );
        DB::statement('UPDATE bookings SET idcustomer = (SELECT customers.id FROM customers WHERE customers.idtenant = bookings.idtenant AND customers.identity = '.self::IDENTITY.')');

        // A payment that only named its booking itself gets the link every other payment already has.
        DB::statement("UPDATE bookings SET idpayment = (SELECT MIN(payments.id) FROM payments WHERE payments.idbooking = bookings.id AND payments.idtenant = bookings.idtenant AND payments.tipe = 'booking')
            WHERE idpayment IS NULL AND id IN (SELECT idbooking FROM payments WHERE idbooking IS NOT NULL AND tipe = 'booking')");
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['idcustomer']);
            $table->dropIndex('bookings_tenant_customer_idx');
        });
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('idcustomer'));
        Schema::dropIfExists('customers');
    }
};
