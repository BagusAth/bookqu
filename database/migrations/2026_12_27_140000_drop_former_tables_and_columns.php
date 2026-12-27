<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BQ-203: drops what no code has read since the previous release (ADR-0015). What that earlier code may have written
 * after a rollback is carried over first. `down()` restores the structure; the rows come back only from the backup.
 */
return new class extends Migration
{
    private const TOKENS = ['cancellation_token', 'reschedule_token'];

    private const GATEWAY = [
        'midtrans_status', 'midtrans_environment',
        'midtrans_sandbox_merchant_id', 'midtrans_sandbox_client_key', 'midtrans_sandbox_server_key',
        'midtrans_prod_merchant_id', 'midtrans_prod_client_key', 'midtrans_prod_server_key',
    ];

    public function up(): void
    {
        $this->carryOver();

        foreach (['usage_logs', 'job_batches', 'booking_quota_notices', 'subscription_reminders', 'customer_notes'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropForeign(['idbooking']);
            $table->dropUnique(['manage_token']);
        });
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['idbooking', 'manage_token']));

        Schema::table('bookings', function (Blueprint $table): void {
            foreach (self::TOKENS as $column) {
                $table->dropIndex([$column]);
            }
        });
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(self::TOKENS));

        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(self::GATEWAY));

        Schema::table('tenant_landing_pages', fn (Blueprint $table) => $table->dropForeign(['banner_asset_id']));
        Schema::table('tenant_landing_pages', fn (Blueprint $table) => $table->dropColumn(['template', 'headline', 'sections', 'banner_asset_id']));
    }

    public function down(): void
    {
        Schema::table('tenant_landing_pages', function (Blueprint $table): void {
            $table->string('template', 32)->default('modern')->after('idtenant');
            $table->string('headline', 120)->nullable()->after('template');
            $table->json('sections')->nullable()->after('headline');
            $table->foreignId('banner_asset_id')->nullable()->after('sections')->constrained('assets')->nullOnDelete();
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->enum('midtrans_status', ['pending', 'approved', 'rejected'])->default('pending')->after('payment_mode');
            $table->enum('midtrans_environment', ['sandbox', 'production'])->default('sandbox')->after('midtrans_status');
            $table->string('midtrans_sandbox_merchant_id', 100)->nullable()->after('midtrans_environment');
            $table->text('midtrans_sandbox_client_key')->nullable()->after('midtrans_sandbox_merchant_id');
            $table->text('midtrans_sandbox_server_key')->nullable()->after('midtrans_sandbox_client_key');
            $table->string('midtrans_prod_merchant_id', 100)->nullable()->after('midtrans_sandbox_server_key');
            $table->text('midtrans_prod_client_key')->nullable()->after('midtrans_prod_merchant_id');
            $table->text('midtrans_prod_server_key')->nullable()->after('midtrans_prod_client_key');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('cancellation_token', 64)->nullable()->after('booking_code')->index();
            $table->string('reschedule_token', 64)->nullable()->after('cancellation_token')->index();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('idbooking')->nullable()->after('idplan')->constrained('bookings')->nullOnDelete();
            $table->string('manage_token', 64)->nullable()->after('order_id')->unique();
        });

        Schema::create('customer_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->string('customer_identifier', 150);
            $table->text('notes');
            $table->timestamps();
            $table->unique(['idtenant', 'customer_identifier']);
        });
        Schema::create('subscription_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->timestamp('period_end_at');
            $table->unsignedTinyInteger('days_before');
            $table->timestamps();
            $table->unique(['subscription_id', 'period_end_at', 'days_before'], 'subscription_reminder_once');
        });
        Schema::create('booking_quota_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->char('month', 7);
            $table->string('level', 10);
            $table->timestamp('created_at')->nullable();
            $table->unique(['idtenant', 'month', 'level']);
        });
        Schema::create('job_batches', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });
        Schema::create('usage_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('idtenant')->constrained('tenants')->cascadeOnDelete();
            $table->enum('jenis', ['booking', 'layanan']);
            $table->integer('jumlah');
            $table->date('periode');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /** A note already in `customers` wins, also an emptied one (''), so nothing an owner removed comes back. */
    private function carryOver(): void
    {
        DB::table('customers')->insertOrIgnoreUsing(
            ['idtenant', 'identity', 'name', 'notes', 'created_at', 'updated_at'],
            DB::table('customer_notes')->select(['idtenant', 'customer_identifier', 'customer_identifier as name', 'notes', 'created_at', 'updated_at']),
        );
        $note = 'FROM customer_notes WHERE customer_notes.idtenant = customers.idtenant AND customer_notes.customer_identifier = customers.identity';
        DB::statement("UPDATE customers SET notes = (SELECT customer_notes.notes {$note}) WHERE notes IS NULL AND EXISTS (SELECT 1 {$note})");

        DB::statement("UPDATE bookings SET idpayment = (SELECT MIN(payments.id) FROM payments WHERE payments.idbooking = bookings.id AND payments.idtenant = bookings.idtenant AND payments.tipe = 'booking')
            WHERE idpayment IS NULL AND id IN (SELECT idbooking FROM payments WHERE idbooking IS NOT NULL AND tipe = 'booking')");

        $columns = ['idtenant', 'kind', 'reference', 'created_at'];
        DB::table('sent_notices')->insertOrIgnoreUsing($columns, DB::table('booking_quota_notices')
            ->selectRaw("idtenant, 'booking-quota', CONCAT(month, ':', level), created_at"));
        DB::table('sent_notices')->insertOrIgnoreUsing($columns, DB::table('subscription_reminders')
            ->selectRaw("idtenant, 'subscription-reminder', CONCAT(subscription_id, ':', period_end_at, ':', days_before), created_at"));
    }
};
