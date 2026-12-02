<?php

namespace App\Http\Controllers;

use App\Models\RedirectLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class RedirectResolverController extends Controller
{
    public function resolve(Request $request, ?string $slug = null): RedirectResponse
    {
        $resolvedSlug = rtrim(trim((string) ($slug ?? $request->query('slug', ''))), '/');
        $fallbackUrl = (string) config('toolbox.redirect.fallback_url', 'https://fpcallentown.org/');

        if ($resolvedSlug === '') {
            return redirect()->away($fallbackUrl, 302);
        }

        try {
            $targetUrl = RedirectLink::resolveActiveTarget($resolvedSlug);

            if ($targetUrl !== null && $targetUrl !== '') {
                return redirect()->away($targetUrl, 302)->withHeaders([
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => 'Wed, 11 Jan 1984 05:00:00 GMT',
                ]);
            }
        } catch (Throwable $e) {
            Log::error('Public Redirect Engine Error', ['error' => $e->getMessage()]);
        }

        return redirect()->away($fallbackUrl, 302);
    }
}
