<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BannerPosition;
use App\Enums\PageMenuGroup;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\PortalCache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SupabasePortalMigrationService
{
    /**
     * Explicit mapping from legacy Supabase category slugs (congregations) to canonical congregation slugs.
     *
     * @var array<string, string>
     */
    private const LEGACY_CATEGORY_TO_CONGREGATION_SLUG = [
        'ieadtv-sede' => 'templo-sede',
        'iead-teotonio-vilela-sede' => 'templo-sede',
        'iead-bairro-benedito-de-lira' => 'assembleia-de-deus-bairro-benedito-de-lira',
        'iead-bairro-sebastiao-vilela' => 'iead-bairro-sebastiao-vilela',
        'iead-quilombo-aboboreira' => 'iead-povoado-quilombo-aboboreira',
        'iead-ad-bairro-guadalupe' => 'iead-ad-bairro-guadalupe',
        'iead-bairro-guadalupe' => 'iead-ad-bairro-guadalupe',
        'iead-bairro-jose-quincas' => 'iead-bairro-jose-quincas',
        'iead-bairro-parque-do-futuro' => 'iead-bairro-parque-do-futuro',
        'iead-povoado-alto-do-garrote' => 'iead-ad-povoado-alto-do-garrote',
        'iead-ad-povoado-alto-do-garrote' => 'iead-ad-povoado-alto-do-garrote',
        'iead-povoado-folha-larga' => 'iead-povoado-folha-larga',
        'iead-ad-bairro-gerais' => 'iead-ad-bairro-gerais',
        'iead-bairro-gerais' => 'iead-ad-bairro-gerais',
        'iead-bairro-centro' => 'iead-bairro-centro',
        'iead-distrito-gulandim' => 'iead-ad-distrito-gulandim',
        'iead-ad-distrito-gulandim' => 'iead-ad-distrito-gulandim',
        'iead-povoado-agua-de-menino' => 'iead-povoado-agua-de-menino',
        'iead-povoado-teixeira' => 'iead-povoado-teixeira',
    ];

    /**
     * Canonical institutional page display order.
     *
     * @var array<string, int>
     */
    private const INSTITUTIONAL_PAGE_ORDER = [
        'ad-teotonio-vilela' => 1,
        'ad-alagoas' => 2,
        'ad-brasil' => 3,
        'cremos' => 4,
        'diretoria' => 5,
        'galeria-do-presidente' => 6,
        'centenario' => 7,
    ];

    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function importFromFile(string $filePath, bool $dryRun = false): array
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException("Arquivo JSON não encontrado ou ilegível: {$filePath}");
        }

        $bundle = json_decode((string) file_get_contents($filePath), true);

        if (! is_array($bundle)) {
            throw new RuntimeException('O arquivo informado não contém um JSON válido.');
        }

        $adminId = User::query()
            ->where('role', UserRole::Admin)
            ->value('id') ?? User::query()->value('id');

        if ($adminId === null) {
            throw new RuntimeException('Nenhum usuário cadastrado no sistema para atribuir como autor da importação.');
        }

        $stats = [
            'congregations' => ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'pages' => ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'site_settings' => ['total' => 0, 'updated' => 0, 'skipped' => 0],
            'events' => ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'banners' => ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0],
            'posts' => ['total' => 0, 'created' => 0, 'skipped' => 0, 'failed' => 0, 'missions' => 0, 'news' => 0],
            'categories_created' => 0,
            'images' => [
                'congregations' => 0,
                'banners' => 0,
                'post_covers' => 0,
                'post_gallery' => 0,
                'total_downloaded' => 0,
                'failed' => [],
            ],
            'errors' => [],
        ];

        $this->importCongregations($bundle['congregacoes'] ?? [], $dryRun, $stats);
        $this->importSiteSettings(
            $bundle['site_settings'] ?? [],
            $bundle['paginas_estaticas'] ?? [],
            $dryRun,
            $stats,
        );
        $this->importPages(
            $bundle['institucional_pages'] ?? [],
            $bundle['paginas_estaticas'] ?? [],
            $adminId,
            $dryRun,
            $stats,
        );
        $this->importEvents($bundle['eventos'] ?? [], $adminId, $dryRun, $stats);
        $this->importBanners($bundle['banners'] ?? [], $dryRun, $stats);
        $this->importNews($bundle['noticias'] ?? [], $adminId, $dryRun, $stats);

        if (! $dryRun) {
            PortalCache::forgetAll();
        }

        return $stats;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, mixed>  $stats
     */
    private function importCongregations(array $records, bool $dryRun, array &$stats): void
    {
        $stats['congregations']['total'] = count($records);
        $order = 10;

        foreach ($records as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            try {
                $rawName = trim((string) ($item['nome'] ?? $item['name'] ?? ''));
                $rawSlug = trim((string) ($item['slug'] ?? ''));

                if ($rawName === '') {
                    continue;
                }

                $isHeadquarters = $this->isHeadquartersCongregation($rawSlug, $rawName);
                $canonicalSlug = $isHeadquarters
                    ? 'templo-sede'
                    : ($rawSlug !== '' ? Str::slug($rawSlug) : Str::slug($rawName));

                $existing = Congregation::withTrashed()
                    ->where('slug', $canonicalSlug)
                    ->when($isHeadquarters, fn ($q) => $q->orWhere('is_headquarters', true))
                    ->first();

                if ($dryRun) {
                    $existing ? $stats['congregations']['updated']++ : $stats['congregations']['created']++;

                    continue;
                }

                $neighborhood = $this->extractNeighborhood($rawName, $isHeadquarters);
                $address = $this->normalizeCongregationAddress(
                    (string) ($item['endereco'] ?? ''),
                    $neighborhood,
                    $isHeadquarters,
                    $existing?->address,
                );
                $pastorName = trim((string) ($item['dirigente'] ?? ''));
                $description = $this->htmlToPlainText((string) ($item['historico'] ?? ''));

                $photoPath = $existing?->photo_path;
                $hasExistingPhoto = is_string($photoPath)
                    && $photoPath !== ''
                    && Storage::disk('public')->exists($photoPath);

                $imageUrl = isset($item['imagem_url']) && is_string($item['imagem_url'])
                    ? trim($item['imagem_url'])
                    : null;

                if (! $hasExistingPhoto && $imageUrl !== null && filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $downloaded = $this->downloadAndOptimize($imageUrl, 'congregations', 'congregation', $stats);
                    if ($downloaded !== null) {
                        $photoPath = $downloaded;
                        $stats['images']['congregations']++;
                    }
                }

                $payload = [
                    'name' => $isHeadquarters
                        ? ($existing?->name ?? 'Templo Sede — AD Teotônio Vilela')
                        : mb_substr($this->formatCongregationName($rawName), 0, 150),
                    'slug' => mb_substr($canonicalSlug, 0, 160),
                    'neighborhood' => mb_substr($neighborhood, 0, 120),
                    'address' => mb_substr($address, 0, 255),
                    'pastor_name' => $pastorName !== '' ? mb_substr($pastorName, 0, 150) : $existing?->pastor_name,
                    'photo_path' => $photoPath,
                    'description' => $description !== '' ? $description : $existing?->description,
                    'is_headquarters' => $isHeadquarters,
                    'is_active' => true,
                    'display_order' => $isHeadquarters ? 1 : $order++,
                ];

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update($payload);
                    $stats['congregations']['updated']++;
                } else {
                    Congregation::query()->create($payload);
                    $stats['congregations']['created']++;
                }
            } catch (Throwable $e) {
                $stats['errors'][] = "Congregação #{$index}: {$e->getMessage()}";
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $settings
     * @param  list<array<string, mixed>>  $staticPages
     * @param  array<string, mixed>  $stats
     */
    private function importSiteSettings(array $settings, array $staticPages, bool $dryRun, array &$stats): void
    {
        $socialKeys = ['social_facebook', 'social_instagram', 'social_youtube', 'social_whatsapp'];
        $updates = [];

        foreach ($settings as $item) {
            if (! is_array($item)) {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            if (! in_array($key, $socialKeys, true)) {
                continue;
            }

            $value = trim((string) ($item['value'] ?? ''));
            // Discard placeholder values like "#" so empty icons are not rendered
            $cleanValue = ($value !== '' && $value !== '#' && filter_var($value, FILTER_VALIDATE_URL))
                ? $value
                : '';

            $updates[$key] = [
                'group' => 'social',
                'type' => 'string',
                'value' => $cleanValue,
            ];
        }

        foreach ($staticPages as $page) {
            if (! is_array($page)) {
                continue;
            }

            $slug = trim((string) ($page['slug'] ?? ''));
            $rawContent = (string) ($page['conteudo'] ?? '');

            if ($slug === 'home-templo-endereco') {
                $lines = $this->extractCleanLines($rawContent);
                $addressLines = array_values(array_filter(
                    $lines,
                    static fn (string $line): bool => ! Str::contains(Str::lower($line), 'igreja evangélica assembleia de deus'),
                ));
                $address = $addressLines !== [] ? implode(' — ', $addressLines) : implode(' — ', $lines);

                if ($address !== '') {
                    if (! Str::contains(Str::lower($address), 'teotônio vilela') && ! Str::contains(Str::lower($address), 'teotonio vilela')) {
                        $address .= ' — Teotônio Vilela/AL';
                    }

                    $updates['headquarters_address'] = [
                        'group' => 'general',
                        'type' => 'string',
                        'value' => $address,
                    ];
                }
            }

            if ($slug === 'home-templo-horarios') {
                $lines = $this->extractCleanLines($rawContent);

                if ($lines !== []) {
                    $updates['headquarters_service_schedule'] = [
                        'group' => 'schedule',
                        'type' => 'text',
                        'value' => implode("\n", $lines),
                    ];
                }
            }
        }

        $stats['site_settings']['total'] = count($updates);

        if ($dryRun) {
            $stats['site_settings']['updated'] = count($updates);

            return;
        }

        foreach ($updates as $key => $meta) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'group' => $meta['group'],
                    'type' => $meta['type'],
                    'value' => $meta['value'],
                ],
            );
            $stats['site_settings']['updated']++;
        }

        // Keep Templo Sede congregation schedule/address aligned with site settings
        $headquarters = Congregation::query()->where('is_headquarters', true)->first();
        if ($headquarters !== null) {
            $syncData = [];
            if (isset($updates['headquarters_address']['value']) && $updates['headquarters_address']['value'] !== '') {
                $syncData['address'] = mb_substr($updates['headquarters_address']['value'], 0, 255);
            }
            if (isset($updates['headquarters_service_schedule']['value']) && $updates['headquarters_service_schedule']['value'] !== '') {
                $syncData['service_schedule'] = $updates['headquarters_service_schedule']['value'];
            }
            if ($syncData !== []) {
                $headquarters->update($syncData);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $institutionalPages
     * @param  list<array<string, mixed>>  $staticPages
     * @param  array<string, mixed>  $stats
     */
    private function importPages(
        array $institutionalPages,
        array $staticPages,
        int $adminId,
        bool $dryRun,
        array &$stats,
    ): void {
        $items = [];

        foreach ($institutionalPages as $page) {
            if (! is_array($page)) {
                continue;
            }
            $slug = Str::slug((string) ($page['slug'] ?? $page['title'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $items[] = [
                'title' => trim((string) ($page['title'] ?? '')),
                'slug' => $slug,
                'content' => (string) ($page['content'] ?? ''),
                'menu_group' => PageMenuGroup::InstitutionalDropdown,
                'display_order' => self::INSTITUTIONAL_PAGE_ORDER[$slug] ?? 20,
            ];
        }

        foreach ($staticPages as $page) {
            if (! is_array($page)) {
                continue;
            }
            $slug = Str::slug((string) ($page['slug'] ?? ''));
            if (in_array($slug, ['home-templo-endereco', 'home-templo-horarios', ''], true)) {
                continue;
            }

            $menuGroup = $slug === 'lgpd'
                ? PageMenuGroup::Footer
                : PageMenuGroup::Standalone;

            $items[] = [
                'title' => trim((string) ($page['titulo'] ?? $page['title'] ?? '')),
                'slug' => $slug,
                'content' => (string) ($page['conteudo'] ?? $page['content'] ?? ''),
                'menu_group' => $menuGroup,
                'display_order' => $slug === 'lgpd' ? 1 : 30,
            ];
        }

        $stats['pages']['total'] = count($items);

        foreach ($items as $index => $item) {
            try {
                if ($item['title'] === '') {
                    $stats['pages']['skipped']++;

                    continue;
                }

                $existing = Page::query()->where('slug', $item['slug'])->first();

                if ($dryRun) {
                    $existing ? $stats['pages']['updated']++ : $stats['pages']['created']++;

                    continue;
                }

                $sanitizedContent = $this->htmlSanitizer->sanitize($item['content']);
                $hasContent = trim(strip_tags($sanitizedContent)) !== '';

                $payload = [
                    'title' => mb_substr($item['title'], 0, 180),
                    'slug' => mb_substr($item['slug'], 0, 190),
                    'content' => $sanitizedContent,
                    'menu_group' => $item['menu_group'],
                    'display_order' => $item['display_order'],
                    'is_published' => $hasContent,
                    'updated_by' => $adminId,
                ];

                if ($existing !== null) {
                    $existing->update($payload);
                    $stats['pages']['updated']++;
                } else {
                    Page::query()->create($payload);
                    $stats['pages']['created']++;
                }
            } catch (Throwable $e) {
                $stats['errors'][] = "Página #{$index} ({$item['slug']}): {$e->getMessage()}";
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, mixed>  $stats
     */
    private function importEvents(array $records, int $adminId, bool $dryRun, array &$stats): void
    {
        $stats['events']['total'] = count($records);

        foreach ($records as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            try {
                $title = trim((string) ($item['titulo'] ?? $item['title'] ?? ''));
                $startsRaw = $item['data_inicio'] ?? $item['starts_at'] ?? null;

                if ($title === '' || ! is_string($startsRaw) || trim($startsRaw) === '') {
                    $stats['events']['skipped']++;

                    continue;
                }

                $startsAt = Carbon::parse($startsRaw)->setTimezone(config('app.timezone', 'America/Maceio'));
                $endsRaw = $item['data_fim'] ?? $item['ends_at'] ?? null;
                $endsAt = is_string($endsRaw) && trim($endsRaw) !== ''
                    ? Carbon::parse($endsRaw)->setTimezone(config('app.timezone', 'America/Maceio'))
                    : null;

                $existing = Event::withTrashed()
                    ->where('title', mb_substr($title, 0, 200))
                    ->where('starts_at', $startsAt->format('Y-m-d H:i:s'))
                    ->first();

                if ($dryRun) {
                    $existing ? $stats['events']['updated']++ : $stats['events']['created']++;

                    continue;
                }

                $locationName = trim((string) ($item['local'] ?? $item['location_name'] ?? ''));
                $congregationId = $this->matchCongregationByText($locationName)?->getKey();
                $description = $this->htmlSanitizer->sanitize((string) ($item['descricao'] ?? $item['description'] ?? ''));
                $externalUrl = trim((string) ($item['link'] ?? $item['external_url'] ?? ''));

                $payload = [
                    'title' => mb_substr($title, 0, 200),
                    'description' => $description !== '' ? $description : null,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'congregation_id' => $congregationId,
                    'location_name' => $locationName !== '' ? mb_substr($locationName, 0, 200) : null,
                    'external_url' => ($externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL))
                        ? mb_substr($externalUrl, 0, 500)
                        : null,
                    'is_published' => true,
                    'created_by' => $adminId,
                ];

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update($payload);
                    $stats['events']['updated']++;
                } else {
                    $payload['slug'] = $this->generateUniqueEventSlug($title, $startsAt);
                    Event::query()->create($payload);
                    $stats['events']['created']++;
                }
            } catch (Throwable $e) {
                $stats['errors'][] = "Evento #{$index}: {$e->getMessage()}";
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, mixed>  $stats
     */
    private function importBanners(array $records, bool $dryRun, array &$stats): void
    {
        $stats['banners']['total'] = count($records);

        foreach ($records as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            try {
                $title = trim((string) ($item['titulo'] ?? $item['title'] ?? ''));
                $imageUrl = trim((string) ($item['imagem_url'] ?? $item['image_url'] ?? ''));

                if ($title === '' || $imageUrl === '' || ! filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $stats['banners']['skipped']++;

                    continue;
                }

                $existing = Banner::query()
                    ->where('title', mb_substr($title, 0, 200))
                    ->first();

                if ($dryRun) {
                    $existing ? $stats['banners']['updated']++ : $stats['banners']['created']++;

                    continue;
                }

                $position = $existing?->position ?? BannerPosition::Hero;
                $imagePath = $existing?->image_path;
                $hasExistingImage = is_string($imagePath)
                    && $imagePath !== ''
                    && Storage::disk('public')->exists($imagePath);

                if (! $hasExistingImage) {
                    $binary = $this->fetchBinaryWithRetry($imageUrl);
                    if ($binary === null) {
                        $stats['images']['failed'][] = $imageUrl;
                        $stats['banners']['skipped']++;

                        continue;
                    }

                    $position = $this->detectBannerPosition($binary);
                    $profile = $position === BannerPosition::Hero ? 'hero' : 'banner';
                    $imagePath = $this->imageOptimizer->optimizeFromBinary($binary, 'banners', $profile);
                    $stats['images']['banners']++;
                    $stats['images']['total_downloaded']++;
                }

                [$linkUrl, $openInNewTab] = $this->normalizeBannerLink((string) ($item['link_destino'] ?? $item['link_url'] ?? ''));

                $payload = [
                    'position' => $position,
                    'title' => mb_substr($title, 0, 200),
                    'image_path' => $imagePath,
                    'link_url' => $linkUrl,
                    'open_in_new_tab' => $openInNewTab,
                    'display_order' => max(0, (int) ($item['ordem'] ?? $item['display_order'] ?? ($index + 1))),
                    'is_active' => (bool) ($item['ativo'] ?? $item['is_active'] ?? true),
                ];

                if ($existing !== null) {
                    $existing->update($payload);
                    $stats['banners']['updated']++;
                } else {
                    Banner::query()->create($payload);
                    $stats['banners']['created']++;
                }
            } catch (Throwable $e) {
                $stats['errors'][] = "Banner #{$index}: {$e->getMessage()}";
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, mixed>  $stats
     */
    private function importNews(array $records, int $adminId, bool $dryRun, array &$stats): void
    {
        $stats['posts']['total'] = count($records);

        foreach ($records as $index => $item) {
            if (! is_array($item)) {
                $stats['posts']['failed']++;
                $stats['errors'][] = "Notícia #{$index}: formato inválido.";

                continue;
            }

            try {
                $title = trim((string) ($item['title'] ?? $item['titulo'] ?? ''));
                if ($title === '') {
                    $stats['posts']['failed']++;
                    $stats['errors'][] = "Notícia #{$index}: título ausente.";

                    continue;
                }

                $externalId = isset($item['id']) && trim((string) $item['id']) !== '' ? trim((string) $item['id']) : null;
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
                    $stats['posts']['skipped']++;

                    continue;
                }

                [$postType, $categorySlug, $categoryDisplayName, $congregation] = $this->classifyPost($item);

                if ($dryRun) {
                    $stats['posts']['created']++;
                    $postType === PostType::Mission ? $stats['posts']['missions']++ : $stats['posts']['news']++;

                    continue;
                }

                $categoryId = $this->resolveOrCreateCategory($categorySlug, $categoryDisplayName, $stats);

                $coverUrl = $this->extractCoverUrl($item);
                $coverPath = null;
                if ($coverUrl !== null) {
                    $coverPath = $this->downloadAndOptimize($coverUrl, 'posts/covers', 'cover', $stats);
                    if ($coverPath !== null) {
                        $stats['images']['post_covers']++;
                    }
                }

                $rawContent = (string) ($item['content'] ?? $item['conteudo'] ?? $item['body'] ?? '');
                $externalGalleryUrl = trim((string) ($item['external_gallery_url'] ?? $item['link_fotos'] ?? ''));

                if ($externalGalleryUrl !== '' && filter_var($externalGalleryUrl, FILTER_VALIDATE_URL)) {
                    $escapedHref = htmlspecialchars($externalGalleryUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $rawContent .= "\n<p><strong>Álbum de fotos completo:</strong> "
                        ."<a href=\"{$escapedHref}\" target=\"_blank\" rel=\"noopener noreferrer\">Acessar galeria de fotos</a></p>";
                }

                $rawExcerpt = trim((string) ($item['excerpt'] ?? $item['subtitle'] ?? $item['resumo'] ?? ''));
                $publishedRaw = $item['published_at'] ?? $item['created_at'] ?? null;
                $publishedAt = is_string($publishedRaw) && trim($publishedRaw) !== ''
                    ? Carbon::parse($publishedRaw)->setTimezone(config('app.timezone', 'America/Maceio'))
                    : now();

                $isPublished = (bool) ($item['is_published'] ?? $item['publicado'] ?? true);

                $post = Post::query()->create([
                    'type' => $postType,
                    'title' => mb_substr($title, 0, 220),
                    'slug' => mb_substr($slug, 0, 240),
                    'excerpt' => $rawExcerpt !== '' ? mb_substr($rawExcerpt, 0, 500) : null,
                    'content' => $this->htmlSanitizer->sanitize($rawContent),
                    'cover_image_path' => $coverPath,
                    'cover_caption' => isset($item['cover_caption']) ? mb_substr((string) $item['cover_caption'], 0, 255) : null,
                    'category_id' => $categoryId,
                    'congregation_id' => $congregation?->getKey(),
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                    'status' => $isPublished ? PostStatus::Published : PostStatus::Draft,
                    'reviewed_at' => $isPublished ? $publishedAt : null,
                    'published_at' => $isPublished ? $publishedAt : null,
                    'is_hero' => (bool) ($item['is_hero'] ?? false),
                    'is_featured' => (bool) ($item['is_featured'] ?? $item['destaque'] ?? false),
                    'external_source_id' => $externalId,
                ]);

                foreach ($this->extractGalleryUrls($item) as $order => $galleryUrl) {
                    $galleryPath = $this->downloadAndOptimize($galleryUrl, 'posts/gallery', 'gallery', $stats);
                    if ($galleryPath !== null) {
                        PostImage::query()->create([
                            'post_id' => $post->getKey(),
                            'image_path' => $galleryPath,
                            'caption' => null,
                            'display_order' => $order + 1,
                        ]);
                        $stats['images']['post_gallery']++;
                    }
                }

                $stats['posts']['created']++;
                $postType === PostType::Mission ? $stats['posts']['missions']++ : $stats['posts']['news']++;
            } catch (Throwable $e) {
                $stats['posts']['failed']++;
                $stats['errors'][] = "Notícia #{$index}: {$e->getMessage()}";
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{0: PostType, 1: string, 2: string, 3: ?Congregation}
     */
    private function classifyPost(array $item): array
    {
        $rawCategoryName = trim((string) ($item['category_name'] ?? $item['category'] ?? $item['categoria'] ?? ''));
        $rawCategorySlug = trim((string) ($item['category_slug'] ?? ''));
        $slug = $rawCategorySlug !== '' ? Str::slug($rawCategorySlug) : Str::slug($rawCategoryName);

        if ($slug === '' || $slug === 'noticias' || $slug === 'geral') {
            return [PostType::News, 'geral', 'Geral', null];
        }

        if ($slug === 'missao' || $slug === 'missoes') {
            return [PostType::Mission, 'missoes', 'Missões', null];
        }

        if ($slug === 'festividade' || $slug === 'festividades') {
            return [PostType::News, 'festividades', 'Festividades', null];
        }

        if ($slug === 'ieadtv-sede' || $slug === 'sede' || $slug === 'templo-sede') {
            $headquarters = Congregation::query()->where('is_headquarters', true)->first();

            return [PostType::News, 'sede', 'Sede', $headquarters];
        }

        // Check if legacy category represents a congregation
        $mappedCongregationSlug = self::LEGACY_CATEGORY_TO_CONGREGATION_SLUG[$slug] ?? null;
        if ($mappedCongregationSlug !== null) {
            $congregation = Congregation::query()->where('slug', $mappedCongregationSlug)->first();

            if ($congregation !== null) {
                if ($congregation->is_headquarters) {
                    return [PostType::News, 'sede', 'Sede', $congregation];
                }

                return [PostType::News, 'congregacoes', 'Congregações', $congregation];
            }
        }

        // Fallback fuzzy match if category name starts with "IEAD"
        if (Str::startsWith($slug, 'iead-')) {
            $congregation = $this->matchCongregationByText($rawCategoryName);

            return [PostType::News, 'congregacoes', 'Congregações', $congregation];
        }

        return [PostType::News, $slug, $rawCategoryName !== '' ? $rawCategoryName : Str::title(str_replace('-', ' ', $slug)), null];
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function resolveOrCreateCategory(string $slug, string $displayName, array &$stats): ?int
    {
        $category = Category::query()->where('slug', $slug)->first();

        if ($category !== null) {
            return $category->getKey();
        }

        $category = Category::query()->create([
            'name' => mb_substr($displayName, 0, 100),
            'slug' => mb_substr($slug, 0, 120),
            'show_in_menu' => true,
            'display_order' => $slug === 'festividades' ? 8 : 50,
            'is_active' => true,
        ]);

        $stats['categories_created']++;

        return $category->getKey();
    }

    private function isHeadquartersCongregation(string $slug, string $name): bool
    {
        $normalizedSlug = Str::slug($slug);
        $normalizedName = Str::lower($name);

        return in_array($normalizedSlug, ['templo-sede', 'iead-teotonio-vilela-sede', 'ieadtv-sede'], true)
            || Str::contains($normalizedName, 'sede');
    }

    private function extractNeighborhood(string $name, bool $isHeadquarters): string
    {
        if ($isHeadquarters) {
            return 'Centro';
        }

        $cleaned = preg_replace('/^IEAD(?:\s+AD)?\s+/iu', '', trim($name)) ?? trim($name);

        if (Str::contains(Str::lower($cleaned), 'centro')) {
            return 'Centro';
        }

        return $this->titleCasePortuguese($cleaned);
    }

    private function formatCongregationName(string $name): string
    {
        $cleaned = preg_replace('/^IEAD\s+AD\s+/iu', 'IEAD ', trim($name)) ?? trim($name);

        return preg_replace_callback(
            '/^(IEADTV|IEAD)\b(.*)$/iu',
            fn (array $m): string => trim($m[2]) !== ''
                ? Str::upper($m[1]).' '.$this->titleCasePortuguese($m[2])
                : Str::upper($m[1]),
            $cleaned,
        ) ?? $this->titleCasePortuguese($cleaned);
    }

    private function titleCasePortuguese(string $text): string
    {
        $smallWords = ['de', 'da', 'do', 'das', 'dos', 'e', 'em', 'na', 'no'];
        $words = preg_split('/\s+/u', trim(mb_strtolower($text, 'UTF-8'))) ?: [];

        $formatted = array_map(static function (string $word, int $index) use ($smallWords): string {
            if ($index > 0 && in_array($word, $smallWords, true)) {
                return $word;
            }

            return mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($word, 1, null, 'UTF-8');
        }, $words, array_keys($words));

        return implode(' ', $formatted);
    }

    private function normalizeCongregationAddress(
        string $rawAddress,
        string $neighborhood,
        bool $isHeadquarters,
        ?string $existingAddress,
    ): string {
        $trimmed = trim(preg_replace('/\s+/u', ' ', $rawAddress) ?? $rawAddress);
        $placeholders = ['BAIRRO', 'POVOADO', 'DISTRITO', 'QUILOMBO', ''];

        if (in_array(Str::upper($trimmed), $placeholders, true)) {
            if ($existingAddress !== null && trim($existingAddress) !== '') {
                return $existingAddress;
            }

            return "{$neighborhood} — Teotônio Vilela/AL";
        }

        if ($isHeadquarters && $existingAddress !== null && Str::contains(Str::lower($existingAddress), 'teotônio vilela')) {
            return $existingAddress;
        }

        return $trimmed;
    }

    private function matchCongregationByText(string $text): ?Congregation
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }

        $lower = Str::ascii(Str::lower($trimmed));

        if (Str::contains($lower, 'sede')) {
            return Congregation::query()->where('is_headquarters', true)->first();
        }

        $tokensToRemove = ['congregacao', 'congregacoes', 'iead', 'ad', 'bairro', 'povoado', 'distrito', 'quilombo', 'do', 'da', 'de'];
        $cleanSearch = trim(preg_replace('/\b('.implode('|', $tokensToRemove).')\b/i', '', $lower) ?? $lower);
        $cleanSearch = trim(preg_replace('/\s+/', ' ', $cleanSearch) ?? $cleanSearch);

        if ($cleanSearch === '') {
            return null;
        }

        $searchTerms = array_values(array_filter(explode(' ', $cleanSearch)));

        foreach (Congregation::query()->get(['id', 'name', 'slug', 'neighborhood', 'is_headquarters']) as $congregation) {
            $haystack = Str::ascii(Str::lower($congregation->name.' '.$congregation->neighborhood.' '.$congregation->slug));
            $allMatched = true;
            foreach ($searchTerms as $term) {
                if (! Str::contains($haystack, $term)) {
                    $allMatched = false;
                    break;
                }
            }
            if ($allMatched) {
                return $congregation;
            }
        }

        return null;
    }

    private function generateUniqueEventSlug(string $title, Carbon $startsAt): string
    {
        $base = mb_substr(Str::slug($title), 0, 190);
        if ($base === '') {
            $base = 'evento';
        }

        if (! Event::withTrashed()->where('slug', $base)->exists()) {
            return $base;
        }

        $dated = "{$base}-{$startsAt->format('Y-m-d')}";
        if (! Event::withTrashed()->where('slug', $dated)->exists()) {
            return mb_substr($dated, 0, 220);
        }

        $counter = 2;
        while (Event::withTrashed()->where('slug', "{$dated}-{$counter}")->exists()) {
            $counter++;
        }

        return mb_substr("{$dated}-{$counter}", 0, 220);
    }

    private function detectBannerPosition(string $binary): BannerPosition
    {
        $info = @getimagesizefromstring($binary);
        if (is_array($info) && ($info[0] ?? 0) > 0 && ($info[1] ?? 0) > 0) {
            $ratio = $info[0] / $info[1];

            return $ratio >= 1.5 ? BannerPosition::Hero : BannerPosition::SidebarCampaign;
        }

        return BannerPosition::Hero;
    }

    /**
     * @return array{0: ?string, 1: bool}
     */
    private function normalizeBannerLink(string $rawUrl): array
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '' || $trimmed === '#') {
            return [null, false];
        }

        if (preg_match('#^https?://(?:www\.)?adteotoniovilela\.com\.br(/.*)$#i', $trimmed, $matches) === 1) {
            return [mb_substr($matches[1], 0, 500), false];
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return [mb_substr($trimmed, 0, 500), true];
        }

        if (Str::startsWith($trimmed, '/')) {
            return [mb_substr($trimmed, 0, 500), false];
        }

        return [null, false];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function extractCoverUrl(array $item): ?string
    {
        foreach (['cover_image', 'cover_url', 'image_url', 'imagem_capa_url', 'imagem_capa', 'image'] as $key) {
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
        $raw = $item['gallery'] ?? $item['galeria_fotos'] ?? $item['images'] ?? $item['galeria'] ?? [];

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
    private function downloadAndOptimize(string $url, string $directory, string $profile, array &$stats): ?string
    {
        $binary = $this->fetchBinaryWithRetry($url);

        if ($binary === null) {
            $stats['images']['failed'][] = $url;

            return null;
        }

        try {
            $path = $this->imageOptimizer->optimizeFromBinary($binary, $directory, $profile);
            $stats['images']['total_downloaded']++;

            return $path;
        } catch (Throwable) {
            $stats['images']['failed'][] = $url;

            return null;
        }
    }

    private function fetchBinaryWithRetry(string $url): ?string
    {
        try {
            $response = Http::timeout(20)
                ->connectTimeout(10)
                ->retry(3, 400, throw: false)
                ->get($url);

            if (! $response->successful() || $response->body() === '') {
                return null;
            }

            return $response->body();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    private function extractCleanLines(string $html): array
    {
        $withBreaks = preg_replace('/<\/(?:p|div|li|h[1-6])>|<br\s*\/?>/i', "\n", $html) ?? $html;
        $decoded = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = str_replace("\u{00A0}", ' ', $decoded);

        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $decoded) ?: [] as $line) {
            $clean = trim(preg_replace('/\s+/u', ' ', $line) ?? $line);
            if ($clean !== '') {
                $lines[] = $clean;
            }
        }

        return $lines;
    }

    private function htmlToPlainText(string $html): string
    {
        $lines = $this->extractCleanLines($html);

        return implode("\n\n", $lines);
    }
}
