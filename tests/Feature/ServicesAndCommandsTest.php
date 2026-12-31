<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContactMessageStatus;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Services\HtmlSanitizerService;
use App\Services\ImageOptimizationService;
use App\Services\VideoFeatureService;
use App\Services\YoutubeRssSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ServicesAndCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_sanitizer_strips_xss_and_allows_safe_markup_and_youtube(): void
    {
        $sanitizer = app(HtmlSanitizerService::class);

        $dirty = '<p>Olá <strong>Igreja</strong>!</p>'
            .'<script>alert("xss")</script>'
            .'<img src="https://example.com/a.jpg" onerror="alert(1)">'
            .'<iframe src="https://evil.example/embed"></iframe>'
            .'<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ" title="Culto"></iframe>';

        $clean = $sanitizer->sanitize($dirty);

        $this->assertStringContainsString('<p>Olá <strong>Igreja</strong>!</p>', $clean);
        $this->assertStringNotContainsString('<script>', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('evil.example', $clean);
        $this->assertStringContainsString('youtube.com/embed/dQw4w9WgXcQ', $clean);
    }

    public function test_image_optimization_service_converts_to_webp(): void
    {
        Storage::fake('public');

        $optimizer = app(ImageOptimizationService::class);
        $file = UploadedFile::fake()->image('banner.png', 2000, 1000);

        $path = $optimizer->optimizeUpload($file, 'banners', 'hero');

        $this->assertStringStartsWith('banners/', $path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_youtube_rss_sync_command_is_idempotent_and_video_feature_is_unique(): void
    {
        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_channel_id',
            'value' => 'UC1234567890TEST',
            'type' => 'string',
        ]);

        $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <yt:videoId>abc12345678</yt:videoId>
    <title>Culto de Doutrina ao Vivo</title>
    <published>2026-12-20T22:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/abc12345678/hqdefault.jpg"/>
      <media:description>Transmissão oficial do Templo Sede.</media:description>
    </media:group>
  </entry>
  <entry>
    <yt:videoId>xyz98765432</yt:videoId>
    <title>Culto Evangelístico</title>
    <published>2026-12-21T22:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/xyz98765432/hqdefault.jpg"/>
      <media:description>Culto de domingo à noite.</media:description>
    </media:group>
  </entry>
</feed>
XML;

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($rssXml, 200, ['Content-Type' => 'application/xml']),
        ]);

        $this->artisan('app:sync-youtube-videos')->assertSuccessful();
        $this->assertDatabaseCount('videos', 2);

        // Second execution must remain idempotent
        $this->artisan('app:sync-youtube-videos')->assertSuccessful();
        $this->assertDatabaseCount('videos', 2);

        // Feature uniqueness
        $featureService = app(VideoFeatureService::class);
        $first = Video::query()->where('youtube_id', 'abc12345678')->firstOrFail();
        $second = Video::query()->where('youtube_id', 'xyz98765432')->firstOrFail();

        $featureService->setFeatured($first);
        $this->assertTrue($first->fresh()->is_featured);

        $featureService->setFeatured($second);
        $this->assertFalse($first->fresh()->is_featured);
        $this->assertTrue($second->fresh()->is_featured);
        $this->assertSame(1, Video::query()->where('is_featured', true)->count());
    }

    public function test_youtube_rss_sync_falls_back_from_channel_id_503_to_uploads_playlist_uu(): void
    {
        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_channel_id',
            'value' => 'UC1234567890TEST',
            'type' => 'string',
        ]);

        $fallbackRssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <yt:videoId>fallback1234</yt:videoId>
    <title>Culto via Playlist de Envios</title>
    <published>2026-12-22T22:00:00+00:00</published>
    <media:group>
      <media:thumbnail url="https://i.ytimg.com/vi/fallback1234/hqdefault.jpg"/>
      <media:description>Sincronizado automaticamente pelo fallback UU.</media:description>
    </media:group>
  </entry>
