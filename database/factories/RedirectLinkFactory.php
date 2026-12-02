<?php

namespace Database\Factories;

use App\Models\RedirectLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RedirectLink>
 */
class RedirectLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => 'livestream',
            'target_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1',
            'active_at' => now()->subHour(),
        ];
    }
}
