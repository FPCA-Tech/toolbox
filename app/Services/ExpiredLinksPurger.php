<?php

namespace App\Services;

use App\Models\RedirectLink;
use Illuminate\Support\Facades\Storage;

class ExpiredLinksPurger
{
    /**
     * Removes redirect records older than $retentionDays while preserving each slug's active live link,
     * and deletes any associated PDF files from the uploads disk.
     *
     * @return array{deleted_rows: int, purged_files: int, protected_ids: list<int>}
     */
    public function purge(int $retentionDays = 14, bool $dryRun = false): array
    {
        $now = now();
        $retentionCutoff = $now->copy()->subDays(max(1, $retentionDays));

        $protectedIds = RedirectLink::activeIdsPerSlug($now);

        $expiredQuery = RedirectLink::query()
            ->where('active_at', '<', $retentionCutoff);

        if ($protectedIds !== []) {
            $expiredQuery->whereNotIn('id', $protectedIds);
        }

        $uploadUrls = (clone $expiredQuery)
            ->where('target_url', 'like', '%/uploads/%')
            ->pluck('target_url');

        $uploadsDisk = Storage::disk('uploads');
        $purgedFilesCount = 0;

        foreach ($uploadUrls as $linkUrl) {
            $urlPath = parse_url((string) $linkUrl, PHP_URL_PATH) ?: '';
            $fileName = basename($urlPath);

            if ($fileName === '' || $fileName === '.gitkeep') {
                continue;
            }

            if ($uploadsDisk->exists($fileName)) {
                if ($dryRun || $uploadsDisk->delete($fileName)) {
                    $purgedFilesCount++;
                }
            }
        }

        $deletedRows = $dryRun
            ? (clone $expiredQuery)->count()
            : $expiredQuery->delete();

        return [
            'deleted_rows' => $deletedRows,
            'purged_files' => $purgedFilesCount,
            'protected_ids' => $protectedIds,
        ];
    }
}