</feed>
XML;

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml?channel_id=UC1234567890TEST' => Http::response(
                '<!DOCTYPE html><html><body>503 Service Unavailable</body></html>',
                503,
                ['Content-Type' => 'text/html']
            ),
            'https://www.youtube.com/feeds/videos.xml?playlist_id=UU1234567890TEST' => Http::response(
                $fallbackRssXml,
                200,
                ['Content-Type' => 'application/xml']
            ),
        ]);

        $result = app(YoutubeRssSyncService::class)->sync();

        $this->assertNull($result['error']);
        $this->assertSame(1, $result['synced']);
        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'fallback1234',
            'title' => 'Culto via Playlist de Envios',
        ]);

        Http::assertSent(static function (Request $request): bool {
            return str_contains($request->url(), 'playlist_id=UU1234567890TEST')
                && str_contains($request->header('Accept')[0] ?? '', 'application/atom+xml')
                && ($request->header('Accept-Language')[0] ?? '') === 'pt-BR,pt;q=0.9'
                && ($request->header('User-Agent')[0] ?? '') !== '';
        });
    }

    public function test_youtube_sync_uses_youtube_data_api_v3_when_api_key_is_configured(): void
    {
        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_channel_id',
            'value' => 'UC1234567890TEST',
            'type' => 'string',
        ]);

        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_api_key',
            'value' => 'AIzaFakeKeyForTesting12345',
            'type' => 'string',
        ]);

        Http::fake([
            'https://www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
                'items' => [
                    [
                        'snippet' => [
                            'title' => 'Culto de Santa Ceia — API Oficial',
                            'description' => 'Transmissão sincronizada pela YouTube Data API v3.',
                            'publishedAt' => '2026-12-25T22:00:00Z',
                            'thumbnails' => [
                                'high' => [
                                    'url' => 'https://i.ytimg.com/vi/apiv3video99/hqdefault.jpg',
                                ],
                            ],
                            'resourceId' => [
                                'videoId' => 'apiv3video99',
                            ],
                        ],
                        'contentDetails' => [
                            'videoId' => 'apiv3video99',
                            'videoPublishedAt' => '2026-12-25T22:00:00Z',
                        ],
                    ],
                ],
            ], 200),
            'https://www.youtube.com/feeds/videos.xml*' => Http::response('Should not be called', 503),
        ]);

        $result = app(YoutubeRssSyncService::class)->sync();

        $this->assertNull($result['error']);
        $this->assertSame(1, $result['synced']);
        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'apiv3video99',
            'title' => 'Culto de Santa Ceia — API Oficial',
            'thumbnail_url' => 'https://i.ytimg.com/vi/apiv3video99/hqdefault.jpg',
        ]);

        Http::assertSent(static function (Request $request): bool {
            return str_starts_with($request->url(), 'https://www.googleapis.com/youtube/v3/playlistItems')
                && ($request->data()['playlistId'] ?? null) === 'UU1234567890TEST'
                && ($request->data()['key'] ?? null) === 'AIzaFakeKeyForTesting12345';
        });

        Http::assertNotSent(static fn (Request $request): bool => str_contains($request->url(), 'feeds/videos.xml'));
    }

    public function test_youtube_sync_503_failure_returns_friendly_message_without_exposing_html(): void
    {
        Log::spy();

        $admin = User::factory()->admin()->create();

        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_channel_id',
            'value' => 'UC1234567890TEST',
            'type' => 'string',
        ]);

        $html503 = '<!DOCTYPE html><html lang="en"><title>Error 503 (Server Error)</title><body>Service Unavailable</body></html>';

        Http::fake([
            'https://www.youtube.com/feeds/videos.xml*' => Http::response($html503, 503, ['Content-Type' => 'text/html']),
        ]);

        // Via painel admin (/admin/videos/sync): exibe mensagem amigável sem HTML técnico
        $response = $this->actingAs($admin)->post(route('admin.videos.sync'));
        $response->assertRedirect(route('admin.videos.index'));
        $response->assertSessionHasErrors('sync');

        $syncError = (string) session('errors')->first('sync');
        $this->assertStringContainsString('O YouTube está temporariamente indisponível', $syncError);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $syncError);
        $this->assertStringNotContainsString('503', $syncError);

        $page = $this->actingAs($admin)->followingRedirects()->post(route('admin.videos.sync'));
        $page->assertOk();
        $page->assertSee('O YouTube está temporariamente indisponível para sincronização no momento.');
        $page->assertDontSee('Error 503 (Server Error)');
        $page->assertDontSee('Service Unavailable');

        // Chamada direta ao serviço lança exceção com mensagem amigável e registra detalhes técnicos em log
        try {
            app(YoutubeRssSyncService::class)->sync();
            $this->fail('Era esperada RuntimeException na falha final 503.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('O YouTube está temporariamente indisponível', $e->getMessage());
            $this->assertStringNotContainsString('<!DOCTYPE html>', $e->getMessage());
        }

        Log::shouldHaveReceived('warning')->atLeast()->once();
    }

    public function test_admin_can_configure_optional_youtube_api_key_setting(): void
    {
        $admin = User::factory()->admin()->create();

        SiteSetting::query()->create([
            'group' => 'youtube',
            'key' => 'youtube_channel_id',
            'value' => 'UC1234567890TEST',
            'type' => 'string',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Chave da API do YouTube (opcional — recomendada para maior estabilidade)')
            ->assertSee('Se ficar em branco, o portal usa a sincronização automática padrão.');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'settings' => [
                    'youtube_channel_id' => 'UC1234567890TEST',
                    'youtube_api_key' => 'AIzaSavedFromSettings123',
                ],
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('site_settings', [
            'group' => 'youtube',
            'key' => 'youtube_api_key',
            'value' => 'AIzaSavedFromSettings123',
        ]);
    }

    public function test_supabase_news_import_command_preserves_slugs_downloads_webp_and_is_idempotent(): void
    {
        Storage::fake('public');

        User::factory()->admin()->create();

        // Create a real tiny PNG binary using GD for Http::fake()
        $gd = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($gd);
        $pngBinary = (string) ob_get_clean();
        imagedestroy($gd);

        Http::fake([
            'https://old-supabase.example/*' => Http::response($pngBinary, 200, ['Content-Type' => 'image/png']),
        ]);

        $jsonPath = storage_path('framework/testing/supabase-news-test.json');
        if (! is_dir(dirname($jsonPath))) {
            mkdir(dirname($jsonPath), 0777, true);
        }

        file_put_contents($jsonPath, json_encode([
            [
                'id' => 'supa-001',
                'title' => 'Inauguração da Nova Congregação',
                'slug' => 'inauguracao-da-nova-congregacao',
                'excerpt' => 'Resumo histórico preservado.',
                'content' => '<p>Conteúdo importado com sucesso.</p><script>bad()</script>',
                'category_name' => 'Inaugurações',
                'cover_image' => 'https://old-supabase.example/cover.png',
                'gallery' => ['https://old-supabase.example/g1.png'],
                'published_at' => '2025-05-10 19:30:00',
            ],
        ], JSON_THROW_ON_ERROR));

        // Dry run does not write to database
        $this->artisan('app:import-supabase-news', ['file' => $jsonPath, '--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('posts', 0);

        // First real import
        $this->artisan('app:import-supabase-news', ['file' => $jsonPath])->assertSuccessful();

        $this->assertDatabaseCount('posts', 1);
        $this->assertTrue(Category::query()->where('slug', 'inauguracoes')->exists());

        $post = Post::query()->where('slug', 'inauguracao-da-nova-congregacao')->firstOrFail();
        $this->assertSame('supa-001', $post->external_source_id);
        $this->assertStringNotContainsString('<script>', $post->content);
        $this->assertNotNull($post->cover_image_path);
        $this->assertStringEndsWith('.webp', $post->cover_image_path);
        Storage::disk('public')->assertExists($post->cover_image_path);
        $this->assertCount(1, $post->images);

        // Second run must be idempotent
        $this->artisan('app:import-supabase-news', ['file' => $jsonPath])->assertSuccessful();
        $this->assertDatabaseCount('posts', 1);

        @unlink($jsonPath);
    }

    public function test_sitemap_and_contact_form_work_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        Post::factory()->published()->create([
            'slug' => 'noticia-no-sitemap',
            'created_by' => $admin->id,
        ]);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('noticia-no-sitemap');

        // Honeypot blocks spam
        $this->post(route('portal.contact.store'), [
            'name' => 'Bot Spam',
            'email' => 'bot@spam.test',
            'subject' => 'Spam',
            'message' => 'Mensagem automática de spam aqui.',
            'website' => 'https://spam.test',
        ])->assertSessionHasErrors('website');

        // Valid contact submission
        $this->post(route('portal.contact.store'), [
            'name' => 'Maria da Silva',
            'email' => 'maria@example.com',
            'phone' => '(82) 99999-0000',
            'subject' => 'Pedido de Oração',
            'message' => 'Gostaria de deixar um pedido de oração para a família.',
            'website' => '',
        ])->assertRedirect(route('portal.contact'));

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'maria@example.com',
            'status' => ContactMessageStatus::Unread->value,
        ]);
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_contact_form_validates_required_fields_and_enforces_rate_limit(): void
    {
        // Validação de campos obrigatórios
        $this->post(route('portal.contact.store'), [
            'name' => '',
            'email' => 'invalido',
            'subject' => '',
            'message' => 'curta',
        ])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        // Rate limit: 5 requisições/min por IP (1 acima + 4 abaixo = 5; a 6ª retorna 429)
        for ($i = 1; $i <= 4; $i++) {
            $this->post(route('portal.contact.store'), [
                'name' => "Visitante {$i}",
                'email' => "visitante{$i}@example.com",
                'subject' => "Assunto {$i}",
                'message' => 'Mensagem válida com mais de dez caracteres.',
                'website' => '',
            ])->assertRedirect(route('portal.contact'));
        }

        $this->post(route('portal.contact.store'), [
            'name' => 'Visitante 6',
            'email' => 'visitante6@example.com',
            'subject' => 'Assunto 6',
            'message' => 'Mensagem bloqueada por rate limit.',
            'website' => '',
        ])->assertStatus(429);
    }
}
