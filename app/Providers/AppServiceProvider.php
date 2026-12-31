<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\ContactMessage;
use App\Models\DonationAccount;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Observers\BannerObserver;
use App\Observers\CategoryObserver;
use App\Observers\DonationAccountObserver;
use App\Observers\EventObserver;
use App\Observers\PageObserver;
use App\Observers\PostObserver;
use App\Observers\SiteSettingObserver;
use App\Observers\VideoObserver;
use App\Policies\AuditLogPolicy;
use App\Policies\AuthorPolicy;
use App\Policies\BannerPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CongregationPolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DonationAccountPolicy;
use App\Policies\EventPolicy;
use App\Policies\PagePolicy;
use App\Policies\PostPolicy;
use App\Policies\SiteSettingPolicy;
use App\Policies\UserPolicy;
use App\Policies\VideoPolicy;
use App\Services\HomeDataService;
use App\Support\ReleaseNotes;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerObservers();
        $this->registerPolicies();
        $this->registerRateLimiters();
        $this->registerViewComposers();
    }

    private function registerObservers(): void
    {
        Post::observe(PostObserver::class);
        Banner::observe(BannerObserver::class);
        Category::observe(CategoryObserver::class);
        Page::observe(PageObserver::class);
        Video::observe(VideoObserver::class);
        Event::observe(EventObserver::class);
        DonationAccount::observe(DonationAccountObserver::class);
        SiteSetting::observe(SiteSettingObserver::class);
    }

    private function registerPolicies(): void
    {
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Author::class, AuthorPolicy::class);
        Gate::policy(Congregation::class, CongregationPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(Video::class, VideoPolicy::class);
        Gate::policy(Banner::class, BannerPolicy::class);
        Gate::policy(DonationAccount::class, DonationAccountPolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(SiteSetting::class, SiteSettingPolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('admin-login', function (Request $request): Limit {
            $email = Str::lower((string) $request->input('email', ''));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('contact-form', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });
    }

    private function registerViewComposers(): void
    {
        View::composer(['layouts.portal', 'portal.*'], function (BladeView $view): void {
            /** @var HomeDataService $homeDataService */
            $homeDataService = app(HomeDataService::class);

            $view->with([
                'portalNavigation' => $homeDataService->getNavigationData(),
                'siteSettings' => $homeDataService->getSettings(),
            ]);
        });

        View::composer(['layouts.admin'], function (BladeView $view): void {
            /** @var User|null $user */
            $user = auth()->user();

            $pendingReviewCount = $user !== null && $user->canReviewPosts()
                ? Post::query()->pendingReview()->count()
                : 0;

            $unreadMessagesCount = $user !== null && $user->canReviewPosts()
                ? ContactMessage::query()->unread()->count()
                : 0;

            $currentRelease = ReleaseNotes::currentRelease();

            $view->with([
                'pendingReviewCount' => $pendingReviewCount,
                'unreadMessagesCount' => $unreadMessagesCount,
                'currentAppVersion' => ReleaseNotes::currentVersion(),
                'currentRelease' => $currentRelease,
                'shouldShowReleaseModal' => $user !== null
                    && $currentRelease !== null
                    && ! ReleaseNotes::hasSeenCurrent($user),
            ]);
        });
    }
}
