<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\Congregation;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Support\PortalCache;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember(PortalCache::SITEMAP_XML, 3600, function (): string {
            $urls = [
                ['loc' => url('/'), 'priority' => '1.0'],
                ['loc' => route('portal.news.index'), 'priority' => '0.9'],
                ['loc' => route('portal.congregations.index'), 'priority' => '0.8'],
                ['loc' => route('portal.events.index'), 'priority' => '0.8'],
                ['loc' => route('portal.videos.index'), 'priority' => '0.8'],
                ['loc' => route('portal.missions.index'), 'priority' => '0.8'],
                ['loc' => route('portal.articles.index'), 'priority' => '0.7'],
                ['loc' => route('portal.contact'), 'priority' => '0.6'],
            ];

            foreach (Page::query()->published()->select(['slug', 'updated_at'])->get() as $page) {
                $urls[] = [
                    'loc' => route('portal.pages.show', $page->slug),
                    'lastmod' => $page->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            }

            foreach (Congregation::query()->active()->select(['slug', 'updated_at'])->get() as $congregation) {
                $urls[] = [
                    'loc' => route('portal.congregations.show', $congregation->slug),
                    'lastmod' => $congregation->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            }

            foreach (Post::query()->published()->select(['type', 'slug', 'updated_at'])->orderByDesc('published_at')->limit(500)->get() as $post) {
                $routeName = match ($post->type) {
                    PostType::Article => 'portal.articles.show',
                    PostType::Mission => 'portal.missions.show',
                    PostType::BibleLesson => 'portal.bible-lessons.show',
                    default => 'portal.news.show',
                };

                $urls[] = [
                    'loc' => route($routeName, $post->slug),
                    'lastmod' => $post->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            }

            foreach (Event::query()->published()->select(['slug', 'updated_at'])->orderByDesc('starts_at')->limit(200)->get() as $event) {
                $urls[] = [
                    'loc' => route('portal.events.show', $event->slug),
                    'lastmod' => $event->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $item) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>'.e($item['loc']).'</loc>';
                if (! empty($item['lastmod'])) {
                    $lines[] = '    <lastmod>'.e($item['lastmod']).'</lastmod>';
                }
                $lines[] = '    <priority>'.$item['priority'].'</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
