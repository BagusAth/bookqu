<?php

declare(strict_types=1);

namespace Tests\Feature\Customer;

use App\Actions\Booking\ListOwnerBookings;
use App\Actions\Customer\ListCustomers;
use App\Actions\Customer\SaveCustomerNote;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** ADR-0026: one customer row per business and identity, kept in step with the bookings. */
class CustomerDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = Service::factory()->create();
    }

    public function test_bookings_share_a_customer_who_shows_the_newest_contact_details(): void
    {
        $first = $this->book(['namapelanggan' => 'Zaki Lama', 'email' => ' Zaki@Example.com']);
        $second = $this->book(['namapelanggan' => 'Ahmad Zaki', 'email' => 'zaki@example.com', 'nomorhp' => '0899']);

        $this->assertSame($first->idcustomer, $second->idcustomer);
        $customer = Customer::withoutGlobalScopes()->sole();
        $this->assertSame(['zaki@example.com', 'Ahmad Zaki', '0899'], [$customer->identity, $customer->name, $customer->phone]);
        $this->assertSame('Zaki Lama', $first->fresh()->namapelanggan, 'The booking keeps what was filled in at the time.');

        // Correcting the older booking does not rename the customer; another email makes another customer.
        $first->update(['namapelanggan' => 'Zaki Koreksi']);
        $this->assertSame('Ahmad Zaki', $customer->fresh()->name);
        $first->update(['email' => 'lain@example.com']);
        $this->assertNotSame($second->idcustomer, $first->fresh()->idcustomer);
        $this->assertSame(['lain@example.com' => 'Zaki Koreksi', 'zaki@example.com' => 'Ahmad Zaki'], $this->listed());
        $this->assertSame(['zaki@example.com' => 'Ahmad Zaki'], $this->listed('ahmad'));
        $this->assertSame([], $this->listed('Zaki Lama'));
    }

    public function test_a_booking_without_contact_details_is_a_customer_of_its_own(): void
    {
        $guest = $this->book(['email' => '', 'nomorhp' => '']);
        $other = $this->book(['email' => '', 'nomorhp' => '']);

        $this->assertSame(['guest-'.$guest->id, 'guest-'.$other->id], Customer::withoutGlobalScopes()->orderBy('id')->pluck('identity')->all());
        $this->assertNotNull($guest->fresh()->idcustomer);
    }

    public function test_the_same_person_is_a_separate_customer_in_every_business(): void
    {
        $mine = $this->book(['email' => 'rani@example.com']);
        $foreignService = Service::factory()->create();
        $foreign = $this->book(['email' => 'rani@example.com', 'namapelanggan' => 'Rani Lain'], $foreignService);

        $this->assertNotSame($mine->idcustomer, $foreign->idcustomer);
        $this->assertSame(['rani@example.com' => 'Rani'], $this->listed());
        app(SaveCustomerNote::class)->execute(Tenant::findOrFail($this->service->idtenant), 'RANI@example.com', 'Suka pagi');
        $this->assertNull(DB::table('customers')->where('id', $foreign->idcustomer)->value('notes'));

        $foreignOnly = $this->book(['email' => 'budi@example.com'], $foreignService);
        $this->assertNotNull($foreignOnly->idcustomer);
        $this->expectException(HttpException::class);
        app(SaveCustomerNote::class)->execute(Tenant::findOrFail($this->service->idtenant), 'budi@example.com', 'Bukan milik saya');
    }

    public function test_one_number_is_one_customer_however_it_is_typed_or_searched(): void
    {
        foreach (['081234500099', '0812-3450-0099', '+62 812 3450 0099'] as $phone) {
            $this->book(['email' => '', 'nomorhp' => $phone]);
        }
        $foreign = $this->book(['email' => '', 'nomorhp' => '+65 9123 4567', 'namapelanggan' => 'Mei']);

        $this->assertSame(['+65 9123 4567' => 'Mei', '081234500099' => 'Rani'], $this->listed());
        $this->assertSame('+65 9123 4567', $foreign->fresh()->nomorhp);
        foreach (['+62 812-3450', '0812 3450', '62812345', '4500099'] as $typed) {
            $this->assertSame(['081234500099' => 'Rani'], $this->listed($typed), $typed);
            $this->assertSame(3, app(ListOwnerBookings::class)->query(Tenant::findOrFail($this->service->idtenant), ['katakunci' => $typed])->count(), $typed);
        }
        $this->assertSame(0, app(ListOwnerBookings::class)->query(Tenant::findOrFail($this->service->idtenant), ['katakunci' => '%'])->count());
    }

    public function test_the_migration_merges_customers_that_differed_only_in_the_spelling_of_their_number(): void
    {
        $one = $this->book(['email' => '', 'nomorhp' => '081234500099', 'namapelanggan' => 'Rani Lama']);
        $two = $this->book(['email' => '', 'nomorhp' => '081234500098', 'namapelanggan' => 'Rani Baru']);
        $other = $this->book(['email' => '', 'nomorhp' => '081234500098', 'namapelanggan' => 'Bisnis lain'], Service::factory()->create());
        DB::table('customers')->where('id', $one->idcustomer)->update(['notes' => 'Suka pagi']);
        // As an earlier version stored them
        DB::table('bookings')->where('id', $two->id)->update(['nomorhp' => '+62 812-3450-0099']);
        DB::table('customers')->where('id', $two->idcustomer)->update(['identity' => '+62 812-3450-0099', 'phone' => '+62 812-3450-0099', 'notes' => 'Alergi debu']);

        $migration = require database_path('migrations/2026_12_28_110000_normalize_customer_phone_numbers.php');
        $migration->up();
        $migration->up();

        $this->assertSame(['081234500099' => 'Rani Baru'], $this->listed());
        $this->assertSame((int) $one->fresh()->idcustomer, (int) $two->fresh()->idcustomer);
        $this->assertSame('081234500099', $two->fresh()->nomorhp);
        $this->assertSame("Suka pagi\nAlergi debu", DB::table('customers')->where('id', $one->idcustomer)->value('notes'));
        $this->assertSame((int) $other->idcustomer, (int) $other->fresh()->idcustomer);
    }

    public function test_the_repair_command_links_what_an_older_release_wrote_and_can_run_again(): void
    {
        $old = $this->book(['email' => 'rani@example.com', 'namapelanggan' => 'Rani Lama']);
        $new = $this->book(['email' => 'rani@example.com', 'namapelanggan' => 'Rani Baru']);
        $only = $this->book(['email' => 'budi@example.com', 'namapelanggan' => 'Budi']);
        DB::table('bookings')->whereIn('id', [$old->id, $only->id])->update(['idcustomer' => null]);
        DB::table('customers')->where('identity', 'budi@example.com')->delete();
        DB::table('customer_notes')->insert(['idtenant' => $old->idtenant, 'customer_identifier' => 'rani@example.com', 'notes' => 'Catatan lama']);

        $this->artisan('customers:link')->expectsOutput('2 booking dikaitkan ke pelanggannya.')->assertSuccessful();
        $this->artisan('customers:link')->expectsOutput('0 booking dikaitkan ke pelanggannya.')->assertSuccessful();

        $this->assertSame((int) $new->idcustomer, (int) $old->fresh()->idcustomer);
        $this->assertSame(['budi@example.com' => 'Budi', 'rani@example.com' => 'Rani Baru'], $this->listed());
        $this->assertSame('Catatan lama', DB::table('customers')->where('id', $new->idcustomer)->value('notes'));
    }

    /** @return array<string, string> identity => name */
    private function listed(string $search = ''): array
    {
        $page = app(ListCustomers::class)->execute(Tenant::findOrFail($this->service->idtenant), $search, null, true);

        return collect($page['customers']->items())->pluck('name', 'identifier')->sortKeys()->all();
    }

    /** @param array<string, mixed> $attributes */
    private function book(array $attributes, ?Service $service = null): Booking
    {
        $service ??= $this->service;
        $slot = Schedule::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id]);

        return Booking::create($attributes + ['idtenant' => $service->idtenant, 'idlayanan' => $service->id, 'idschedule' => $slot->id,
            'namapelanggan' => 'Rani', 'email' => 'rani@example.com', 'nomorhp' => '081234567890',
            'tanggalbooking' => $slot->tanggal, 'jam' => $slot->jam_mulai, 'status' => 'paid']);
    }
}
