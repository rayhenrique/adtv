<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Pr. '.fake()->unique()->name();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'role_title' => fake()->randomElement([
                'Pastor-Presidente',
                'Pastor Auxiliar',
                'Evangelista',
                'Presbítero',
                'Professor de EBD',
            ]),
            'bio' => fake()->paragraph(2),
            'photo_path' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
