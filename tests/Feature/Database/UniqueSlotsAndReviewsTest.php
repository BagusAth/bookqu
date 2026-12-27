<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/** BQ-200: one slot per service, date and start time, and one review per booking. */
class UniqueSlotsAndReviewsTest extends TestCase
{
    use DatabaseMigrations;

    private const MIGRATION = 'database/migrations/2026_12_27_110000_add_unique_slots_and_reviews.php';

    public function test_the_database_refuses_a_second_slot_and_a_second_review(): void
    {
        $slot = $this->slot($service = $this->service());
        $booking = $this->book($slot, 'completed');
        $review = ['idtenant' => $slot->idtenant, 'idbooking' => $booking->id, 'rating' => 5, 'is_hidden' => false];
        Review::create($review);

        foreach ([fn () => $this->slot($service), fn () => Review::create($review)] as $second) {
            $refused = false;
            try {
                $second();
            } catch (UniqueConstraintViolationException) {
                $refused = true;
            }
            $this->assertTrue($refused);
        }
        // The same hour of another service is a different slot.
        $this->assertTrue($this->slot(Service::factory()->create(['idtenant' => $slot->idtenant]))->exists);
        $this->artisan('data:find-duplicates')->assertSuccessful();
    }

    public function test_the_command_removes_only_slots_without_bookings_to_keep_and_the_migration_waits(): void
    {
        Artisan::call('migrate:rollback', ['--path' => [self::MIGRATION]]);
        $oneBooked = $this->service();
        $empty = $this->slot($oneBooked);
        $booked = $this->slot($oneBooked);
        $this->book($booked, 'paid');
        $bothBooked = $this->service();
        $this->book($first = $this->slot($bothBooked), 'paid');
        $this->book($second = $this->slot($bothBooked), 'completed');

        $this->artisan('data:find-duplicates')->assertFailed();
        $this->assertSame(4, DB::table('schedules')->count(), 'Without the option the command only reads.');

        $this->artisan('data:find-duplicates --remove-empty')->expectsOutputToContain("#{$first->id} (1 booking), #{$second->id} (1 booking)")->assertFailed();
        $this->assertDatabaseMissing('schedules', ['id' => $empty->id]);
        $this->assertSame([$booked->id, $first->id, $second->id], DB::table('schedules')->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all());

        try {
            Artisan::call('migrate', ['--path' => [self::MIGRATION]]);
            $this->fail('The migration must stop while duplicates are left.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('data:find-duplicates', $exception->getMessage());
        }

        DB::table('schedules')->where('id', $second->id)->delete();
        Artisan::call('migrate', ['--path' => [self::MIGRATION]]);
        $this->assertTrue(Schema::hasIndex('schedules', 'schedules_service_start_unique'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Down and up again, so the way back is tested too.
        Artisan::call('migrate:rollback', ['--path' => [self::MIGRATION]]);
        Artisan::call('migrate', ['--path' => [self::MIGRATION]]);
    }

    private function service(): Service
    {
        return Service::factory()->create();
    }

    private function slot(Service $service): Schedule
    {
        return Schedule::factory()->create(['idtenant' => $service->idtenant, 'idlayanan' => $service->id,
            'tanggal' => '2027-01-05', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00']);
    }

    private function book(Schedule $slot, string $status): Booking
    {
        return Booking::create(['idtenant' => $slot->idtenant, 'idlayanan' => $slot->idlayanan, 'idschedule' => $slot->id, 'namapelanggan' => 'Rani',
            'nomorhp' => '081234567890', 'tanggalbooking' => '2027-01-05', 'jam' => '10:00:00', 'status' => $status]);
    }
}
