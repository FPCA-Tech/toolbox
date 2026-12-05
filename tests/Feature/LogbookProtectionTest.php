<?php

namespace Tests\Feature;

use App\Http\Controllers\LogbookController;
use App\Http\Middleware\EnsureLogbookAccess;
use App\Mail\TechIssueFlaggedMail;
use App\Models\TechLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LogbookProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pin_gate_blocks_unverified_visitors_and_direct_posts(): void
    {
        config(['toolbox.logbook.access_code' => '4829']);

        $entry = TechLog::factory()->create(['notes' => 'Private booth notes']);

        $this->get('/logbook')
            ->assertOk()
            ->assertSee('Enter Team PIN')
            ->assertDontSee('Log a Service or Rehearsal');

        $this->get('/logbook/history')
            ->assertOk()
            ->assertSee('Enter Team PIN')
            ->assertDontSee('Private booth notes');

        $this->get("/logbook/{$entry->id}")
            ->assertOk()
            ->assertSee('Enter Team PIN')
            ->assertDontSee('Private booth notes');

        $this->post('/logbook', [
            '_form_token' => LogbookController::generateFormToken(now()->subSeconds(10)->timestamp),
            'service_key' => 'fellowship_hall',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Bot',
            'outcome' => 'good',
            'notes' => 'Should be blocked',
        ])->assertForbidden();

        $this->assertDatabaseCount('tech_logs', 1);
    }

    public function test_url_pin_auto_unlocks_sets_cookie_and_strips_pin_from_url(): void
    {
        config(['toolbox.logbook.access_code' => '4829']);

        $response = $this->get('/logbook/history?location=sanctuary&pin=4829');

        $response
            ->assertRedirect('/logbook/history?location=sanctuary')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // Subsequent visit with cookie skips PIN prompt completely.
        $this->withCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'))
            ->get('/logbook')
            ->assertOk()
            ->assertSee('Log a Service or Rehearsal')
            ->assertDontSee('Enter Team PIN');

        // Re-visiting with ?code= while already unlocked still strips the query parameter.
        $this->withCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'))
            ->get('/logbook?code=4829')
            ->assertRedirect('/logbook');
    }

    public function test_url_code_alias_also_auto_unlocks_and_wrong_pin_fails(): void
    {
        config(['toolbox.logbook.access_code' => 'booth2026']);

        $this->get('/logbook?code=wrong')
            ->assertForbidden()
            ->assertSee('Enter Team PIN')
            ->assertCookieMissing(EnsureLogbookAccess::COOKIE_NAME);

        $this->get('/logbook?code=booth2026')
            ->assertRedirect('/logbook')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('booth2026'));
    }

    public function test_rotating_access_code_invalidates_old_cookie(): void
    {
        config(['toolbox.logbook.access_code' => 'old-pin']);
        $oldCookie = EnsureLogbookAccess::cookieValueFor('old-pin');

        config(['toolbox.logbook.access_code' => 'new-pin']);

        $this->withCookie(EnsureLogbookAccess::COOKIE_NAME, $oldCookie)
            ->get('/logbook')
            ->assertOk()
            ->assertSee('Enter Team PIN')
            ->assertDontSee('Log a Service or Rehearsal');
    }

    public function test_manual_pin_unlock_works_and_prevents_open_redirects(): void
    {
        config(['toolbox.logbook.access_code' => '4829']);

        $this->post('/logbook/unlock', [
            'code' => 'wrong',
            'redirect_to' => '/logbook/history',
        ])
            ->assertRedirect('/logbook/history')
            ->assertSessionHasErrors('code');

        $this->post('/logbook/unlock', [
            'code' => '4829',
            'redirect_to' => 'https://evil.example.com/phish',
        ])
            ->assertRedirect('/logbook')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));
    }

    public function test_authenticated_admin_bypasses_pin_gate_and_sees_auto_unlock_link(): void
    {
        config(['toolbox.logbook.access_code' => '4829']);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/logbook')
            ->assertOk()
            ->assertSee('Log a Service or Rehearsal');

        $this->actingAs($admin)
            ->get('/tools/logbook')
            ->assertOk()
            ->assertSee('PIN Auto-Unlock')
            ->assertSee('?pin=4829');
    }

    public function test_pin_gate_works_with_location_and_role_deep_links(): void
    {
        config(['toolbox.logbook.access_code' => '4829']);

        // Unverified visitor on a deep link sees PIN prompt preserving the deep link target
        $this->get('/logbook/sanctuary/audio')
            ->assertOk()
            ->assertSee('Enter Team PIN')
            ->assertDontSee('Log a Service or Rehearsal')
            ->assertSee('value="/logbook/sanctuary/audio"', false);

        // Wrong PIN on a deep link returns 403 and does not set cookie
        $this->get('/logbook/sanctuary/audio?pin=wrong')
            ->assertForbidden()
            ->assertSee('Enter Team PIN')
            ->assertCookieMissing(EnsureLogbookAccess::COOKIE_NAME);

        // Path location-only deep link with ?pin= auto-unlocks, sets cookie, and strips ?pin=
        $this->get('/logbook/fellowship-hall?pin=4829')
            ->assertRedirect('/logbook/fellowship-hall')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // Path location + role deep link with ?pin= auto-unlocks and strips ?pin=
        $this->get('/logbook/fellowship-hall/lighting?pin=4829')
            ->assertRedirect('/logbook/fellowship-hall/lighting')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // ?code= alias also works on deep links
        $this->get('/logbook/chapel/livestream?code=4829')
            ->assertRedirect('/logbook/chapel/livestream')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // Query-parameter deep link preserves location & role while stripping ?pin=
        $this->get('/logbook?location=sanctuary&role=audio&pin=4829')
            ->assertRedirect('/logbook?location=sanctuary&role=audio')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // Manual PIN unlock redirects back to the deep link
        $this->post('/logbook/unlock', [
            'code' => '4829',
            'redirect_to' => '/logbook/sanctuary/audio',
        ])
            ->assertRedirect('/logbook/sanctuary/audio')
            ->assertCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'));

        // Subsequent visit with cookie lands pre-filled on the deep link
        $this->withCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'))
            ->get('/logbook/fellowship-hall/lighting')
            ->assertOk()
            ->assertViewHas('selectedService', 'fellowship_hall')
            ->assertViewHas('selectedPost', 'lighting')
            ->assertSee('Pre-filled for Fellowship Hall · Lighting');

        // Already-unlocked visitor scanning a ?pin= deep link still has ?pin= stripped cleanly
        $this->withCookie(EnsureLogbookAccess::COOKIE_NAME, EnsureLogbookAccess::cookieValueFor('4829'))
            ->get('/logbook/sanctuary/audio?pin=4829')
            ->assertRedirect('/logbook/sanctuary/audio');
    }

    public function test_too_fast_missing_and_tampered_form_tokens_are_silently_discarded(): void
    {
        Mail::fake();
        config(['toolbox.logbook.min_submit_seconds' => 3]);

        $basePayload = [
            'service_key' => 'fellowship_hall',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Speedy Bot',
            'outcome' => 'bad',
            'notes' => 'Instant bot spam',
            'is_issue' => '1',
        ];

        // Missing token
        $this->post('/logbook', $basePayload)->assertRedirect(route('logbook.index'));

        // Tampered token
        $this->post('/logbook', array_merge($basePayload, [
            '_form_token' => now()->subSeconds(10)->timestamp.'.bad-signature',
        ]))->assertRedirect(route('logbook.index'));

        // Submitted too fast (0 seconds elapsed)
        $this->post('/logbook', array_merge($basePayload, [
            '_form_token' => LogbookController::generateFormToken(now()->timestamp),
        ]))->assertRedirect(route('logbook.index'));

        $this->assertDatabaseCount('tech_logs', 0);
        Mail::assertNothingSent();
    }

    public function test_expired_form_token_refreshes_with_input_instead_of_discarding(): void
    {
        $this->post('/logbook', [
            '_form_token' => LogbookController::generateFormToken(now()->subHours(24)->timestamp),
            'service_key' => 'sanctuary',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Alex M.',
            'outcome' => 'good',
            'notes' => 'Left booth iPad open since last week.',
        ])
            ->assertRedirect(route('logbook.index'))
            ->assertSessionHasErrors('form')
            ->assertSessionHasInput('notes', 'Left booth iPad open since last week.');

        $this->assertDatabaseCount('tech_logs', 0);
    }

    public function test_excessive_urls_and_implausible_service_dates_are_rejected(): void
    {
        $validToken = LogbookController::generateFormToken(now()->subSeconds(10)->timestamp);

        $this->from('/logbook')
            ->post('/logbook', [
                '_form_token' => $validToken,
                'service_key' => 'sanctuary',
                'tech_post' => 'audio',
                'service_date' => now()->toDateString(),
                'volunteer_name' => 'Spammer',
                'outcome' => 'good',
                'notes' => 'Buy cheap stuff at https://a.example https://b.example https://c.example',
            ])
            ->assertRedirect('/logbook')
            ->assertSessionHasErrors('notes');

        $this->from('/logbook')
            ->post('/logbook', [
                '_form_token' => $validToken,
                'service_key' => 'sanctuary',
                'tech_post' => 'audio',
                'service_date' => now()->subYears(3)->toDateString(),
                'volunteer_name' => 'Bot',
                'outcome' => 'good',
                'notes' => 'Old date test',
            ])
            ->assertRedirect('/logbook')
            ->assertSessionHasErrors('service_date');

        $this->assertDatabaseCount('tech_logs', 0);
    }

    public function test_duplicate_submissions_within_five_minutes_are_deduplicated(): void
    {
        Mail::fake();
        config(['toolbox.logbook.notify_email' => 'director@fpca.tech']);

        $payload = [
            '_form_token' => LogbookController::generateFormToken(now()->subSeconds(10)->timestamp),
            'service_key' => 'fellowship_hall',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Jamie K.',
            'outcome' => 'bad',
            'notes' => 'Handheld mic 1 crackled.',
            'is_issue' => '1',
        ];

        $this->post('/logbook', $payload)->assertRedirect(route('logbook.index'));
        $this->post('/logbook', $payload)->assertRedirect(route('logbook.index'));

        $this->assertDatabaseCount('tech_logs', 1);
        Mail::assertSent(TechIssueFlaggedMail::class, 1);
    }

    public function test_logbook_submission_route_is_rate_limited(): void
    {
        $validToken = LogbookController::generateFormToken(now()->subSeconds(10)->timestamp);

        for ($i = 1; $i <= 12; $i++) {
            $this->post('/logbook', [
                '_form_token' => $validToken,
                'service_key' => 'sanctuary',
                'tech_post' => 'audio',
                'service_date' => now()->toDateString(),
                'volunteer_name' => "Volunteer {$i}",
                'outcome' => 'good',
                'notes' => "Unique note #{$i}",
            ])->assertRedirect(route('logbook.index'));
        }

        $this->post('/logbook', [
            '_form_token' => $validToken,
            'service_key' => 'sanctuary',
            'tech_post' => 'audio',
            'service_date' => now()->toDateString(),
            'volunteer_name' => 'Volunteer 13',
            'outcome' => 'good',
            'notes' => 'Should be rate limited',
        ])->assertTooManyRequests();
    }
}
