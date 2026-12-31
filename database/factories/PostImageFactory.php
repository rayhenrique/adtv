<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostImage>
 */
class PostImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'image_path' => 'posts/gallery/'.fake()->uuid().'.webp',
            'caption' => fake()->optional()->sentence(6),
            'display_order' => fake()->numberBetween(0, 10),
        ];
    }
}
