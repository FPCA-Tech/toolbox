<?php

namespace App\Http\Controllers;

use App\Models\RedirectLink;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class LandingController extends Controller
{
    public function index(): View
    {
        $publicTools = collect(config('toolbox.public_tools', []))
            ->map(function (array $tool): array {
                $tool['url'] = isset($tool['route'])
                    ? route($tool['route'])
                    : ($tool['path'] ?? '#');

                if (isset($tool['secondary_route'])) {
                    $tool['secondary_url'] = route($tool['secondary_route']);
                }

                return $tool;
            })
            ->all();

        $publicEmbeds = collect(config('toolbox.public_embeds', []))
            ->map(function (array $embed): array {
                $embed['url'] = isset($embed['route'])
                    ? route($embed['route'])
                    : ($embed['path'] ?? '#');

                return $embed;
            })
            ->all();

        $allowedSlugs = config('toolbox.redirect.allowed_slugs', []);
        $livestreamSlugs = config('toolbox.redirect.livestream_slugs', []);
        $fallbackUrl = (string) config('toolbox.redirect.fallback_url', 'https://fpcallentown.org/');

        $quickLinks = [];
        foreach ($allowedSlugs as $slug => $label) {
            $isLivestream = in_array($slug, $livestreamSlugs, true);
            $activeTargetUrl = null;

            try {
                $resolved = RedirectLink::resolveActiveTarget($slug);
                if (is_string($resolved) && trim($resolved) !== '') {
                    $activeTargetUrl = trim($resolved);
                }
            } catch (Throwable $e) {
                Log::error('Landing Page Redirect Lookup Error', [
                    'slug' => $slug,
                    'error' => $e->getMessage(),
                ]);
            }

            $quickLinks[] = [
                'slug' => $slug,
                'label' => $label,
                'url' => route('redirect.resolve', ['slug' => $slug]),
                'path' => '/redirect/'.$slug,
                'icon' => $isLivestream ? '📺' : '🔗',
                'target_url' => $activeTargetUrl,
                'effective_target_url' => $activeTargetUrl ?? $fallbackUrl,
                'is_fallback' => $activeTargetUrl === null,
                'description' => $isLivestream
                    ? 'Always points to the current scheduled livestream.'
                    : 'Always points to the current scheduled destination.',
            ];
        }

        return view('landing.index', [
            'publicTools' => $publicTools,
            'publicEmbeds' => $publicEmbeds,
            'quickLinks' => $quickLinks,
            'version' => config('toolbox.version'),
        ]);
    }
}
