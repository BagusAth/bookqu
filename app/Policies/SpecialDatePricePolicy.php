<?php

namespace App\Policies;

/** Price rules are managed with the schedule.manage ability (FR-SCHEDULE-012, ADR-0016). */
final class SpecialDatePricePolicy extends TenantResourcePolicy
{
    protected const string ABILITY = 'schedule.manage';
}
