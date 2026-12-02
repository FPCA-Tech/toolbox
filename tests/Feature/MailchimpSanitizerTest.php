<?php

namespace Tests\Feature;

use App\Services\RealmCsvSanitizer;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MailchimpSanitizerTest extends TestCase
{
    public function test_sanitizer_page_renders(): void
    {
        $this->get('/mailchimp/sanitize-realm-export')
            ->assertOk()
            ->assertSee('Phone Sanitizer Utility');
    }

    public function test_e164_phone_formatting_rules(): void
    {
        $sanitizer = new RealmCsvSanitizer;

        $this->assertSame('+16105551234', $sanitizer->sanitizeE164('(610) 555-1234'));
        $this->assertSame('+16105551234', $sanitizer->sanitizeE164('1-610-555-1234'));
        $this->assertSame('+44 20 7946 0958', $sanitizer->sanitizeE164('+44 20 7946 0958'));
        $this->assertSame('', $sanitizer->sanitizeE164(''));
    }

    public function test_csv_upload_strips_bom_and_normalizes_phone_column(): void
    {
        $csvContent = "\xEF\xBB\xBFFirst Name,Last Name,Email,Mobile Number\n"
            ."Jane,Doe,jane@example.com,(610) 555-0199\n"
            ."John,Smith,john@example.com,1-484-555-0142\n"
            ."Grace,Lee,grace@example.com,\n";

        $file = UploadedFile::fake()->createWithContent('realm_export.csv', $csvContent);

        $response = $this->post('/mailchimp/sanitize-realm-export', [
            'realm_csv' => $file,
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=utf-8');

        $output = $response->streamedContent();
        $this->assertStringNotContainsString("\xEF\xBB\xBF", $output);
        $this->assertStringStartsWith('"First Name","Last Name",Email,"Mobile Number"', $output);
        $this->assertStringContainsString('Jane,Doe,jane@example.com,+16105550199', $output);
        $this->assertStringContainsString('John,Smith,john@example.com,+14845550142', $output);
        $this->assertStringContainsString('Grace,Lee,grace@example.com,', $output);
    }
}
