<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Congregation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CongregationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Congregation|null $congregation */
        $congregation = $this->route('congregation');

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('congregations', 'slug')->ignore($congregation?->getKey())],
            'neighborhood' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'pastor_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'service_schedule' => ['nullable', 'string', 'max:2000'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_headquarters' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome da congregação.',
            'neighborhood.required' => 'Informe o bairro ou povoado.',
            'address.required' => 'Informe o endereço completo.',
            'maps_url.url' => 'Informe um link válido do Google Maps.',
        ];
    }
}
