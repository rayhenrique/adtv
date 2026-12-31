<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Congregation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Congregation>
 */
class CongregationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $neighborhood = fake()->randomElement([
            'Centro',
            'Parque do Futuro',
            'Benedito de Lira',
            'Inhumas',
            'Gulmão',
            'São Jorge',
            'Alto da Boa Vista',
            'Matão',
        ]);
        $name = 'Congregação '.$neighborhood.' '.fake()->unique()->numberBetween(1, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'neighborhood' => $neighborhood,
            'address' => fake()->streetAddress().', '.$neighborhood.' — Teotônio Vilela/AL',
            'pastor_name' => 'Pr. '.fake()->name(),
            'phone' => fake()->numerify('(82) 9####-####'),
            'service_schedule' => "Domingo — 18h30: Culto Evangelístico\nQuarta-feira — 19h00: Culto de Oração",
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Teotonio+Vilela+AL',
            'photo_path' => null,
            'description' => fake()->sentence(14),
            'is_headquarters' => false,
            'is_active' => true,
            'display_order' => fake()->numberBetween(1, 50),
        ];
    }

    public function headquarters(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_headquarters' => true,
            'display_order' => 1,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
