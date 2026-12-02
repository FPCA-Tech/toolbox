<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRedirectLinkRequest;
use App\Models\RedirectLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RedirectLinkController extends Controller
{
    public function index(): View
    {
        $now = now();
        $rawLinks = RedirectLink::query()
            ->orderByDesc('active_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $activeFound = [];
        $links = $rawLinks->map(function (RedirectLink $link) use ($now, &$activeFound): array {
            if ($link->active_at->lessThanOrEqualTo($now)) {
                if (! isset($activeFound[$link->slug])) {
                    $status = 'live';
                    $activeFound[$link->slug] = true;
                } else {
                    $status = 'archived';
                }
            } else {
                $status = 'pending';
            }

            [$rowBg, $badgeClasses, $badgeLabel] = match ($status) {
                'live' => ['bg-emerald-50/40', 'bg-emerald-100 text-emerald-800', 'Live'],
                'pending' => ['bg-blue-50/30', 'bg-amber-100 text-amber-800', 'Future'],
                default => ['bg-white opacity-60', 'bg-slate-100 text-slate-500', 'Past'],
            };

            return [
                'model' => $link,
                'status' => $status,
                'rowBg' => $rowBg,
                'badgeClasses' => $badgeClasses,
                'badgeLabel' => $badgeLabel,
            ];
        });

        return view('admin.links.index', [
            'allowedSlugs' => config('toolbox.redirect.allowed_slugs', []),
            'livestreamSlugs' => config('toolbox.redirect.livestream_slugs', []),
            'links' => $links,
            'redirectBaseUrl' => rtrim(url('/redirect'), '/').'/',
        ]);
    }

    public function store(StoreRedirectLinkRequest $request): RedirectResponse
    {
        $slug = (string) $request->validated('slug');
        $activeAt = Carbon::parse((string) $request->validated('active_at'));
        $livestreamSlugs = config('toolbox.redirect.livestream_slugs', []);
        $targetUrl = trim((string) ($request->validated('target_url') ?? ''));

        if (in_array($slug, $livestreamSlugs, true) && filled($request->validated('youtube_id'))) {
            $videoId = trim((string) $request->validated('youtube_id'));
            $targetUrl = 'https://www.youtube.com/embed/'.rawurlencode($videoId).'?autoplay=1';
        } elseif ($request->hasFile('pdf')) {
            $pdf = $request->file('pdf');
            $rawName = basename($pdf->getClientOriginalName() ?: 'upload.pdf');
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $rawName) ?: 'upload.pdf';
            $fileName = time().'_'.$safeName;

            Storage::disk('uploads')->putFileAs('', $pdf, $fileName);
            $targetUrl = url('/uploads/'.$fileName);
        }

        RedirectLink::create([
            'slug' => $slug,
            'target_url' => $targetUrl,
            'active_at' => $activeAt,
        ]);

        return redirect()
            ->route('admin.links.index')
            ->with('status', 'Redirect scheduled successfully.');
    }

    public function destroy(RedirectLink $redirectLink): RedirectResponse
    {
        $redirectLink->delete();

        return redirect()
            ->route('admin.links.index')
            ->with('status', 'Link removed from database.');
    }
}
