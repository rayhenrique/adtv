<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BannerPosition;
use App\Enums\DonationAccountType;
use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Congregation;
use App\Models\DonationAccount;
use App\Models\Event;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Video;
use App\Support\PortalCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class DemoContentSeeder extends Seeder
{
    private ImageManager $imageManager;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoContentSeeder está bloqueado em ambiente de produção.');

            return;
        }

        $this->imageManager = new ImageManager(new Driver);

        $this->call([
            CongregationSeeder::class,
            AdminUserSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            InitialPagesSeeder::class,
        ]);

        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        // 1. 5 Congregações em Teotônio Vilela
        $congregations = $this->seedCongregations();

        // Correspondente & Editor de demonstração (para testar Fila de Revisão)
        $correspondente = User::query()->updateOrCreate(
            ['email' => 'correspondente@adteotoniovilela.com.br'],
            [
                'name' => 'Lucas Ferreira (Correspondente)',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => UserRole::Correspondente,
                'congregation_id' => $congregations['parque-do-futuro']->id,
                'phone' => '(82) 99911-2233',
                'is_active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'editor@adteotoniovilela.com.br'],
            [
                'name' => 'Mariana Costa (Editora)',
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
                'role' => UserRole::Editor,
                'congregation_id' => $congregations['templo-sede']->id,
                'phone' => '(82) 99944-5566',
                'is_active' => true,
            ],
        );

        // 2. Banners Hero (2) + Banner Lateral Campanha / Palavra do Pastor (1)
        $this->seedBanners();

        // 3. 8 Notícias publicadas + galerias + 2 pending_review + 1 rejected
        $this->seedNews($admin, $correspondente, $congregations);

        // 4. 3 Missões publicadas
        $this->seedMissions($admin);

        // 5. 4 Autores + 4 Artigos publicados
        $this->seedAuthorsAndArticles($admin);

        // 6. 4 Próximos Eventos futuros
        $this->seedEvents($admin, $congregations);

        // 7. 4 Vídeos TV AD (1 destaque)
        $this->seedVideos();

        // 8. 3 Contas de Contribuição (2 bancos + 1 PIX)
        $this->seedDonationAccounts();

        // 9. Preencher telefone e redes de demonstração nas configurações se vazios
        $this->seedDemoContactSettings();

        PortalCache::forgetAll();

        $this->command?->info('DemoContentSeeder executado com sucesso (imagens locais WebP geradas em storage/app/public/demo/).');
    }

    /**
     * @return array<string, Congregation>
     */
    private function seedCongregations(): array
    {
        $items = [
            [
                'slug' => 'templo-sede',
                'name' => 'Templo Sede — AD Teotônio Vilela',
                'neighborhood' => 'Centro',
                'address' => 'Av. Maria Jeanne Moreira Sampaio, nº 1.169, Centro — Teotônio Vilela/AL',
                'pastor_name' => 'Pr. Presidente da AD Teotônio Vilela',
                'phone' => '(82) 3543-1200',
                'service_schedule' => "Domingo — 09h00: Escola Bíblica Dominical (EBD)\nDomingo — 18h30: Culto da Família / Evangelístico\nTerça-feira — 19h00: Culto de Doutrina\nQuinta-feira — 19h00: Culto de Oração e Libertação\nSexta-feira — 19h00: Culto de Departamentos",
                'is_headquarters' => true,
                'display_order' => 1,
                'palette' => [[11, 59, 102], [7, 42, 74], [197, 150, 44]],
            ],
            [
                'slug' => 'congregacao-parque-do-futuro',
                'name' => 'Congregação Parque do Futuro',
                'neighborhood' => 'Parque do Futuro',
                'address' => 'Rua Projetada B, nº 240, Parque do Futuro — Teotônio Vilela/AL',
                'pastor_name' => 'Ev. Josué Santana',
                'phone' => '(82) 99812-3401',
                'service_schedule' => "Domingo — 09h00: Escola Bíblica Dominical\nDomingo — 18h30: Culto Evangelístico\nQuarta-feira — 19h00: Culto de Doutrina\nSexta-feira — 19h00: Culto de Oração",
                'is_headquarters' => false,
                'display_order' => 2,
                'palette' => [[19, 80, 135], [11, 59, 102], [197, 150, 44]],
            ],
            [
                'slug' => 'congregacao-benedito-de-lira',
                'name' => 'Congregação Conjunto Benedito de Lira',
                'neighborhood' => 'Benedito de Lira',
                'address' => 'Rua Principal, Quadra D, nº 88, Benedito de Lira — Teotônio Vilela/AL',
                'pastor_name' => 'Pb. Marcos Antônio',
                'phone' => '(82) 99812-3402',
                'service_schedule' => "Domingo — 18h30: Culto Evangelístico\nTerça-feira — 19h00: Círculo de Oração\nQuinta-feira — 19h00: Culto de Ensino",
                'is_headquarters' => false,
                'display_order' => 3,
                'palette' => [[15, 68, 118], [9, 46, 82], [197, 150, 44]],
            ],
            [
                'slug' => 'congregacao-inhumas',
                'name' => 'Congregação Povoado Inhumas',
                'neighborhood' => 'Inhumas',
                'address' => 'Praça Central do Povoado Inhumas, s/n — Teotônio Vilela/AL',
                'pastor_name' => 'Pb. Daniel Oliveira',
                'phone' => '(82) 99812-3403',
                'service_schedule' => "Domingo — 09h00: EBD\nDomingo — 18h30: Culto da Família\nQuarta-feira — 19h00: Culto de Oração",
                'is_headquarters' => false,
                'display_order' => 4,
                'palette' => [[24, 78, 128], [11, 59, 102], [197, 150, 44]],
            ],
            [
                'slug' => 'congregacao-sao-jorge',
                'name' => 'Congregação Bairro São Jorge',
                'neighborhood' => 'São Jorge',
                'address' => 'Rua São Jorge, nº 415, São Jorge — Teotônio Vilela/AL',
                'pastor_name' => 'Ev. Elias Nascimento',
                'phone' => '(82) 99812-3404',
                'service_schedule' => "Domingo — 18h30: Culto Evangelístico\nTerça-feira — 19h00: Culto de Doutrina\nSexta-feira — 19h00: Culto da Mocidade",
                'is_headquarters' => false,
                'display_order' => 5,
                'palette' => [[13, 54, 94], [7, 42, 74], [197, 150, 44]],
            ],
        ];

        $result = [];
        foreach ($items as $item) {
            $photoPath = $this->generateWebpImage(
                filename: "demo/congregation-{$item['slug']}.webp",
                width: 960,
                height: 600,
                fromRgb: $item['palette'][0],
                toRgb: $item['palette'][1],
                accentRgb: $item['palette'][2],
                label: strtoupper($item['neighborhood']),
            );

            $cong = Congregation::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'neighborhood' => $item['neighborhood'],
                    'address' => $item['address'],
                    'pastor_name' => $item['pastor_name'],
                    'phone' => $item['phone'],
                    'service_schedule' => $item['service_schedule'],
                    'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.urlencode($item['address']),
                    'photo_path' => $photoPath,
                    'description' => "Congregação da Assembleia de Deus localizada em {$item['neighborhood']}, servindo às famílias de Teotônio Vilela.",
                    'is_headquarters' => $item['is_headquarters'],
                    'is_active' => true,
                    'display_order' => $item['display_order'],
                ],
            );

            $key = $item['slug'] === 'templo-sede' ? 'templo-sede' : str_replace('congregacao-', '', $item['slug']);
            $result[$key] = $cong;
        }

        return $result;
    }

    private function seedBanners(): void
    {
        $hero1 = $this->generateWebpImage('demo/hero-congresso-geral.webp', 1600, 720, [11, 59, 102], [7, 36, 66], [197, 150, 44], 'CONGRESSO GERAL ADTV');
        $hero2 = $this->generateWebpImage('demo/hero-santa-ceia.webp', 1600, 720, [19, 80, 135], [10, 45, 82], [197, 150, 44], 'SANTA CEIA DO CAMPO');
        $sidebar = $this->generateWebpImage('demo/sidebar-palavra-pastor.webp', 800, 500, [14, 52, 92], [7, 32, 58], [197, 150, 44], 'PALAVRA DO PASTOR');

        Banner::query()->updateOrCreate(
            ['title' => 'Congresso Geral da AD Teotônio Vilela reúne congregações no Templo Sede'],
            [
                'position' => BannerPosition::Hero,
                'subtitle' => 'Três noites de louvor, ministração da Palavra e comunhão reunindo obreiros, jovens e famílias de todo o município.',
                'image_path' => $hero1,
                'link_url' => route('portal.events.index'),
                'button_label' => 'Ver programação',
                'open_in_new_tab' => false,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addMonths(3),
                'display_order' => 1,
                'is_active' => true,
            ],
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Santa Ceia Geral e Consagração de Obreiros do Campo Eclesiástico'],
            [
                'position' => BannerPosition::Hero,
                'subtitle' => 'Momento solene de gratidão e renovação espiritual com participação das congregações da zona urbana e rural.',
                'image_path' => $hero2,
                'link_url' => route('portal.news.index'),
                'button_label' => 'Ler notícias',
                'open_in_new_tab' => false,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addMonths(3),
                'display_order' => 2,
                'is_active' => true,
            ],
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Palavra do Pastor'],
            [
                'position' => BannerPosition::SidebarCampaign,
                'subtitle' => 'A disciplina da oração e da comunhão cristã no lar.',
                'image_path' => $sidebar,
                'link_url' => route('portal.articles.index'),
                'button_label' => 'Leia mais',
                'open_in_new_tab' => false,
                'starts_at' => now()->subDays(5),
                'ends_at' => now()->addMonths(3),
                'display_order' => 1,
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  array<string, Congregation>  $congregations
     */
    private function seedNews(User $admin, User $correspondente, array $congregations): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        $publishedNews = [
            [
                'slug' => 'demo-culto-acao-de-gracas-templo-sede',
                'title' => 'Culto de Ação de Graças marca encerramento do semestre no Templo Sede',
                'excerpt' => 'Centenas de irmãos participaram da celebração especial com louvor dos departamentos e mensagem bíblica edificante.',
                'category' => 'sede',
                'congregation' => $congregations['templo-sede']->id,
                'is_featured' => true,
                'is_hero' => true,
                'with_gallery' => true,
                'days_ago' => 1,
                'rgb' => [[11, 59, 102], [7, 42, 74]],
            ],
            [
                'slug' => 'demo-congresso-jovens-parque-do-futuro',
                'title' => 'Congresso de Jovens no Parque do Futuro registra dezenas de decisões para Cristo',
                'excerpt' => 'Mocidade local e caravanas das congregações celebraram dois dias de avivamento e estudo da Palavra.',
                'category' => 'jovens',
                'congregation' => $congregations['parque-do-futuro']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => true,
                'days_ago' => 2,
                'rgb' => [[22, 82, 136], [11, 52, 92]],
            ],
            [
                'slug' => 'demo-festividade-circulo-de-oracao-benedito-de-lira',
                'title' => 'Círculo de Oração celebra festividade anual no Conjunto Benedito de Lira',
                'excerpt' => 'Irmãs de todo o campo participaram da programação marcada por intercessão, testemunhos e comunhão.',
                'category' => 'circulo-de-oracao',
                'congregation' => $congregations['benedito-de-lira']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 3,
                'rgb' => [[30, 88, 145], [14, 54, 96]],
            ],
            [
                'slug' => 'demo-escola-biblica-obreiros-teotonio-vilela',
                'title' => 'Escola Bíblica de Obreiros capacita líderes e professores de EBD do município',
                'excerpt' => 'Ministrações doutrinárias reforçaram o preparo ministerial para atuação nas congregações urbanas e rurais.',
                'category' => 'sede',
                'congregation' => $congregations['templo-sede']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 4,
                'rgb' => [[15, 65, 112], [8, 39, 71]],
            ],
            [
                'slug' => 'demo-batismo-em-aguas-campo-teotonio-vilela',
                'title' => 'Batismo em águas oficializa ingresso de novos membros na AD Teotônio Vilela',
                'excerpt' => 'Em manhã festiva, candidatos de diversas congregações desceram às águas em testemunho público de fé.',
                'category' => 'congregacoes',
                'congregation' => $congregations['sao-jorge']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 6,
                'rgb' => [[20, 76, 128], [10, 44, 78]],
            ],
            [
                'slug' => 'demo-acao-social-povoado-inhumas',
                'title' => 'Ação social e evangelística atende famílias no Povoado Inhumas',
                'excerpt' => 'Voluntários realizaram distribuição de cestas básicas, atendimento comunitário e culto ao ar livre.',
                'category' => 'congregacoes',
                'congregation' => $congregations['inhumas']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 8,
                'rgb' => [[26, 84, 134], [12, 48, 86]],
            ],
            [
                'slug' => 'demo-participacao-convencao-estadual-ieadal',
                'title' => 'Caravana de Teotônio Vilela participa da Assembleia Geral da IEADAL em Maceió',
                'excerpt' => 'Obreiros e lideranças municipais representaram o campo na programação estadual da Convenção.',
                'category' => 'convencao',
                'congregation' => $congregations['templo-sede']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 11,
                'rgb' => [[11, 59, 102], [18, 70, 118]],
            ],
            [
                'slug' => 'demo-encontro-departamentos-infantis',
                'title' => 'Encontro de Departamentos Infantis mobiliza crianças e famílias no Templo Sede',
                'excerpt' => 'Programação dedicada ao ensino bíblico infantil reuniu corais e equipes pedagógicas de todo o campo.',
                'category' => 'geral',
                'congregation' => $congregations['templo-sede']->id,
                'is_featured' => false,
                'is_hero' => false,
                'with_gallery' => false,
                'days_ago' => 14,
                'rgb' => [[17, 72, 122], [9, 44, 78]],
            ],
        ];

        foreach ($publishedNews as $index => $item) {
            $coverPath = $this->generateWebpImage(
                filename: "demo/news-{$index}.webp",
                width: 1200,
                height: 750,
                fromRgb: $item['rgb'][0],
                toRgb: $item['rgb'][1],
                accentRgb: [197, 150, 44],
                label: 'NOTÍCIAS ADTV',
            );

            $post = Post::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'type' => PostType::News,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => '<p>'.$item['excerpt'].'</p><p>A Igreja Evangélica Assembleia de Deus em Teotônio Vilela segue avançando na pregação do Evangelho e no fortalecimento da comunhão cristã entre todas as congregações do município.</p><blockquote>&ldquo;Grandes coisas fez o Senhor por nós, e, por isso, estamos alegres.&rdquo; — Salmos 126:3</blockquote><p>Ao final da programação, a liderança agradeceu a todos os departamentos, obreiros e famílias que contribuíram para a realização deste momento especial.</p>',
                    'cover_image_path' => $coverPath,
                    'cover_caption' => 'Registro fotográfico — Comunicação AD Teotônio Vilela',
                    'category_id' => $categories[$item['category']] ?? null,
                    'congregation_id' => $item['congregation'],
                    'created_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'status' => PostStatus::Published,
                    'reviewed_at' => now()->subDays($item['days_ago']),
                    'published_at' => now()->subDays($item['days_ago']),
                    'is_hero' => $item['is_hero'],
                    'is_featured' => $item['is_featured'],
                ],
            );

            if ($item['with_gallery'] && $post->images()->count() === 0) {
                for ($g = 1; $g <= 4; $g++) {
                    $galleryPath = $this->generateWebpImage(
                        filename: "demo/news-{$index}-gallery-{$g}.webp",
                        width: 1000,
                        height: 750,
                        fromRgb: [$item['rgb'][0][0] + ($g * 4), $item['rgb'][0][1] + ($g * 5), $item['rgb'][0][2] + ($g * 4)],
                        toRgb: $item['rgb'][1],
                        accentRgb: [197, 150, 44],
                        label: "GALERIA FOTO {$g}",
                    );

                    PostImage::query()->create([
                        'post_id' => $post->id,
                        'image_path' => $galleryPath,
                        'caption' => "Registro {$g} — {$item['title']}",
                        'display_order' => $g,
                    ]);
                }
            }
        }

        // 2 posts em pending_review (Fila de Revisão no /admin)
        Post::query()->updateOrCreate(
            ['slug' => 'demo-pendente-culto-missoes-parque-do-futuro'],
            [
                'type' => PostType::News,
                'title' => 'Culto de Missões no Parque do Futuro mobiliza congregação para evangelismo',
                'excerpt' => 'Matéria enviada pelo correspondente aguardando revisão da equipe editorial.',
                'content' => '<p>A congregação do Parque do Futuro realizou neste sábado um culto dedicado à obra missionária com participação dos jovens e do círculo de oração.</p>',
                'category_id' => $categories['congregacoes'] ?? null,
                'congregation_id' => $congregations['parque-do-futuro']->id,
                'created_by' => $correspondente->id,
                'status' => PostStatus::PendingReview,
                'published_at' => null,
            ],
        );

        Post::query()->updateOrCreate(
            ['slug' => 'demo-pendente-vigilia-mocidade-sao-jorge'],
            [
                'type' => PostType::News,
                'title' => 'Vigília da Mocidade reúne jovens no Bairro São Jorge',
                'excerpt' => 'Noite de oração e busca espiritual contou com louvor e estudo bíblico.',
                'content' => '<p>Mais de 120 jovens participaram da vigília de oração promovida pela liderança da mocidade.</p>',
                'category_id' => $categories['jovens'] ?? null,
                'congregation_id' => $congregations['sao-jorge']->id,
                'created_by' => $correspondente->id,
                'status' => PostStatus::PendingReview,
                'published_at' => null,
            ],
        );

        // 1 post devolvido (rejected) com review_notes para teste do fluxo de ajustes
        Post::query()->updateOrCreate(
            ['slug' => 'demo-devolvido-culto-ensino-inhumas'],
            [
                'type' => PostType::News,
                'title' => 'Culto de Ensino no Povoado Inhumas recebe preletor convidado',
                'excerpt' => 'Igreja reunida para estudo sistemático das Escrituras.',
                'content' => '<p>O culto de ensino desta semana trouxe uma reflexão sobre a vida de oração na família cristã.</p>',
                'category_id' => $categories['congregacoes'] ?? null,
                'congregation_id' => $congregations['inhumas']->id,
                'created_by' => $correspondente->id,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subHours(5),
                'status' => PostStatus::Rejected,
                'review_notes' => 'Por favor, inclua o nome completo do preletor convidado e adicione uma foto de capa antes de reenviar.',
                'published_at' => null,
            ],
        );
    }

    private function seedMissions(User $admin): void
    {
        $missionsCategoryId = Category::query()->where('slug', 'missoes')->value('id');

        $missions = [
            [
                'slug' => 'demo-missao-zona-rural-teotonio-vilela',
                'title' => 'Frente Missionária avança na zona rural e povoados de Teotônio Vilela',
                'excerpt' => 'Equipes de evangelismo visitam famílias, realizam cultos nos lares e fortalecem pontos de pregação no interior.',
                'days_ago' => 2,
            ],
            [
                'slug' => 'demo-culto-mensal-missoes-semadeal',
                'title' => 'Culto de Missões apresenta relatório mensal de apoio aos missionários',
                'excerpt' => 'A igreja renovou o compromisso de oração e sustento missionário em parceria com a obra estadual.',
                'days_ago' => 7,
            ],
            [
                'slug' => 'demo-evangelismo-praca-central-jovens',
                'title' => 'Impacto Evangelístico no Centro alcança moradores e comerciantes',
                'excerpt' => 'Distribuição de literatura cristã e momentos de oração marcaram a manhã missionária na cidade.',
                'days_ago' => 15,
            ],
        ];

        foreach ($missions as $i => $m) {
            $coverPath = $this->generateWebpImage(
                filename: "demo/mission-{$i}.webp",
                width: 1000,
                height: 625,
                fromRgb: [14, 68, 114],
                toRgb: [7, 42, 74],
                accentRgb: [197, 150, 44],
                label: 'MISSÕES ADTV',
            );

            Post::query()->updateOrCreate(
                ['slug' => $m['slug']],
                [
                    'type' => PostType::Mission,
                    'title' => $m['title'],
                    'excerpt' => $m['excerpt'],
                    'content' => '<p>'.$m['excerpt'].'</p><p>O departamento de missões da AD Teotônio Vilela mantém agendas mensais de evangelismo pessoal, cultos ao ar livre e apoio às famílias atendidas pelo campo.</p>',
                    'cover_image_path' => $coverPath,
                    'category_id' => $missionsCategoryId,
                    'created_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'status' => PostStatus::Published,
                    'reviewed_at' => now()->subDays($m['days_ago']),
                    'published_at' => now()->subDays($m['days_ago']),
                ],
            );
        }
    }

    private function seedAuthorsAndArticles(User $admin): void
    {
        $authorsData = [
            [
                'slug' => 'pr-jose-antonio',
                'name' => 'Pr. José Antônio',
                'role_title' => 'Pastor-Presidente',
                'article_slug' => 'demo-artigo-disciplina-da-oracao',
                'article_title' => 'A disciplina da oração e a perseverança da Igreja nos dias atuais',
                'article_excerpt' => 'Uma reflexão pastoral sobre a importância da vida devocional constante na família e na congregação.',
            ],
            [
                'slug' => 'pr-ricardo-almeida',
                'name' => 'Pr. Ricardo Almeida',
                'role_title' => 'Pastor Auxiliar',
                'article_slug' => 'demo-artigo-familia-altar-de-deus',
                'article_title' => 'Restaurando o altar da família sob a luz das Escrituras Sagradas',
                'article_excerpt' => 'Princípios bíblicos práticos para cultivar a Palavra de Deus no cotidiano do lar cristão.',
            ],
            [
                'slug' => 'ev-samuel-mendes',
                'name' => 'Ev. Samuel Mendes',
                'role_title' => 'Evangelista',
                'article_slug' => 'demo-artigo-chamado-missionario',
                'article_title' => 'O chamado missionário da Igreja local em nossa geração',
                'article_excerpt' => 'Como cada crente pode participar ativamente da Grande Comissão em sua cidade.',
            ],
            [
                'slug' => 'pb-thiago-silva',
                'name' => 'Pb. Thiago Silva',
                'role_title' => 'Professor de EBD',
                'article_slug' => 'demo-artigo-importancia-ebd',
                'article_title' => 'A Escola Bíblica Dominical como pilar de maturidade cristã',
                'article_excerpt' => 'Por que o estudo sistemático da Bíblia fortalece a fé e protege a igreja contra desvios doutrinários.',
            ],
        ];

        foreach ($authorsData as $idx => $item) {
            $avatarPath = $this->generateWebpImage(
                filename: "demo/author-{$item['slug']}.webp",
                width: 400,
                height: 400,
                fromRgb: [11 + ($idx * 6), 59 + ($idx * 5), 102 + ($idx * 4)],
                toRgb: [7, 42, 74],
                accentRgb: [197, 150, 44],
                label: strtoupper(mb_substr($item['name'], 0, 2)),
            );

            $author = Author::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'role_title' => $item['role_title'],
                    'bio' => "Ministro e colaborador editorial da AD Teotônio Vilela ({$item['role_title']}).",
                    'photo_path' => $avatarPath,
                    'is_active' => true,
                ],
            );

            Post::query()->updateOrCreate(
                ['slug' => $item['article_slug']],
                [
                    'type' => PostType::Article,
                    'title' => $item['article_title'],
                    'excerpt' => $item['article_excerpt'],
                    'content' => '<p>'.$item['article_excerpt'].'</p><p>Ao olharmos para o exemplo da igreja primitiva descrita no livro de Atos dos Apóstolos, percebemos que a perseverança na doutrina dos apóstolos, na comunhão, no partir do pão e nas orações sustentou o testemunho cristão em meio a todos os desafios.</p><blockquote>&ldquo;Lâmpada para os meus pés é a tua palavra e luz, para o meu caminho.&rdquo; — Salmos 119:105</blockquote><p>Que cada família de Teotônio Vilela renove diariamente o compromisso com a leitura bíblica e com a comunhão na casa do Senhor.</p>',
                    'author_id' => $author->id,
                    'created_by' => $admin->id,
                    'reviewed_by' => $admin->id,
                    'status' => PostStatus::Published,
                    'reviewed_at' => now()->subDays($idx + 2),
                    'published_at' => now()->subDays($idx + 2),
                ],
            );
        }
    }

    /**
     * @param  array<string, Congregation>  $congregations
     */
    private function seedEvents(User $admin, array $congregations): void
    {
        $events = [
            [
                'slug' => 'demo-santa-ceia-geral-campo',
                'title' => 'Santa Ceia Geral do Campo Eclesiástico',
                'excerpt' => 'Celebração mensal reunindo Templo Sede e congregações em comunhão e adoração.',
                'days_ahead' => 4,
                'hour' => 19,
                'congregation' => $congregations['templo-sede']->id,
            ],
            [
                'slug' => 'demo-congresso-mocidade-adtv',
                'title' => 'Congresso Geral da Mocidade (UMADTV)',
                'excerpt' => 'Jovens de todo o município reunidos sob o tema Avivamento e Santidade.',
                'days_ahead' => 12,
                'hour' => 18,
                'congregation' => $congregations['templo-sede']->id,
            ],
            [
                'slug' => 'demo-pre-congresso-circulo-oracao',
                'title' => 'Pré-Congresso do Círculo de Oração',
                'excerpt' => 'Tarde e noite de consagração, louvor e intercessão pelas famílias de Teotônio Vilela.',
                'days_ahead' => 21,
                'hour' => 14,
                'congregation' => $congregations['parque-do-futuro']->id,
            ],
            [
                'slug' => 'demo-cruzada-evangelistica-inhumas',
                'title' => 'Cruzada Evangelística no Povoado Inhumas',
                'excerpt' => 'Noite de proclamação do Evangelho com participação dos departamentos musicais.',
                'days_ahead' => 33,
                'hour' => 19,
                'congregation' => $congregations['inhumas']->id,
            ],
        ];

        foreach ($events as $item) {
            $startsAt = now()->addDays($item['days_ahead'])->setTime($item['hour'], 0);

            Event::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'description' => '<p>'.$item['excerpt'].'</p><p>Participe com sua família e convide amigos. Entrada gratuita.</p>',
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->copy()->addHours(2),
                    'congregation_id' => $item['congregation'],
                    'is_published' => true,
                    'created_by' => $admin->id,
                ],
            );
        }
    }

    private function seedVideos(): void
    {
        $videos = [
            [
                'youtube_id' => 'ADTVDEMO001',
                'title' => 'Culto Evangelístico ao Vivo — Templo Sede AD Teotônio Vilela',
                'description' => 'Transmissão completa do Culto da Família direto do Templo Sede em Teotônio Vilela/AL.',
                'is_featured' => true,
                'days_ago' => 1,
            ],
            [
                'youtube_id' => 'ADTVDEMO002',
                'title' => 'Culto de Doutrina — Estudo na Carta aos Romanos',
                'description' => 'Ministração bíblica expositiva realizada na terça-feira no Templo Sede.',
                'is_featured' => false,
                'days_ago' => 4,
            ],
            [
                'youtube_id' => 'ADTVDEMO003',
                'title' => 'Festividade da Mocidade — Louvor e Palavra',
                'description' => 'Melhores momentos do culto festivo de jovens em Teotônio Vilela.',
                'is_featured' => false,
                'days_ago' => 8,
            ],
            [
                'youtube_id' => 'ADTVDEMO004',
                'title' => 'Culto de Missões — Relatório do Campo Municipal',
                'description' => 'Apresentação das frentes evangelísticas nos bairros e povoados.',
                'is_featured' => false,
                'days_ago' => 12,
            ],
        ];

        foreach ($videos as $idx => $v) {
            $thumbPath = $this->generateWebpImage(
                filename: "demo/video-{$idx}.webp",
                width: 960,
                height: 540,
                fromRgb: [7, 42, 74],
                toRgb: [19, 80, 135],
                accentRgb: [197, 150, 44],
                label: 'TV AD TEOTÔNIO VILELA',
            );

            Video::query()->updateOrCreate(
                ['youtube_id' => $v['youtube_id']],
                [
                    'title' => $v['title'],
                    'description' => $v['description'],
                    'thumbnail_url' => asset('storage/'.$thumbPath),
                    'source' => 'manual',
                    'is_featured' => $v['is_featured'],
                    'is_published' => true,
                    'published_at' => now()->subDays($v['days_ago']),
                ],
            );
        }
    }

    private function seedDonationAccounts(): void
    {
        DonationAccount::query()->updateOrCreate(
            ['institution_name' => 'Banco do Brasil', 'type' => DonationAccountType::Bank],
            [
                'bank_code' => 'bb',
                'agency' => '2345-6',
                'account_number' => '18420-X',
                'operation' => null,
                'holder_name' => 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela',
                'display_order' => 1,
                'is_active' => true,
            ],
        );

        DonationAccount::query()->updateOrCreate(
            ['institution_name' => 'Caixa Econômica', 'type' => DonationAccountType::Bank],
            [
                'bank_code' => 'caixa',
                'agency' => '0987',
                'operation' => '003',
                'account_number' => '0004412-8',
                'holder_name' => 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela',
                'display_order' => 2,
                'is_active' => true,
            ],
        );

        DonationAccount::query()->updateOrCreate(
            ['institution_name' => 'PIX Oficial ADTV', 'type' => DonationAccountType::Pix],
            [
                'bank_code' => 'pix',
                'pix_key' => '12.345.678/0001-90',
                'pix_key_type' => 'CNPJ',
                'holder_name' => 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela',
                'display_order' => 3,
                'is_active' => true,
            ],
        );
    }

    private function seedDemoContactSettings(): void
    {
        $defaults = [
            'contact_phone' => '(82) 3543-1200',
            'social_instagram' => 'https://instagram.com/adteotoniovilela',
            'social_facebook' => 'https://facebook.com/adteotoniovilela',
            'social_youtube' => 'https://youtube.com/@adteotoniovilela',
            'social_whatsapp' => 'https://wa.me/5582999000000',
        ];

        foreach ($defaults as $key => $value) {
            SiteSetting::query()
                ->where('key', $key)
                ->where(function ($q): void {
                    $q->whereNull('value')->orWhere('value', '');
                })
                ->update(['value' => $value]);
        }
    }

    /**
     * Gera imagem WebP editorial limpa localmente via GD + Intervention Image (zero links externos).
     *
     * @param  array{0: int, 1: int, 2: int}  $fromRgb
     * @param  array{0: int, 1: int, 2: int}  $toRgb
     * @param  array{0: int, 1: int, 2: int}  $accentRgb
     */
    private function generateWebpImage(
        string $filename,
        int $width,
        int $height,
        array $fromRgb,
        array $toRgb,
        array $accentRgb,
        string $label,
    ): string {
        $gd = imagecreatetruecolor($width, $height);

        // Gradiente vertical suave
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);
            $r = (int) round($fromRgb[0] + ($toRgb[0] - $fromRgb[0]) * $ratio);
            $g = (int) round($fromRgb[1] + ($toRgb[1] - $fromRgb[1]) * $ratio);
            $b = (int) round($fromRgb[2] + ($toRgb[2] - $fromRgb[2]) * $ratio);
            $color = imagecolorallocate($gd, max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
            imageline($gd, 0, $y, $width, $y, $color);
        }

        // Elementos geométricos sutis (linhas arquitetônicas + acento dourado)
        imagealphablending($gd, true);
        $subtleLine = imagecolorallocatealpha($gd, 255, 255, 255, 112);
        $accent = imagecolorallocate($gd, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $white = imagecolorallocate($gd, 255, 255, 255);

        imageellipse($gd, (int) ($width * 0.82), (int) ($height * 0.25), (int) ($height * 0.85), (int) ($height * 0.85), $subtleLine);
        imageellipse($gd, (int) ($width * 0.82), (int) ($height * 0.25), (int) ($height * 0.60), (int) ($height * 0.60), $subtleLine);
        imagerectangle($gd, 24, 24, $width - 25, $height - 25, $subtleLine);

        // Filete dourado superior discreto
        imagefilledrectangle($gd, 24, 24, 144, 28, $accent);

        // Marcação discreta no canto superior esquerdo
        $asciiLabel = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) ?: 'ADTV';
        imagestring($gd, 5, 36, 40, $asciiLabel, $white);

        ob_start();
        imagepng($gd);
        $pngBinary = (string) ob_get_clean();
        imagedestroy($gd);

        $encoded = $this->imageManager->read($pngBinary)->toWebp(quality: 84);
        Storage::disk('public')->put($filename, (string) $encoded);

        return $filename;
    }
}
