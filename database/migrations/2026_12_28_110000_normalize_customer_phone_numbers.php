<?php

use App\Rules\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * BQ-211: phone numbers of earlier bookings are written as `0812…`, and customers that differed only in how
 * their number was typed become one, with all their bookings and notes. Safe to run again.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('bookings')->select(['id', 'nomorhp'])->lazyById(500) as $booking) {
            $phone = PhoneNumber::stored($booking->nomorhp);
            if ($phone !== $booking->nomorhp) {
                DB::table('bookings')->where('id', $booking->id)->update(['nomorhp' => $phone]);
            }
        }

        foreach (DB::table('customers')->select(['id'])->lazyById(500) as $row) {
            DB::transaction(fn () => $this->normalize((int) $row->id));
        }
    }

    private function normalize(int $id): void
    {
        $customer = DB::table('customers')->where('id', $id)->lockForUpdate()->first();
        if ($customer === null) {
            return;
        }

        $phone = PhoneNumber::stored($customer->phone);
        $identity = mb_strtolower((string) PhoneNumber::stored($customer->identity));
        $same = $identity === $customer->identity ? null
            : DB::table('customers')->where('idtenant', $customer->idtenant)->where('identity', $identity)->where('id', '!=', $id)->lockForUpdate()->first();

        if ($same === null) {
            if ($identity !== $customer->identity || $phone !== $customer->phone) {
                DB::table('customers')->where('id', $id)->update(['identity' => $identity, 'phone' => $phone]);
            }

            return;
        }

        DB::table('bookings')->where('idcustomer', $id)->update(['idcustomer' => $same->id]);
        $latest = DB::table('bookings')->where('idcustomer', $same->id)->orderByDesc('id')->first(['namapelanggan', 'email', 'nomorhp']);
        $notes = array_unique(array_filter([trim((string) $same->notes), trim((string) $customer->notes)], fn (string $note): bool => $note !== ''));
        DB::table('customers')->where('id', $same->id)->update([
            'name' => $latest->namapelanggan ?? $same->name,
            'email' => ($latest->email ?? null) ?: null,
            'phone' => ($latest->nomorhp ?? null) ?: $same->phone,
            'notes' => $notes === [] ? $same->notes : implode("\n", $notes),
            'created_at' => min($same->created_at, $customer->created_at),
        ]);
        DB::table('customers')->where('id', $id)->delete();
    }

    /** The earlier spelling is not kept; the previous release reads the normalized numbers as well. */
    public function down(): void {}
};
