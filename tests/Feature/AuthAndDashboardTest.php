<?php

namespace Tests\Feature;

use App\Models\RedirectLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_is_accessible_without_login(): void
    {
        RedirectLink::factory()->create([
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/live123?autoplay=1',
            'active_at' => now()->subHour(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('FPCA Tech Tools')
            ->assertSee('Tech Documentation')
            ->assertSee(route('docs.index'), false)
            ->assertSee('Tech Team Logbook')
            ->assertSee(route('logbook.index'), false)
            ->assertSee(route('logbook.history'), false)
            ->assertSee('Tech Director')
            ->assertSee('workspace')
            ->assertSee('QR code')
            ->assertSee('<details', false)
            ->assertSee('Shareable Redirect Links &amp; Website Embeds', false)
            ->assertSee('Website Embeds')
            ->assertSee('Recent Worship Services')
            ->assertSee(route('embed.worship-services'), false)
            ->assertSee('FPCA Recent Services page')
            ->assertSee('https://fpcallentown.org/recent-services', false)
            ->assertDontSee('Open Gallery')
            ->assertSee('English Livestream')
            ->assertSee('Arabic Livestream')
            ->assertSee(route('redirect.resolve', ['slug' => 'livestream']), false)
            ->assertSee(route('redirect.resolve', ['slug' => 'arabic-livestream']), false)
            ->assertSee('Currently points to:')
            ->assertSee('https://www.youtube.com/embed/live123?autoplay=1', false)
            ->assertSee('Currently falls back to:')
            ->assertSee('https://fpcallentown.org/', false)
            ->assertDontSee('title="Open English Livestream"', false)
            ->assertDontSee('title="Open Arabic Livestream"', false)
            ->assertDontSee('Announcements')
            ->assertSee('Admin Login')
            ->assertDontSee('Phone Sanitizer Utility');
    }

    public function test_authenticated_user_sees_admin_dashboard_link_on_landing_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Admin Dashboard')
            ->assertSee(route('dashboard'), false);
    }

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/tools/links')->assertRedirect('/login');
        $this->get('/tools/logbook')->assertRedirect('/login');
    }

    public function test_user_can_login_with_username_and_view_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => 'techdirector',
            'password' => 'secret-pass',
        ]);

        $response = $this->post('/login', [
            'username' => 'techdirector',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertSame(url('/admin'), route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Available Tools')
            ->assertSee('Link Redirect Manager')
            ->assertSee('Tech Team Logbook')
            ->assertSee('Recent Worship Services')
            ->assertSee('Public Landing Page');
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_invalid_credentials_fail_login(): void
    {
        User::factory()->create([
            'username' => 'techdirector',
            'password' => 'secret-pass',
        ]);

        $this->from('/login')
            ->post('/login', [
                'username' => 'techdirector',
                'password' => 'wrong-pass',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_legacy_login_php_redirects_to_login(): void
    {
        $this->get('/login.php')->assertRedirect('/login');
    }

    public function test_create_toolbox_user_command_creates_and_updates_user(): void
    {
        $this->artisan('toolbox:create-user', [
            'username' => 'av_lead',
            '--name' => 'AV Lead',
            '--email' => 'av@fpca.tech',
            '--password' => 'initial123',
            '--role' => 'admin',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'username' => 'av_lead',
            'name' => 'AV Lead',
            'email' => 'av@fpca.tech',
            'role' => 'admin',
        ]);
    }
}
