<?php

declare(strict_types=1);

namespace App\Domain\Tenant;

/**
 * The own domain of a Pro business (BQ-154, D-005, owner-portal.md §8.9).
 *
 * A domain is stored normalised (lower case, without scheme, path, port or trailing dot), is unique
 * across businesses (AC-HBK-04) and never names the platform itself. It resolves to the storefront
 * only while its last DNS check is `connected` (INV-TEN-01: one domain, one business). A check connects
 * it only when the domain points at the platform and a TXT record proves the business owns it.
 */
final class CustomDomain
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONNECTED = 'connected';

    public const STATUS_NOT_CONNECTED = 'not_connected';

    /** The TXT record that proves ownership lives at `_bookqu.<domain>`. */
    public const VERIFICATION_LABEL = '_bookqu';

    private const VERIFICATION_PREFIX = 'bookqu-verify=';

    /**
     * What the owner typed, reduced to a host name; '' when nothing is left.
     */
    public static function normalize(string $input): string
    {
        $host = mb_strtolower(trim($input));
        $host = (string) preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host);
        $host = (string) preg_replace('#[/?\#].*$#', '', $host);

        return rtrim($host, '.');
    }

    /**
     * Whether a normalised host may be used as a business's own domain.
     */
    public static function isAllowed(string $host): bool
    {
        if ($host === '' || strlen($host) > 253 || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        $label = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';
        if (preg_match('/^(?:'.$label.'\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/', $host) !== 1) {
            return false;
        }

        return ! self::isPlatformHost($host);
    }

    public static function isPlatformHost(string $host): bool
    {
        return preg_match('~^'.self::platformHostPattern().'$~iD', $host) === 1;
    }

    /** Whether the host can only be a business's own domain: an IP address is a developer's own network. */
    public static function isTenantHost(string $host): bool
    {
        return filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false && ! self::isPlatformHost($host);
    }

    public static function tenantHostPattern(): string
    {
        return '(?!'.self::platformHostPattern().'$).+';
    }

    /**
     * Whether the DNS answer points the domain at the platform: its CNAME is the configured target,
     * or one of its A records is a configured address. Nothing connects while neither is configured.
     *
     * @param  list<string>  $cnameTargets
     * @param  list<string>  $ipv4
     * @param  list<string>  $configuredAddresses
     */
    public static function pointsToPlatform(array $cnameTargets, array $ipv4, string $configuredTarget, array $configuredAddresses): bool
    {
        $target = self::normalize($configuredTarget);
        $cnames = array_map(self::normalize(...), $cnameTargets);

        return ($target !== '' && in_array($target, $cnames, true))
            || array_intersect($ipv4, $configuredAddresses) !== [];
    }

    /** Where the owner adds the ownership TXT record. */
    public static function verificationHost(string $domain): string
    {
        return self::VERIFICATION_LABEL.'.'.$domain;
    }

    /** The TXT value that proves this business owns the domain. */
    public static function verificationValue(string $token): string
    {
        return self::VERIFICATION_PREFIX.$token;
    }

    /**
     * Whether one of the TXT records carries the business's token. Without a token nothing is proven.
     *
     * @param  list<string>  $txtRecords
     */
    public static function ownershipProven(array $txtRecords, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        foreach ($txtRecords as $record) {
            if (hash_equals(self::verificationValue($token), trim($record))) {
                return true;
            }
        }

        return false;
    }

    private static function platformHostPattern(): string
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $hosts = array_filter([...config('custom-domains.platform_hosts'), $appHost]);
        $escapedHosts = array_map(fn (string $host): string => preg_quote($host, '~'), $hosts);

        return '(?:[^.]+\.)*(?:'.implode('|', $escapedHosts).')\.?';
    }
}
