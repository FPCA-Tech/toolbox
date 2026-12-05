<?php

namespace Tests\Feature;

use App\Models\RedirectLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedirectLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_redirect_resolves_latest_active_link_with_no_store_headers(): void
    {
        RedirectLink::factory()->create([
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/oldVideo?autoplay=1',
            'active_at' => now()->subDays(2),
        ]);

        RedirectLink::factory()->create([
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/currentVideo?autoplay=1',
            'active_at' => now()->subHour(),
        ]);

        RedirectLink::factory()->create([
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/futureVideo?autoplay=1',
            'active_at' => now()->addDay(),
        ]);

        $response = $this->get('/redirect/livestream');

        $response->assertRedirect('https://www.youtube.com/embed/currentVideo?autoplay=1');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    public function test_public_redirect_falls_back_when_slug_has_no_active_link(): void
    {
        $this->get('/redirect/nonexistent')
            ->assertRedirect('https://fpcallentown.org/');

        $this->get('/redirect')
            ->assertRedirect('https://fpcallentown.org/');
    }

    public function test_admin_can_schedule_youtube_url_and_pdf_redirects_and_delete(): void
    {
        Storage::fake('uploads');
        $admin = User::factory()->create();

        // 1. Schedule YouTube livestream
        $this->actingAs($admin)
            ->post('/tools/links', [
                'slug' => 'livestream',
                'youtube_id' => 'abc123XYZ',
                'active_at' => now()->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.links.index'));

        $this->assertDatabaseHas('redirect_links', [
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/abc123XYZ?autoplay=1',
        ]);

        // 2. Removed 'announcements' slug is rejected by validation
        $this->actingAs($admin)
            ->post('/tools/links', [
                'slug' => 'announcements',
                'target_url' => 'https://fpcallentown.org/announcements',
                'active_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('slug');

        // 3. Schedule PDF upload for a configured non-livestream slug
        config(['toolbox.redirect.allowed_slugs' => [
            ...config('toolbox.redirect.allowed_slugs', []),
            'bulletin' => 'Bulletin',
        ]]);

        $pdf = UploadedFile::fake()->create('sunday-bulletin.pdf', 120, 'application/pdf');
        $this->actingAs($admin)
            ->post('/tools/links', [
                'slug' => 'bulletin',
                'pdf' => $pdf,
                'active_at' => now()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.links.index'));

        $pdfLink = RedirectLink::where('slug', 'bulletin')->firstOrFail();
        $this->assertStringContainsString('/uploads/', $pdfLink->target_url);
        $uploadedFileName = basename((string) parse_url($pdfLink->target_url, PHP_URL_PATH));
        Storage::disk('uploads')->assertExists($uploadedFileName);

        // 4. Delete link
        $this->actingAs($admin)
            ->delete("/tools/links/{$pdfLink->id}")
            ->assertRedirect(route('admin.links.index'));

        $this->assertDatabaseMissing('redirect_links', ['id' => $pdfLink->id]);
    }

    public function test_purge_expired_links_command_preserves_active_live_links_and_removes_expired_pdfs(): void
    {
        Storage::fake('uploads');
        Storage::disk('uploads')->put('old_bulletin.pdf', '%PDF-1.4 old');
        Storage::disk('uploads')->put('still_live.pdf', '%PDF-1.4 live');

        // Expired row for bulletin (superseded by a newer live row)
        $expired = RedirectLink::factory()->create([
            'slug' => 'bulletin',
            'target_url' => 'https://tools.fpca.tech/uploads/old_bulletin.pdf',
            'active_at' => now()->subDays(30),
        ]);

        // Current live row for bulletin (even if >14 days old, it must be protected!)
        $liveOld = RedirectLink::factory()->create([
            'slug' => 'bulletin',
            'target_url' => 'https://tools.fpca.tech/uploads/still_live.pdf',
            'active_at' => now()->subDays(20),
        ]);

        // Future scheduled row (must not be deleted)
        $future = RedirectLink::factory()->create([
            'slug' => 'bulletin',
            'target_url' => 'https://fpcallentown.org/next-week',
            'active_at' => now()->addDays(3),
        ]);

        // Dry run should not delete anything
        $this->artisan('links:purge-expired', ['--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseHas('redirect_links', ['id' => $expired->id]);
        Storage::disk('uploads')->assertExists('old_bulletin.pdf');

        // Real purge
        $this->artisan('links:purge-expired')->assertSuccessful();

        $this->assertDatabaseMissing('redirect_links', ['id' => $expired->id]);
        $this->assertDatabaseHas('redirect_links', ['id' => $liveOld->id]);
        $this->assertDatabaseHas('redirect_links', ['id' => $future->id]);

        Storage::disk('uploads')->assertMissing('old_bulletin.pdf');
        Storage::disk('uploads')->assertExists('still_live.pdf');
    }
}
