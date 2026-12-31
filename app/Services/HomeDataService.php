<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BannerPosition;
use App\Enums\PageMenuGroup;
use App\Enums\PostType;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\DonationAccount;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\Video;
use App\Support\PortalCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class HomeDataService
{
    public const HERO_POSTS_LIMIT = 5;

    private const TTL_SECONDS = 900;

    /**
     * @return Collection<int, Post>
     */
    public function getHeroPosts(): Collection
    {
        return Post::query()
            ->with(['category:id,name,slug'])
            ->hero()
            ->limit(self::HERO_POSTS_LIMIT)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getHomeData(): array
    {
        return Cache::remember(PortalCache::HOME_DATA, self::TTL_SECONDS, function (): array {
            $settings = $this->getSettings();

            $heroBanners = Banner::query()
                ->forHome(BannerPosition::Hero)
                ->limit(6)
                ->get();

            $heroPosts = $this->getHeroPosts();

            $latestNews = Post::query()
                ->with(['category:id,name,slug', 'congregation:id,name,slug'])
                ->forHome(PostType::News)
                ->limit(5)
                ->get();

            $featuredNews = $latestNews->first();
            $secondaryNews = $latestNews->slice(1)->values();

            $featuredVideo = Video::query()
                ->forHome()
                ->first();

            $sidebarBanner = Banner::query()
                ->forHome(BannerPosition::SidebarCampaign)
                ->first();

            $donationAccounts = ($settings['home_show_donations'] ?? true)
                ? DonationAccount::query()->forHome()->get()
                : collect();

            $upcomingEvents = ($settings['home_show_events'] ?? true)
                ? Event::query()
                    ->with(['congregation:id,name,slug'])
                    ->forHome()
                    ->limit(4)
                    ->get()
                : collect();

            $missions = ($settings['home_show_missions'] ?? true)
                ? Post::query()
                    ->with(['category:id,name,slug'])
                    ->published()
                    ->forMissions()
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_at')
                    ->limit(2)
                    ->get()
                : collect();

            $articles = ($settings['home_show_articles'] ?? true)
                ? Post::query()
                    ->with(['author:id,name,slug,role_title,photo_path'])
                    ->forHome(PostType::Article)
                    ->limit(8)
                    ->get()
                : collect();

            $congregationsCount = Congregation::query()->active()->count();
            $neighborhoods = Congregation::query()
                ->active()
                ->select('neighborhood')
                ->distinct()
                ->orderBy('neighborhood')
                ->limit(20)
                ->pluck('neighborhood');

            return [
                'heroBanners' => $heroBanners,
                'heroPosts' => $heroPosts,
                'featuredNews' => $featuredNews,
                'secondaryNews' => $secondaryNews,
                'featuredVideo' => $featuredVideo,
                'sidebarBanner' => $sidebarBanner,
                'donationAccounts' => $donationAccounts,
                'upcomingEvents' => $upcomingEvents,
                'missions' => $missions,
                'articles' => $articles,
                'congregationsCount' => $congregationsCount,
                'neighborhoods' => $neighborhoods,
                'settings' => $settings,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getNavigationData(): array
    {
        return Cache::remember(PortalCache::NAVIGATION_MENU, self::TTL_SECONDS, function (): array {
            return [
                'institutionalPages' => Page::query()
                    ->select(['id', 'title', 'slug', 'display_order'])
                    ->inMenuGroup(PageMenuGroup::InstitutionalDropdown)
                    ->get(),
                'footerPages' => Page::query()
                    ->select(['id', 'title', 'slug', 'display_order'])
                    ->inMenuGroup(PageMenuGroup::Footer)
                    ->get(),
                'menuCategories' => Category::query()
                    ->select(['id', 'name', 'slug', 'display_order'])
                    ->inMenu()
                    ->get(),
                'hasBibleLessons' => Post::query()
                    ->published()
                    ->ofType(PostType::BibleLesson)
                    ->exists(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return Cache::remember(PortalCache::SITE_SETTINGS, self::TTL_SECONDS, function (): array {
            $result = [];

            foreach (SiteSetting::query()->get() as $setting) {
                if ($setting->key === 'youtube_api_key') {
                    continue;
                }

                $result[$setting->key] = $setting->typedValue();
            }

            return $result;
        });
    }
}
