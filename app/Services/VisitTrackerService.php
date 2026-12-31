<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Congregation;
use App\Models\DailyVisit;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Video;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class VisitTrackerService
{
    private const DEDUP_WINDOW_MINUTES = 30;

    /**
     * @var list<string>
     */
    private const BOT_PATTERNS = [
        'bot',
        'crawler',
        'spider',
        'slurp',
        'curl',
        'wget',
        'headless',
        'phantom',
        'lighthouse',
        'pagespeed',
        'bingpreview',
        'facebookexternalhit',
        'facebot',
        'whatsapp',
        'python-requests',
        'python-urllib',
        'axios',
        'guzzle',
        'httpclient',
        'go-http-client',
        'java/',
        'scrapy',
        'uptime',
        'monitor',
        'pingdom',
        'gtmetrix',
        'semrush',
        'ahrefs',
        'yandex',
        'petalbot',
        'bytespider',
    ];

    public function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->ajax() || $request->expectsJson() || $request->wantsJson()) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'up', 'sitemap.xml')) {
            return false;
        }

        $purpose = Str::lower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? ''));
        if ($purpose !== '' && Str::contains($purpose, 'prefetch')) {
            return false;
        }

        $userAgent = trim((string) $request->userAgent());
        if ($userAgent === '' || $this->isBotUserAgent($userAgent)) {
            return false;
        }

        return true;
    }

    public function recordPageVisit(Request $request): bool
    {
        if (! $this->shouldTrack($request)) {
            return false;
        }

        $path = $this->normalizePath($request);
        $today = now()->toDateString();
        $cacheKey = 'portal:visit:'.hash('sha256', $today.'|'.$path.'|'.$this->visitorHash($request));

        if (! Cache::add($cacheKey, true, now()->addMinutes(self::DEDUP_WINDOW_MINUTES))) {
            return false;
        }

        $updated = DailyVisit::query()
            ->where('visit_date', $today)
            ->where('path', $path)
            ->increment('hits');

        if ($updated === 0) {
            try {
                DailyVisit::query()->create([
                    'visit_date' => $today,
                    'path' => $path,
                    'hits' => 1,
                ]);
            } catch (QueryException) {
                DailyVisit::query()
                    ->where('visit_date', $today)
                    ->where('path', $path)
                    ->increment('hits');
            }
        }

        return true;
    }

    public function recordPostView(Request $request, Post $post): bool
    {
        if (! $this->shouldTrack($request)) {
            return false;
        }

        $today = now()->toDateString();
        $cacheKey = 'portal:post-view:'.$post->getKey().':'.hash('sha256', $today.'|'.$this->visitorHash($request));

        if (! Cache::add($cacheKey, true, now()->addMinutes(self::DEDUP_WINDOW_MINUTES))) {
            return false;
        }

        $post->increment('views_count');

        return true;
    }

    /**
     * @return array{
     *     today: int,
     *     last_7_days: int,
     *     last_30_days: int,
     *     total: int,
     *     top_pages: list<array{path: string, label: string, section: string, hits: int, url: string}>
     * }
     */
    public function getDashboardSummary(): array
    {
        $today = now()->toDateString();
        $sevenDaysAgo = now()->subDays(6)->toDateString();
        $thirtyDaysAgo = now()->subDays(29)->toDateString();

        $topRows = DailyVisit::query()
            ->select('path')
            ->selectRaw('SUM(hits) as total_hits')
            ->groupBy('path')
            ->orderByDesc('total_hits')
            ->orderBy('path')
            ->limit(5)
            ->get();

        return [
            'today' => (int) DailyVisit::query()->where('visit_date', $today)->sum('hits'),
            'last_7_days' => (int) DailyVisit::query()->where('visit_date', '>=', $sevenDaysAgo)->sum('hits'),
            'last_30_days' => (int) DailyVisit::query()->where('visit_date', '>=', $thirtyDaysAgo)->sum('hits'),
            'total' => (int) DailyVisit::query()->sum('hits'),
            'top_pages' => $this->resolveTopPages($topRows->all()),
        ];
    }

    public function normalizePath(Request $request): string
    {
        $rawPath = trim($request->path(), '/');

        if ($rawPath === '') {
            return '/';
        }

        return mb_substr('/'.$rawPath, 0, 255);
    }

    private function isBotUserAgent(string $userAgent): bool
    {
        $normalized = Str::lower($userAgent);

        foreach (self::BOT_PATTERNS as $pattern) {
            if (Str::contains($normalized, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function visitorHash(Request $request): string
    {
        $ip = (string) $request->ip();
        $userAgent = Str::lower(trim((string) $request->userAgent()));

        return hash('sha256', $ip.'|'.$userAgent);
    }

    /**
     * @param  list<DailyVisit>  $rows
     * @return list<array{path: string, label: string, section: string, hits: int, url: string}>
     */
    private function resolveTopPages(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $postSlugs = [];
        $eventSlugs = [];
        $congregationSlugs = [];
        $pageSlugs = [];
        $categorySlugs = [];
        $videoYoutubeIds = [];

        foreach ($rows as $row) {
            $path = (string) $row->path;

            if (preg_match('#^/(?:noticias|artigos|missoes|licoes)/([^/]+)$#', $path, $matches) === 1) {
                $postSlugs[] = $matches[1];
            } elseif (preg_match('#^/noticias/categoria/([^/]+)$#', $path, $matches) === 1) {
                $categorySlugs[] = $matches[1];
            } elseif (preg_match('#^/eventos/([^/]+)$#', $path, $matches) === 1) {
                $eventSlugs[] = $matches[1];
            } elseif (preg_match('#^/congregacoes/([^/]+)$#', $path, $matches) === 1) {
                $congregationSlugs[] = $matches[1];
            } elseif (preg_match('#^/pagina/([^/]+)$#', $path, $matches) === 1) {
                $pageSlugs[] = $matches[1];
            } elseif (preg_match('#^/tv-ad/([^/]+)$#', $path, $matches) === 1) {
                $videoYoutubeIds[] = $matches[1];
            }
        }

        $postsBySlug = $postSlugs !== []
            ? Post::query()->whereIn('slug', array_unique($postSlugs))->pluck('title', 'slug')->all()
            : [];

        $eventsBySlug = $eventSlugs !== []
            ? Event::query()->whereIn('slug', array_unique($eventSlugs))->pluck('title', 'slug')->all()
            : [];

        $congregationsBySlug = $congregationSlugs !== []
            ? Congregation::query()->whereIn('slug', array_unique($congregationSlugs))->pluck('name', 'slug')->all()
            : [];

        $pagesBySlug = $pageSlugs !== []
            ? Page::query()->whereIn('slug', array_unique($pageSlugs))->pluck('title', 'slug')->all()
            : [];

        $categoriesBySlug = $categorySlugs !== []
            ? Category::query()->whereIn('slug', array_unique($categorySlugs))->pluck('name', 'slug')->all()
            : [];

        $videosByYoutubeId = $videoYoutubeIds !== []
            ? Video::query()->whereIn('youtube_id', array_unique($videoYoutubeIds))->pluck('title', 'youtube_id')->all()
            : [];

        $staticLabels = [
            '/' => ['Página Inicial', 'Portal'],
            '/noticias' => ['Últimas Notícias', 'Listagem'],
            '/artigos' => ['Artigos', 'Listagem'],
            '/missoes' => ['Missões', 'Listagem'],
            '/licoes' => ['Lições Bíblicas', 'Listagem'],
            '/congregacoes' => ['Congregações', 'Listagem'],
            '/eventos' => ['Agenda de Eventos', 'Listagem'],
            '/videos' => ['TV AD / Vídeos', 'Listagem'],
            '/busca' => ['Busca no Portal', 'Portal'],
            '/contato' => ['Fale Conosco', 'Portal'],
        ];

        $result = [];

        foreach ($rows as $row) {
            $path = (string) $row->path;
            $hits = (int) ($row->getAttribute('total_hits') ?? $row->hits);
            $label = $path;
            $section = 'Portal';

            if (isset($staticLabels[$path])) {
                [$label, $section] = $staticLabels[$path];
            } elseif (preg_match('#^/(noticias|artigos|missoes|licoes)/([^/]+)$#', $path, $matches) === 1) {
                $slug = $matches[2];
                $label = $postsBySlug[$slug] ?? Str::headline($slug);
                $section = match ($matches[1]) {
                    'artigos' => 'Artigo',
                    'missoes' => 'Missões',
                    'licoes' => 'Lição Bíblica',
                    default => 'Notícia',
                };
            } elseif (preg_match('#^/noticias/categoria/([^/]+)$#', $path, $matches) === 1) {
                $slug = $matches[1];
                $label = $categoriesBySlug[$slug] ?? Str::headline($slug);
                $section = 'Categoria';
            } elseif (preg_match('#^/eventos/([^/]+)$#', $path, $matches) === 1) {
                $slug = $matches[1];
                $label = $eventsBySlug[$slug] ?? Str::headline($slug);
                $section = 'Evento';
            } elseif (preg_match('#^/congregacoes/([^/]+)$#', $path, $matches) === 1) {
                $slug = $matches[1];
                $label = $congregationsBySlug[$slug] ?? Str::headline($slug);
                $section = 'Congregação';
            } elseif (preg_match('#^/pagina/([^/]+)$#', $path, $matches) === 1) {
                $slug = $matches[1];
                $label = $pagesBySlug[$slug] ?? Str::headline($slug);
                $section = 'Página';
            } elseif (preg_match('#^/tv-ad/([^/]+)$#', $path, $matches) === 1) {
                $ytId = $matches[1];
                $label = $videosByYoutubeId[$ytId] ?? 'Vídeo TV AD';
                $section = 'TV AD';
            }

            $result[] = [
                'path' => $path,
                'label' => $label,
                'section' => $section,
                'hits' => $hits,
                'url' => url($path),
            ];
        }

        return $result;
    }
}
