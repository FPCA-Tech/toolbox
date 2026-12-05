<?php

namespace Tests\Feature;

use App\Http\Controllers\LogbookController;
use App\Mail\TechIssueFlaggedMail;
use App\Models\TechLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicLogbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_logbook_renders_without_authentication(): void
    {
        TechLog::factory()->create([
            'service_key' => 'fellowship_hall',
            'volunteer_name' => 'Alex M.',
            'notes' => 'Everything sounded crisp today.',
        ]);

        TechLog::factory()->flagged('urgent', 'open')->create([
            'issue_summary' => 'Handheld Mic 2 battery clip broken',
        ]);

        $this->get('/logbook')
            ->assertOk()
            ->assertSee('Log a Service or Rehearsal')
            ->assertSee('Everything sounded crisp today.')
            ->assertSee('Handheld Mic 2 battery clip broken');
    }

    public function test_volunteer_can_submit_normal_log_entry(): void
    {
        Mail::fake();

        $response = $this->post('/logbook', [
            '_form_token' => LogbookController::generateFormToken(now()->subSeconds(10)->timestamp),
            'service_key' => 'sanctuary',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Jamie K.',
            'outcome' => 'good',
            'notes' => 'Smooth traditional service.',
        ]);

        $response->assertRedirect(route('logbook.index'));
        $response->assertSessionHas('submitted', true);
        $response->assertSessionHas('flagged', false);

        $this->assertDatabaseHas('tech_logs', [
            'service_key' => 'sanctuary',
            'tech_post' => 'audio',
            'volunteer_name' => 'Jamie K.',
            'outcome' => 'good',
            'is_issue' => false,
            'issue_status' => null,
        ]);

        Mail::assertNothingSent();
    }

    public function test_flagged_issue_sends_email_and_auto_summarizes_notes(): void
    {
        Mail::fake();
        config(['toolbox.logbook.notify_email' => 'director@fpca.tech, backup@fpca.tech']);

        $response = $this->post('/logbook', [
            '_form_token' => LogbookController::generateFormToken(now()->subSeconds(10)->timestamp),
            'service_key' => 'fellowship_hall',
            'tech_post' => 'lighting',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Sam T.',
            'outcome' => 'bad',
            'notes' => "Stage left wash light flickered during worship.\nChecked DMX cable after service.",
            'is_issue' => '1',
            'issue_summary' => '',
            'severity' => 'urgent',
        ]);

        $response->assertRedirect(route('logbook.index'));
        $response->assertSessionHas('flagged', true);

        $log = TechLog::firstOrFail();
        $this->assertTrue($log->is_issue);
        $this->assertSame('open', $log->issue_status);
        $this->assertSame('urgent', $log->severity);
        $this->assertSame('Stage left wash light flickered during worship.', $log->issue_summary);
        $this->assertNotNull($log->notified_at);
        $this->assertNull($log->notification_error);

        Mail::assertSent(TechIssueFlaggedMail::class, function (TechIssueFlaggedMail $mail) use ($log): bool {
            return $mail->log->id === $log->id
                && $mail->hasTo('director@fpca.tech')
                && $mail->hasTo('backup@fpca.tech');
        });
    }

    public function test_invalid_role_for_location_is_rejected(): void
    {
        $this->from('/logbook')
            ->post('/logbook', [
                '_form_token' => LogbookController::generateFormToken(now()->subSeconds(10)->timestamp),
                'service_key' => 'sanctuary',
                'tech_post' => 'lighting', // Only valid in fellowship_hall
                'service_date' => now()->toDateString(),
                'volunteer_name' => 'Sam T.',
                'outcome' => 'good',
                'notes' => 'Test note',
            ])
            ->assertRedirect('/logbook')
            ->assertSessionHasErrors('tech_post');

        $this->assertDatabaseCount('tech_logs', 0);
    }

    public function test_honeypot_silently_discards_spam_submissions(): void
    {
        Mail::fake();

        $this->post('/logbook', [
            'website' => 'https://spam.example.com',
            'service_key' => 'fellowship_hall',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Bot',
            'outcome' => 'bad',
            'notes' => 'Buy cheap stuff',
            'is_issue' => '1',
        ])->assertRedirect(route('logbook.index'));

        $this->assertDatabaseCount('tech_logs', 0);
        Mail::assertNothingSent();
    }

    public function test_public_history_supports_legacy_service_aliases_and_hides_private_admin_notes(): void
    {
        TechLog::factory()->create([
            'service_key' => 'fellowship_sunday', // Legacy alias for fellowship_hall
            'volunteer_name' => 'Legacy User',
            'notes' => 'Legacy entry note',
            'admin_notes' => 'TOP_SECRET_PRIVATE_NOTE',
            'show_admin_notes_public' => false,
        ]);

        TechLog::factory()->create([
            'service_key' => 'chapel',
            'volunteer_name' => 'Chapel User',
            'notes' => 'Chapel entry note',
            'admin_notes' => 'PUBLIC_VISIBLE_DIRECTOR_NOTE',
            'show_admin_notes_public' => true,
        ]);

        // Filtering by fellowship_hall must include fellowship_sunday legacy records.
        $this->get('/logbook/history?location=fellowship_hall')
            ->assertOk()
            ->assertSee('Legacy entry note')
            ->assertDontSee('Chapel entry note')
            ->assertDontSee('TOP_SECRET_PRIVATE_NOTE');

        // Public search must NOT match private admin_notes.
        $this->get('/logbook/history?q=TOP_SECRET_PRIVATE_NOTE')
            ->assertOk()
            ->assertDontSee('Legacy entry note');

        // Public search SHOULD match publicly shared admin_notes, linking to full entry instead of showing full text inline.
        $this->get('/logbook/history?q=PUBLIC_VISIBLE_DIRECTOR_NOTE')
            ->assertOk()
            ->assertSee('Chapel entry note')
            ->assertSee('Tech Director note available');

        $this->get('/logbook/history?location=chapel')
            ->assertOk()
            ->assertSee('Chapel entry note')
            ->assertSee('Tech Director note available')
            ->assertDontSee('PUBLIC_VISIBLE_DIRECTOR_NOTE');
    }

    public function test_public_single_entry_view_hides_private_notes_and_handles_404(): void
    {
        $privateEntry = TechLog::factory()->create([
            'admin_notes' => 'Private internal troubleshooting note',
            'show_admin_notes_public' => false,
        ]);

        $this->get("/logbook/{$privateEntry->id}")
            ->assertOk()
            ->assertSee($privateEntry->notes)
            ->assertDontSee('Private internal troubleshooting note');

        $this->get('/logbook/999999')
            ->assertNotFound()
            ->assertSee('Logbook entry not found');
    }

    public function test_legacy_logbook_php_urls_redirect(): void
    {
        $entry = TechLog::factory()->create();

        $this->get('/logbook/history.php?location=sanctuary')
            ->assertRedirect('/logbook/history?location=sanctuary');

        $this->get("/logbook/view.php?id={$entry->id}&from=history")
            ->assertRedirect("/logbook/{$entry->id}?from=history");
    }

    public function test_public_views_render_markdown_for_public_admin_notes_and_escape_html(): void
    {
        $entry = TechLog::factory()->flagged('normal', 'open')->create([
            'service_date' => now()->toDateString(),
            'issue_summary' => 'Stage monitor hum',
            'admin_notes' => "**Fixed** with new `DI box`.\n\n- Tested at soundcheck\n<script>alert(1)</script>",
            'show_admin_notes_public' => true,
        ]);

        // Sidebar and history previews link to full page instead of showing full resolution notes inline.
        foreach (['/logbook', '/logbook/history'] as $listUrl) {
            $this->get($listUrl)
                ->assertOk()
                ->assertSee('Tech Director note available')
                ->assertDontSee('<strong>Fixed</strong>', false)
                ->assertDontSee('<code>DI box</code>', false);
        }

        // Full entry view renders Markdown nicely and escapes raw HTML.
        $this->get("/logbook/{$entry->id}")
            ->assertOk()
            ->assertSee('<strong>Fixed</strong>', false)
            ->assertSee('<code>DI box</code>', false)
            ->assertSee('<li>Tested at soundcheck', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_location_deep_links_prefill_location_and_limit_roles(): void
    {
        $this->get('/logbook/sanctuary')
            ->assertOk()
            ->assertViewHas('selectedService', 'sanctuary')
            ->assertViewHas('selectedPost', '')
            ->assertViewHas('deepLinkLocation', 'sanctuary')
            ->assertViewHas('deepLinkRole', null)
            ->assertViewHas('selectedPosts', TechLog::services()['sanctuary']['posts'])
            ->assertSee('Pre-filled for Sanctuary')
            ->assertSee('Sanctuary — Tech Team Logbook');

        $this->get('/logbook/fellowship-hall')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', '')
            ->assertSee('Pre-filled for Fellowship Hall');

        $this->get('/logbook/fellowship_hall')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', '');

        $this->get('/logbook/chapel')
            ->assertOk()
            ->assertViewHas('selectedService', 'chapel')
            ->assertViewHas('selectedPost', '')
            ->assertSee('Pre-filled for Chapel');
    }

    public function test_location_and_role_deep_links_prefill_both(): void
    {
        $this->get('/logbook/fellowship-hall/lighting')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', 'lighting')
            ->assertViewHas('deepLinkLocation', 'fellowship_hall')
            ->assertViewHas('deepLinkRole', 'lighting')
            ->assertSee('Pre-filled for Fellowship Hall · Lighting')
            ->assertSee('Fellowship Hall · Lighting — Tech Team Logbook');

        $this->get('/logbook/sanctuary/slides')
            ->assertOk()
            ->assertViewHas('selectedService', 'sanctuary')
            ->assertViewHas('selectedPost', 'slides');

        $this->get('/logbook/chapel/livestream')
            ->assertOk()
            ->assertViewHas('selectedService', 'chapel')
            ->assertViewHas('selectedPost', 'livestream')
            ->assertViewHas('logbookBasePath', '/logbook')
            ->assertViewHas('servicesForJs', function (array $servicesForJs): bool {
                return ($servicesForJs['fellowship_hall']['slug'] ?? null) === 'fellowship-hall'
                    && ($servicesForJs['sanctuary']['slug'] ?? null) === 'sanctuary'
                    && ($servicesForJs['chapel']['slug'] ?? null) === 'chapel';
            })
            ->assertSee('id="deepLinkLocationInput" value="chapel"', false)
            ->assertSee('id="deepLinkRoleInput" value="livestream"', false)
            ->assertSee('window.history.replaceState', false);
    }

    public function test_query_parameter_deep_links_prefill_and_ignore_invalid_values(): void
    {
        $this->get('/logbook?location=sanctuary&role=audio')
            ->assertOk()
            ->assertViewHas('selectedService', 'sanctuary')
            ->assertViewHas('selectedPost', 'audio')
            ->assertSee('Pre-filled for Sanctuary · Audio');

        $this->get('/logbook?location=fellowship-hall')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', '');

        // Invalid role for location is gracefully ignored on query params
        $this->get('/logbook?location=sanctuary&role=lighting')
            ->assertOk()
            ->assertViewHas('selectedService', 'sanctuary')
            ->assertViewHas('selectedPost', '');

        // Unknown location falls back to default
        $this->get('/logbook?location=unknown')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', '');
    }

    public function test_invalid_path_deep_links_return_404(): void
    {
        $this->get('/logbook/nonexistent')->assertNotFound();
        $this->get('/logbook/sanctuary/lighting')->assertNotFound();
        $this->get('/logbook/chapel/slides')->assertNotFound();
        $this->get('/logbook/sanctuary/unknown')->assertNotFound();
    }

    public function test_submitting_from_deep_link_preserves_deep_link_and_validation_old_input(): void
    {
        Mail::fake();
        $validToken = LogbookController::generateFormToken(now()->subSeconds(10)->timestamp);

        $this->post('/logbook', [
            '_form_token' => $validToken,
            'deep_link_location' => 'sanctuary',
            'deep_link_role' => 'audio',
            'service_key' => 'sanctuary',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Jamie K.',
            'outcome' => 'good',
            'notes' => 'Sanctuary audio ran cleanly.',
        ])->assertRedirect(route('logbook.deep-link', ['location' => 'sanctuary', 'role' => 'audio']))
            ->assertSessionHas('submitted', true);

        $this->post('/logbook', [
            '_form_token' => $validToken,
            'deep_link_location' => 'chapel',
            'service_key' => 'chapel',
            'tech_post' => 'livestream',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Sam T.',
            'outcome' => 'good',
            'notes' => 'Chapel stream ran smoothly.',
        ])->assertRedirect(route('logbook.deep-link', ['location' => 'chapel']))
            ->assertSessionHas('submitted', true);

        // Validation error preserves user's submitted location & role rather than resetting to deep link
        $this->followingRedirects()
            ->from('/logbook/sanctuary/audio')
            ->post('/logbook', [
                '_form_token' => $validToken,
                'deep_link_location' => 'sanctuary',
                'deep_link_role' => 'audio',
                'service_key' => 'chapel',
                'tech_post' => 'livestream',
                'service_date' => now()->toDateString(),
                'volunteer_name' => '', // Missing required name
                'outcome' => 'good',
                'notes' => 'Test note',
            ])
            ->assertOk()
            ->assertViewHas('selectedService', 'chapel')
            ->assertViewHas('selectedPost', 'livestream');
    }
}
