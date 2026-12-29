<?php

namespace Tests\Unit\Support;

use App\Support\Initials;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class InitialsTest extends TestCase
{
    #[TestWith(['Bramantyo (Brama Digital)', 'BB'])]
    #[TestWith(['  rani   puspita dewi', 'RP'])]
    #[TestWith(['Émile', 'É'])]
    #[TestWith(['(!)', ''])]
    #[TestWith([null, ''])]
    public function test_only_letters_and_digits_count(?string $name, string $initials): void
    {
        $this->assertSame($initials, Initials::of($name));
    }
}
