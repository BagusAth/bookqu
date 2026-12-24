<?php

namespace Tests\Guardrails;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Enforces the module rules of ADR-0012 by scanning source files.
 *
 * Existing violations are listed per file with their count in
 * architecture-allowlist.php. The list may only shrink: a new violation fails,
 * and so does a fixed one until its allowlist entry is lowered or removed.
 */
class ArchitectureRulesTest extends TestCase
{
    public function test_provider_sdk_is_used_only_in_infrastructure(): void
    {
        $this->assertRule('provider-sdk', $this->countMatches(
            ['app', 'routes'],
            '/(?<![\w\\\\])\\\\?Midtrans\\\\[A-Z]/',
            ['app/Infrastructure/'],
        ));
    }

    public function test_blade_views_do_not_query_models(): void
    {
        $this->assertRule('blade-queries', $this->countMatches(
            ['resources/views'],
            '/\bDB::|\b[A-Z]\w*::(?:where\w*|find\w*|query|all|count|first|with|latest|create|update|delete)\(/',
        ));
    }

    public function test_slot_occupancy_rule_lives_only_in_booking_rules(): void
    {
        $graceWindow = $this->countMatches(['app'], '/\b(?:sub|add)Minutes\(\s*15\s*\)/', ['app/Domain/Booking/']);
        $activeStatusLists = $this->countCallback(['app'], function (string $source): int {
            preg_match_all("/whereIn\(\s*'(?:bookings\.)?status'\s*,\s*\[([^\]]*)\]/", $source, $lists);

            return count(array_filter($lists[1], fn (string $list): bool => preg_match('/pending/i', $list)
                && preg_match('/paid/i', $list)
                && preg_match('/completed/i', $list)));
        }, ['app/Domain/Booking/']);

        $this->assertRule('slot-occupancy', $this->sumCounts($graceWindow, $activeStatusLists));
    }

    public function test_plan_names_are_checked_only_in_entitlement_rules(): void
    {
        $this->assertRule('plan-name-checks', $this->countMatches(
            ['app', 'resources/views'],
            "/namapaket\)*\s*(?:===|!==|==|!=|,)\s*'/",
            ['app/Domain/Subscription/EntitlementRules.php'],
        ));
    }

    public function test_scope_bypasses_carry_a_reason_comment(): void
    {
        $this->assertRule('scope-bypass-reason', $this->countCallback(['app', 'routes'], function (string $source): int {
            $lines = explode("\n", $source);
            $unexplained = 0;

            foreach ($lines as $number => $line) {
                if (! preg_match('/withoutGlobalScopes?\(/', $line)) {
                    continue;
                }

                $context = implode("\n", array_slice($lines, max(0, $number - 2), min(3, $number + 1)));
                if (! str_contains($context, 'scope-bypass:')) {
                    $unexplained++;
                }
            }

            return $unexplained;
        }));
    }

    public function test_scope_bypasses_stay_in_the_four_adr_0010_boundaries(): void
    {
        $allowed = [
            // Platform-admin read models.
            'app/Http/Controllers/Admin/AdminDashboardController.php' => 5,
            'app/Http/Controllers/Admin/AdminPayoutController.php' => 2,
            'app/Http/Controllers/Admin/AdminRefundController.php' => 1,
            // Tenant discovery before scoped work can start.
            'app/Actions/Payment/PaymentOutcomeIntake.php' => 1,
            'app/Actions/Payment/ProcessMidtransWebhook.php' => 1,
            'app/Actions/Team/ResolveTenantMembership.php' => 3,
            'app/Http/Middleware/AuthenticateOwnerApiKey.php' => 1,
            'app/Support/TenantDiscovery.php' => 4,
            // Cross-tenant candidate scans before the runner.
            'app/Actions/Payment/RemindOpenRefundRequests.php' => 1,
            'app/Actions/Subscription/SendSubscriptionReminders.php' => 1,
            'app/Console/Commands/CheckExpiredSubscriptions.php' => 1,
            'app/Console/Commands/ExpireBookingPayments.php' => 1,
            // Customer access grant, subject and delivery resolution.
            'app/Actions/CustomerAccess/DeliverManagementAccess.php' => 1,
            'app/Actions/CustomerAccess/LoadAccessSubject.php' => 3,
            'app/Actions/CustomerAccess/ResolveCustomerAccess.php' => 2,
        ];

        $actual = $this->countCallback(['app', 'routes'], static function (string $source): int {
            $methods = [
                'withoutglobalscope', 'withoutglobalscopes', 'withoutglobalscopesexcept',
                'newquerywithoutscope', 'newquerywithoutscopes',
            ];

            return count(array_filter(token_get_all($source), static fn ($token): bool => is_array($token)
                && $token[0] === T_STRING && in_array(strtolower($token[1]), $methods, true)));
        });

        ksort($allowed);
        ksort($actual);
        $this->assertSame($allowed, $actual, 'Keep tenant scope bypasses inside the reviewed ADR-0010 boundaries.');
    }

