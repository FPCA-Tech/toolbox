<?php

namespace Tests\Unit;

use App\Models\TechLog;
use App\Services\MarkdownRenderer;
use Tests\TestCase;

class MarkdownRendererTest extends TestCase
{
    public function test_it_returns_null_for_empty_or_whitespace_input(): void
    {
        $renderer = app(MarkdownRenderer::class);

        $this->assertNull($renderer->toHtml(null));
        $this->assertNull($renderer->toHtml(''));
        $this->assertNull($renderer->toHtml("   \n\t  "));
    }

    public function test_it_renders_github_flavored_markdown_and_soft_line_breaks(): void
    {
        $renderer = app(MarkdownRenderer::class);

        $markdown = implode("\n", [
            '### Root Cause',
            'Faulty **XLR** cable on `Ch 4`.',
            'Line two after soft break.',
            '',
            '- [x] Swapped cable',
            '- [ ] Order backup spool',
            '',
            'See [Shure Guide](https://www.shure.com/en-US).',
        ]);

        $html = $renderer->toHtml($markdown)?->toHtml() ?? '';

        $this->assertStringContainsString('<h3>Root Cause</h3>', $html);
        $this->assertStringContainsString('<strong>XLR</strong>', $html);
        $this->assertStringContainsString('<code>Ch 4</code>', $html);
        $this->assertStringContainsString("<br>\nLine two after soft break.", $html);
        $this->assertStringContainsString('<input checked="" disabled="" type="checkbox">', $html);
        $this->assertStringContainsString('<input disabled="" type="checkbox">', $html);
        $this->assertStringContainsString('href="https://www.shure.com/en-US"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_it_escapes_raw_html_and_blocks_unsafe_links(): void
    {
        $renderer = app(MarkdownRenderer::class);

        $markdown = implode("\n\n", [
            '<script>alert("xss")</script>',
            'Inline <img src=x onerror=alert(1)> tag.',
            '[click me](javascript:alert(1))',
        ]);
        $html = $renderer->toHtml($markdown)?->toHtml() ?? '';

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringContainsString('click me', $html);
    }

    public function test_tech_log_rendered_public_admin_notes_respects_visibility_flag(): void
    {
        $privateLog = new TechLog([
            'admin_notes' => '**Internal only** fix',
            'show_admin_notes_public' => false,
        ]);

        $this->assertStringContainsString('<strong>Internal only</strong>', (string) $privateLog->rendered_admin_notes);
        $this->assertNull($privateLog->rendered_public_admin_notes);

        $publicLog = new TechLog([
            'admin_notes' => '**Public** update',
            'show_admin_notes_public' => true,
        ]);

        $this->assertStringContainsString('<strong>Public</strong>', (string) $publicLog->rendered_public_admin_notes);
    }
}
