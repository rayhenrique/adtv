<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DonationAccountType;
use App\Models\DonationAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DonationAccount>
 */
class DonationAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => DonationAccountType::Pix,
            'institution_name' => 'PIX Oficial — AD Teotônio Vilela',
            'bank_code' => 'pix',
            'agency' => null,
            'account_number' => null,
            'operation' => null,
            'pix_key' => fake()->numerify('##.###.###/0001-##'),
            'pix_key_type' => 'CNPJ',
            'holder_name' => 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela',
            'display_order' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }

    public function bank(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => DonationAccountType::Bank,
            'institution_name' => fake()->randomElement(['Banco do Brasil', 'Caixa Econômica Federal', 'Bradesco']),
            'bank_code' => fake()->randomElement(['bb', 'caixa', 'bradesco']),
            'agency' => fake()->numerify('####-#'),
            'account_number' => fake()->numerify('#####-#'),
            'operation' => '003',
            'pix_key' => null,
            'pix_key_type' => null,
        ]);
    }

    public function pix(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => DonationAccountType::Pix,
            'bank_code' => 'pix',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
