<?php

namespace Tests\Unit;

use App\Models\TechLog;
use Tests\TestCase;

class TechLogHelpersTest extends TestCase
{
    public function test_legacy_service_aliases_normalize_properly(): void
    {
        $this->assertSame('fellowship_hall', TechLog::normalizeServiceKey('fellowship_sunday'));
        $this->assertSame('fellowship_hall', TechLog::normalizeServiceKey('fellowship_thursday'));
        $this->assertSame('sanctuary', TechLog::normalizeServiceKey('sanctuary_sunday'));
        $this->assertSame('chapel', TechLog::normalizeServiceKey('chapel'));

        $this->assertSame('Fellowship Hall', TechLog::serviceLabelFor('fellowship_sunday'));
        $this->assertSame('Sanctuary', TechLog::serviceLabelFor('sanctuary_sunday'));
    }

    public function test_summarize_notes_uses_first_line_and_truncates_at_120_chars(): void
    {
        $short = TechLog::summarizeNotes("First line summary\nSecond line details");
        $this->assertSame('First line summary', $short);

        $longLine = str_repeat('a', 140);
        $truncated = TechLog::summarizeNotes($longLine);
        $this->assertSame(120, mb_strlen($truncated));
        $this->assertStringEndsWith('...', $truncated);
    }

    public function test_deep_link_slug_and_resolution_helpers(): void
    {
        $this->assertSame('fellowship-hall', TechLog::serviceSlugFor('fellowship_hall'));
        $this->assertSame('fellowship-hall', TechLog::serviceSlugFor('fellowship_sunday'));
        $this->assertSame('sanctuary', TechLog::serviceSlugFor('sanctuary'));
        $this->assertSame('chapel', TechLog::serviceSlugFor('chapel'));

        $this->assertSame('fellowship_hall', TechLog::resolveServiceKey('fellowship-hall'));
        $this->assertSame('fellowship_hall', TechLog::resolveServiceKey('Fellowship_Hall'));
        $this->assertSame('fellowship_hall', TechLog::resolveServiceKey('fellowship-sunday'));
        $this->assertSame('sanctuary', TechLog::resolveServiceKey('sanctuary'));
        $this->assertSame('chapel', TechLog::resolveServiceKey('chapel'));
        $this->assertNull(TechLog::resolveServiceKey('unknown'));
        $this->assertNull(TechLog::resolveServiceKey(''));

        $this->assertSame('lighting', TechLog::resolvePostKey('fellowship_hall', 'lighting'));
        $this->assertSame('audio', TechLog::resolvePostKey('fellowship-hall', 'Audio'));
        $this->assertSame('livestream', TechLog::resolvePostKey('chapel', 'livestream'));
        $this->assertNull(TechLog::resolvePostKey('sanctuary', 'lighting'));
        $this->assertNull(TechLog::resolvePostKey('chapel', 'slides'));
        $this->assertNull(TechLog::resolvePostKey('unknown', 'audio'));

        $this->assertStringEndsWith('/logbook/fellowship-hall', TechLog::deepLinkUrl('fellowship_hall'));
        $this->assertStringEndsWith('/logbook/fellowship-hall/lighting', TechLog::deepLinkUrl('fellowship_hall', 'lighting'));
        $this->assertStringEndsWith('/logbook/sanctuary', TechLog::deepLinkUrl('sanctuary', 'lighting'));
        $this->assertStringEndsWith('/logbook/fellowship-hall?pin=4829', TechLog::deepLinkUrl('fellowship_hall', null, '4829'));
        $this->assertStringEndsWith('/logbook/sanctuary/audio?pin=4829', TechLog::deepLinkUrl('sanctuary', 'audio', '4829'));
    }
}
