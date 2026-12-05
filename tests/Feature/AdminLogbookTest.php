<?php

namespace Tests\Feature;

use App\Mail\LogbookTestAlertMail;
use App\Models\TechLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminLogbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_tracker_and_all_logs(): void
    {
        $admin = User::factory()->create();
        $issue = TechLog::factory()->flagged('urgent', 'open')->create([
            'issue_summary' => 'ProPresenter freeze',
        ]);
        $normalLog = TechLog::factory()->create([
            'notes' => 'Normal smooth rehearsal',
        ]);

        $this->actingAs($admin)
            ->get('/tools/logbook')
            ->assertOk()
            ->assertSee('ProPresenter freeze')
            ->assertDontSee('Normal smooth rehearsal');

        $this->actingAs($admin)
            ->get('/tools/logbook?tab=logs')
            ->assertOk()
            ->assertSee('Normal smooth rehearsal')
            ->assertSee($issue->notes);
    }

    public function test_admin_can_update_issue_resolve_and_reopen(): void
    {
        $admin = User::factory()->create();
        $issue = TechLog::factory()->flagged('normal', 'open')->create();

        $this->actingAs($admin)
            ->patch("/tools/logbook/{$issue->id}", [
                'issue_status' => 'resolved',
                'severity' => 'low',
                'issue_summary' => 'Updated title',
                'admin_notes' => 'Replaced XLR cable.',
                'show_admin_notes_public' => '1',
                'return_to' => 'show',
            ])
            ->assertRedirect(route('admin.logbook.show', ['techLog' => $issue->id]));

        $issue->refresh();
        $this->assertSame('resolved', $issue->issue_status);
        $this->assertSame('low', $issue->severity);
        $this->assertSame('Updated title', $issue->issue_summary);
        $this->assertSame('Replaced XLR cable.', $issue->admin_notes);
        $this->assertTrue($issue->show_admin_notes_public);
        $this->assertNotNull($issue->resolved_at);
        $this->assertSame($admin->id, $issue->resolved_by);

        // Reopen clears resolved_at and resolved_by
        $this->actingAs($admin)
            ->patch("/tools/logbook/{$issue->id}/status", [
                'new_status' => 'open',
                'return_to' => 'show',
            ])
            ->assertRedirect();

        $issue->refresh();
        $this->assertSame('open', $issue->issue_status);
        $this->assertNull($issue->resolved_at);
        $this->assertNull($issue->resolved_by);
    }

    public function test_admin_can_promote_log_to_issue_and_delete(): void
    {
        $admin = User::factory()->create();
        $log = TechLog::factory()->create([
            'notes' => 'Stream dropped frames at 10:15am',
            'is_issue' => false,
        ]);

        $this->actingAs($admin)
            ->post("/tools/logbook/{$log->id}/promote", ['severity' => 'urgent'])
            ->assertRedirect();

        $log->refresh();
        $this->assertTrue($log->is_issue);
        $this->assertSame('open', $log->issue_status);
        $this->assertSame('urgent', $log->severity);
        $this->assertSame('Stream dropped frames at 10:15am', $log->issue_summary);

        $this->actingAs($admin)
            ->delete("/tools/logbook/{$log->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('tech_logs', ['id' => $log->id]);
    }

    public function test_admin_can_send_test_email(): void
    {
        Mail::fake();
        config(['toolbox.logbook.notify_email' => 'tech@fpca.tech']);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/tools/logbook/test-email')
            ->assertRedirect()
            ->assertSessionHas('status', 'Test notification email sent!');

        Mail::assertSent(LogbookTestAlertMail::class, fn (LogbookTestAlertMail $mail) => $mail->hasTo('tech@fpca.tech'));
    }

    public function test_legacy_admin_logbook_view_php_redirects(): void
    {
        $admin = User::factory()->create();
        $log = TechLog::factory()->create();

        $this->actingAs($admin)
            ->get("/tools/logbook/view.php?id={$log->id}&from=issues")
            ->assertRedirect("/tools/logbook/{$log->id}?from=issues");
    }

    public function test_admin_can_save_and_view_markdown_resolution_notes(): void
    {
        $admin = User::factory()->create();
        $issue = TechLog::factory()->flagged('urgent', 'open')->create([
            'issue_summary' => 'Wireless mic dropout',
        ]);

        $markdown = "### Fix Applied\n\n- [x] Replaced **XLR** cable on `Ch 2`\n- Verified signal strength";

        $this->actingAs($admin)
            ->patch("/tools/logbook/{$issue->id}", [
                'issue_status' => 'resolved',
                'severity' => 'normal',
                'issue_summary' => 'Wireless mic dropout',
                'admin_notes' => $markdown,
                'show_admin_notes_public' => '1',
                'return_to' => 'show',
            ])
            ->assertRedirect(route('admin.logbook.show', ['techLog' => $issue->id]));

        $this->actingAs($admin)
            ->get("/tools/logbook/{$issue->id}")
            ->assertOk()
            ->assertSee('<h3>Fix Applied</h3>', false)
            ->assertSee('<strong>XLR</strong>', false)
            ->assertSee('<code>Ch 2</code>', false)
            ->assertSee('Visible on Public Logbook');

        $this->actingAs($admin)
            ->get('/tools/logbook?tab=issues&status=resolved')
            ->assertOk()
            ->assertSee('Resolution notes available')
            ->assertSee('View full note', false)
            ->assertDontSee('<h3>Fix Applied</h3>', false);
    }

    public function test_admin_markdown_preview_endpoint_renders_sanitized_html_and_requires_auth(): void
    {
        $this->post('/tools/logbook/preview-markdown', [
            'markdown' => '**Hello**',
        ])->assertRedirect('/login');

        $admin = User::factory()->create();

        $response = $this->actingAs($admin)
            ->postJson('/tools/logbook/preview-markdown', [
                'markdown' => "**Resolved** via `reboot`\n<script>alert(1)</script>",
            ])
            ->assertOk();

        $html = (string) $response->json('html');
        $this->assertStringContainsString('<strong>Resolved</strong>', $html);
        $this->assertStringContainsString('<code>reboot</code>', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_admin_logbook_lists_prefilled_location_and_role_deep_links(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/tools/logbook')
            ->assertOk()
            ->assertSee('Pre-filled Location &amp; Role Links', false)
            ->assertSee('/logbook/fellowship-hall')
            ->assertSee('/logbook/fellowship-hall/lighting')
            ->assertSee('/logbook/sanctuary')
            ->assertSee('/logbook/sanctuary/audio')
            ->assertSee('/logbook/chapel')
            ->assertSee('/logbook/chapel/livestream');

        config(['toolbox.logbook.access_code' => '4829']);

        $this->actingAs($admin)
            ->get('/tools/logbook')
            ->assertOk()
            ->assertSee('/logbook/fellowship-hall?pin=4829')
            ->assertSee('/logbook/fellowship-hall/lighting?pin=4829')
            ->assertSee('/logbook/sanctuary/audio?pin=4829')
            ->assertSee('/logbook/chapel/livestream?pin=4829');
    }
}
