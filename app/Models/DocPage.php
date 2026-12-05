<?php

namespace App\Models;

use App\Services\MarkdownRenderer;
use Database\Factories\DocPageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class DocPage extends Model
{
    /** @use HasFactory<DocPageFactory> */
    use HasFactory;

    protected $table = 'doc_pages';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'full_path',
        'content',
        'sort_order',
        'is_published',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<DocPage, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<DocPage, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id');
    }

    /**
     * @return HasMany<DocPage, $this>
     */
    public function publishedChildren(): HasMany
    {
        return $this->children()->where('is_published', true);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<DocImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(DocImage::class, 'doc_page_id')->latest();
    }

    /**
     * @param  Builder<DocPage>  $query
     * @return Builder<DocPage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<DocPage>  $query
     * @return Builder<DocPage>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id');
    }

    public static function normalizeSlug(string $value): string
    {
        return Str::slug(trim($value));
    }

    public static function buildFullPath(string $slug, ?self $parent = null): string
    {
        $cleanSlug = ltrim(trim($slug), '/');

        if ($parent === null) {
            return $cleanSlug;
        }

        return trim($parent->full_path, '/').'/'.$cleanSlug;
    }

    public function publicUrl(): string
    {
        return route('docs.show', ['path' => $this->full_path]);
    }

    public function getRenderedContentAttribute(): ?HtmlString
    {
        return app(MarkdownRenderer::class)->toHtml($this->content);
    }

    public function plainExcerpt(int $limit = 160): string
    {
        $raw = trim((string) $this->content);
        if ($raw === '') {
            return '';
        }

        // Remove code blocks, images, markdown links, headings, and formatting punctuation.
        $text = preg_replace('/```[\s\S]*?```/', ' ', $raw) ?? $raw;
        $text = preg_replace('/!\[([^\]]*)\]\([^)]+\)/', ' ', $text) ?? $text;
        $text = preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $text) ?? $text;
        $text = preg_replace('/^[#>\-\*\+\d\.\s\[\]xX]+/m', '', $text) ?? $text;
        $text = str_replace(['**', '__', '~~', '`', '*', '_'], '', $text);
        $text = preg_replace('/\s+/', ' ', trim($text)) ?? trim($text);

        return Str::limit($text, $limit);
    }

    /**
     * Returns ancestors ordered from top-level root down to immediate parent.
     *
     * @return Collection<int, DocPage>
     */
    public function ancestors(): Collection
    {
        $ancestors = collect();
        $visited = [$this->id];
        $current = $this->parent;

        while ($current !== null && ! in_array($current->id, $visited, true)) {
            $visited[] = $current->id;
            $ancestors->prepend($current);
            $current = $current->parent;
        }

        return $ancestors;
    }

    public function hasDraftAncestor(): bool
    {
        return $this->ancestors()->contains(fn (self $ancestor): bool => ! $ancestor->is_published);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_published && ! $this->hasDraftAncestor();
    }

    /**
     * Returns IDs of all descendants of this page.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        if (! $this->exists) {
            return [];
        }

        $all = self::query()->select(['id', 'parent_id'])->get();
        $childrenByParent = [];

        foreach ($all as $row) {
            if ($row->parent_id !== null) {
                $childrenByParent[(int) $row->parent_id][] = (int) $row->id;
            }
        }

        $descendants = [];
        $queue = $childrenByParent[$this->id] ?? [];

        while ($queue !== []) {
            $childId = array_shift($queue);
            if ($childId === $this->id || in_array($childId, $descendants, true)) {
                continue;
            }
            $descendants[] = $childId;

            foreach ($childrenByParent[$childId] ?? [] as $grandChildId) {
                $queue[] = $grandChildId;
            }
        }

        return $descendants;
    }

    /**
     * Recursively updates full_path for all descendants after this page's path changes.
     */
    public function syncDescendantPaths(): void
    {
        $children = $this->children()->get();

        foreach ($children as $child) {
            $newPath = self::buildFullPath($child->slug, $this);
            if ($child->full_path !== $newPath) {
                $child->full_path = $newPath;
                $child->saveQuietly();
            }

            $child->syncDescendantPaths();
        }
    }

    /**
     * Deletes this page while promoting direct children up to its parent (WordPress-style),
     * automatically resolving any slug collisions at the new parent level.
     */
    public function deleteAndPromoteChildren(): void
    {
        DB::transaction(function (): void {
            $grandParent = $this->parent_id !== null ? self::query()->find($this->parent_id) : null;
            $children = $this->children()->get();

            foreach ($children as $child) {
                $baseSlug = $child->slug;
                $candidateSlug = $baseSlug;
                $suffix = 2;

                while (true) {
                    $candidatePath = self::buildFullPath($candidateSlug, $grandParent);
                    $collision = self::query()
                        ->where('full_path', $candidatePath)
                        ->where('id', '!=', $child->id)
                        ->where('id', '!=', $this->id)
                        ->exists();

                    if (! $collision) {
                        break;
                    }

                    $candidateSlug = Str::limit($baseSlug, 150, '').'-'.$suffix;
                    $suffix++;
                }

                $child->parent_id = $this->parent_id;
                $child->slug = $candidateSlug;
                $child->full_path = self::buildFullPath($candidateSlug, $grandParent);
                $child->saveQuietly();
                $child->syncDescendantPaths();
            }

            $this->delete();
        });
    }

    /**
     * Moves this page up or down among its siblings sharing the same parent_id.
     */
    public function moveAmongSiblings(string $direction): bool
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            return false;
        }

        return DB::transaction(function () use ($direction): bool {
            $siblings = self::query()
                ->where('parent_id', $this->parent_id)
                ->ordered()
                ->get()
                ->values();

            $currentIndex = $siblings->search(fn (self $page): bool => $page->id === $this->id);
            if ($currentIndex === false) {
                return false;
            }

            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if ($targetIndex < 0 || $targetIndex >= $siblings->count()) {
                return false;
            }

            $ordered = $siblings->all();
            [$ordered[$currentIndex], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$currentIndex]];

            foreach ($ordered as $position => $sibling) {
                if ((int) $sibling->sort_order !== $position) {
                    $sibling->sort_order = $position;
                    $sibling->saveQuietly();
                }
            }

            return true;
        });
    }

    /**
     * Builds a nested hierarchy tree from a collection of DocPage models.
     *
     * @param  Collection<int, DocPage>|EloquentCollection<int, DocPage>  $pages
     * @return list<array{page: DocPage, depth: int, children: array<int, mixed>}>
     */
    public static function buildTree(Collection $pages, bool $strictAncestors = false): array
    {
        $sorted = $pages
            ->sortBy([
                ['sort_order', 'asc'],
                fn (self $a, self $b): int => strcasecmp($a->title, $b->title),
                ['id', 'asc'],
            ])
            ->values();

        $byId = $sorted->keyBy('id');
        $grouped = [];

        foreach ($sorted as $page) {
            $parentId = $page->parent_id;

            if ($parentId !== null && ! $byId->has($parentId)) {
                if ($strictAncestors) {
                    continue;
                }
                $parentId = null;
            }

            $key = $parentId ?? 0;
            $grouped[$key][] = $page;
        }

        $visited = [];

        $buildBranch = function (int $parentKey, int $depth) use (&$buildBranch, $grouped, &$visited): array {
            $nodes = [];

            foreach ($grouped[$parentKey] ?? [] as $page) {
                if (isset($visited[$page->id])) {
                    continue;
                }
                $visited[$page->id] = true;

                $nodes[] = [
                    'page' => $page,
                    'depth' => $depth,
                    'children' => $buildBranch((int) $page->id, $depth + 1),
                ];
            }

            return $nodes;
        };

        return $buildBranch(0, 0);
    }

    /**
     * Flattens a nested tree into depth-first order with depth metadata.
     *
     * @param  Collection<int, DocPage>|EloquentCollection<int, DocPage>  $pages
     * @return list<array{page: DocPage, depth: int, has_children: bool, sibling_index: int, sibling_count: int}>
     */
    public static function flattenTree(Collection $pages, bool $strictAncestors = false): array
    {
        $tree = self::buildTree($pages, $strictAncestors);
        $flat = [];

        $walk = function (array $nodes) use (&$walk, &$flat): void {
            $count = count($nodes);
            foreach ($nodes as $index => $node) {
                $flat[] = [
                    'page' => $node['page'],
                    'depth' => $node['depth'],
                    'has_children' => $node['children'] !== [],
                    'sibling_index' => $index,
                    'sibling_count' => $count,
                ];

                if ($node['children'] !== []) {
                    $walk($node['children']);
                }
            }
        };

        $walk($tree);

        return $flat;
    }
}
