<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InitialPagesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $adminId = DB::table('users')->where('role', 'admin')->value('id');

        $pages = [
            [
                'title' => 'Histórico',
                'slug' => 'historico',
                'subtitle' => 'A trajetória da Assembleia de Deus no Brasil, em Alagoas e em Teotônio Vilela.',
                'content' => '<p>A Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL integra a história da Assembleia de Deus no Estado de Alagoas (IEADAL), proclamando o Evangelho de Jesus Cristo e promovendo ação espiritual e social no município.</p><p>Este conteúdo pode ser atualizado a qualquer momento pelo painel administrativo do portal.</p>',
                'menu_group' => 'institutional_dropdown',
                'display_order' => 1,
            ],
            [
                'title' => 'Cremos',
                'slug' => 'cremos',
                'subtitle' => 'Declaração de fé e princípios doutrinários da Assembleia de Deus.',
                'content' => '<p>Cremos na inspiração divina verbal e plenária da Bíblia Sagrada, única regra infalível de fé e prática para a vida e o caráter cristão, e na salvação pela graça mediante a fé em Jesus Cristo.</p><p>Este conteúdo pode ser expandido com a declaração completa de fé pelo painel administrativo.</p>',
                'menu_group' => 'institutional_dropdown',
                'display_order' => 2,
            ],
            [
                'title' => 'Diretoria',
                'slug' => 'diretoria',
                'subtitle' => 'Mesa diretora e liderança ministerial do campo de Teotônio Vilela.',
                'content' => '<p>Conheça a liderança ministerial e administrativa da Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL.</p><p>Atualize os nomes e cargos da diretoria através do painel administrativo.</p>',
                'menu_group' => 'institutional_dropdown',
                'display_order' => 3,
            ],
            [
                'title' => 'Galeria de Pastores',
                'slug' => 'galeria-de-pastores',
                'subtitle' => 'Pastores que serviram e lideraram o campo de Teotônio Vilela.',
                'content' => '<p>Registro histórico dos ministros que conduziram a obra da Assembleia de Deus em Teotônio Vilela ao longo dos anos.</p>',
                'menu_group' => 'institutional_dropdown',
                'display_order' => 4,
            ],
            [
                'title' => 'Departamentos',
                'slug' => 'departamentos',
                'subtitle' => 'Ministérios e departamentos atuantes no Templo Sede e nas congregações.',
                'content' => '<p>A AD Teotônio Vilela desenvolve atividades através de seus departamentos: Mocidade, Adolescentes, Crianças, Círculo de Oração, Senhores, Missões, Escola Bíblica Dominical e Música.</p>',
                'menu_group' => 'institutional_dropdown',
                'display_order' => 5,
            ],
            [
                'title' => 'LGPD — Política de Privacidade',
                'slug' => 'lgpd',
                'subtitle' => 'Transparência e proteção de dados pessoais conforme a Lei nº 13.709/2018.',
                'content' => '<p>A Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL respeita a privacidade dos visitantes deste portal e trata eventuais dados enviados por meio do formulário de contato exclusivamente para atendimento institucional, em conformidade com a Lei Geral de Proteção de Dados (LGPD).</p>',
                'menu_group' => 'footer',
                'display_order' => 1,
            ],
        ];

        foreach ($pages as $page) {
            DB::table('pages')->updateOrInsert(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'subtitle' => $page['subtitle'],
                    'content' => $page['content'],
                    'cover_image_path' => null,
                    'menu_group' => $page['menu_group'],
                    'display_order' => $page['display_order'],
                    'is_published' => true,
                    'updated_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
