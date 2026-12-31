<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PageMenuGroup;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(3), '.');

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'subtitle' => fake()->sentence(10),
            'content' => '<p>'.implode('</p><p>', fake()->paragraphs(3)).'</p>',
            'cover_image_path' => null,
            'menu_group' => PageMenuGroup::InstitutionalDropdown,
            'display_order' => fake()->numberBetween(1, 20),
            'is_published' => true,
            'updated_by' => User::factory()->admin(),
        ];
    }

    public function footer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'menu_group' => PageMenuGroup::Footer,
        ]);
    }

    public function standalone(): static
    {
        return $this->state(fn (array $attributes): array => [
            'menu_group' => PageMenuGroup::Standalone,
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }
}
