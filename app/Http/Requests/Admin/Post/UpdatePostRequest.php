<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Post;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\Post;
use App\Models\User;
use App\Services\PostWorkflowService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'gallery_images' => ['nullable', 'array', 'max:'.PostWorkflowService::MAX_GALLERY_IMAGES],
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
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('gallery_images')) {
                    return;
                }

                /** @var Post|null $post */
                $post = $this->route('post');
                if ($post === null) {
                    return;
                }

                $newFiles = $this->file('gallery_images', []);
                $newCount = is_array($newFiles) ? count($newFiles) : 0;

                if ($newCount === 0) {
                    return;
                }

                $existingCount = $post->images()->count();
                $removeIds = array_values(array_unique(array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $this->input('remove_image_ids', []),
                )));

                $removableCount = $removeIds !== []
                    ? $post->images()->whereIn('id', $removeIds)->count()
                    : 0;

                $remainingCount = max(0, $existingCount - $removableCount);
                $maxPhotos = PostWorkflowService::MAX_GALLERY_IMAGES;

                if ($remainingCount + $newCount > $maxPhotos) {
                    $availableSlots = max(0, $maxPhotos - $remainingCount);

                    $message = $availableSlots === 0
                        ? 'Você pode enviar no máximo 10 fotos por postagem. Remova fotos existentes antes de adicionar novas.'
                        : "Você pode enviar no máximo 10 fotos por postagem. Restam {$availableSlots} vaga(s) disponível(is) na galeria.";

                    $validator->errors()->add('gallery_images', $message);
                }
            },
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
            'gallery_images.max' => 'Você pode enviar no máximo 10 fotos por postagem.',
            'gallery_images.*.image' => 'Todos os arquivos da galeria devem ser imagens válidas.',
            'gallery_images.*.max' => 'Cada imagem da galeria não pode ultrapassar 5 MB.',
            'status.in' => 'Status editorial não permitido para o seu perfil.',
            'published_at.prohibited' => 'Seu perfil não pode definir data de publicação diretamente.',
            'is_hero.prohibited' => 'Seu perfil não pode destacar publicações no Hero.',
            'is_featured.prohibited' => 'Seu perfil não pode definir destaques na Home.',
        ];
    }
}
