<?php

namespace Database\Factories;

use App\Models\DocImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocImage>
 */
class DocImageFactory extends Factory
{
    protected $model = DocImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $filename = fake()->unique()->slug(2).'.png';

        return [
            'doc_page_id' => null,
            'original_name' => $filename,
            'disk_path' => 'docs/2026/12/'.$filename,
            'mime_type' => 'image/png',
            'size_bytes' => 24576,
            'alt_text' => ucfirst(fake()->words(3, true)),
            'uploaded_by' => null,
        ];
    }
}
