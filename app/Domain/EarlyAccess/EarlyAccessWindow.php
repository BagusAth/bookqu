<?php

declare(strict_types=1);

namespace App\Domain\EarlyAccess;

use App\Models\EarlyAccessSignup;
use App\Models\PlatformSetting;
use Carbon\CarbonImmutable;

/**
 * The only place that decides whether early access sign-ups are open (D-032 point 19, FR-PUBLIC-009).
 */
final class EarlyAccessWindow
{
    private const TIMEZONE = 'Asia/Jakarta';

    /** Closing time approved by the Product Lead; the platform admin can change it. */
    private const DEFAULT_CLOSES_AT = '2027-01-31 23:59:00';

    /** Days an invited person has to create the account and still get the trial. */
    private const INVITATION_DAYS = 14;

    public static function closesAt(): CarbonImmutable
    {
        $stored = PlatformSetting::query()->whereKey(PlatformSetting::EARLY_ACCESS_CLOSES_AT)->value('value');

        return CarbonImmutable::parse($stored ?? self::DEFAULT_CLOSES_AT, self::TIMEZONE);
    }

    public static function isOpen(): bool
    {
        return CarbonImmutable::now(self::TIMEZONE)->lt(self::closesAt());
    }

    /** Whether an account created now with this sign-up starts with a trial (D-032 point 19, FR-SUB-015). */
    public static function givesTrial(EarlyAccessSignup $signup): bool
    {
        return self::isOpen()
            || ($signup->invited_at !== null && $signup->invited_at->copy()->addDays(self::INVITATION_DAYS)->isFuture());
    }

    public static function closeAt(CarbonImmutable $moment): void
    {
        PlatformSetting::updateOrCreate(
            ['key' => PlatformSetting::EARLY_ACCESS_CLOSES_AT],
            ['value' => $moment->setTimezone(self::TIMEZONE)->format('Y-m-d H:i:s')],
        );
    }

    /** Example: "31 Januari 2027 pukul 23.59 WIB". */
    public static function label(CarbonImmutable $moment): string
    {
        return $moment->setTimezone(self::TIMEZONE)->locale('id')->translatedFormat('j F Y \p\u\k\u\l H.i').' WIB';
    }
}
