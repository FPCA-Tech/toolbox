<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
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
        $this->assertAuthenticatedAs($user);

        $this->get('/')
            ->assertOk()
            ->assertSee('Available Tools')
            ->assertSee('Link Redirect Manager')
            ->assertSee('Tech Team Logbook')
            ->assertSee('Recent Worship Services');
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
