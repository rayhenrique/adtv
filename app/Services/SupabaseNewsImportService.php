<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SupabaseNewsImportService
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
    ) {}

    /**
     * @return array{total: int, imported: int, skipped: int, failed: int, categories_created: int, images_downloaded: int, errors: list<string>}
     */
    public function importFromFile(string $filePath, bool $dryRun = false): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException("Arquivo JSON não encontrado ou ilegível: {$filePath}");
        }

        $decoded = json_decode((string) file_get_contents($filePath), true);

        if (! is_array($decoded)) {
            throw new RuntimeException('O arquivo informado não contém um JSON válido.');
        }

        $records = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded;

        $adminId = User::query()
            ->where('role', UserRole::Admin)
            ->value('id') ?? User::query()->value('id');

        if ($adminId === null) {
            throw new RuntimeException('Nenhum usuário cadastrado no sistema para atribuir como autor da importação.');
        }

        $stats = [
            'total' => count($records),
            'imported' => 0,
            'skipped' => 0,
            'failed' => 0,
            'categories_created' => 0,
            'images_downloaded' => 0,
            'errors' => [],
        ];

        foreach ($records as $index => $item) {
            if (! is_array($item)) {
                $stats['failed']++;
                $stats['errors'][] = "Item #{$index}: formato inválido.";

                continue;
            }

            try {
                $title = trim((string) ($item['title'] ?? $item['titulo'] ?? ''));
                if ($title === '') {
                    $stats['failed']++;
                    $stats['errors'][] = "Item #{$index}: título ausente.";

                    continue;
                }

                $externalId = isset($item['id']) && $item['id'] !== '' ? (string) $item['id'] : null;
                $rawSlug = trim((string) ($item['slug'] ?? ''));
                $slug = $rawSlug !== '' ? Str::slug($rawSlug) : Str::slug($title);

                $alreadyExists = Post::withTrashed()
                    ->where(function ($query) use ($externalId, $slug): void {
                        if ($externalId !== null) {
                            $query->where('external_source_id', $externalId)->orWhere('slug', $slug);
                        } else {
                            $query->where('slug', $slug);
                        }
                    })
                    ->exists();

                if ($alreadyExists) {
                    $stats['skipped']++;

                    continue;
                }

                if ($dryRun) {
                    $stats['imported']++;

                    continue;
                }

                $categoryId = $this->resolveCategoryId($item, $stats);
                $coverPath = $this->downloadAndOptimize(
                    $this->extractCoverUrl($item),
                    'posts/covers',
                    'cover',
                    $stats,
                );

                $rawContent = (string) ($item['content'] ?? $item['conteudo'] ?? $item['body'] ?? '');
                $rawExcerpt = trim((string) ($item['excerpt'] ?? $item['subtitle'] ?? $item['resumo'] ?? ''));
                $publishedRaw = $item['published_at'] ?? $item['created_at'] ?? null;
                $publishedAt = is_string($publishedRaw) && trim($publishedRaw) !== ''
                    ? Carbon::parse($publishedRaw)
                    : now();

                $post = Post::query()->create([
                    'type' => PostType::News,
                    'title' => mb_substr($title, 0, 220),
                    'slug' => mb_substr($slug, 0, 240),
                    'excerpt' => $rawExcerpt !== '' ? mb_substr($rawExcerpt, 0, 500) : null,
                    'content' => $this->htmlSanitizer->sanitize($rawContent),
                    'cover_image_path' => $coverPath,
                    'cover_caption' => isset($item['cover_caption']) ? mb_substr((string) $item['cover_caption'], 0, 255) : null,
                    'category_id' => $categoryId,
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                    'status' => PostStatus::Published,
                    'reviewed_at' => $publishedAt,
                    'published_at' => $publishedAt,
                    'is_hero' => (bool) ($item['is_hero'] ?? false),
                    'is_featured' => (bool) ($item['is_featured'] ?? false),
                    'external_source_id' => $externalId,
                ]);

                $galleryUrls = $this->extractGalleryUrls($item);
                foreach ($galleryUrls as $order => $galleryUrl) {
                    $galleryPath = $this->downloadAndOptimize($galleryUrl, 'posts/gallery', 'gallery', $stats);
                    if ($galleryPath !== null) {
                        PostImage::query()->create([
                            'post_id' => $post->getKey(),
                            'image_path' => $galleryPath,
                            'caption' => null,
                            'display_order' => $order + 1,
                        ]);
                    }
                }

                $stats['imported']++;
            } catch (Throwable $e) {
                $stats['failed']++;
                $stats['errors'][] = "Item #{$index}: {$e->getMessage()}";
            }
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $stats
     */
    private function resolveCategoryId(array $item, array &$stats): ?int
    {
        $categoryName = trim((string) ($item['category_name'] ?? $item['category'] ?? $item['categoria'] ?? ''));

        if ($categoryName === '') {
            return Category::query()->where('slug', 'geral')->value('id');
        }

        $categorySlug = Str::slug($categoryName);
        $category = Category::query()->where('slug', $categorySlug)->first();

        if ($category === null) {
            $category = Category::query()->create([
                'name' => mb_substr($categoryName, 0, 100),
                'slug' => mb_substr($categorySlug, 0, 120),
                'show_in_menu' => true,
                'display_order' => 50,
                'is_active' => true,
            ]);
            $stats['categories_created']++;
        }

        return $category->getKey();
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function extractCoverUrl(array $item): ?string
    {
        foreach (['cover_image', 'cover_url', 'image_url', 'imagem_capa', 'image'] as $key) {
            if (isset($item[$key]) && is_string($item[$key]) && filter_var($item[$key], FILTER_VALIDATE_URL)) {
                return $item[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    private function extractGalleryUrls(array $item): array
    {
        $raw = $item['gallery'] ?? $item['images'] ?? $item['galeria'] ?? [];

        if (! is_array($raw)) {
            return [];
        }

        $urls = [];
        foreach ($raw as $entry) {
            $url = is_array($entry) ? ($entry['url'] ?? $entry['image_url'] ?? null) : $entry;
            if (is_string($url) && filter_var($url, FILTER_VALIDATE_URL)) {
                $urls[] = $url;
            }
        }

        return $urls;
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function downloadAndOptimize(?string $url, string $directory, string $profile, array &$stats): ?string
    {
        if ($url === null) {
            return null;
        }

        try {
            $response = Http::timeout(15)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $path = $this->imageOptimizer->optimizeFromBinary($response->body(), $directory, $profile);
            $stats['images_downloaded']++;

            return $path;
        } catch (Throwable) {
            return null;
        }
    }
}
