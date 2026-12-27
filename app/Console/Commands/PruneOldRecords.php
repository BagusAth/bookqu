<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deletes technical records nobody reads any more, in small parts so no table is locked for long (BQ-202).
 * History stays: booking logs, payments, refunds, activity logs and notifications are never pruned here.
 */
class PruneOldRecords extends Command
{
    public const ACCESS_DAYS = 90;

    public const FAILED_JOB_DAYS = 30;

    private const BATCH = 1000;

    private const MAX_SECONDS = 45;

    protected $signature = 'data:prune';

    protected $description = 'Delete expired cache entries, long expired customer access and old failed jobs.';

    public function handle(): int
    {
        $deadline = now()->addSeconds(self::MAX_SECONDS);
        $deleted = [
            'cache' => $this->prune(fn (): Builder => DB::table('cache')->where('expiration', '<', now()->timestamp), 'key', $deadline),
            'akses pelanggan' => $this->prune(fn (): Builder => DB::table('customer_access_grants')->where('expires_at', '<', now()->subDays(self::ACCESS_DAYS)), 'id', $deadline),
            'tugas gagal' => $this->prune(fn (): Builder => DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(self::FAILED_JOB_DAYS)), 'id', $deadline),
        ];
        foreach ($deleted as $name => $count) {
            $this->line("{$name}: {$count} dihapus");
        }

        return self::SUCCESS;
    }

    /** @param callable(): Builder $old */
    private function prune(callable $old, string $key, \DateTimeInterface $deadline): int
    {
        $total = 0;
        while (now() < $deadline && ($keys = $old()->limit(self::BATCH)->pluck($key))->isNotEmpty()) {
            // The condition is checked again, so an entry renewed in the meantime stays.
            $total += $old()->whereIn($key, $keys)->delete();
        }

        return $total;
    }
}
