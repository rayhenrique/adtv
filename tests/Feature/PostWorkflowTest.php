<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostImage;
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

    public function test_gallery_limit_blocks_more_than_ten_photos_on_create_and_update(): void
    {
        Storage::fake('public');

        $editor = User::factory()->editor()->create();
        $category = Category::factory()->create();

        // 1. Criação com 11 fotos deve ser bloqueada com mensagem amigável
        $elevenPhotos = [];
        for ($i = 1; $i <= 11; $i++) {
            $elevenPhotos[] = UploadedFile::fake()->image("foto-{$i}.jpg", 800, 600);
        }

        $this->actingAs($editor)
            ->post(route('admin.posts.store'), [
                'type' => PostType::News->value,
                'title' => 'Culto com fotos acima do limite',
                'content' => '<p>Conteúdo de teste.</p>',
                'category_id' => $category->id,
                'gallery_images' => $elevenPhotos,
            ])
            ->assertSessionHasErrors([
                'gallery_images' => 'Você pode enviar no máximo 10 fotos por postagem.',
            ]);

        $this->assertDatabaseCount('posts', 0);

        // 2. Postagem existente com 8 fotos
        $post = Post::factory()->create([
            'created_by' => $editor->id,
            'type' => PostType::News,
            'status' => PostStatus::Draft,
            'category_id' => $category->id,
        ]);

        $existingImages = [];
        for ($i = 1; $i <= 8; $i++) {
            $existingImages[] = PostImage::query()->create([
                'post_id' => $post->id,
                'image_path' => "posts/gallery/existing-{$i}.webp",
                'display_order' => $i,
            ]);
        }

        // Formulário de edição exibe o limite e contador atual
        $this->actingAs($editor)
            ->get(route('admin.posts.edit', $post))
            ->assertOk()
            ->assertSee('Máximo de 10 fotos por postagem')
            ->assertSee('8 de 10 fotos');

        // 3. Tentar enviar 3 novas fotos (8 + 3 = 11) sem remover nenhuma deve falhar
        $threePhotos = [
            UploadedFile::fake()->image('nova-1.jpg', 800, 600),
            UploadedFile::fake()->image('nova-2.jpg', 800, 600),
            UploadedFile::fake()->image('nova-3.jpg', 800, 600),
        ];

        $this->actingAs($editor)
            ->put(route('admin.posts.update', $post), [
                'type' => PostType::News->value,
                'title' => $post->title,
                'content' => '<p>Conteúdo atualizado.</p>',
                'gallery_images' => $threePhotos,
            ])
            ->assertSessionHasErrors('gallery_images');

        $this->assertCount(8, $post->fresh()->images);

        // 4. Remover 1 foto existente e enviar 3 novas (8 - 1 + 3 = 10) deve ser permitido
        $this->actingAs($editor)
            ->put(route('admin.posts.update', $post), [
                'type' => PostType::News->value,
                'title' => $post->title,
                'content' => '<p>Conteúdo atualizado dentro do limite.</p>',
                'remove_image_ids' => [$existingImages[0]->id],
                'gallery_images' => $threePhotos,
            ])
            ->assertRedirect(route('admin.posts.index'));

        $this->assertCount(10, $post->fresh()->images);
    }
}
