<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $youtubeId = Str::random(11);

        return [
            'youtube_id' => $youtubeId,
            'title' => 'Culto ao Vivo — '.rtrim(fake()->sentence(4), '.'),
            'description' => fake()->sentence(16),
            'thumbnail_url' => "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg",
            'source' => 'manual',
            'is_featured' => false,
            'is_published' => true,
            'published_at' => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
            'is_published' => true,
        ]);
    }

    public function fromRss(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => 'rss',
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }
}
