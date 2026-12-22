<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Auth\RecoveryCodes;
use App\Domain\Auth\Totp;
use PHPUnit\Framework\TestCase;

/**
 * TOTP against the RFC 6238 SHA-1 test vectors, and single-use recovery codes (BQ-177).
 */
class TotpTest extends TestCase
{
    /** Base32 of the RFC 6238 SHA-1 seed "12345678901234567890". */
    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_codes_match_rfc_6238_test_vectors(): void
    {
        $this->assertSame('94287082', Totp::code(self::RFC_SECRET, Totp::step(59), 8));
        $this->assertSame('07081804', Totp::code(self::RFC_SECRET, Totp::step(1111111109), 8));
        $this->assertSame('14050471', Totp::code(self::RFC_SECRET, Totp::step(1111111111), 8));
        $this->assertSame('89005924', Totp::code(self::RFC_SECRET, Totp::step(1234567890), 8));
        $this->assertSame('69279037', Totp::code(self::RFC_SECRET, Totp::step(2000000000), 8));
    }

    public function test_base32_round_trip_and_secret_length(): void
    {
        $this->assertSame('12345678901234567890', Totp::base32Decode(self::RFC_SECRET));
        $this->assertSame(self::RFC_SECRET, Totp::base32Encode('12345678901234567890'));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', Totp::generateSecret());
    }

    public function test_verify_accepts_one_step_of_drift_and_refuses_older_steps(): void
    {
        $now = 1_700_000_000;
        $step = Totp::step($now);

        $this->assertSame($step, Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step), null, $now));
        $this->assertSame($step - 1, Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 1), null, $now));
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 2), null, $now));
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step), $step, $now), 'a used step is refused');
        $this->assertNull(Totp::verify(self::RFC_SECRET, 'abcdef', null, $now));
    }

    public function test_provisioning_uri_carries_issuer_and_secret(): void
    {
        $uri = Totp::provisioningUri(self::RFC_SECRET, 'admin@bookqu.com', 'BookQu');

        $this->assertStringStartsWith('otpauth://totp/BookQu:admin%40bookqu.com?', $uri);
        $this->assertStringContainsString('secret='.self::RFC_SECRET, $uri);
        $this->assertStringContainsString('issuer=BookQu', $uri);
    }

    public function test_recovery_code_is_consumed_once_and_accepts_loose_formatting(): void
    {
        $codes = RecoveryCodes::generate();
        $hashes = RecoveryCodes::hashAll($codes);
        $this->assertCount(RecoveryCodes::COUNT, array_unique($codes));
        $this->assertNotContains($codes[0], $hashes);

        $remaining = RecoveryCodes::consume($hashes, strtoupper(str_replace('-', ' ', $codes[0])));
        $this->assertNotNull($remaining);
        $this->assertCount(RecoveryCodes::COUNT - 1, $remaining);
        $this->assertNull(RecoveryCodes::consume($remaining, $codes[0]));
        $this->assertNull(RecoveryCodes::consume($hashes, '123456'));
    }
}
