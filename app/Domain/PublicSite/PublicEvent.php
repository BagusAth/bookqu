<?php

declare(strict_types=1);

namespace App\Domain\PublicSite;

/**
 * What BookQu counts on its own public pages.
 */
enum PublicEvent: string
{
    case VisitHome = 'visit_home';
    case VisitDemo = 'visit_demo';
    case VisitEarlyAccess = 'visit_early_access';
    case DemoBooking = 'demo_booking';

    /** @return list<self> the events that are a visit to a page */
    public static function visits(): array
    {
        return [self::VisitHome, self::VisitDemo, self::VisitEarlyAccess];
    }
}
