<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_correspondente_post_policy_rules(): void
    {
        $correspondente = User::factory()->correspondente()->create();
        $otherCorrespondente = User::factory()->correspondente()->create();

        // Can only create news and article
        $this->assertTrue($correspondente->can('create', [Post::class, PostType::News]));
        $this->assertTrue($correspondente->can('create', [Post::class, PostType::Article]));
        $this->assertFalse($correspondente->can('create', [Post::class, PostType::Mission]));
        $this->assertFalse($correspondente->can('create', [Post::class, PostType::BibleLesson]));

        // Own draft & rejected posts
        $ownDraft = Post::factory()->create([
            'created_by' => $correspondente->id,
            'type' => PostType::News,
            'status' => PostStatus::Draft,
        ]);
        $ownRejected = Post::factory()->rejected()->create([
            'created_by' => $correspondente->id,
            'type' => PostType::Article,
        ]);
        $ownPending = Post::factory()->pendingReview()->create([
            'created_by' => $correspondente->id,
            'type' => PostType::News,
        ]);
        $ownPublished = Post::factory()->published()->create([
            'created_by' => $correspondente->id,
            'type' => PostType::News,
        ]);
        $otherDraft = Post::factory()->create([
            'created_by' => $otherCorrespondente->id,
            'type' => PostType::News,
            'status' => PostStatus::Draft,
        ]);

        // Editable states
        $this->assertTrue($correspondente->can('view', $ownDraft));
        $this->assertTrue($correspondente->can('update', $ownDraft));
        $this->assertTrue($correspondente->can('delete', $ownDraft));
        $this->assertTrue($correspondente->can('submitForReview', $ownDraft));
        $this->assertTrue($correspondente->can('manageGallery', $ownDraft));

        $this->assertTrue($correspondente->can('view', $ownRejected));
        $this->assertTrue($correspondente->can('update', $ownRejected));
        $this->assertTrue($correspondente->can('delete', $ownRejected));
        $this->assertTrue($correspondente->can('submitForReview', $ownRejected));

        // Locked states after submission or publication
        $this->assertTrue($correspondente->can('view', $ownPending));
        $this->assertFalse($correspondente->can('update', $ownPending));
        $this->assertFalse($correspondente->can('delete', $ownPending));
        $this->assertFalse($correspondente->can('manageGallery', $ownPending));

        $this->assertTrue($correspondente->can('view', $ownPublished));
        $this->assertFalse($correspondente->can('update', $ownPublished));
        $this->assertFalse($correspondente->can('delete', $ownPublished));

        // Cannot access another user's post
        $this->assertFalse($correspondente->can('view', $otherDraft));
        $this->assertFalse($correspondente->can('update', $otherDraft));
        $this->assertFalse($correspondente->can('delete', $otherDraft));

        // Cannot approve, reject, or publish
        $this->assertFalse($correspondente->can('approve', $ownPending));
        $this->assertFalse($correspondente->can('reject', $ownPending));
        $this->assertFalse($correspondente->can('publish', Post::class));
    }

    public function test_admin_and_editor_post_policy_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $correspondente = User::factory()->correspondente()->create();

        $pendingPost = Post::factory()->pendingReview()->create([
            'created_by' => $correspondente->id,
        ]);

        foreach ([$admin, $editor] as $reviewer) {
            $this->assertTrue($reviewer->can('create', [Post::class, PostType::News]));
            $this->assertTrue($reviewer->can('create', [Post::class, PostType::Article]));
            $this->assertTrue($reviewer->can('create', [Post::class, PostType::Mission]));
            $this->assertTrue($reviewer->can('create', [Post::class, PostType::BibleLesson]));

            $this->assertTrue($reviewer->can('view', $pendingPost));
            $this->assertTrue($reviewer->can('update', $pendingPost));
            $this->assertTrue($reviewer->can('delete', $pendingPost));
            $this->assertTrue($reviewer->can('approve', $pendingPost));
            $this->assertTrue($reviewer->can('reject', $pendingPost));
            $this->assertTrue($reviewer->can('publish', Post::class));
        }
    }

    public function test_rbac_matrix_for_editorial_and_admin_policies(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $correspondente = User::factory()->correspondente()->create();

        $congregation = Congregation::factory()->create();
        $category = Category::factory()->create();
        $author = Author::factory()->create();
        $event = Event::factory()->create(['created_by' => $admin->id]);
        $video = Video::factory()->create();
        $banner = Banner::factory()->create();
        $donation = DonationAccount::factory()->create();
        $page = Page::factory()->create(['updated_by' => $admin->id]);
        $contact = ContactMessage::factory()->create();

        // Editorial modules: admin & editor = true, correspondente = false
        foreach ([
            [Category::class, $category],
            [Author::class, $author],
            [Event::class, $event],
            [Video::class, $video],
        ] as [$modelClass, $instance]) {
            $this->assertTrue($admin->can('create', $modelClass));
            $this->assertTrue($editor->can('create', $modelClass));
            $this->assertFalse($correspondente->can('create', $modelClass));
            $this->assertFalse($correspondente->can('update', $instance));
        }

        // Congregations: all view, only admin writes
        $this->assertTrue($admin->can('viewAny', Congregation::class));
        $this->assertTrue($editor->can('viewAny', Congregation::class));
        $this->assertTrue($correspondente->can('viewAny', Congregation::class));
        $this->assertTrue($admin->can('create', Congregation::class));
        $this->assertFalse($editor->can('create', Congregation::class));
        $this->assertFalse($correspondente->can('update', $congregation));

        // Admin-only modules
        foreach ([
            [Banner::class, $banner],
            [DonationAccount::class, $donation],
            [Page::class, $page],
        ] as [$modelClass, $instance]) {
            $this->assertTrue($admin->can('viewAny', $modelClass));
            $this->assertTrue($admin->can('update', $instance));
            $this->assertFalse($editor->can('viewAny', $modelClass));
            $this->assertFalse($correspondente->can('viewAny', $modelClass));
        }

        // Users policy (admin only, cannot delete self)
        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('delete', $editor));
        $this->assertFalse($admin->can('delete', $admin));
        $this->assertFalse($editor->can('viewAny', User::class));
        $this->assertFalse($correspondente->can('viewAny', User::class));

        // Site settings (admin only)
        $this->assertTrue($admin->can('viewAny', SiteSetting::class));
        $this->assertTrue($admin->can('update', SiteSetting::class));
        $this->assertFalse($editor->can('update', SiteSetting::class));
        $this->assertFalse($correspondente->can('viewAny', SiteSetting::class));

        // Contact messages (admin full, editor view only, correspondente none)
        $this->assertTrue($admin->can('view', $contact));
        $this->assertTrue($admin->can('update', $contact));
        $this->assertTrue($editor->can('view', $contact));
        $this->assertFalse($editor->can('update', $contact));
        $this->assertFalse($correspondente->can('view', $contact));

        // Audit logs (admin view only, append-only)
        $this->assertTrue($admin->can('viewAny', AuditLog::class));
        $this->assertFalse($admin->can('create', AuditLog::class));
        $this->assertFalse($editor->can('viewAny', AuditLog::class));
        $this->assertFalse($correspondente->can('viewAny', AuditLog::class));
    }
}
