<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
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
        return [
            'youtube_url' => ['required', 'string', 'max:500'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['nullable', 'string', 'max:4000'],
            'thumbnail_url' => ['nullable', 'url', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'youtube_url.required' => 'Informe a URL ou o ID do vídeo do YouTube.',
            'title.required' => 'Informe o título do vídeo.',
        ];
    }
}
