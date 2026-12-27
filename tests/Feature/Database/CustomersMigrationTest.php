<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Domain\Customer\CustomerIdentity;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** ADR-0026: the migration gives every existing booking its customer, keeps the notes and completes the payment link. */
class CustomersMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_existing_bookings_notes_and_payment_links_are_carried_over(): void
    {
        $migration = ['--path' => [
            'database/migrations/2026_12_27_120000_create_customers_table.php',
            'database/migrations/2026_12_27_140000_drop_former_tables_and_columns.php',
        ]];
        Artisan::call('migrate:rollback', $migration);

        $service = Service::factory()->create();
        $book = function (string $name, ?string $email, string $phone) use ($service): int {
            $slot = Schedule::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id]);

            return DB::table('bookings')->insertGetId(['idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
                'namapelanggan' => $name, 'email' => $email, 'nomorhp' => $phone, 'tanggalbooking' => '2026-12-29', 'jam' => $slot->jam_mulai,
                'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        };
        $ids = [$book('Zaki Lama', ' Zaki@Example.com', '0811'), $book('Ahmad Zaki', 'zaki@example.com', '0822'), $book('Tanpa Email', null, '0833'), $book('Tamu', null, '')];
        $payment = Payment::factory()->create(['idtenant' => $service->idtenant, 'tipe' => 'booking', 'status' => 'sukses']);
        DB::table('payments')->where('id', $payment->id)->update(['idbooking' => $ids[2]]);
        foreach (['zaki@example.com' => 'Suka pagi', 'sudah-dihapus@example.com' => 'Tetap disimpan'] as $identity => $note) {
            DB::table('customer_notes')->insert(['idtenant' => $service->idtenant, 'customer_identifier' => $identity, 'notes' => $note]);
        }

        Artisan::call('migrate', $migration);

        $customers = DB::table('customers')->pluck('id', 'identity');
        $this->assertCount(4, $customers);
        foreach (Booking::withoutGlobalScopes()->whereKey($ids)->get() as $booking) {
            $this->assertSame((int) $customers[CustomerIdentity::forBooking($booking)], (int) $booking->idcustomer);
        }
        $zaki = DB::table('customers')->find($customers['zaki@example.com']);
        $this->assertSame(['Ahmad Zaki', '0822', 'Suka pagi'], [$zaki->name, $zaki->phone, $zaki->notes]);
        $this->assertDatabaseHas('customers', ['identity' => 'sudah-dihapus@example.com', 'notes' => 'Tetap disimpan']);
        $this->assertDatabaseHas('bookings', ['id' => $ids[2], 'idpayment' => $payment->id]);
        $this->assertDatabaseHas('bookings', ['id' => $ids[0], 'idpayment' => null]);
    }
}
