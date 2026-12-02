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
}
