<?php

namespace Tests\Feature;

use App\Http\Middleware\PreventCrawlerIndexing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrawlerProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_disallows_all_crawlers_and_ai_bots(): void
    {
        $contents = file_get_contents(public_path('robots.txt'));

        $this->assertIsString($contents);
        $this->assertStringContainsString("User-agent: *\nDisallow: /", str_replace("\r\n", "\n", $contents));
        $this->assertStringContainsString('User-agent: GPTBot', $contents);
        $this->assertStringContainsString('User-agent: ClaudeBot', $contents);
        $this->assertStringContainsString('User-agent: PerplexityBot', $contents);
        $this->assertStringContainsString('User-agent: Google-Extended', $contents);
        $this->assertStringContainsString('User-agent: CCBot', $contents);
    }

    public function test_pages_include_robots_header_and_meta_tag(): void
    {
        $expectedHeader = PreventCrawlerIndexing::ROBOTS_HEADER;
        $expectedMeta = '<meta name="robots" content="'.$expectedHeader.'">';

        foreach (['/', '/login', '/logbook', '/logbook/history', '/embed/recent-worship-services', '/mailchimp/sanitize-realm-export'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', $expectedHeader)
                ->assertSee($expectedMeta, false);
        }

        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', $expectedHeader)
            ->assertSee($expectedMeta, false);

        $this->get('/redirect/livestream')
            ->assertRedirect()
            ->assertHeader('X-Robots-Tag', $expectedHeader);
    }

    public function test_known_ai_crawlers_and_agents_receive_forbidden(): void
    {
        $blockedAgents = [
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ChatGPT-User/1.0; +https://openai.com/bot)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)',
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai)',
            'Google-Extended',
            'CCBot/2.0 (https://commoncrawl.org/faq/)',
            'Bytespider',
            'Meta-ExternalAgent/1.1',
        ];

        foreach ($blockedAgents as $userAgent) {
            $this->withHeader('User-Agent', $userAgent)
                ->get('/logbook')
                ->assertForbidden()
                ->assertHeader('X-Robots-Tag', PreventCrawlerIndexing::ROBOTS_HEADER);
        }
    }

    public function test_normal_browsers_are_not_blocked(): void
    {
        $browserAgents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/135.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.3 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 14.7; rv:136.0) Gecko/20100101 Firefox/136.0',
        ];

        foreach ($browserAgents as $userAgent) {
            $this->withHeader('User-Agent', $userAgent)
                ->get('/logbook')
                ->assertOk();
        }
    }
}
