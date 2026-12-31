<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\PageMenuGroup;
use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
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
        /** @var Page|null $page */
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', Rule::unique('pages', 'slug')->ignore($page?->getKey())],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'menu_group' => ['required', 'string', Rule::in(array_map(static fn (PageMenuGroup $g): string => $g->value, PageMenuGroup::cases()))],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Informe o título da página.',
            'slug.unique' => 'Este slug já está em uso por outra página.',
            'content.required' => 'Informe o conteúdo da página.',
            'menu_group.required' => 'Selecione onde a página será exibida no menu.',
        ];
    }
}
