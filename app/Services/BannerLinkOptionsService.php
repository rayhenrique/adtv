<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PostType;
use App\Models\Congregation;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Str;

class BannerLinkOptionsService
{
    /**
     * @return list<array{type: string, label: string, title: string, url: string}>
     */
    public function search(string $rawQuery = ''): array
    {
        $query = trim($rawQuery);
        $hasSearch = $query !== '';
        $normalizedQuery = Str::ascii(Str::lower($query));

        $shortcuts = array_values(array_filter(
            $this->portalShortcuts(),
            static fn (array $item): bool => ! $hasSearch
                || Str::contains(Str::ascii(Str::lower($item['title'])), $normalizedQuery)
                || Str::contains(Str::ascii(Str::lower($item['label'])), $normalizedQuery),
        ));

        $posts = Post::query()
            ->published()
            ->select(['id', 'type', 'title', 'slug', 'published_at'])
            ->when($hasSearch, fn ($q) => $q->where('title', 'like', '%'.$query.'%'))
            ->orderByDesc('published_at')
            ->limit($hasSearch ? 8 : 6)
            ->get()
            ->map(fn (Post $post): array => [
                'type' => $post->type->value,
                'label' => $post->type->label(),
                'title' => $post->title,
                'url' => $this->resolvePostUrl($post),
            ])
            ->all();

        $events = Event::query()
            ->published()
            ->select(['id', 'title', 'slug', 'starts_at'])
            ->when($hasSearch, fn ($q) => $q->where('title', 'like', '%'.$query.'%'))
            ->orderByDesc('starts_at')
            ->limit($hasSearch ? 6 : 4)
            ->get()
            ->map(static fn (Event $event): array => [
                'type' => 'event',
                'label' => 'Evento',
                'title' => $event->title,
                'url' => route('portal.events.show', $event->slug),
            ])
            ->all();

        $pages = Page::query()
            ->published()
            ->select(['id', 'title', 'slug', 'display_order'])
            ->when($hasSearch, fn ($q) => $q->where('title', 'like', '%'.$query.'%'))
            ->ordered()
            ->limit($hasSearch ? 6 : 4)
            ->get()
            ->map(static fn (Page $page): array => [
                'type' => 'page',
                'label' => 'Página',
                'title' => $page->title,
                'url' => route('portal.pages.show', $page->slug),
            ])
            ->all();

        $congregations = Congregation::query()
            ->active()
            ->select(['id', 'name', 'slug', 'neighborhood', 'is_headquarters', 'display_order'])
            ->when($hasSearch, function ($q) use ($query): void {
                $q->where(function ($inner) use ($query): void {
                    $inner->where('name', 'like', '%'.$query.'%')
                        ->orWhere('neighborhood', 'like', '%'.$query.'%');
                });
            })
            ->ordered()
            ->limit($hasSearch ? 6 : 4)
            ->get()
            ->map(static fn (Congregation $congregation): array => [
                'type' => 'congregation',
                'label' => 'Congregação',
                'title' => $congregation->name,
                'url' => route('portal.congregations.show', $congregation->slug),
            ])
            ->all();

        if (! $hasSearch) {
            return array_values(array_merge($shortcuts, $posts, $events, $pages, $congregations));
        }

        return array_values(array_merge($posts, $events, $pages, $congregations, $shortcuts));
    }

    /**
     * @return list<array{type: string, label: string, title: string, url: string}>
     */
    private function portalShortcuts(): array
    {
        return [
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Início',
                'url' => route('portal.home'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Notícias',
                'url' => route('portal.news.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Missões',
                'url' => route('portal.missions.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Eventos',
                'url' => route('portal.events.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'TV AD',
                'url' => route('portal.videos.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Artigos',
                'url' => route('portal.articles.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Congregações',
                'url' => route('portal.congregations.index'),
            ],
            [
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Contato',
                'url' => route('portal.contact'),
            ],
        ];
    }

    private function resolvePostUrl(Post $post): string
    {
        $routeName = match ($post->type) {
            PostType::Article => 'portal.articles.show',
            PostType::Mission => 'portal.missions.show',
            PostType::BibleLesson => 'portal.bible-lessons.show',
            PostType::News => 'portal.news.show',
        };

        return route($routeName, $post->slug);
    }
}
