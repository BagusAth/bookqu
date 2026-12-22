<?php

namespace Tests;

use App\Models\User;
use App\Support\AdminTwoFactorSession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sign in a platform admin whose session already passed the second factor (BQ-177).
     * Tests of the second factor itself use `actingAs` and go through the challenge.
     */
    protected function actingAsAdmin(User $admin): static
    {
        return $this->actingAs($admin)->withSession([AdminTwoFactorSession::PASSED => $admin->id]);
    }
}
