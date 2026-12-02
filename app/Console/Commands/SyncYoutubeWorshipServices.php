<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Services\YoutubeWorshipServicesSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncYoutubeWorshipServices extends Command
{
    protected $signature = 'youtube:sync-worship-services
                            {--force : Ignore the CACHE_TIME cooldown and force a sync immediately}';

    protected $description = 'Sync worship service videos from the configured YouTube playlist into the database';

    public function handle(YoutubeWorshipServicesSync $syncService): int
    {
        $lock = Cache::lock('youtube_worship_services_sync', 300);

        if (! $lock->get()) {
            $this->error('Sync already running — exiting.');

            return self::FAILURE;
        }

        try {
            $cacheTime = (int) config('toolbox.youtube.cache_time', 3600);
            $lastSync = (int) SiteSetting::getValue('last_youtube_worship_services_sync', 0);

            if (! $this->option('force') && $cacheTime > 0 && (time() - $lastSync) < $cacheTime) {
                $this->info("Skipping — last sync was less than {$cacheTime}s ago.");

                return self::SUCCESS;
            }

            $result = $syncService->run();

            if ($result['synced'] === 0 && $result['deleted'] === 0) {
                $this->info('No playlist items returned; nothing to sync.');
            } else {
                $this->info("Synced {$result['synced']} playlist items (removed {$result['deleted']} unavailable items).");
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('YouTube worship services sync failed', ['error' => $e->getMessage()]);
            $this->error('Sync failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
