<?php

namespace Database\Factories;

use App\Models\TechLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechLog>
 */
class TechLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_key' => 'fellowship_hall',
            'service_date' => now()->toDateString(),
            'tech_post' => 'audio',
            'volunteer_name' => fake()->name(),
            'outcome' => 'good',
            'notes' => fake()->sentence(12),
            'is_issue' => false,
            'issue_summary' => null,
            'severity' => 'normal',
            'issue_status' => null,
            'admin_notes' => null,
            'show_admin_notes_public' => false,
            'resolved_at' => null,
            'resolved_by' => null,
            'notified_at' => null,
            'notification_error' => null,
        ];
    }

    public function flagged(string $severity = 'normal', string $status = 'open'): static
    {
        return $this->state(fn (array $attributes) => [
            'outcome' => 'bad',
            'is_issue' => true,
            'issue_summary' => fake()->sentence(6),
            'severity' => $severity,
            'issue_status' => $status,
            'resolved_at' => in_array($status, ['resolved', 'dismissed'], true) ? now() : null,
        ]);
    }
}
