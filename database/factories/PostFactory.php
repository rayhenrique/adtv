<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\Author;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(6);

        return [
            'type' => PostType::News,
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 99999),
            'excerpt' => fake()->sentence(18),
            'content' => '<p>'.implode('</p><p>', fake()->paragraphs(3)).'</p>',
            'cover_image_path' => null,
            'cover_caption' => fake()->optional()->sentence(5),
            'category_id' => Category::factory(),
            'congregation_id' => null,
            'author_id' => null,
            'created_by' => User::factory(),
            'reviewed_by' => null,
            'status' => PostStatus::Draft,
            'review_notes' => null,
            'reviewed_at' => null,
            'published_at' => null,
            'is_hero' => false,
            'is_featured' => false,
            'views_count' => 0,
            'external_source_id' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PostStatus::Published,
            'published_at' => now()->subHours(fake()->numberBetween(1, 72)),
        ]);
    }

    public function pendingReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PostStatus::PendingReview,
            'published_at' => null,
        ]);
    }

    public function rejected(string $notes = 'Por favor, revisar ortografia e incluir foto de capa.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PostStatus::Rejected,
            'review_notes' => $notes,
            'reviewed_at' => now(),
            'published_at' => null,
        ]);
    }

    public function article(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Article,
            'author_id' => Author::factory(),
        ]);
    }

    public function mission(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Mission,
        ]);
    }

    public function bibleLesson(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::BibleLesson,
            'author_id' => Author::factory(),
        ]);
    }

    public function forCongregation(?Congregation $congregation = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'congregation_id' => $congregation?->id ?? Congregation::factory(),
        ]);
    }

    public function hero(): static
    {
        return $this->published()->state(fn (array $attributes): array => [
            'is_hero' => true,
        ]);
    }

    public function featured(): static
    {
        return $this->published()->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }
}
