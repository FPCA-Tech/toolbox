<?php

namespace Database\Factories;

use App\Models\DocPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocPage>
 */
class DocPageFactory extends Factory
{
    protected $model = DocPage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);
        $title = ucwords($title);
        $slug = Str::slug($title);

        return [
            'parent_id' => null,
            'title' => $title,
            'slug' => $slug,
            'full_path' => $slug,
            'content' => "## Overview\n\n".fake()->paragraph(),
            'sort_order' => 0,
            'is_published' => true,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'is_published' => false,
        ]);
    }

    public function childOf(DocPage $parent): static
    {
        return $this->state(function (array $attributes) use ($parent): array {
            $slug = (string) ($attributes['slug'] ?? Str::slug((string) ($attributes['title'] ?? 'page')));

            return [
                'parent_id' => $parent->id,
                'full_path' => DocPage::buildFullPath($slug, $parent),
            ];
        });
    }
}
