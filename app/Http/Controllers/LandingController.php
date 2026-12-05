<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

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

        $allowedSlugs = config('toolbox.redirect.allowed_slugs', []);
        $livestreamSlugs = config('toolbox.redirect.livestream_slugs', []);

        $quickLinks = [];
        foreach ($allowedSlugs as $slug => $label) {
            $isLivestream = in_array($slug, $livestreamSlugs, true);

            $quickLinks[] = [
                'slug' => $slug,
                'label' => $label,
                'url' => route('redirect.resolve', ['slug' => $slug]),
                'path' => '/redirect/'.$slug,
                'icon' => $isLivestream ? '📺' : '🔗',
                'description' => $isLivestream
                    ? 'Always points to the current scheduled livestream.'
                    : 'Always points to the current scheduled destination.',
            ];
        }

        return view('landing.index', [
            'publicTools' => $publicTools,
            'quickLinks' => $quickLinks,
            'version' => config('toolbox.version', '2.3.0'),
        ]);
    }
}
