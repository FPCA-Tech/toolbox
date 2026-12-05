<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveDocPageRequest;
use App\Models\DocImage;
use App\Models\DocPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DocPageController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'published', 'draft'], true)) {
            $statusFilter = 'all';
        }

        $search = trim((string) $request->query('q', ''));
        $tab = $request->query('tab') === 'media' ? 'media' : 'pages';

        $allPages = DocPage::query()
            ->with(['parent:id,title,is_published', 'updater:id,name,username'])
            ->ordered()
            ->get();

        $totalPages = $allPages->count();
        $publishedCount = $allPages->where('is_published', true)->count();
        $draftCount = $totalPages - $publishedCount;
        $imageCount = DocImage::query()->count();

        $flatPages = DocPage::flattenTree($allPages);

        // Identify pages that are published themselves but live under a draft parent.
        $publishedById = $allPages->pluck('is_published', 'id');
        $parentById = $allPages->pluck('parent_id', 'id');

        $hasDraftAncestor = function (DocPage $page) use ($publishedById, $parentById): bool {
            $visited = [$page->id];
            $parentId = $page->parent_id;

            while ($parentId !== null && ! in_array($parentId, $visited, true)) {
                $visited[] = $parentId;
                if (! ($publishedById[$parentId] ?? true)) {
                    return true;
                }
                $parentId = $parentById[$parentId] ?? null;
            }

            return false;
        };

        $rows = [];
        foreach ($flatPages as $item) {
            /** @var DocPage $page */
            $page = $item['page'];

            if ($statusFilter === 'published' && ! $page->is_published) {
                continue;
            }
            if ($statusFilter === 'draft' && $page->is_published) {
                continue;
            }
            if ($search !== '') {
                $haystack = strtolower($page->title.' '.$page->slug.' '.$page->full_path.' '.($page->content ?? ''));
                if (! str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $rows[] = [
                'page' => $page,
                'depth' => $item['depth'],
                'has_children' => $item['has_children'],
                'sibling_index' => $item['sibling_index'],
                'sibling_count' => $item['sibling_count'],
                'has_draft_ancestor' => $page->is_published && $hasDraftAncestor($page),
            ];
        }

        $isFiltered = $statusFilter !== 'all' || $search !== '';
        $images = $tab === 'media'
            ? DocImage::query()->with('page:id,title')->latest()->get()
            : collect();

        return view('admin.docs.index', [
            'tab' => $tab,
            'rows' => $rows,
            'images' => $images,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'isFiltered' => $isFiltered,
            'stats' => [
                'total' => $totalPages,
                'published' => $publishedCount,
                'drafts' => $draftCount,
                'images' => $imageCount,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $selectedParentId = $request->query('parent');
        $selectedParentId = is_numeric($selectedParentId) ? (int) $selectedParentId : null;

        if ($selectedParentId !== null && ! DocPage::query()->whereKey($selectedParentId)->exists()) {
            $selectedParentId = null;
        }

        $page = new DocPage([
            'parent_id' => $selectedParentId,
            'sort_order' => 0,
            'is_published' => true,
        ]);

        return view('admin.docs.form', [
            'page' => $page,
            'isEditing' => false,
            'parentOptions' => $this->buildParentOptions(),
            'parentPaths' => $this->buildParentPathMap(),
            'childPages' => collect(),
            'recentImages' => DocImage::query()->latest()->limit(24)->get(),
            'docsBaseUrl' => rtrim(url('/docs'), '/'),
        ]);
    }

    public function store(SaveDocPageRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId = $request->user()?->id;

        $page = DocPage::create([
            'parent_id' => $validated['parent_id'],
            'title' => $validated['title'],
            'slug' => $request->resolvedSlug(),
            'full_path' => $request->resolvedFullPath(),
            'content' => $validated['content'] ?? null,
            'sort_order' => (int) $validated['sort_order'],
            'is_published' => (bool) $validated['is_published'],
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        return redirect()
            ->route('admin.docs.edit', $page)
            ->with('status', $page->is_published
                ? 'Documentation page published.'
                : 'Draft documentation page created.');
    }

    public function edit(DocPage $docPage): View
    {
        $docPage->load(['parent', 'children', 'creator:id,name,username', 'updater:id,name,username']);
        $excludedIds = [$docPage->id, ...$docPage->descendantIds()];

        return view('admin.docs.form', [
            'page' => $docPage,
            'isEditing' => true,
            'parentOptions' => $this->buildParentOptions($excludedIds),
            'parentPaths' => $this->buildParentPathMap($excludedIds),
            'childPages' => $docPage->children,
            'recentImages' => DocImage::query()->latest()->limit(24)->get(),
            'docsBaseUrl' => rtrim(url('/docs'), '/'),
        ]);
    }

    public function update(SaveDocPageRequest $request, DocPage $docPage): RedirectResponse
    {
        $validated = $request->validated();
        $newFullPath = $request->resolvedFullPath();
        $pathChanged = $docPage->full_path !== $newFullPath;

        DB::transaction(function () use ($docPage, $validated, $request, $newFullPath, $pathChanged): void {
            $docPage->fill([
                'parent_id' => $validated['parent_id'],
                'title' => $validated['title'],
                'slug' => $request->resolvedSlug(),
                'full_path' => $newFullPath,
                'content' => $validated['content'] ?? null,
                'sort_order' => (int) $validated['sort_order'],
                'is_published' => (bool) $validated['is_published'],
                'updated_by' => $request->user()?->id,
            ]);
            $docPage->save();

            if ($pathChanged) {
                $docPage->syncDescendantPaths();
            }
        });

        return redirect()
            ->route('admin.docs.edit', $docPage)
            ->with('status', 'Documentation page saved.');
    }

    public function reorder(Request $request, DocPage $docPage): RedirectResponse
    {
        $direction = (string) $request->input('direction', '');
        $docPage->moveAmongSiblings($direction);

        return redirect()
            ->route('admin.docs.index')
            ->with('status', 'Page order updated.');
    }

    public function destroy(DocPage $docPage): RedirectResponse
    {
        $title = $docPage->title;
        $childCount = $docPage->children()->count();

        $docPage->deleteAndPromoteChildren();

        $message = $childCount > 0
            ? "\"{$title}\" deleted. Its {$childCount} child ".($childCount === 1 ? 'page was' : 'pages were').' moved up one level.'
            : "\"{$title}\" deleted.";

        return redirect()
            ->route('admin.docs.index')
            ->with('status', $message);
    }

    /**
     * Builds indented parent dropdown options excluding the current page & its descendants.
     *
     * @param  list<int>  $excludedIds
     * @return list<array{id: int, label: string, full_path: string, is_published: bool}>
     */
    private function buildParentOptions(array $excludedIds = []): array
    {
        $pages = DocPage::query()->ordered()->get();
        $flat = DocPage::flattenTree($pages);
        $options = [];

        foreach ($flat as $item) {
            /** @var DocPage $page */
            $page = $item['page'];
            if (in_array($page->id, $excludedIds, true)) {
                continue;
            }

            $prefix = $item['depth'] > 0 ? str_repeat('— ', $item['depth']) : '';
            $suffix = $page->is_published ? '' : ' (Draft)';

            $options[] = [
                'id' => $page->id,
                'label' => $prefix.$page->title.$suffix,
                'full_path' => $page->full_path,
                'is_published' => $page->is_published,
            ];
        }

        return $options;
    }

    /**
     * @param  list<int>  $excludedIds
     * @return array<int, string>
     */
    private function buildParentPathMap(array $excludedIds = []): array
    {
        $query = DocPage::query()->select(['id', 'full_path']);
        if ($excludedIds !== []) {
            $query->whereNotIn('id', $excludedIds);
        }

        return $query->pluck('full_path', 'id')->all();
    }
}
