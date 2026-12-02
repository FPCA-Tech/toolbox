<?php

namespace App\Models;

use Database\Factories\YoutubeWorshipServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YoutubeWorshipService extends Model
{
    /** @use HasFactory<YoutubeWorshipServiceFactory> */
    use HasFactory;

    protected $table = 'youtube_worship_services';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'video_id',
        'title',
        'preacher',
        'worship_type',
        'is_upcoming',
        'privacy_status',
        'upload_status',
        'scheduled_start',
        'thumbnail',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_upcoming' => 'boolean',
            'scheduled_start' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Services eligible for display: published within the last year or upcoming,
     * excluding private, deleted, failed, or rejected items.
     *
     * @param  Builder<YoutubeWorshipService>  $query
     * @return Builder<YoutubeWorshipService>
     */
    public function scopeDisplayable(Builder $query): Builder
    {
        $now = now();
        $oneYearAgo = $now->copy()->subYear();

        return $query
            ->where(function (Builder $sub) use ($now, $oneYearAgo): void {
                $sub->where('published_at', '>=', $oneYearAgo)
                    ->orWhere('scheduled_start', '>', $now)
                    ->orWhere('is_upcoming', true);
            })
            ->where('privacy_status', '!=', 'private')
            ->whereNotIn('upload_status', ['deleted', 'failed', 'rejected'])
            ->where('title', 'not like', '%Deleted video%')
            ->where('title', 'not like', '%Private video%')
            ->orderByRaw('CASE WHEN is_upcoming = 1 THEN 0 ELSE 1 END')
            ->orderByDesc('published_at');
    }

    /**
     * Serializes the record to the exact shape expected by public/assets/js/recent-services.js.
     *
     * @return array<string, mixed>
     */
    public function toGalleryArray(): array
    {
        return [
            'video_id' => $this->video_id,
            'title' => $this->title,
            'preacher' => $this->preacher,
            'thumbnail' => $this->thumbnail,
            'published_at' => $this->published_at?->format('Y-m-d H:i:s'),
            'worshipType' => $this->worship_type,
            'isUpcoming' => $this->is_upcoming ? 1 : 0,
            'scheduledStart' => $this->scheduled_start?->format('Y-m-d H:i:s'),
        ];
    }
}
