<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Congregation;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Congresso de Jovens',
            'Santa Ceia Geral',
            'Festividade do Círculo de Oração',
            'Cruzada Evangelística',
            'Escola Bíblica de Obreiros',
            'Culto de Missões',
        ]).' '.fake()->unique()->numberBetween(1, 999);

        $startsAt = now()->addDays(fake()->numberBetween(2, 45))->setTime(19, 0);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(14),
            'description' => '<p>'.implode('</p><p>', fake()->paragraphs(2)).'</p>',
            'cover_image_path' => null,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'congregation_id' => Congregation::factory(),
            'location_name' => null,
            'external_url' => null,
            'is_published' => true,
            'created_by' => User::factory(),
        ];
    }

    public function upcoming(): static
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 30))->setTime(19, 0);

        return $this->state(fn (array $attributes): array => [
            'is_published' => true,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
        ]);
    }

    public function past(): static
    {
        $startsAt = now()->subDays(fake()->numberBetween(1, 60))->setTime(19, 0);

        return $this->state(fn (array $attributes): array => [
            'is_published' => true,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
        ]);
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }
}
