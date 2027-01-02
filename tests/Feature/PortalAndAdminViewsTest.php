<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Author;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\DonationAccount;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalAndAdminViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_cleanly_when_database_is_empty_without_empty_blocks(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('Dízimos, Ofertas e Missões');
        $response->assertDontSee('Artigos.');
        $response->assertDontSee('Próximos Eventos');
        $response->assertSee('https://kltecnologia.com', false);
        $response->assertSee('target="_blank"', false);
        $response->assertSee('KL Tecnologia');
    }

    public function test_portal_mobile_drawer_teleports_to_body_with_main_links_and_restricted_area_button(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create([
            'name' => 'Sede',
            'slug' => 'sede',
            'is_active' => true,
        ]);
        $page = Page::factory()->create([
            'title' => 'Histórico',
            'slug' => 'historico',
            'is_published' => true,
            'updated_by' => $admin->id,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertStringContainsString('<template x-teleport="body">', $html);

        $drawerStart = strpos($html, 'id="portal-mobile-drawer"');
        $this->assertNotFalse($drawerStart, 'Drawer mobile não encontrado no HTML.');

        $drawerEnd = strpos($html, '</template>', $drawerStart);
        $this->assertNotFalse($drawerEnd, 'Fechamento do template x-teleport do drawer mobile não encontrado.');

        $drawerHtml = substr($html, $drawerStart, $drawerEnd - $drawerStart);

        $this->assertStringContainsString('fixed inset-0 z-[60] bg-slate-900/60', $drawerHtml);
        $this->assertStringContainsString('fixed inset-y-0 right-0 z-[70] flex h-[100dvh] w-80 max-w-[85vw] flex-col bg-white shadow-2xl', $drawerHtml);
        $this->assertStringContainsString('Navegação', $drawerHtml);
        $this->assertStringContainsString(route('portal.home'), $drawerHtml);
        $this->assertStringContainsString(route('portal.congregations.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.news.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.news.category', $category->slug), $drawerHtml);
        $this->assertStringContainsString(route('portal.videos.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.missions.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.events.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.articles.index'), $drawerHtml);
        $this->assertStringContainsString(route('portal.contact'), $drawerHtml);
        $this->assertStringContainsString(route('portal.pages.show', $page->slug), $drawerHtml);
        $this->assertStringContainsString('Histórico', $drawerHtml);
        $this->assertStringContainsString('Sede', $drawerHtml);
        $this->assertStringContainsString('Área Restrita', $drawerHtml);
        $this->assertStringContainsString(route('admin.login'), $drawerHtml);
    }

    public function test_portal_public_pages_render_correctly_with_published_content(): void
    {
        $admin = User::factory()->admin()->create();
        $congregation = Congregation::factory()->headquarters()->create(['name' => 'Templo Sede Teste', 'slug' => 'templo-sede-teste']);
        $otherCongregation = Congregation::factory()->create(['name' => 'Congregação Outra', 'slug' => 'congregacao-outra']);
        $category = Category::factory()->create(['name' => 'Sede', 'slug' => 'sede']);
        $author = Author::factory()->create(['name' => 'Pr. Carlos']);

        $news = Post::factory()->published()->featured()->create([
            'title' => 'Grande Culto de Ação de Graças',
            'slug' => 'grande-culto-acao-de-gracas',
            'category_id' => $category->id,
            'congregation_id' => $congregation->id,
            'created_by' => $admin->id,
        ]);

        Post::factory()->create([
            'title' => 'Rascunho Secreto Não Publicado',
            'status' => PostStatus::Draft,
            'congregation_id' => $congregation->id,
            'created_by' => $admin->id,
        ]);

        $article = Post::factory()->published()->article()->create([
            'title' => 'Devocional da Semana',
            'author_id' => $author->id,
            'created_by' => $admin->id,
        ]);

        $mission = Post::factory()->published()->mission()->create([
            'title' => 'Relatório Missionário',
            'created_by' => $admin->id,
        ]);

        $event = Event::factory()->upcoming()->create([
            'title' => 'Congresso Geral ADTV',
            'congregation_id' => $congregation->id,
            'created_by' => $admin->id,
        ]);

        Event::factory()->upcoming()->create([
            'title' => 'Evento de Outra Congregação',
            'congregation_id' => $otherCongregation->id,
            'created_by' => $admin->id,
        ]);

        Video::factory()->featured()->create(['title' => 'Culto Ao Vivo TV AD']);
        DonationAccount::factory()->pix()->create(['pix_key' => '12.345.678/0001-99']);
        $page = Page::factory()->create(['title' => 'Histórico', 'slug' => 'historico', 'updated_by' => $admin->id]);

        // Home populada
        $this->get('/')
            ->assertOk()
            ->assertSee($news->title)
            ->assertSee('12.345.678/0001-99')
            ->assertSee($event->title)
            ->assertSee($mission->title)
            ->assertSee($article->title)
            ->assertDontSee('Rascunho Secreto Não Publicado');

        // Páginas internas
        $this->get(route('portal.news.index'))->assertOk()->assertSee($news->title);
        $this->get(route('portal.news.category', $category->slug))->assertOk()->assertSee($news->title);
        $this->get(route('portal.news.show', $news->slug))->assertOk()->assertSee($news->title);
        $this->get(route('portal.articles.index'))->assertOk()->assertSee($article->title);
        $this->get(route('portal.missions.index'))->assertOk()->assertSee($mission->title);
        $this->get(route('portal.events.index'))->assertOk()->assertSee($event->title);
        $this->get(route('portal.events.show', $event->slug))->assertOk()->assertSee($event->title);
        $this->get(route('portal.videos.index'))->assertOk()->assertSee('Culto Ao Vivo TV AD');
        $this->get(route('portal.pages.show', $page->slug))->assertOk()->assertSee('Histórico');
        $this->get(route('portal.contact'))->assertOk();

        // Congregação lista apenas seus próprios posts e eventos publicados
        $this->get(route('portal.congregations.show', $congregation->slug))
            ->assertOk()
            ->assertSee($news->title)
            ->assertSee($event->title)
            ->assertDontSee('Evento de Outra Congregação')
            ->assertDontSee('Rascunho Secreto Não Publicado');

        // Busca global retorna somente conteúdo publicado
        $this->get(route('portal.search', ['q' => 'Culto']))
            ->assertOk()
            ->assertSee($news->title)
            ->assertDontSee('Rascunho Secreto Não Publicado');
    }

    public function test_portal_video_show_renders_embed_player_and_more_videos_and_returns_404_for_inactive(): void
    {
        $admin = User::factory()->admin()->create();

        $syncedVideo = Video::factory()->featured()->create([
            'youtube_id' => 'rssSyncVid01',
            'title' => 'Culto de Doutrina Sincronizado',
            'description' => 'Transmissão oficial do Templo Sede.',
            'source' => 'rss',
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        $relatedVideo = Video::factory()->create([
            'youtube_id' => 'relatedVid02',
            'title' => 'Culto Evangelístico Relacionado',
            'source' => 'rss',
            'is_published' => true,
            'published_at' => now()->subHours(2),
        ]);

        $inactiveVideo = Video::factory()->create([
            'youtube_id' => 'inactiveVid99',
            'title' => 'Vídeo Oculto Não Publicado',
            'is_published' => false,
        ]);

        $news = Post::factory()->published()->create([
            'title' => 'Notícia Recente na Lateral da TV AD',
            'created_by' => $admin->id,
        ]);

        $this->get(route('portal.videos.show', $syncedVideo))
            ->assertOk()
            ->assertSee($syncedVideo->title)
            ->assertSee('https://www.youtube-nocookie.com/embed/rssSyncVid01?rel=0', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('Compartilhe este vídeo')
            ->assertSee('Mais vídeos')
            ->assertSee($relatedVideo->title)
            ->assertSee($news->title)
            ->assertDontSee($inactiveVideo->title);

        $this->get(route('portal.videos.show', $inactiveVideo))
            ->assertNotFound();

        $this->get(route('portal.videos.index'))
            ->assertOk()
            ->assertSee(route('portal.videos.show', $relatedVideo), false);

        $this->get(route('portal.home'))
            ->assertOk()
            ->assertSee(route('portal.videos.show', $syncedVideo), false);
    }

    public function test_admin_pages_respect_rbac_and_render_for_authorized_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $correspondente = User::factory()->correspondente()->create();

        // Admin acessa todas as listagens
        foreach ([
            'admin.dashboard',
            'admin.posts.index',
            'admin.posts.create',
            'admin.review.index',
            'admin.categories.index',
            'admin.authors.index',
            'admin.congregations.index',
            'admin.events.index',
            'admin.videos.index',
            'admin.banners.index',
            'admin.donations.index',
            'admin.pages.index',
            'admin.users.index',
            'admin.messages.index',
            'admin.settings.edit',
            'admin.audit-logs.index',
        ] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertOk();
        }

        // Correspondente acessa dashboard e posts, mas é bloqueado em rotas restritas de admin/editor
        $this->actingAs($correspondente)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($correspondente)->get(route('admin.posts.index'))->assertOk();
        $this->actingAs($correspondente)->get(route('admin.review.index'))->assertForbidden();
        $this->actingAs($correspondente)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($correspondente)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($correspondente)->get(route('admin.banners.index'))->assertForbidden();
        $this->actingAs($correspondente)->get(route('admin.audit-logs.index'))->assertForbidden();
    }

    public function test_event_forms_render_poster_dimension_guide(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['created_by' => $admin->id]);

        foreach ([
            route('admin.events.create'),
            route('admin.events.edit', $event),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('Cartaz vertical (padrão de divulgação / Instagram)')
                ->assertSee('1080 &times; 1350 px', false)
                ->assertSee('1080 &times; 1080 px', false)
                ->assertSee('Banner horizontal (opcional)')
                ->assertSee('1200 &times; 675 px', false);
        }
    }

    public function test_banner_forms_and_internal_link_options_endpoint_work_for_admin_only(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $correspondente = User::factory()->correspondente()->create();

        $banner = Banner::factory()->create();

        $publishedNews = Post::factory()->published()->create([
            'title' => 'Culto Especial de Aniversário',
            'slug' => 'culto-especial-aniversario',
            'created_by' => $admin->id,
        ]);

        $draftNews = Post::factory()->create([
            'title' => 'Culto Especial Rascunho Privado',
            'status' => PostStatus::Draft,
            'created_by' => $admin->id,
        ]);

        $publishedEvent = Event::factory()->upcoming()->create([
            'title' => 'Congresso Especial da Juventude',
            'slug' => 'congresso-especial-juventude',
            'created_by' => $admin->id,
        ]);

        $publishedPage = Page::factory()->create([
            'title' => 'História Especial da Igreja',
            'slug' => 'historia-especial-igreja',
            'is_published' => true,
            'updated_by' => $admin->id,
        ]);

        $activeCongregation = Congregation::factory()->create([
            'name' => 'Congregação Especial Central',
            'slug' => 'congregacao-especial-central',
            'is_active' => true,
        ]);

        // Formulários de Banner exibem seletor de conteúdo interno
        foreach ([
            route('admin.banners.create'),
            route('admin.banners.edit', $banner),
        ] as $formUrl) {
            $this->actingAs($admin)
                ->get($formUrl)
                ->assertOk()
                ->assertSee('Ou escolher conteúdo do site')
                ->assertSee(route('admin.banners.link-options', [], false), false);
        }

        // Endpoint bloqueado para Editor e Correspondente
        $this->actingAs($editor)->getJson(route('admin.banners.link-options'))->assertForbidden();
        $this->actingAs($correspondente)->getJson(route('admin.banners.link-options'))->assertForbidden();

        // Busca vazia inclui atalhos fixos do portal
        $this->actingAs($admin)
            ->getJson(route('admin.banners.link-options'))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'shortcut',
                'label' => 'Atalho',
                'title' => 'Início',
                'url' => route('portal.home'),
            ])
            ->assertJsonFragment([
                'type' => 'shortcut',
                'title' => 'TV AD',
                'url' => route('portal.videos.index'),
            ]);

        // Busca filtrada retorna apenas conteúdos publicados/ativos correspondentes
        $searchResponse = $this->actingAs($admin)
            ->getJson(route('admin.banners.link-options', ['q' => 'Especial']))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'news',
                'label' => 'Notícia',
                'title' => $publishedNews->title,
                'url' => route('portal.news.show', $publishedNews->slug),
            ])
            ->assertJsonFragment([
                'type' => 'event',
                'label' => 'Evento',
                'title' => $publishedEvent->title,
                'url' => route('portal.events.show', $publishedEvent->slug),
            ])
            ->assertJsonFragment([
                'type' => 'page',
                'label' => 'Página',
                'title' => $publishedPage->title,
                'url' => route('portal.pages.show', $publishedPage->slug),
            ])
            ->assertJsonFragment([
                'type' => 'congregation',
                'label' => 'Congregação',
                'title' => $activeCongregation->name,
                'url' => route('portal.congregations.show', $activeCongregation->slug),
            ]);

        $this->assertStringNotContainsString($draftNews->title, $searchResponse->getContent());
    }

    public function test_rich_editor_component_renders_across_pages_events_congregations_and_posts(): void
    {
        $admin = User::factory()->admin()->create();
        $page = Page::factory()->create(['updated_by' => $admin->id]);
        $event = Event::factory()->create(['created_by' => $admin->id]);
        $congregation = Congregation::factory()->create();
        $post = Post::factory()->create(['created_by' => $admin->id]);

        foreach ([
            route('admin.pages.create') => 'content',
            route('admin.pages.edit', $page) => 'content',
            route('admin.events.create') => 'description',
            route('admin.events.edit', $event) => 'description',
            route('admin.congregations.create') => 'description',
            route('admin.congregations.edit', $congregation) => 'description',
            route('admin.posts.create') => 'content',
            route('admin.posts.edit', $post) => 'content',
        ] as $url => $fieldName) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('data-rich-editor', false)
                ->assertSee('data-rich-editor-field="'.$fieldName.'"', false)
                ->assertSee('Colar Markdown / Texto')
                ->assertSee('Modo HTML (avançado)')
                ->assertSee('Desfazer')
                ->assertSee('Refazer');
        }
    }

    public function test_pages_sanitize_xss_and_preserve_rich_html_and_markdown_on_save_and_portal_render(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. HTML rico com tentativa de XSS
        $richHtml = '<h2>História da Igreja</h2>'
            .'<h3>Primeiros Passos</h3>'
            .'<p>Fundada com <strong>propósito missionário</strong> e <em>devoção</em>. Saiba mais em <a href="https://adteotoniovilela.com.br">nosso portal</a>.</p>'
            .'<blockquote><p>Até aqui nos ajudou o Senhor.</p></blockquote>'
            .'<ul><li>Cultos de ensino</li><li>Evangelismo</li></ul>'
            .'<script>alert("xss-page")</script>'
            .'<img src="https://example.com/foto.jpg" onerror="alert(1)">'
            .'<a href="javascript:alert(2)" onclick="alert(3)">Malicioso</a>';

        $this->actingAs($admin)
            ->post(route('admin.pages.store'), [
                'title' => 'Nossa História Institucional',
                'subtitle' => 'Trajetória da igreja no município',
                'content' => $richHtml,
                'menu_group' => 'institutional_dropdown',
                'display_order' => 1,
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page = Page::query()->where('title', 'Nossa História Institucional')->firstOrFail();

        $this->assertStringContainsString('<h2>História da Igreja</h2>', $page->content);
        $this->assertStringContainsString('<h3>Primeiros Passos</h3>', $page->content);
        $this->assertStringContainsString('<strong>propósito missionário</strong>', $page->content);
        $this->assertStringContainsString('<em>devoção</em>', $page->content);
        $this->assertStringContainsString('<blockquote>', $page->content);
        $this->assertStringContainsString('<ul><li>Cultos de ensino</li><li>Evangelismo</li></ul>', $page->content);
        $this->assertStringContainsString('rel="noopener noreferrer"', $page->content);
        $this->assertStringNotContainsString('<script>', $page->content);
        $this->assertStringNotContainsString('onerror', $page->content);
        $this->assertStringNotContainsString('onclick', $page->content);
        $this->assertStringNotContainsString('javascript:', $page->content);

        $this->get(route('portal.pages.show', $page->slug))
            ->assertOk()
            ->assertSee('prose-editorial', false)
            ->assertSee('<h2>História da Igreja</h2>', false)
            ->assertSee('<strong>propósito missionário</strong>', false)
            ->assertSee('<blockquote>', false)
            ->assertSee('Até aqui nos ajudou o Senhor.')
            ->assertDontSee('<script>', false)
            ->assertDontSee('onerror', false);

        // 2. Markdown puro ao atualizar página
        $markdown = <<<'MD'
## Declaração de Fé

Cremos na **Bíblia Sagrada** como única regra de *fé e prática*.

> Lâmpada para os meus pés é a tua palavra.

- Unidade da igreja
- Serviço cristão
MD;

        $this->actingAs($admin)
            ->put(route('admin.pages.update', $page), [
                'title' => $page->title,
                'subtitle' => $page->subtitle,
                'content' => $markdown,
                'menu_group' => 'institutional_dropdown',
                'display_order' => 1,
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page->refresh();

        $this->assertStringContainsString('<h2>Declaração de Fé</h2>', $page->content);
        $this->assertStringContainsString('<strong>Bíblia Sagrada</strong>', $page->content);
        $this->assertStringContainsString('<em>fé e prática</em>', $page->content);
        $this->assertStringContainsString('<blockquote>', $page->content);
        $this->assertStringContainsString('<li>Unidade da igreja</li>', $page->content);

        // 3. Conteúdo legado salvo em Markdown puro renderiza com segurança via renderedContent()
        $legacyPage = Page::factory()->create([
            'title' => 'Página Legada em Markdown',
            'slug' => 'pagina-legada-em-markdown',
            'content' => "## Diretoria Atual\n\nTexto com **destaque legado**.\n\n> Citação bíblica legada.",
            'is_published' => true,
            'updated_by' => $admin->id,
        ]);

        $this->get(route('portal.pages.show', $legacyPage->slug))
            ->assertOk()
            ->assertSee('<h2>Diretoria Atual</h2>', false)
            ->assertSee('<strong>destaque legado</strong>', false)
            ->assertSee('<blockquote>', false)
            ->assertDontSee('## Diretoria Atual');
    }

    public function test_events_and_congregations_sanitize_xss_and_preserve_rich_formatting_and_markdown(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();

        // 1. Evento com HTML rico + XSS
        $eventHtml = '<h2>Programação do Congresso</h2>'
            .'<p>Participação especial de <strong>toda a juventude</strong>.</p>'
            .'<blockquote><p>Lembra-te do teu Criador nos dias da tua mocidade.</p></blockquote>'
            .'<ol><li>Abertura às 19h</li><li>Palavra principal</li></ol>'
            .'<script>alert("xss-event")</script>'
            .'<a href="javascript:alert(1)" onclick="alert(2)">Link malicioso</a>';

        $this->actingAs($editor)
            ->post(route('admin.events.store'), [
                'title' => 'Congresso de Jovens Formatado',
                'excerpt' => 'Três noites de adoração e Palavra.',
                'description' => $eventHtml,
                'starts_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
                'location_name' => 'Templo Sede',
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.events.index'));

        $event = Event::query()->where('title', 'Congresso de Jovens Formatado')->firstOrFail();

        $this->assertStringContainsString('<h2>Programação do Congresso</h2>', (string) $event->description);
        $this->assertStringContainsString('<strong>toda a juventude</strong>', (string) $event->description);
        $this->assertStringContainsString('<blockquote>', (string) $event->description);
        $this->assertStringContainsString('<ol><li>Abertura às 19h</li><li>Palavra principal</li></ol>', (string) $event->description);
        $this->assertStringNotContainsString('<script>', (string) $event->description);
        $this->assertStringNotContainsString('javascript:', (string) $event->description);
        $this->assertStringNotContainsString('onclick', (string) $event->description);

        $this->get(route('portal.events.show', $event->slug))
            ->assertOk()
            ->assertSee('prose-editorial', false)
            ->assertSee('<h2>Programação do Congresso</h2>', false)
            ->assertSee('<strong>toda a juventude</strong>', false)
            ->assertSee('<blockquote>', false)
            ->assertDontSee('<script>', false);

        // 2. Evento atualizado com Markdown puro
        $this->actingAs($editor)
            ->put(route('admin.events.update', $event), [
                'title' => $event->title,
                'excerpt' => $event->excerpt,
                'description' => "## Avisos Importantes\n\nTraga **sua Bíblia**.\n\n> Entrada franca para toda a família.",
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'location_name' => 'Templo Sede',
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.events.index'));

        $event->refresh();

        $this->assertStringContainsString('<h2>Avisos Importantes</h2>', (string) $event->description);
        $this->assertStringContainsString('<strong>sua Bíblia</strong>', (string) $event->description);
        $this->assertStringContainsString('<blockquote>', (string) $event->description);

        // 3. Congregação com descrição em Markdown + tentativa de XSS sanitizada e renderizada com prose-editorial
        $this->actingAs($admin)
            ->post(route('admin.congregations.store'), [
                'name' => 'Congregação Jardim das Oliveiras',
                'neighborhood' => 'Jardim das Oliveiras',
                'address' => 'Rua Principal, 120',
                'description' => '<h2>Sobre a Congregação</h2><p>Atuação em <strong>evangelismo local</strong>.</p><script>alert(1)</script>',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.congregations.index'));

        $congregation = Congregation::query()->where('name', 'Congregação Jardim das Oliveiras')->firstOrFail();

        $this->assertStringContainsString('<h2>Sobre a Congregação</h2>', (string) $congregation->description);
        $this->assertStringContainsString('<strong>evangelismo local</strong>', (string) $congregation->description);
        $this->assertStringNotContainsString('<script>', (string) $congregation->description);

        $this->get(route('portal.congregations.show', $congregation->slug))
            ->assertOk()
            ->assertSee('prose-editorial', false)
            ->assertSee('<h2>Sobre a Congregação</h2>', false)
            ->assertSee('<strong>evangelismo local</strong>', false)
            ->assertDontSee('<script>', false);
    }
}
