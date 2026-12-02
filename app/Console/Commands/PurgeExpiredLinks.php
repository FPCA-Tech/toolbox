<?php

namespace App\Console\Commands;

use App\Services\ExpiredLinksPurger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurgeExpiredLinks extends Command
{
    protected $signature = 'links:purge-expired
                            {--days= : Retention period in days (defaults to toolbox.redirect.retention_days)}
                            {--dry-run : Preview how many records and files would be removed without deleting}';

    protected $description = 'Purge expired redirect links and their uploaded PDFs while preserving each slug\'s active live link';

    public function handle(ExpiredLinksPurger $purger): int
    {
        $daysOption = $this->option('days');
        $retentionDays = $daysOption !== null
            ? max(1, (int) $daysOption)
            : (int) config('toolbox.redirect.retention_days', 14);

        $dryRun = (bool) $this->option('dry-run');

        $this->info('['.now()->format('Y-m-d H:i:s').'] Initializing automated data pruning pass'.($dryRun ? ' (dry run)' : '').'...');

        try {
            $result = $purger->purge($retentionDays, $dryRun);
            $verb = $dryRun ? 'Would purge' : 'Purged';

            $this->info('['.now()->format('Y-m-d H:i:s')."] Success! {$verb} {$result['deleted_rows']} expired records and {$result['purged_files']} uploaded files.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Expired redirect links purge failed', ['error' => $e->getMessage()]);
            $this->error('['.now()->format('Y-m-d H:i:s').'] CRITICAL PRUNING EXCEPTION: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
