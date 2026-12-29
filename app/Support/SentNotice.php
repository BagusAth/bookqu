<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Receipts of messages that are sent once per business, kind and reference (BQ-202). */
final class SentNotice
{
    public const BOOKING_QUOTA = 'booking-quota';

    public const SUBSCRIPTION_REMINDER = 'subscription-reminder';

    public const SESSION_REMINDER = 'session-reminder';

    public const REVIEW_REQUEST = 'review-request';

    /** True for the first caller only; that caller sends the message. */
    public static function claim(int $tenantId, string $kind, string $reference): bool
    {
        return DB::table('sent_notices')->insertOrIgnore([
            'idtenant' => $tenantId, 'kind' => $kind, 'reference' => $reference, 'created_at' => now(),
        ]) === 1;
    }

    /** Gives a claim back when the message could not be sent, so a later run tries again. */
    public static function release(int $tenantId, string $kind, string $reference): void
    {
        DB::table('sent_notices')->where(['idtenant' => $tenantId, 'kind' => $kind, 'reference' => $reference])->delete();
    }

    /** @return list<string> the references already claimed that start with `$prefix` */
    public static function references(int $tenantId, string $kind, string $prefix): array
    {
        return array_values(DB::table('sent_notices')->where(['idtenant' => $tenantId, 'kind' => $kind])
            ->where('reference', 'like', $prefix.'%')->pluck('reference')->map(strval(...))->all());
    }

    /** Deletes the receipts of a kind whose reference starts with a date before `$date`. */
    public static function forgetBefore(int $tenantId, string $kind, string $date): void
    {
        DB::table('sent_notices')->where(['idtenant' => $tenantId, 'kind' => $kind])->where('reference', '<', $date)->delete();
    }
}
