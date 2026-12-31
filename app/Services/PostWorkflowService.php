<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PostWorkflowService
{
    public const MAX_GALLERY_IMAGES = 10;

    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $galleryImages
     */
    public function create(
        User $actor,
        array $data,
        ?UploadedFile $coverImage = null,
        array $galleryImages = [],
    ): Post {
        return DB::transaction(function () use ($actor, $data, $coverImage, $galleryImages): Post {
            $type = $this->resolveAllowedType($actor, $data['type'] ?? PostType::News->value);
            $status = $this->resolveInitialStatus($actor, $data);

            $coverPath = $coverImage !== null
                ? $this->imageOptimizer->optimizeUpload($coverImage, 'posts/covers', 'cover')
                : null;

            $isReviewer = $actor->canReviewPosts();

            $post = Post::query()->create([
                'type' => $type,
                'title' => trim((string) $data['title']),
                'slug' => $this->generateUniqueSlug((string) ($data['slug'] ?? $data['title'])),
                'excerpt' => isset($data['excerpt']) && $data['excerpt'] !== '' ? trim((string) $data['excerpt']) : null,
                'content' => $this->htmlSanitizer->sanitize((string) ($data['content'] ?? '')),
                'cover_image_path' => $coverPath,
                'cover_caption' => isset($data['cover_caption']) && $data['cover_caption'] !== '' ? trim((string) $data['cover_caption']) : null,
                'category_id' => $data['category_id'] ?? null,
                'congregation_id' => $data['congregation_id'] ?? ($actor->isCorrespondente() ? $actor->congregation_id : null),
                'author_id' => $data['author_id'] ?? null,
                'created_by' => $actor->getKey(),
                'reviewed_by' => $isReviewer && $status === PostStatus::Published ? $actor->getKey() : null,
                'status' => $status,
                'reviewed_at' => $isReviewer && $status === PostStatus::Published ? now() : null,
                'published_at' => $this->resolvePublishedAt($actor, $status, $data['published_at'] ?? null),
                'is_hero' => $isReviewer ? (bool) ($data['is_hero'] ?? false) : false,
                'is_featured' => $isReviewer ? (bool) ($data['is_featured'] ?? false) : false,
            ]);

            $this->attachGalleryImages($post, $galleryImages);

            $this->auditLogService->record(
                user: $actor,
                action: 'post.created',
                description: "Criou {$type->label()} '{$post->title}' ({$status->value}).",
                auditable: $post,
                metadata: ['status' => $status->value, 'type' => $type->value],
            );

            return $post->load('images');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $galleryImages
     * @param  list<int>  $removeImageIds
     */
    public function update(
        User $actor,
        Post $post,
        array $data,
        ?UploadedFile $coverImage = null,
        array $galleryImages = [],
        array $removeImageIds = [],
    ): Post {
        return DB::transaction(function () use ($actor, $post, $data, $coverImage, $galleryImages, $removeImageIds): Post {
            $type = $this->resolveAllowedType($actor, $data['type'] ?? $post->type->value);
            $status = $this->resolveUpdatedStatus($actor, $post, $data);
            $isReviewer = $actor->canReviewPosts();

            $coverPath = $post->cover_image_path;
            if ($coverImage !== null) {
                $this->imageOptimizer->delete($coverPath);
                $coverPath = $this->imageOptimizer->optimizeUpload($coverImage, 'posts/covers', 'cover');
            }

            $slugSource = isset($data['slug']) && trim((string) $data['slug']) !== ''
                ? (string) $data['slug']
                : $post->slug;

            $post->update([
                'type' => $type,
                'title' => trim((string) ($data['title'] ?? $post->title)),
                'slug' => $this->generateUniqueSlug($slugSource, $post->getKey()),
                'excerpt' => array_key_exists('excerpt', $data)
                    ? ($data['excerpt'] !== null && $data['excerpt'] !== '' ? trim((string) $data['excerpt']) : null)
                    : $post->excerpt,
                'content' => array_key_exists('content', $data)
                    ? $this->htmlSanitizer->sanitize((string) $data['content'])
                    : $post->content,
                'cover_image_path' => $coverPath,
                'cover_caption' => array_key_exists('cover_caption', $data)
                    ? ($data['cover_caption'] !== null && $data['cover_caption'] !== '' ? trim((string) $data['cover_caption']) : null)
                    : $post->cover_caption,
                'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $post->category_id,
                'congregation_id' => array_key_exists('congregation_id', $data) ? $data['congregation_id'] : $post->congregation_id,
                'author_id' => array_key_exists('author_id', $data) ? $data['author_id'] : $post->author_id,
                'status' => $status,
                'published_at' => $isReviewer
                    ? $this->resolvePublishedAt($actor, $status, $data['published_at'] ?? $post->published_at)
                    : null,
                'is_hero' => $isReviewer ? (bool) ($data['is_hero'] ?? $post->is_hero) : false,
                'is_featured' => $isReviewer ? (bool) ($data['is_featured'] ?? $post->is_featured) : false,
            ]);

            if ($removeImageIds !== []) {
                $imagesToRemove = PostImage::query()
                    ->where('post_id', $post->getKey())
                    ->whereIn('id', $removeImageIds)
                    ->get();

                foreach ($imagesToRemove as $image) {
                    $this->imageOptimizer->delete($image->image_path);
                    $image->delete();
                }
            }

            $this->attachGalleryImages($post, $galleryImages);

            $this->auditLogService->record(
                user: $actor,
                action: 'post.updated',
                description: "Atualizou publicação '{$post->title}' ({$status->value}).",
                auditable: $post,
                metadata: ['status' => $status->value],
            );

            return $post->refresh()->load('images');
        });
    }

    public function submitForReview(User $actor, Post $post): Post
    {
        if (! $post->status->isEditableByCorrespondente()) {
            throw new InvalidArgumentException('Apenas rascunhos ou matérias devolvidas podem ser submetidas para revisão.');
        }

        $previousStatus = $post->status->value;

        $post->update([
            'status' => PostStatus::PendingReview,
            'published_at' => null,
        ]);

        $this->auditLogService->record(
            user: $actor,
            action: 'post.submitted',
            description: "Submeteu '{$post->title}' para fila de revisão.",
            auditable: $post,
            metadata: ['from' => $previousStatus, 'to' => PostStatus::PendingReview->value],
        );

        return $post->refresh();
    }

    public function approve(User $reviewer, Post $post, ?CarbonInterface $publishedAt = null): Post
    {
        if (! $reviewer->canReviewPosts()) {
            throw new InvalidArgumentException('Somente administradores ou editores podem aprovar publicações.');
        }

        $previousStatus = $post->status->value;

        $post->update([
            'status' => PostStatus::Published,
            'reviewed_by' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'review_notes' => null,
            'published_at' => $publishedAt ?? $post->published_at ?? now(),
        ]);

        $this->auditLogService->record(
            user: $reviewer,
            action: 'post.approved',
            description: "Aprovou e publicou '{$post->title}'.",
            auditable: $post,
            metadata: ['from' => $previousStatus, 'to' => PostStatus::Published->value],
        );

        return $post->refresh();
    }

    public function reject(User $reviewer, Post $post, string $reviewNotes): Post
    {
        if (! $reviewer->canReviewPosts()) {
            throw new InvalidArgumentException('Somente administradores ou editores podem devolver publicações.');
        }

        $notes = trim($reviewNotes);
        if ($notes === '') {
            throw new InvalidArgumentException('O motivo da devolução (review_notes) é obrigatório.');
        }

        $previousStatus = $post->status->value;

        $post->update([
            'status' => PostStatus::Rejected,
            'reviewed_by' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'review_notes' => $notes,
            'published_at' => null,
        ]);

        $this->auditLogService->record(
            user: $reviewer,
            action: 'post.rejected',
            description: "Devolveu '{$post->title}' para ajustes.",
            auditable: $post,
            metadata: [
                'from' => $previousStatus,
                'to' => PostStatus::Rejected->value,
                'review_notes' => $notes,
            ],
        );

        return $post->refresh();
    }

    public function delete(User $actor, Post $post): void
    {
        $title = $post->title;
        $post->delete();

        $this->auditLogService->record(
            user: $actor,
            action: 'post.deleted',
            description: "Removeu publicação '{$title}'.",
            auditable: $post,
        );
    }

    private function resolveAllowedType(User $actor, PostType|string $rawType): PostType
    {
        $type = $rawType instanceof PostType ? $rawType : PostType::from($rawType);

        if ($actor->isCorrespondente() && $type !== PostType::News && $type !== PostType::Article) {
            throw new InvalidArgumentException('Correspondentes só podem criar Notícias ou Artigos.');
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveInitialStatus(User $actor, array $data): PostStatus
    {
        if ($actor->isCorrespondente()) {
            return ! empty($data['submit_for_review']) ? PostStatus::PendingReview : PostStatus::Draft;
        }

        $rawStatus = $data['status'] ?? PostStatus::Draft->value;

        return $rawStatus instanceof PostStatus ? $rawStatus : PostStatus::from((string) $rawStatus);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveUpdatedStatus(User $actor, Post $post, array $data): PostStatus
    {
        if ($actor->isCorrespondente()) {
            if (! $post->status->isEditableByCorrespondente()) {
                throw new InvalidArgumentException('Esta publicação está bloqueada para edição pelo correspondente.');
            }

            return ! empty($data['submit_for_review']) ? PostStatus::PendingReview : PostStatus::Draft;
        }

        if (! isset($data['status'])) {
            return $post->status;
        }

        return $data['status'] instanceof PostStatus
            ? $data['status']
            : PostStatus::from((string) $data['status']);
    }

    private function resolvePublishedAt(User $actor, PostStatus $status, mixed $rawPublishedAt): mixed
    {
        if (! $actor->canReviewPosts() || $status !== PostStatus::Published) {
            return null;
        }

        return $rawPublishedAt ?: now();
    }

    /**
     * @param  list<UploadedFile>  $galleryImages
     */
    private function attachGalleryImages(Post $post, array $galleryImages): void
    {
        if ($galleryImages === []) {
            return;
        }

        $nextOrder = (int) PostImage::query()
            ->where('post_id', $post->getKey())
            ->max('display_order');

        foreach ($galleryImages as $file) {
            $nextOrder++;
            $path = $this->imageOptimizer->optimizeUpload($file, 'posts/gallery', 'gallery');

            PostImage::query()->create([
                'post_id' => $post->getKey(),
                'image_path' => $path,
                'caption' => null,
                'display_order' => $nextOrder,
            ]);
        }
    }

    private function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'publicacao';
        }

        $slug = mb_substr($base, 0, 230);
        $counter = 2;

        while (
            Post::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = mb_substr($base, 0, 220).'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
