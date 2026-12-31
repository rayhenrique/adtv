<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Post;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();
        /** @var Post|null $post */
        $post = $this->route('post');

        return $user !== null && $post !== null && $user->can('update', $post);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        /** @var Post $post */
        $post = $this->route('post');
        $isReviewer = $user->canReviewPosts();

        $allowedTypes = $isReviewer
            ? array_map(static fn (PostType $t): string => $t->value, PostType::cases())
            : [PostType::News->value, PostType::Article->value];

        $allowedStatuses = $isReviewer
            ? array_map(static fn (PostStatus $s): string => $s->value, PostStatus::cases())
            : [PostStatus::Draft->value, PostStatus::PendingReview->value];

        return [
            'type' => ['required', 'string', Rule::in($allowedTypes)],
            'title' => ['required', 'string', 'min:3', 'max:220'],
            'slug' => ['nullable', 'string', 'max:240', Rule::unique('posts', 'slug')->ignore($post->getKey())],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'cover_caption' => ['nullable', 'string', 'max:255'],
            'gallery_images' => ['nullable', 'array', 'max:20'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'congregation_id' => ['nullable', 'integer', 'exists:congregations,id'],
            'author_id' => ['nullable', 'integer', 'exists:authors,id'],
            'status' => ['nullable', 'string', Rule::in($allowedStatuses)],
            'submit_for_review' => ['nullable', 'boolean'],
            'published_at' => $isReviewer ? ['nullable', 'date'] : ['prohibited'],
            'is_hero' => $isReviewer ? ['nullable', 'boolean'] : ['prohibited'],
            'is_featured' => $isReviewer ? ['nullable', 'boolean'] : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecione o tipo de publicação.',
            'type.in' => 'Você não tem permissão para alterar para este tipo de publicação.',
            'title.required' => 'Informe o título da publicação.',
            'slug.unique' => 'Este slug já está em uso por outra publicação.',
            'content.required' => 'Informe o conteúdo da publicação.',
            'cover_image.image' => 'A imagem de capa deve ser uma imagem válida.',
            'cover_image.max' => 'A imagem de capa não pode ultrapassar 5 MB.',
            'status.in' => 'Status editorial não permitido para o seu perfil.',
            'published_at.prohibited' => 'Seu perfil não pode definir data de publicação diretamente.',
            'is_hero.prohibited' => 'Seu perfil não pode destacar publicações no Hero.',
            'is_featured.prohibited' => 'Seu perfil não pode definir destaques na Home.',
        ];
    }
}
