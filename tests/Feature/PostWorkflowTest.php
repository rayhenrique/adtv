<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_correspondente_cannot_force_published_status_via_request(): void
    {
        $correspondente = User::factory()->correspondente()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($correspondente)->post(route('admin.posts.store'), [
            'type' => PostType::News->value,
            'title' => 'Culto de Ação de Graças na Congregação',
            'content' => '<p>Texto da notícia com <strong>formatação</strong>.</p>',
            'category_id' => $category->id,
            'status' => PostStatus::Published->value,
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_complete_editorial_approval_workflow_with_rejection_and_resubmission(): void
    {
        Storage::fake('public');

        $correspondente = User::factory()->correspondente()->create();
        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();

        // 1. Correspondente cria rascunho com capa + galeria
        $response = $this->actingAs($correspondente)->post(route('admin.posts.store'), [
            'type' => PostType::News->value,
            'title' => 'Congresso de Jovens no Parque do Futuro',
            'excerpt' => 'Centenas de jovens participaram do culto.',
            'content' => '<p>Notícia completa.</p><script>alert(1)</script>',
            'category_id' => $category->id,
            'cover_image' => UploadedFile::fake()->image('capa.jpg', 1200, 800),
            'gallery_images' => [
                UploadedFile::fake()->image('foto1.png', 1000, 700),
                UploadedFile::fake()->image('foto2.png', 1000, 700),
            ],
        ]);

        $response->assertRedirect();

        /** @var Post $post */
        $post = Post::query()->firstOrFail();
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertStringNotContainsString('<script>', $post->content);
        $this->assertNotNull($post->cover_image_path);
        $this->assertStringEndsWith('.webp', $post->cover_image_path);
        Storage::disk('public')->assertExists($post->cover_image_path);
        $this->assertCount(2, $post->images);

        // 2. Correspondente submete para revisão
        $this->actingAs($correspondente)
            ->post(route('admin.posts.submit', $post))
            ->assertRedirect(route('admin.posts.index'));

        $this->assertSame(PostStatus::PendingReview, $post->fresh()->status);

        // 3. Correspondente fica bloqueado de editar, excluir ou aprovar enquanto pending_review
        $this->actingAs($correspondente)
            ->put(route('admin.posts.update', $post), [
                'type' => PostType::News->value,
                'title' => 'Tentativa de edição bloqueada',
                'content' => '<p>Novo texto</p>',
            ])
            ->assertForbidden();

        $this->actingAs($correspondente)
            ->delete(route('admin.posts.destroy', $post))
            ->assertForbidden();

        $this->actingAs($correspondente)
            ->post(route('admin.review.approve', $post))
            ->assertForbidden();

        // 4. Editor tenta devolver sem motivo -> falha na validação
        $this->actingAs($editor)
            ->post(route('admin.review.reject', $post), [
                'review_notes' => '',
            ])
            ->assertSessionHasErrors('review_notes');

        // 5. Editor devolve com motivo obrigatório
        $this->actingAs($editor)
            ->post(route('admin.review.reject', $post), [
                'review_notes' => 'Ajustar o título e incluir o nome do preletor.',
            ])
            ->assertRedirect(route('admin.review.index'));

        $post->refresh();
        $this->assertSame(PostStatus::Rejected, $post->status);
        $this->assertSame('Ajustar o título e incluir o nome do preletor.', $post->review_notes);
        $this->assertSame($editor->id, $post->reviewed_by);

        // 6. Correspondente corrige e reenvia para revisão
        $this->actingAs($correspondente)
            ->put(route('admin.posts.update', $post), [
                'type' => PostType::News->value,
                'title' => 'Congresso de Jovens no Parque do Futuro — Edição Corrigida',
                'content' => '<p>Notícia revisada com nome do preletor.</p>',
                'submit_for_review' => true,
            ])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertSame(PostStatus::PendingReview, $post->fresh()->status);

        // 7. Editor aprova e publica
        $this->actingAs($editor)
            ->post(route('admin.review.approve', $post))
            ->assertRedirect(route('admin.review.index'));

        $post->refresh();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertNull($post->review_notes);
        $this->assertTrue(AuditLog::query()->where('action', 'post.approved')->exists());

        // 8. Após aprovação, aparece no portal público
        $this->get(route('portal.news.show', $post->slug))
            ->assertOk()
            ->assertSee($post->title);
    }

    public function test_correspondente_is_isolated_from_other_authors_posts_via_http(): void
    {
        $correspondenteA = User::factory()->correspondente()->create();
        $correspondenteB = User::factory()->correspondente()->create();

        $postFromB = Post::factory()->create([
            'created_by' => $correspondenteB->id,
            'type' => PostType::News,
            'status' => PostStatus::Draft,
        ]);

        $this->actingAs($correspondenteA)
            ->get(route('admin.posts.edit', $postFromB))
            ->assertForbidden();

        $this->actingAs($correspondenteA)
            ->put(route('admin.posts.update', $postFromB), [
                'type' => PostType::News->value,
                'title' => 'Tentativa de alteração indevida',
                'content' => '<p>Texto</p>',
            ])
            ->assertForbidden();

        $this->actingAs($correspondenteA)
            ->delete(route('admin.posts.destroy', $postFromB))
            ->assertForbidden();
    }
}
