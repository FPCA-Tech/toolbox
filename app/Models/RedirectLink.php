<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RedirectLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedirectLink extends Model
{
    /** @use HasFactory<RedirectLinkFactory> */
    use HasFactory;

    protected $table = 'redirect_links';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'target_url',
        'active_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active_at' => 'datetime',
        ];
    }

    public static function resolveActiveTarget(string $slug, ?CarbonInterface $at = null): ?string
    {
        $now = $at ?? now();

        return self::query()
            ->where('slug', $slug)
            ->where('active_at', '<=', $now)
            ->orderByDesc('active_at')
            ->orderByDesc('id')
            ->value('target_url');
    }

    /**
     * Returns the single active live record ID per slug so current live routes are never pruned.
     *
     * @return list<int>
     */
    public static function activeIdsPerSlug(?CarbonInterface $at = null): array
    {
        $now = $at ?? now();

        $latestPerSlug = self::query()
            ->selectRaw('slug, MAX(active_at) AS max_active_at')
            ->where('active_at', '<=', $now)
            ->groupBy('slug');

        return self::query()
            ->from('redirect_links as r1')
            ->joinSub($latestPerSlug, 'r2', function ($join): void {
                $join->on('r1.slug', '=', 'r2.slug')
                    ->on('r1.active_at', '=', 'r2.max_active_at');
            })
            ->selectRaw('MAX(r1.id) AS active_id')
            ->groupBy('r1.slug')
            ->pluck('active_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
