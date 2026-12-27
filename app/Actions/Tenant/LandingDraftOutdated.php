<?php

declare(strict_types=1);

namespace App\Actions\Tenant;

use RuntimeException;

/** The landing page draft was changed elsewhere after this editor loaded it (D-036). */
final class LandingDraftOutdated extends RuntimeException {}
