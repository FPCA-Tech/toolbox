<?php

namespace App\Http\Requests;

use App\Models\DocPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveDocPageRequest extends FormRequest
{
    private ?string $resolvedSlug = null;

    private ?string $resolvedFullPath = null;

    private ?DocPage $resolvedParent = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $title = trim((string) $this->input('title', ''));
        $rawSlug = trim((string) $this->input('slug', ''));
        $normalizedSlug = DocPage::normalizeSlug($rawSlug !== '' ? $rawSlug : $title);

        $parentId = $this->input('parent_id');
        if ($parentId === '' || $parentId === '0' || $parentId === 0) {
            $parentId = null;
        }

        $sortOrder = $this->input('sort_order');
        if ($sortOrder === '' || $sortOrder === null) {
            $sortOrder = 0;
        }

        $this->merge([
            'title' => $title,
            'slug' => $normalizedSlug,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_published' => $this->boolean('is_published'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'parent_id' => ['nullable', 'integer', 'exists:doc_pages,id'],
            'sort_order' => ['integer', 'min:-9999', 'max:9999'],
            'is_published' => ['boolean'],
            'content' => ['nullable', 'string', 'max:500000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'Please enter a valid URL slug (letters, numbers, and hyphens).',
            'slug.regex' => 'Slugs may only contain lowercase letters, numbers, and hyphens.',
            'parent_id.exists' => 'The selected parent page no longer exists.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('slug') || $validator->errors()->has('parent_id')) {
                return;
            }

            /** @var DocPage|null $currentPage */
            $currentPage = $this->route('docPage');
            $parentId = $this->input('parent_id');
            $parentId = $parentId !== null ? (int) $parentId : null;
            $slug = (string) $this->input('slug');

            if ($currentPage instanceof DocPage && $parentId !== null) {
                if ($parentId === $currentPage->id) {
                    $validator->errors()->add('parent_id', 'A page cannot be its own parent.');

                    return;
                }

                if (in_array($parentId, $currentPage->descendantIds(), true)) {
                    $validator->errors()->add('parent_id', 'A page cannot be moved underneath one of its own child pages.');

                    return;
                }
            }

            $parent = $parentId !== null ? DocPage::query()->find($parentId) : null;
            $fullPath = DocPage::buildFullPath($slug, $parent);

            if (mb_strlen($fullPath) > 500) {
                $validator->errors()->add('slug', 'The combined URL path is too long. Please choose a shorter slug or fewer nesting levels.');

                return;
            }

            $duplicateQuery = DocPage::query()->where('full_path', $fullPath);
            if ($currentPage instanceof DocPage) {
                $duplicateQuery->where('id', '!=', $currentPage->id);
            }

            if ($duplicateQuery->exists()) {
                $validator->errors()->add(
                    'slug',
                    "Another page already uses the URL path /docs/{$fullPath}. Please choose a different slug or parent."
                );

                return;
            }

            $this->resolvedSlug = $slug;
            $this->resolvedFullPath = $fullPath;
            $this->resolvedParent = $parent;
        });
    }

    public function resolvedSlug(): string
    {
        return $this->resolvedSlug ?? (string) $this->validated('slug');
    }

    public function resolvedFullPath(): string
    {
        if ($this->resolvedFullPath !== null) {
            return $this->resolvedFullPath;
        }

        return DocPage::buildFullPath($this->resolvedSlug(), $this->resolvedParent());
    }

    public function resolvedParent(): ?DocPage
    {
        if ($this->resolvedParent !== null) {
            return $this->resolvedParent;
        }

        $parentId = $this->validated('parent_id');

        return $parentId !== null ? DocPage::query()->find((int) $parentId) : null;
    }
}
