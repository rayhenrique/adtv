<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\BannerPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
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
        $isCreating = $this->route('banner') === null;

        return [
            'position' => ['required', 'string', Rule::in(array_map(static fn (BannerPosition $p): string => $p->value, BannerPosition::cases()))],
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'image' => [$isCreating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'button_label' => ['nullable', 'string', 'max:60'],
            'open_in_new_tab' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'position.required' => 'Selecione a posição do banner.',
            'title.required' => 'Informe o título do banner.',
            'image.required' => 'Envie a imagem do banner.',
            'image.image' => 'O arquivo deve ser uma imagem válida.',
            'ends_at.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ];
    }
}
