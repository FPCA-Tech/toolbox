<?php

namespace App\Services;

class RealmCsvSanitizer
{
    /**
     * @var list<string>
     */
    private const PHONE_HEADER_CANDIDATES = [
        'mobile number',
        'primary phone',
        'phone',
        'phone number',
        'cell phone',
    ];

    /**
     * Clean and format US phone numbers to strict E.164 standard (+1XXXXXXXXXX).
     */
    public function sanitizeE164(string $rawPhone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';

        if (strlen($clean) === 10) {
            return '+1'.$clean;
        }

        if (strlen($clean) === 11 && $clean[0] === '1') {
            return '+'.$clean;
        }

        return $rawPhone;
    }

    /**
     * Locates the phone column index from CSV headers (case-insensitive).
     *
     * @param  array<int, mixed>  $headers
     */
    public function findPhoneColumnIndex(array $headers): int|false
    {
        $normalized = array_map(
            static fn ($header): string => strtolower(trim((string) $header)),
            $headers,
        );

        foreach (self::PHONE_HEADER_CANDIDATES as $candidate) {
            $index = array_search($candidate, $normalized, true);
            if ($index !== false) {
                return (int) $index;
            }
        }

        return false;
    }

    /**
     * Reads a Realm CSV file, strips UTF-8 BOM, formats phone numbers to E.164,
     * and writes the sanitized CSV into the given output stream.
     *
     * @param  resource  $outputStream
     */
    public function sanitizeFileToStream(string $filePath, $outputStream): bool
    {
        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            return false;
        }

        try {
            $headers = fgetcsv($handle, 0, ',', '"', '');
            if (! is_array($headers) || $headers === []) {
                return false;
            }

            // Strip UTF-8 BOM if present on the first header cell.
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];

            fputcsv($outputStream, $headers, ',', '"', '');

            $phoneColumnIndex = $this->findPhoneColumnIndex($headers);

            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($phoneColumnIndex !== false && isset($row[$phoneColumnIndex])) {
                    $row[$phoneColumnIndex] = $this->sanitizeE164((string) $row[$phoneColumnIndex]);
                }

                fputcsv($outputStream, $row, ',', '"', '');
            }

            return true;
        } finally {
            fclose($handle);
        }
    }
}