    public function test_payment_success_and_failure_are_written_only_by_the_payment_lifecycle(): void
    {
        $this->assertRule('payment-status-writers', $this->countMatches(
            ['app'],
            "/'status'\s*=>\s*(?:PaymentState::STATUS_(?:SUKSES|GAGAL)|'(?:sukses|gagal)')|->status\s*=\s*(?:PaymentState::STATUS_(?:SUKSES|GAGAL)|'(?:sukses|gagal)')/",
            ['app/Domain/Payment/', 'app/Actions/Payment/PaymentLifecycle.php', 'app/Actions/Payment/Lifecycle/'],
        ));
    }

    /**
     * BQ-089 (NFR-SEC-004): markup assigned to innerHTML must be a fixed literal. Data goes
     * through textContent or cloned <template> nodes, so `innerHTML +=`, template literals
     * with `${…}` and concatenated or variable right-hand sides fail.
     */
    public function test_views_never_build_inner_html_from_data(): void
    {
        $this->assertRule('inner-html-data', $this->countCallback(['resources/views'], function (string $source): int {
            preg_match_all('/\.innerHTML\s*(\+?=)(?!=)\s*/', $source, $assignments, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
            $unsafe = 0;

            foreach ($assignments as $assignment) {
                $rest = substr($source, $assignment[0][1] + strlen($assignment[0][0]));

                $isFixedLiteral = $assignment[1][0] === '='
                    && preg_match('/^(?:`[^`$]*`|\'[^\'\n]*\'|"[^"\n]*")\s*(?:;|\n|$)/', $rest) === 1;

                if (! $isFixedLiteral) {
                    $unsafe++;
                }
            }

            return $unsafe;
        }));
    }

    /**
     * BQ-129 (owner-portal.md §9): owner pages use the confirm dialog and the toast, never the
     * browser's native confirm(), alert() or prompt().
     */
    public function test_owner_views_never_use_native_browser_dialogs(): void
    {
        $this->assertRule('native-dialogs', $this->countCallback(
            ['resources/views/owner', 'resources/views/components/owner', 'resources/views/admin/layouts'],
            function (string $source): int {
                $code = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $source);

                return preg_match_all('/(?<![\w.$-])(?:window\.)?(?:confirm|alert|prompt)\s*\(/', $code);
            },
        ));
    }

    /**
     * @param  array<string, int>  $violations
     */
    private function assertRule(string $rule, array $violations): void
    {
        /** @var array<string, array<string, int>> $allowlist */
        $allowlist = require __DIR__.'/architecture-allowlist.php';
        $allowed = $allowlist[$rule] ?? [];

        $grown = [];
        $shrunk = [];

        foreach ($violations as $path => $count) {
            $known = $allowed[$path] ?? 0;
            if ($count > $known) {
                $grown[] = "{$path}: {$count} (allowlisted {$known})";
            }
        }

        foreach ($allowed as $path => $known) {
            $count = $violations[$path] ?? 0;
            if ($count < $known) {
                $shrunk[] = "{$path}: now {$count}, allowlisted {$known}";
            }
        }

        $this->assertSame([], $grown, "New '{$rule}' violations (ADR-0012). Fix them instead of extending the allowlist:\n".implode("\n", $grown));
        $this->assertSame([], $shrunk, "'{$rule}' violations were fixed. Lower or remove these entries in tests/Guardrails/architecture-allowlist.php:\n".implode("\n", $shrunk));
    }

    /**
     * @param  list<string>  $directories
     * @param  list<string>  $exemptPrefixes
     * @return array<string, int>
     */
    private function countMatches(array $directories, string $pattern, array $exemptPrefixes = []): array
    {
        return $this->countCallback(
            $directories,
            fn (string $source): int => preg_match_all($pattern, $source),
            $exemptPrefixes,
        );
    }

    /**
     * @param  list<string>  $directories
     * @param  callable(string): int  $counter
     * @param  list<string>  $exemptPrefixes
     * @return array<string, int>
     */
    private function countCallback(array $directories, callable $counter, array $exemptPrefixes = []): array
    {
        $root = dirname(__DIR__, 2);
        $counts = [];

        foreach ($directories as $directory) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$directory}", RecursiveDirectoryIterator::SKIP_DOTS));

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                foreach ($exemptPrefixes as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        continue 2;
                    }
                }

                $count = $counter(str_replace("\r\n", "\n", (string) file_get_contents($file->getPathname())));
                if ($count > 0) {
                    $counts[$path] = $count;
                }
            }
        }

        ksort($counts);

        return $counts;
    }

    /**
     * @param  array<string, int>  ...$countSets
     * @return array<string, int>
     */
    private function sumCounts(array ...$countSets): array
    {
        $total = [];
        foreach ($countSets as $counts) {
            foreach ($counts as $path => $count) {
                $total[$path] = ($total[$path] ?? 0) + $count;
            }
        }
        ksort($total);

        return $total;
    }
}
