<?php

namespace App\Http\Controllers;

use App\Http\Requests\SanitizeRealmCsvRequest;
use App\Services\RealmCsvSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MailchimpSanitizerController extends Controller
{
    public function show(): View
    {
        return view('mailchimp.sanitize-realm-export');
    }

    public function process(SanitizeRealmCsvRequest $request, RealmCsvSanitizer $sanitizer): StreamedResponse|RedirectResponse
    {
        $uploadedFile = $request->file('realm_csv');
        if ($uploadedFile === null || ! $uploadedFile->isValid()) {
            return back()->withErrors(['realm_csv' => 'Unable to read the uploaded CSV file.']);
        }

        $filePath = $uploadedFile->getRealPath();
        if ($filePath === false) {
            return back()->withErrors(['realm_csv' => 'Unable to read the uploaded CSV file.']);
        }

        $safeOriginal = preg_replace(
            '/[^a-zA-Z0-9._-]/',
            '_',
            basename($uploadedFile->getClientOriginalName() ?: 'export.csv'),
        ) ?: 'export.csv';

        $outputFilename = 'sanitized_'.time().'_'.$safeOriginal;

        return response()->streamDownload(function () use ($sanitizer, $filePath): void {
            $outputStream = fopen('php://output', 'w');
            if ($outputStream === false) {
                return;
            }

            try {
                $sanitizer->sanitizeFileToStream($filePath, $outputStream);
            } finally {
                fclose($outputStream);
            }
        }, $outputFilename, [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }
}
