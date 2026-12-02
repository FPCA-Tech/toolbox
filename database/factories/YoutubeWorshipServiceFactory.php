<?php

namespace Database\Factories;

use App\Models\YoutubeWorshipService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<YoutubeWorshipService>
 */
class YoutubeWorshipServiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $videoId = Str::random(11);

        return [
            'video_id' => $videoId,
            'title' => 'Sunday Worship Service — '.fake()->words(3, true),
            'preacher' => 'Rev. Taylor Hall',
            'worship_type' => 'Contemporary',
            'is_upcoming' => false,
            'privacy_status' => 'public',
            'upload_status' => 'processed',
            'scheduled_start' => null,
            'thumbnail' => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
        ];
    }
}
