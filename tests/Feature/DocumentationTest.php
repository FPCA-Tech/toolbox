<?php

namespace Tests\Feature;

use App\Models\DocImage;
use App\Models\DocPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_admin_docs_routes(): void
    {
        $page = DocPage::factory()->create();

        $this->get('/tools/docs')->assertRedirect('/login');
        $this->get('/tools/docs/create')->assertRedirect('/login');
        $this->post('/tools/docs', ['title' => 'Unauthorized'])->assertRedirect('/login');
        $this->get("/tools/docs/{$page->id}/edit")->assertRedirect('/login');
        $this->post('/tools/docs/images')->assertRedirect('/login');
    }

    public function test_admin_can_create_hierarchical_pages_with_auto_and_custom_slugs(): void
    {
        $admin = User::factory()->create();

        // Create top-level page with auto-generated slug
        $this->actingAs($admin)
            ->post('/tools/docs', [
                'title' => 'Fellowship Hall Audio',
                'slug' => '',
                'content' => "## Welcome\n\nSoundboard overview.",
                'sort_order' => 1,
                'is_published' => '1',
            ])
            ->assertRedirect();

        $parent = DocPage::query()->where('full_path', 'fellowship-hall-audio')->firstOrFail();
        $this->assertSame('fellowship-hall-audio', $parent->slug);
        $this->assertTrue($parent->is_published);
        $this->assertSame($admin->id, $parent->created_by);

        // Create child page with custom slug
        $this->actingAs($admin)
            ->post('/tools/docs', [
                'title' => 'Behringer X32 Routing',
                'slug' => 'x32-routing',
                'parent_id' => $parent->id,
                'content' => "### Bus Sends\n\nConfigure **Monitor Mixes**.",
                'sort_order' => 0,
                'is_published' => '1',
            ])
            ->assertRedirect();

        $child = DocPage::query()->where('slug', 'x32-routing')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('fellowship-hall-audio/x32-routing', $child->full_path);

        // Admin index renders hierarchy
        $this->actingAs($admin)
            ->get('/tools/docs')
            ->assertOk()
            ->assertSee('Fellowship Hall Audio')
            ->assertSee('Behringer X32 Routing')
            ->assertSee('/docs/fellowship-hall-audio/x32-routing');
    }

    public function test_updating_parent_slug_cascades_to_all_descendant_paths(): void
    {
        $admin = User::factory()->create();

        $root = DocPage::factory()->create([
            'title' => 'Audio',
            'slug' => 'audio',
            'full_path' => 'audio',
        ]);
        $child = DocPage::factory()->childOf($root)->create([
            'title' => 'Mixers',
            'slug' => 'mixers',
            'full_path' => 'audio/mixers',
        ]);
        $grandChild = DocPage::factory()->childOf($child)->create([
            'title' => 'X32',
            'slug' => 'x32',
            'full_path' => 'audio/mixers/x32',
        ]);

        $this->actingAs($admin)
            ->patch("/tools/docs/{$root->id}", [
                'title' => 'Sound Systems',
                'slug' => 'sound',
                'parent_id' => null,
                'sort_order' => 0,
                'is_published' => '1',
                'content' => 'Updated overview',
            ])
            ->assertRedirect(route('admin.docs.edit', $root));

        $this->assertSame('sound', $root->fresh()->full_path);
        $this->assertSame('sound/mixers', $child->fresh()->full_path);
        $this->assertSame('sound/mixers/x32', $grandChild->fresh()->full_path);
    }

    public function test_validation_blocks_duplicate_paths_and_circular_parent_relationships(): void
    {
        $admin = User::factory()->create();

        $parent = DocPage::factory()->create([
            'title' => 'Lighting',
            'slug' => 'lighting',
            'full_path' => 'lighting',
        ]);
        $child = DocPage::factory()->childOf($parent)->create([
            'title' => 'DMX Patch',
            'slug' => 'dmx-patch',
            'full_path' => 'lighting/dmx-patch',
        ]);

        // Duplicate slug at same parent level
        $this->actingAs($admin)
            ->post('/tools/docs', [
                'title' => 'Duplicate Lighting',
                'slug' => 'lighting',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('slug');

        // Self-parenting rejected
        $this->actingAs($admin)
            ->patch("/tools/docs/{$parent->id}", [
                'title' => 'Lighting',
                'slug' => 'lighting',
                'parent_id' => $parent->id,
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('parent_id');

        // Descendant parenting rejected (circular cycle)
        $this->actingAs($admin)
            ->patch("/tools/docs/{$parent->id}", [
                'title' => 'Lighting',
                'slug' => 'lighting',
                'parent_id' => $child->id,
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_deleting_parent_promotes_children_and_resolves_slug_collisions(): void
    {
        $admin = User::factory()->create();

        // Existing root page with slug 'setup' to force collision resolution when promoting child
        $existingRoot = DocPage::factory()->create([
            'title' => 'Existing Setup',
            'slug' => 'setup',
            'full_path' => 'setup',
        ]);

        $parent = DocPage::factory()->create([
            'title' => 'Livestream',
            'slug' => 'livestream',
            'full_path' => 'livestream',
        ]);
        $child = DocPage::factory()->childOf($parent)->create([
            'title' => 'Camera Setup',
            'slug' => 'setup',
            'full_path' => 'livestream/setup',
        ]);
        $grandChild = DocPage::factory()->childOf($child)->create([
            'title' => 'PTZ Presets',
            'slug' => 'ptz-presets',
            'full_path' => 'livestream/setup/ptz-presets',
        ]);

        $this->actingAs($admin)
            ->delete("/tools/docs/{$parent->id}")
            ->assertRedirect(route('admin.docs.index'));

        $this->assertDatabaseMissing('doc_pages', ['id' => $parent->id]);
        $this->assertDatabaseHas('doc_pages', ['id' => $existingRoot->id, 'full_path' => 'setup']);

        $child->refresh();
        $grandChild->refresh();

        $this->assertNull($child->parent_id);
        $this->assertSame('setup-2', $child->slug);
        $this->assertSame('setup-2', $child->full_path);
        $this->assertSame('setup-2/ptz-presets', $grandChild->full_path);
    }

    public function test_admin_can_reorder_sibling_pages(): void
    {
        $admin = User::factory()->create();

        $first = DocPage::factory()->create(['title' => 'Alpha', 'slug' => 'alpha', 'full_path' => 'alpha', 'sort_order' => 0]);
        $second = DocPage::factory()->create(['title' => 'Beta', 'slug' => 'beta', 'full_path' => 'beta', 'sort_order' => 0]);

        $this->actingAs($admin)
            ->post("/tools/docs/{$second->id}/reorder", ['direction' => 'up'])
            ->assertRedirect(route('admin.docs.index'));

        $this->assertSame(0, $second->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);
    }

    public function test_admin_can_upload_list_and_delete_doc_images(): void
    {
        Storage::fake('uploads');
        $admin = User::factory()->create();
        $page = DocPage::factory()->create();

        $imageFile = UploadedFile::fake()->image('soundboard-rack.png', 800, 600);

        $uploadResponse = $this->actingAs($admin)
            ->postJson('/tools/docs/images', [
                'image' => $imageFile,
                'doc_page_id' => $page->id,
            ]);

        $uploadResponse->assertCreated()
            ->assertJsonStructure([
                'image' => ['id', 'url', 'markdown', 'original_name', 'alt_text', 'delete_url'],
            ]);

        $imageRecord = DocImage::query()->firstOrFail();
        Storage::disk('uploads')->assertExists($imageRecord->disk_path);
        $this->assertStringStartsWith('/uploads/docs/', $imageRecord->url);
        $this->assertStringContainsString($imageRecord->url, $uploadResponse->json('image.markdown'));

        // Rejects non-image uploads (e.g. SVG / PDF)
        $badFile = UploadedFile::fake()->create('script.svg', 10, 'image/svg+xml');
        $this->actingAs($admin)
            ->postJson('/tools/docs/images', ['image' => $badFile])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        // Listing returns uploaded image
        $this->actingAs($admin)
            ->getJson('/tools/docs/images')
            ->assertOk()
            ->assertJsonCount(1, 'images');

        // Deleting removes both DB row and file from disk
        $this->actingAs($admin)
            ->deleteJson("/tools/docs/images/{$imageRecord->id}")
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('doc_images', ['id' => $imageRecord->id]);
        Storage::disk('uploads')->assertMissing($imageRecord->disk_path);
    }

    public function test_public_docs_renders_published_hierarchy_markdown_images_and_hides_drafts(): void
    {
        $admin = User::factory()->create();

        $parent = DocPage::factory()->create([
            'title' => 'Audio Booth',
            'slug' => 'audio',
            'full_path' => 'audio',
            'content' => "Welcome to the audio booth.\n\n![Mixer](/uploads/docs/2026/12/mixer.png)",
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $child = DocPage::factory()->childOf($parent)->create([
            'title' => 'Startup Checklist',
            'slug' => 'startup',
            'full_path' => 'audio/startup',
            'content' => "- [x] Turn on rack power\n- [ ] Unmute wireless mics",
            'sort_order' => 0,
            'is_published' => true,
        ]);

        $draftRoot = DocPage::factory()->draft()->create([
            'title' => 'Secret Draft Section',
            'slug' => 'secret-draft',
            'full_path' => 'secret-draft',
            'content' => 'Work in progress notes.',
        ]);

        $childUnderDraft = DocPage::factory()->childOf($draftRoot)->create([
            'title' => 'Hidden Child Page',
            'slug' => 'hidden-child',
            'full_path' => 'secret-draft/hidden-child',
            'is_published' => true,
        ]);

        // Public hub shows published section & child, hides draft & child under draft
        $this->get('/docs')
            ->assertOk()
            ->assertSee('Audio Booth')
            ->assertSee('Startup Checklist')
            ->assertDontSee('Secret Draft Section')
            ->assertDontSee('Hidden Child Page');

        // Public search finds matching published page, never drafts
        $this->get('/docs?q=wireless')
            ->assertOk()
            ->assertSee('Startup Checklist')
            ->assertDontSee('Secret Draft Section');

        // Public parent page renders Markdown image, child cards, and Next link
        $this->get('/docs/audio')
            ->assertOk()
            ->assertSee('Audio Booth')
            ->assertSee('<img src="/uploads/docs/2026/12/mixer.png" alt="Mixer"', false)
            ->assertSee('In This Section')
            ->assertSee('Startup Checklist');

        // Public child page renders breadcrumbs, checklist, and Previous link
        $this->get('/docs/audio/startup')
            ->assertOk()
            ->assertSee('Startup Checklist')
            ->assertSee('Audio Booth')
            ->assertSee('Turn on rack power');

        // Guests get 404 for drafts and pages under draft parents
        $this->get('/docs/secret-draft')->assertNotFound();
        $this->get('/docs/secret-draft/hidden-child')->assertNotFound();

        // Authenticated admin can preview draft pages with Draft Preview banner
        $this->actingAs($admin)
            ->get('/docs/secret-draft')
            ->assertOk()
            ->assertSee('Draft Preview')
            ->assertSee('Secret Draft Section');

        $this->actingAs($admin)
            ->get('/docs/secret-draft/hidden-child')
            ->assertOk()
            ->assertSee('Draft Preview')
            ->assertSee('Hidden Child Page');
    }

    public function test_landing_page_and_admin_dashboard_link_to_documentation(): void
    {
        $admin = User::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Tech Documentation')
            ->assertSee(route('docs.index'), false);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Documentation Manager')
            ->assertSee(route('admin.docs.index'), false);
    }
}
