<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DailyVisit;
use App\Models\Post;
use App\Models\User;
use App\Services\HomeDataService;
use App\Support\PortalCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PortalVisitsMissionsAndBannersTest extends TestCase
{
    use RefreshDatabase;

    public function test_visit_counter_records_deduplicates_and_ignores_admin_bots_and_ajax(): void
    {
        $admin = User::factory()->admin()->create();
        $news = Post::factory()->published()->create([
            'title' => 'Culto Especial de Missões na Sede',
            'slug' => 'culto-especial-sede',
            'created_by' => $admin->id,
        ]);

        // 1. Primeira visita humana na Home registra 1 hit
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0')
            ->get('/')
            ->assertOk();

        $this->assertDatabaseHas('daily_visits', [
            'visit_date' => now()->toDateString(),
            'path' => '/',
            'hits' => 1,
        ]);

        // 2. Recarregamento repetido (F5) do mesmo visitante na janela de 30 minutos não duplica
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0')
            ->get('/')
            ->assertOk();

        $this->assertSame(1, (int) DailyVisit::query()->where('path', '/')->value('hits'));

        // 3. Visitante distinto (outro IP / navegador) incrementa a contagem
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1')
            ->get('/')
            ->assertOk();

        $this->assertSame(2, (int) DailyVisit::query()->where('path', '/')->value('hits'));

        // 4. Bots/crawlers comuns são ignorados
        foreach ([
            'Googlebot/2.1 (+http://www.google.com/bot.html)',
            'curl/8.5.0',
            'Wget/1.21.4',
            'Mozilla/5.0 HeadlessChrome/130.0.0.0',
            'AhrefsBot/7.0',
        ] as $botAgent) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.random_int(1, 250)])
                ->withHeader('User-Agent', $botAgent)
                ->get('/')
                ->assertOk();
        }

        $this->assertSame(2, (int) DailyVisit::query()->where('path', '/')->value('hits'));

        // 5. Requisições AJAX/JSON e rotas /admin* são ignoradas
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
            ->get('/', [
                'User-Agent' => 'Mozilla/5.0 Chrome/130.0.0.0',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'), [
                'User-Agent' => 'Mozilla/5.0 Chrome/130.0.0.0',
            ])
            ->assertOk();

        $this->assertSame(2, (int) DailyVisit::query()->where('path', '/')->value('hits'));
        $this->assertDatabaseMissing('daily_visits', ['path' => '/admin']);

        // 6. Abertura de publicação incrementa daily_visits e views_count de forma deduplicada
        $this->get(route('portal.news.show', $news->slug), [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0',
        ])->assertOk();

        $this->get(route('portal.news.show', $news->slug), [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0',
        ])->assertOk();

        $this->assertSame(1, $news->fresh()->views_count);
        $this->assertDatabaseHas('daily_visits', [
            'visit_date' => now()->toDateString(),
            'path' => '/noticias/culto-especial-sede',
            'hits' => 1,
        ]);

        // 7. Dashboard do Admin exibe cards de Visitas do Portal e páginas mais acessadas
        DailyVisit::query()->create([
            'visit_date' => now()->subDays(5)->toDateString(),
            'path' => '/missoes',
            'hits' => 10,
        ]);
        DailyVisit::query()->create([
            'visit_date' => now()->subDays(20)->toDateString(),
            'path' => '/eventos',
            'hits' => 25,
        ]);
        DailyVisit::query()->create([
            'visit_date' => now()->subDays(45)->toDateString(),
            'path' => '/congregacoes',
            'hits' => 100,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Visitas do Portal')
            ->assertSee('Hoje')
            ->assertSee('Últimos 7 dias')
            ->assertSee('Últimos 30 dias')
            ->assertSee('Total acumulado')
            ->assertSee('Páginas e publicações mais acessadas')
            ->assertSee('Culto Especial de Missões na Sede')
            ->assertSee('Página Inicial');
    }

    public function test_missions_category_redirects_permanently_and_missions_page_unifies_without_duplicates(): void
    {
        $admin = User::factory()->admin()->create();
        $missionsCategory = Category::factory()->create([
            'name' => 'Missões',
            'slug' => 'missoes',
            'show_in_menu' => true,
            'is_active' => true,
        ]);
        $otherCategory = Category::factory()->create([
            'name' => 'Sede',
            'slug' => 'sede',
            'show_in_menu' => true,
            'is_active' => true,
        ]);

        // Post tipo Mission + categoria missoes (não deve aparecer duplicado!)
        $missionBoth = Post::factory()->published()->mission()->create([
            'title' => 'Relatório Missionário Completo',
            'slug' => 'relatorio-missionario-completo',
            'category_id' => $missionsCategory->id,
            'created_by' => $admin->id,
            'published_at' => now()->subHour(),
        ]);

        // Post tipo News vinculado à categoria missoes (deve aparecer em /missoes e na Home!)
        $newsInMissionsCategory = Post::factory()->published()->create([
            'type' => PostType::News,
            'title' => 'Culto Missionário na Congregação Central',
            'slug' => 'culto-missionario-congregacao-central',
            'category_id' => $missionsCategory->id,
            'created_by' => $admin->id,
            'published_at' => now()->subMinutes(30),
        ]);

        // Post tipo Mission sem categoria (deve aparecer em /missoes)
        $missionWithoutCategory = Post::factory()->published()->mission()->create([
            'title' => 'Carta do Campo Missionário',
            'slug' => 'carta-campo-missionario',
            'category_id' => null,
            'created_by' => $admin->id,
            'published_at' => now()->subHours(2),
        ]);

        // Notícia comum de outra categoria (NÃO deve aparecer em /missoes)
        $regularNews = Post::factory()->published()->create([
            'type' => PostType::News,
            'title' => 'Reunião Administrativa da Sede',
            'slug' => 'reuniao-administrativa-sede',
            'category_id' => $otherCategory->id,
            'created_by' => $admin->id,
        ]);

        // 1. /noticias/categoria/missoes redireciona 301 para /missoes
        $this->get('/noticias/categoria/missoes')
            ->assertStatus(301)
            ->assertRedirect(route('portal.missions.index'));

        // 2. /missoes lista os 3 itens unificados e sem duplicatas
        $missionsResponse = $this->get(route('portal.missions.index'))
            ->assertOk()
            ->assertSee($missionBoth->title)
            ->assertSee($newsInMissionsCategory->title)
            ->assertSee($missionWithoutCategory->title)
            ->assertDontSee($regularNews->title);

        $html = $missionsResponse->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, substr_count($html, 'href="'.route('portal.missions.show', $missionBoth->slug).'"') / 2);

        // 3. Ambos os posts (Mission e News da categoria missoes) abrem corretamente em /missoes/{slug}
        $this->get(route('portal.missions.show', $newsInMissionsCategory->slug))
            ->assertOk()
            ->assertSee($newsInMissionsCategory->title)
            ->assertDontSee('/noticias/categoria/missoes');

        // 4. Breadcrumb em /noticias/{slug} com categoria missoes aponta para /missoes
        $this->get(route('portal.news.show', $newsInMissionsCategory->slug))
            ->assertOk()
            ->assertSee(route('portal.missions.index'), false)
            ->assertDontSee('/noticias/categoria/missoes');

        // 5. Home exibe seção de Missões unificada (incluindo News na categoria missoes) e menu aponta para /missoes
        PortalCache::forgetAll();
        $homeResponse = $this->get('/')
            ->assertOk()
            ->assertSee($newsInMissionsCategory->title)
            ->assertSee($missionBoth->title)
            ->assertDontSee('/noticias/categoria/missoes');

        // 6. Sitemap contém /missoes e não contém /noticias/categoria/missoes
        $this->get(route('portal.sitemap'))
            ->assertOk()
            ->assertSee(route('portal.missions.index'), false)
            ->assertDontSee('/noticias/categoria/missoes');

        // 7. Busca de links de banners oferece atalho Missões apontando para /missoes
        $this->actingAs($admin)
            ->getJson(route('admin.banners.link-options', ['q' => 'missoes']))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'shortcut',
                'title' => 'Missões',
                'url' => route('portal.missions.index'),
            ]);

        unset($homeResponse);
    }

    public function test_banner_link_options_returns_recent_items_without_query_and_handles_search(): void
    {
        $admin = User::factory()->admin()->create();
        $publishedPost = Post::factory()->published()->create([
            'title' => 'Congresso de Jovens em Teotônio Vilela',
            'slug' => 'congresso-jovens-teotonio-vilela',
            'created_by' => $admin->id,
        ]);

        // Sem termo de busca: já retorna atalhos fixos e publicações recentes
        $this->actingAs($admin)
            ->getJson(route('admin.banners.link-options'))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'shortcut',
                'title' => 'Missões',
                'url' => route('portal.missions.index'),
            ])
            ->assertJsonFragment([
                'type' => 'news',
                'title' => $publishedPost->title,
                'url' => route('portal.news.show', $publishedPost->slug),
            ]);

        // Com termo de busca: filtra corretamente
        $this->actingAs($admin)
            ->getJson(route('admin.banners.link-options', ['q' => 'Jovens']))
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'news',
                'title' => $publishedPost->title,
            ]);

        // Formulário usa caminho relativo, credentials same-origin e tratamento real de erro
        $this->actingAs($admin)
            ->get(route('admin.banners.create'))
            ->assertOk()
            ->assertSee('data-endpoint="/admin/banners/link-options"', false)
            ->assertSee("credentials: 'same-origin'", false)
            ->assertSee('Tentar novamente');
    }

    public function test_banners_index_lists_hero_posts_and_allows_admin_to_remove_from_hero(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->editor()->create();
        $correspondente = User::factory()->correspondente()->create();

        $heroPost = Post::factory()->published()->hero()->create([
            'title' => 'Notícia Destaque Principal no Topo',
            'slug' => 'noticia-destaque-principal-topo',
            'created_by' => $admin->id,
        ]);

        $nonHeroPost = Post::factory()->published()->create([
            'title' => 'Notícia Comum Sem Destaque Hero',
            'is_hero' => false,
            'created_by' => $admin->id,
        ]);

        $draftHeroPost = Post::factory()->create([
            'title' => 'Rascunho Marcado Como Hero',
            'status' => PostStatus::Draft,
            'is_hero' => true,
            'created_by' => $admin->id,
        ]);

        // 1. Listagem de /admin/banners exibe seção de Publicações em Destaque no Hero Slider
        $this->actingAs($admin)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('Publicações em Destaque no Hero Slider')
            ->assertSee($heroPost->title)
            ->assertSee(route('admin.posts.edit', $heroPost), false)
            ->assertSee(route('admin.banners.hero-posts.remove', $heroPost), false)
            ->assertDontSee($nonHeroPost->title)
            ->assertDontSee($draftHeroPost->title);

        // 2. Editor e Correspondente não podem remover do Hero via módulo de Banners
        $this->actingAs($editor)
            ->patch(route('admin.banners.hero-posts.remove', $heroPost))
            ->assertForbidden();

        $this->actingAs($correspondente)
            ->patch(route('admin.banners.hero-posts.remove', $heroPost))
            ->assertForbidden();

        $this->assertTrue($heroPost->fresh()->is_hero);

        // 3. Popula cache da Home antes de remover
        app(HomeDataService::class)->getHomeData();
        $this->assertTrue(Cache::has(PortalCache::HOME_DATA));

        // 4. Admin remove publicação do Hero via PATCH
        $this->actingAs($admin)
            ->patch(route('admin.banners.hero-posts.remove', $heroPost))
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHas('status');

        $this->assertFalse($heroPost->fresh()->is_hero);
        $this->assertSame(PostStatus::Published, $heroPost->fresh()->status);
        $this->assertFalse(Cache::has(PortalCache::HOME_DATA));
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'post.removed_from_hero')
                ->where('auditable_id', $heroPost->getKey())
                ->exists()
        );

        // 5. Publicação deixa de aparecer na seção Hero de /admin/banners
        $this->actingAs($admin)
            ->get(route('admin.banners.index'))
            ->assertOk()
            ->assertDontSee($heroPost->title);
    }
}
