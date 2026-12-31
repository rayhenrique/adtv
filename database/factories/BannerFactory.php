<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BannerPosition;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'position' => BannerPosition::Hero,
            'title' => rtrim(fake()->sentence(5), '.'),
            'subtitle' => fake()->sentence(10),
            'image_path' => 'banners/'.fake()->uuid().'.webp',
            'link_url' => fake()->optional()->url(),
            'button_label' => 'Saiba mais',
            'open_in_new_tab' => false,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'display_order' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }

    public function hero(): static
    {
        return $this->state(fn (array $attributes): array => [
            'position' => BannerPosition::Hero,
        ]);
    }

    public function sidebarCampaign(): static
    {
        return $this->state(fn (array $attributes): array => [
            'position' => BannerPosition::SidebarCampaign,
            'subtitle' => null,
            'button_label' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
