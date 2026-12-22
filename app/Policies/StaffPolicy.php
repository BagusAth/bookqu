<?php

namespace App\Policies;

/** Bookable staff belong to Layanan, so whoever manages services manages them (ADR-0016). */
final class StaffPolicy extends TenantResourcePolicy
{
    protected const string ABILITY = 'services.manage';
}
