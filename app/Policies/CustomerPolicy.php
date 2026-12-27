<?php

namespace App\Policies;

final class CustomerPolicy extends TenantResourcePolicy
{
    protected const string ABILITY = 'customers.manage';
}
