<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BannerPosition;
use App\Enums\ContactMessageStatus;
use App\Enums\DonationAccountType;
use App\Enums\PageMenuGroup;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\ContactMessage;
use App\Models\DonationAccount;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Support\PortalCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DomainModelsAndObserversTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_casts_and_relationships_work_correctly(): void
    {
        $congregation = Congregation::factory()->headquarters()->create();
        $admin = User::factory()->admin()->create(['congregation_id' => $congregation->id]);
        $category = Category::factory()->create();
        $author = Author::factory()->create();

        $post = Post::factory()
            ->published()
            ->article()
            ->create([
                'category_id' => $category->id,
                'congregation_id' => $congregation->id,
                'author_id' => $author->id,
                'created_by' => $admin->id,
            ]);

        PostImage::factory()->count(2)->create(['post_id' => $post->id]);

        $upcomingEvent = Event::factory()->upcoming()->create([
            'congregation_id' => $congregation->id,
            'created_by' => $admin->id,
        ]);
        Event::factory()->past()->create([
            'congregation_id' => $congregation->id,
            'created_by' => $admin->id,
        ]);

        $video = Video::factory()->featured()->create();
        $banner = Banner::factory()->hero()->create();
        $donation = DonationAccount::factory()->pix()->create();
        $page = Page::factory()->create(['updated_by' => $admin->id]);
        $contact = ContactMessage::factory()->create();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->canReviewPosts());
        $this->assertSame($congregation->id, $admin->congregation->id);

        $this->assertSame(PostType::Article, $post->type);
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertCount(2, $post->images);
        $this->assertSame(1, Post::query()->published()->count());
        $this->assertSame(1, Post::query()->forHome(PostType::Article)->count());

        $this->assertSame(1, Event::query()->upcoming()->count());
        $this->assertSame($upcomingEvent->id, Event::query()->forHome()->first()?->id);

        $this->assertSame($video->id, Video::query()->forHome()->first()?->id);
        $this->assertSame(BannerPosition::Hero, $banner->position);
        $this->assertSame(1, Banner::query()->forHome(BannerPosition::Hero)->count());
        $this->assertSame(DonationAccountType::Pix, $donation->type);
        $this->assertSame(1, DonationAccount::query()->forHome()->count());
        $this->assertSame(PageMenuGroup::InstitutionalDropdown, $page->menu_group);
        $this->assertSame(1, Page::query()->inMenuGroup(PageMenuGroup::InstitutionalDropdown)->count());
        $this->assertSame(ContactMessageStatus::Unread, $contact->status);
        $this->assertSame(1, ContactMessage::query()->unread()->count());
    }

    public function test_observers_invalidate_portal_cache_keys_on_write(): void
    {
        $admin = User::factory()->admin()->create();

        Cache::put(PortalCache::HOME_DATA, ['cached' => true], 3600);
        Cache::put(PortalCache::SITEMAP_XML, '<xml/>', 3600);

        Post::factory()->published()->create(['created_by' => $admin->id]);

        $this->assertFalse(Cache::has(PortalCache::HOME_DATA));
        $this->assertFalse(Cache::has(PortalCache::SITEMAP_XML));

        Cache::put(PortalCache::NAVIGATION_MENU, ['menu' => true], 3600);
        Cache::put(PortalCache::HOME_DATA, ['cached' => true], 3600);

        Category::factory()->create();

        $this->assertFalse(Cache::has(PortalCache::NAVIGATION_MENU));
        $this->assertFalse(Cache::has(PortalCache::HOME_DATA));

        Cache::put(PortalCache::SITE_SETTINGS, ['site' => true], 3600);
        Cache::put(PortalCache::HOME_DATA, ['cached' => true], 3600);
        Cache::put(PortalCache::NAVIGATION_MENU, ['menu' => true], 3600);

        SiteSetting::query()->create([
            'group' => 'general',
            'key' => 'test_setting_key',
            'value' => '1',
            'type' => 'boolean',
        ]);

        $this->assertFalse(Cache::has(PortalCache::SITE_SETTINGS));
        $this->assertFalse(Cache::has(PortalCache::HOME_DATA));
        $this->assertFalse(Cache::has(PortalCache::NAVIGATION_MENU));
    }
}
