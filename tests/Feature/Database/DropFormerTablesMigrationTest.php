<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** BQ-203: what the earlier release wrote after a rollback survives the removal of its tables and columns. */
class DropFormerTablesMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private const MIGRATION = ['--path' => ['database/migrations/2026_12_27_140000_drop_former_tables_and_columns.php']];

    public function test_rows_written_by_the_earlier_release_are_carried_over_before_the_drop(): void
    {
        Artisan::call('migrate:rollback', self::MIGRATION);
        $booking = Booking::factory()->create(['email' => 'rani@example.com']);
        $tenantId = (int) $booking->idtenant;
        $emptied = Booking::factory()->create(['idtenant' => $tenantId, 'email' => 'budi@example.com']);
        DB::table('customers')->where('id', $emptied->idcustomer)->update(['notes' => '']);
        $payment = Payment::factory()->create(['idtenant' => $tenantId, 'tipe' => 'booking', 'status' => 'sukses']);
        DB::table('payments')->where('id', $payment->id)->update(['idbooking' => $booking->id]);
        foreach (['rani@example.com' => 'Suka pagi', 'budi@example.com' => 'Sudah dihapus pemilik', 'lama@example.com' => 'Tanpa booking'] as $identity => $note) {
            DB::table('customer_notes')->insert(['idtenant' => $tenantId, 'customer_identifier' => $identity, 'notes' => $note]);
        }
        DB::table('booking_quota_notices')->insert(['idtenant' => $tenantId, 'month' => '2026-12', 'level' => 'near']);
        DB::table('sent_notices')->insert(['idtenant' => $tenantId, 'kind' => 'booking-quota', 'reference' => '2026-12:near']);
        DB::table('booking_quota_notices')->insert(['idtenant' => $tenantId, 'month' => '2026-12', 'level' => 'full']);

        Artisan::call('migrate', self::MIGRATION);

        $this->assertEquals(['budi@example.com' => '', 'lama@example.com' => 'Tanpa booking', 'rani@example.com' => 'Suka pagi'],
            Customer::withoutGlobalScopes()->where('idtenant', $tenantId)->pluck('notes', 'identity')->all());
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'idpayment' => $payment->id]);
        $this->assertSame(['2026-12:full', '2026-12:near'], DB::table('sent_notices')->orderBy('reference')->pluck('reference')->all());
        foreach (['usage_logs', 'job_batches', 'booking_quota_notices', 'subscription_reminders', 'customer_notes'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertSame([], array_values(array_filter(Schema::getColumnListing('tenants'), fn (string $column): bool => str_starts_with($column, 'midtrans_'))));
    }
}
