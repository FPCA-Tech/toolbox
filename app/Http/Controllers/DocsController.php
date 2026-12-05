<?php

namespace App\Http\Controllers;

use App\Models\DocPage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $publishedPages = DocPage::query()->published()->ordered()->get();
        $navTree = DocPage::buildTree($publishedPages, true);
        $flatVisible = DocPage::flattenTree($publishedPages, true);

        $searchResults = [];
        if ($search !== '') {
            $needle = strtolower($search);
            foreach ($flatVisible as $item) {
                /** @var DocPage $page */
                $page = $item['page'];
                $haystack = strtolower($page->title.' '.$page->slug.' '.$page->full_path.' '.($page->content ?? ''));
                if (str_contains($haystack, $needle)) {
                    $searchResults[] = [
                        'page' => $page,
                        'ancestors' => $page->ancestors(),
                        'excerpt' => $page->plainExcerpt(200),
                    ];
                }
            }
        }

        return view('docs.index', [
            'navTree' => $navTree,
            'activePage' => null,
            'activeAncestorIds' => [],
            'search' => $search,
            'searchResults' => $searchResults,
            'totalPages' => count($flatVisible),
        ]);
    }

    public function show(Request $request, string $path): View
    {
        $normalizedPath = trim($path, '/');

        $page = DocPage::query()
            ->with(['parent', 'updater:id,name,username'])
            ->where('full_path', $normalizedPath)
            ->first();

        if ($page === null) {
            abort(404);
        }

        $isDraftPreview = false;
        if (! $page->isPubliclyVisible()) {
            if ($request->user() === null) {
                abort(404);
            }
            $isDraftPreview = true;
        }

        $publishedPages = DocPage::query()->published()->ordered()->get();
        $navTree = DocPage::buildTree($publishedPages, true);
        $flatVisible = DocPage::flattenTree($publishedPages, true);

        $breadcrumbs = $page->ancestors();
        $activeAncestorIds = [
            $page->id,
            ...$breadcrumbs->pluck('id')->map(fn ($id): int => (int) $id)->all(),
        ];

        $childPages = $isDraftPreview
            ? $page->children()->get()
            : $page->publishedChildren()->get();

        $previousPage = null;
        $nextPage = null;
        foreach ($flatVisible as $index => $item) {
            if ($item['page']->id === $page->id) {
                $previousPage = $flatVisible[$index - 1]['page'] ?? null;
                $nextPage = $flatVisible[$index + 1]['page'] ?? null;
                break;
            }
        }

        return view('docs.show', [
            'page' => $page,
            'navTree' => $navTree,
            'activePage' => $page,
            'activeAncestorIds' => $activeAncestorIds,
            'breadcrumbs' => $breadcrumbs,
            'childPages' => $childPages,
            'previousPage' => $previousPage,
            'nextPage' => $nextPage,
            'isDraftPreview' => $isDraftPreview,
            'search' => '',
        ]);
    }
}
