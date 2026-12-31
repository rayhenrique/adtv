<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BannerPosition;
use App\Enums\PageMenuGroup;
use App\Enums\PostType;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CongregationSeeder;
use Database\Seeders\InitialPagesSeeder;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupabasePortalMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_supabase_content_migration_imports_all_entities_cleanly_and_is_idempotent(): void
    {
        Storage::fake('public');

        User::factory()->admin()->create();
        $this->seed([
            CongregationSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            InitialPagesSeeder::class,
        ]);

        $widePng = $this->makePng(320, 100);
        $squarePng = $this->makePng(120, 120);

        Http::fake([
            'https://legacy.example/banner-hero.png' => Http::response($widePng, 200, ['Content-Type' => 'image/png']),
            'https://legacy.example/*' => Http::response($squarePng, 200, ['Content-Type' => 'image/png']),
        ]);

        $bundlePath = storage_path('framework/testing/supabase-full-test.json');
        if (! is_dir(dirname($bundlePath))) {
            mkdir(dirname($bundlePath), 0777, true);
        }

        file_put_contents($bundlePath, json_encode([
            'congregacoes' => [
                [
                    'nome' => 'IEADTV - SEDE',
                    'slug' => 'iead-teotonio-vilela-sede',
                    'dirigente' => 'Pr. José Alberto Olímpio',
                    'endereco' => 'Av. Maria Jeane Moreira Sampaio nº 1.169',
                    'historico' => '',
                    'imagem_url' => 'https://legacy.example/sede.png',
                ],
                [
                    'nome' => 'IEAD BAIRRO JOSÉ QUINCAS',
                    'slug' => 'iead-bairro-jose-quincas',
                    'dirigente' => 'Pb. Ray Henrique',
                    'endereco' => 'Rua Maria Anália de Oliveira N°153',
                    'historico' => '<p>História da congregação.</p>',
                    'imagem_url' => 'https://legacy.example/jq.png',
                ],
            ],
            'institucional_pages' => [
                [
                    'title' => 'AD Alagoas',
                    'slug' => 'ad-alagoas',
                    'content' => '<p>História em Alagoas.</p><script>alert(1)</script>',
                ],
                [
                    'title' => 'Centenário',
                    'slug' => 'centenario',
                    'content' => '',
                ],
            ],
            'paginas_estaticas' => [
                [
                    'titulo' => 'Política de Privacidade (LGPD)',
                    'slug' => 'lgpd',
                    'conteudo' => '<p>LGPD atualizada.</p>',
                ],
                [
                    'titulo' => 'Home - Templo Sede (Endereço)',
                    'slug' => 'home-templo-endereco',
                    'conteudo' => '<p>Igreja Evangélica Assembleia de Deus - Templo Sede</p><p>Av. Maria Jeanne Moreira Sampaio, nº 1.169, Centro</p>',
                ],
                [
                    'titulo' => 'Home - Horários de Cultos',
                    'slug' => 'home-templo-horarios',
                    'conteudo' => '<p>Aos Domingos 09h - Escola Dominical</p><p>As Quinta-feiras 19h - Culto de Doutrina</p>',
                ],
            ],
            'site_settings' => [
                ['key' => 'social_instagram', 'value' => 'https://www.instagram.com/adteotoniovilela.ieadtv/'],
                ['key' => 'social_whatsapp', 'value' => '#'],
            ],
            'eventos' => [
                [
                    'titulo' => 'FESTIVIDADE UNIFICADA',
                    'local' => 'CONGREGAÇÃO DO JOSÉ QUINCAS',
                    'data_inicio' => '2026-05-22T21:00:00+00:00',
                    'data_fim' => '2026-05-25T00:00:00+00:00',
                ],
                [
                    'titulo' => 'FESTIVIDADE UNIFICADA',
                    'local' => 'TEMPLO SEDE',
                    'data_inicio' => '2026-05-29T21:00:00+00:00',
                    'data_fim' => '2026-06-01T00:00:00+00:00',
                ],
            ],
            'banners' => [
                [
                    'titulo' => 'Convenção Estadual 2026',
                    'imagem_url' => 'https://legacy.example/banner-hero.png',
                    'link_destino' => 'https://adteotoniovilela.com.br/noticias/convencao-2026',
                    'ativo' => true,
                    'ordem' => 1,
                ],
            ],
            'noticias' => [
                [
                    'id' => 'uuid-sede',
                    'title' => 'Culto no Templo Sede',
                    'slug' => 'culto-no-templo-sede',
                    'content' => '<p>Texto sede.</p>',
                    'cover_image' => 'https://legacy.example/c1.png',
                    'category_name' => 'IEADTV - SEDE',
                    'category_slug' => 'ieadtv-sede',
                    'is_published' => true,
                    'is_featured' => true,
                    'published_at' => '2026-06-01T19:00:00+00:00',
                    'gallery' => ['https://legacy.example/g1.png'],
                    'external_gallery_url' => 'https://drive.google.com/drive/folders/test123',
                ],
                [
                    'id' => 'uuid-cong',
                    'title' => 'Culto no José Quincas',
                    'slug' => 'culto-no-jose-quincas',
                    'content' => '<p>Texto congregação.</p>',
                    'cover_image' => 'https://legacy.example/c2.png',
                    'category_name' => 'IEAD BAIRRO JOSÉ QUINCAS',
                    'category_slug' => 'iead-bairro-jose-quincas',
                    'is_published' => true,
                    'published_at' => '2026-06-02T19:00:00+00:00',
                ],
                [
                    'id' => 'uuid-missao',
                    'title' => 'Cruzada Missionária',
                    'slug' => 'cruzada-missionaria',
                    'content' => '<p>Texto missões.</p>',
                    'cover_image' => 'https://legacy.example/c3.png',
                    'category_name' => 'MISSÃO',
                    'category_slug' => 'missao',
                    'is_published' => true,
                    'published_at' => '2026-06-03T19:00:00+00:00',
                ],
                [
                    'id' => 'uuid-fest',
                    'title' => 'Festividade Anual',
                    'slug' => 'festividade-anual',
                    'content' => '<p>Texto festividade.</p>',
                    'cover_image' => 'https://legacy.example/c4.png',
                    'category_name' => 'FESTIVIDADE',
                    'category_slug' => 'festividade',
                    'is_published' => true,
                    'published_at' => '2026-06-04T19:00:00+00:00',
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        // Dry run must not change DB
        $this->artisan('app:import-supabase-content', ['file' => $bundlePath, '--dry-run' => true])->assertSuccessful();
        $this->assertDatabaseCount('congregations', 1);
        $this->assertDatabaseCount('posts', 0);

        // First real run
        $this->artisan('app:import-supabase-content', ['file' => $bundlePath])->assertSuccessful();

        // Congregations merged without duplicating Templo Sede
        $this->assertDatabaseCount('congregations', 2);
        $sede = Congregation::query()->where('slug', 'templo-sede')->firstOrFail();
        $this->assertSame('Pr. José Alberto Olímpio', $sede->pastor_name);
        $this->assertNotNull($sede->photo_path);
        Storage::disk('public')->assertExists($sede->photo_path);

        $jq = Congregation::query()->where('slug', 'iead-bairro-jose-quincas')->firstOrFail();
        $this->assertSame('IEAD Bairro José Quincas', $jq->name);
        $this->assertSame('Bairro José Quincas', $jq->neighborhood);
        $this->assertSame('História da congregação.', $jq->description);

        // Settings updated cleanly without broken "#"
        $this->assertSame(
            'https://www.instagram.com/adteotoniovilela.ieadtv/',
            SiteSetting::query()->where('key', 'social_instagram')->value('value'),
        );
        $this->assertSame('', SiteSetting::query()->where('key', 'social_whatsapp')->value('value'));
        $this->assertStringContainsString(
            'Aos Domingos 09h - Escola Dominical',
            (string) SiteSetting::query()->where('key', 'headquarters_service_schedule')->value('value'),
        );

        // Pages sanitized and empty centenario kept unpublished
        $adAlagoas = Page::query()->where('slug', 'ad-alagoas')->firstOrFail();
        $this->assertSame(PageMenuGroup::InstitutionalDropdown, $adAlagoas->menu_group);
        $this->assertStringNotContainsString('<script>', $adAlagoas->content);
        $this->assertTrue($adAlagoas->is_published);

        $centenario = Page::query()->where('slug', 'centenario')->firstOrFail();
        $this->assertFalse($centenario->is_published);

        $lgpd = Page::query()->where('slug', 'lgpd')->firstOrFail();
        $this->assertSame(PageMenuGroup::Footer, $lgpd->menu_group);
        $this->assertStringContainsString('LGPD atualizada.', $lgpd->content);

        // Events deduplicated with distinct slugs & congregation link
        $this->assertDatabaseCount('events', 2);
        $this->assertSame($jq->getKey(), Event::query()->where('location_name', 'CONGREGAÇÃO DO JOSÉ QUINCAS')->value('congregation_id'));

        // Banner detected as Hero and internal link normalized
        $banner = Banner::query()->where('title', 'Convenção Estadual 2026')->firstOrFail();
        $this->assertSame(BannerPosition::Hero, $banner->position);
        $this->assertSame('/noticias/convencao-2026', $banner->link_url);
        $this->assertFalse($banner->open_in_new_tab);
        Storage::disk('public')->assertExists($banner->image_path);

        // Posts classified cleanly: no congregation categories created!
        $this->assertFalse(Category::query()->where('slug', 'iead-bairro-jose-quincas')->exists());
        $this->assertFalse(Category::query()->where('slug', 'ieadtv-sede')->exists());
        $this->assertTrue(Category::query()->where('slug', 'festividades')->exists());

        $sedePost = Post::query()->where('slug', 'culto-no-templo-sede')->firstOrFail();
        $this->assertSame($sede->getKey(), $sedePost->congregation_id);
        $this->assertSame('sede', $sedePost->category?->slug);
        $this->assertStringContainsString('https://drive.google.com/drive/folders/test123', $sedePost->content);
        $this->assertCount(1, $sedePost->images);

        $congPost = Post::query()->where('slug', 'culto-no-jose-quincas')->firstOrFail();
        $this->assertSame($jq->getKey(), $congPost->congregation_id);
        $this->assertSame('congregacoes', $congPost->category?->slug);

        $missionPost = Post::query()->where('slug', 'cruzada-missionaria')->firstOrFail();
        $this->assertSame(PostType::Mission, $missionPost->type);
        $this->assertSame('missoes', $missionPost->category?->slug);

        $festPost = Post::query()->where('slug', 'festividade-anual')->firstOrFail();
        $this->assertSame('festividades', $festPost->category?->slug);

        // Second run must remain 100% idempotent
        $this->artisan('app:import-supabase-content', ['file' => $bundlePath])->assertSuccessful();
        $this->assertDatabaseCount('congregations', 2);
        $this->assertDatabaseCount('events', 2);
        $this->assertDatabaseCount('banners', 1);
        $this->assertDatabaseCount('posts', 4);

        @unlink($bundlePath);
    }

    private function makePng(int $width, int $height): string
    {
        $gd = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($gd);
        $binary = (string) ob_get_clean();
        imagedestroy($gd);

        return $binary;
    }
}
