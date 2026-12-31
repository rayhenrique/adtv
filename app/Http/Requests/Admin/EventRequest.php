<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canReviewPosts() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('events', 'slug')->ignore($event?->getKey())],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'congregation_id' => ['nullable', 'integer', 'exists:congregations,id'],
            'location_name' => ['nullable', 'string', 'max:200'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Informe o título do evento.',
            'starts_at.required' => 'Informe a data e hora de início do evento.',
            'ends_at.after_or_equal' => 'A data de término deve ser igual ou posterior ao início.',
            'external_url.url' => 'Informe uma URL válida para o link externo.',
        ];
    }
}
