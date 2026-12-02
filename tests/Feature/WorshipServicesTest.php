<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\YoutubeWorshipService;
use App\Services\YoutubeWorshipServicesSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorshipServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_embed_gallery_displays_only_eligible_services(): void
    {
        YoutubeWorshipService::factory()->create([
            'video_id' => 'visible123',
            'title' => 'Sunday Contemporary Service',
            'preacher' => 'Rev. Taylor Hall',
            'worship_type' => 'Contemporary',
            'published_at' => now()->subDays(3),
        ]);

        YoutubeWorshipService::factory()->create([
            'video_id' => 'private123',
            'title' => 'Private Service',
            'privacy_status' => 'private',
            'published_at' => now()->subDays(1),
        ]);

        YoutubeWorshipService::factory()->create([
            'video_id' => 'ancient123',
            'title' => 'Two Years Ago Service',
            'published_at' => now()->subYears(2),
            'is_upcoming' => false,
        ]);

        $this->get('/embed/recent-worship-services')
            ->assertOk()
            ->assertSee('Sunday Contemporary Service')
            ->assertDontSee('Private Service')
            ->assertDontSee('Two Years Ago Service');
    }

    public function test_youtube_tag_parser_extracts_multiple_preachers_and_worship_type(): void
    {
        [$preacher, $worshipType] = YoutubeWorshipServicesSync::parseTags([
            'church',
            'preacher:Rev. Taylor Hall',
            'Preacher: Rev. Stephanie Anthony',
            'worshipType:Contemporary',
        ]);

        $this->assertSame('Rev. Taylor Hall, Rev. Stephanie Anthony', $preacher);
        $this->assertSame('Contemporary', $worshipType);
    }

    public function test_youtube_sync_command_upserts_videos_scrubs_deleted_and_respects_cooldown(): void
    {
        config([
            'toolbox.youtube.api_key' => 'test-key',
            'toolbox.youtube.playlist_id' => 'PLtest123',
            'toolbox.youtube.cache_time' => 3600,
        ]);

        // Seed a previously synced video that is now deleted from the playlist
        YoutubeWorshipService::factory()->create([
            'video_id' => 'deletedVid1',
            'title' => 'Old Title',
        ]);

        Http::fake([
            'https://www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
                'items' => [
                    [
                        'snippet' => [
                            'resourceId' => ['videoId' => 'goodVid1'],
                            'title' => 'Sunday Traditional Worship',
                            'publishedAt' => '2026-11-29T15:00:00Z',
                            'thumbnails' => ['high' => ['url' => 'https://i.ytimg.com/vi/goodVid1/hqdefault.jpg']],
                        ],
                    ],
                    [
                        'snippet' => [
                            'resourceId' => ['videoId' => 'deletedVid1'],
                            'title' => 'Deleted video',
                            'publishedAt' => '2026-11-22T15:00:00Z',
                        ],
                    ],
                ],
            ]),
            'https://www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    [
                        'id' => 'goodVid1',
                        'snippet' => [
                            'tags' => ['preacher:Rev. Stephanie Anthony', 'worshipType:Traditional'],
                            'liveBroadcastContent' => 'upcoming',
                        ],
                        'liveStreamingDetails' => [
                            'scheduledStartTime' => '2026-12-06T14:30:00Z',
                        ],
                        'status' => [
                            'privacyStatus' => 'public',
                            'uploadStatus' => 'processed',
                        ],
                    ],
                ],
            ]),
        ]);

        $this->artisan('youtube:sync-worship-services', ['--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('youtube_worship_services', ['video_id' => 'deletedVid1']);
        $this->assertDatabaseHas('youtube_worship_services', [
            'video_id' => 'goodVid1',
            'title' => 'Sunday Traditional Worship',
            'preacher' => 'Rev. Stephanie Anthony',
            'worship_type' => 'Traditional',
            'is_upcoming' => 1,
            'scheduled_start' => '2026-12-06 09:30:00', // 14:30 UTC -> 09:30 EST (America/New_York)
        ]);

        $this->assertGreaterThan(0, (int) SiteSetting::getValue('last_youtube_worship_services_sync'));

        // Running without --force immediately afterwards should skip due to CACHE_TIME cooldown
        $this->artisan('youtube:sync-worship-services')
            ->expectsOutputToContain('Skipping')
            ->assertSuccessful();
    }
}
