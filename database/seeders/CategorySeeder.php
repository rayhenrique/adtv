<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $categories = [
            [
                'name' => 'Sede',
                'slug' => 'sede',
                'description' => 'Notícias e comunicados oficiais do Templo Sede da AD Teotônio Vilela.',
                'show_in_menu' => true,
                'display_order' => 1,
            ],
            [
                'name' => 'Congregações',
                'slug' => 'congregacoes',
                'description' => 'Coberturas e eventos das congregações e povoados do campo de Teotônio Vilela.',
                'show_in_menu' => true,
                'display_order' => 2,
            ],
            [
                'name' => 'Jovens',
                'slug' => 'jovens',
                'description' => 'Atividades, congressos e cultos da mocidade e adolescentes.',
                'show_in_menu' => true,
                'display_order' => 3,
            ],
            [
                'name' => 'Círculo de Oração',
                'slug' => 'circulo-de-oracao',
                'description' => 'Festividades, consagrações e notícias do Círculo de Oração.',
                'show_in_menu' => true,
                'display_order' => 4,
            ],
            [
                'name' => 'Missões',
                'slug' => 'missoes',
                'description' => 'Ações evangelísticas, campanhas e relatórios missionários.',
                'show_in_menu' => true,
                'display_order' => 5,
            ],
            [
                'name' => 'Convenção',
                'slug' => 'convencao',
                'description' => 'Notícias da Convenção Estadual (COMADAL / IEADAL) e eventos estaduais.',
                'show_in_menu' => true,
                'display_order' => 6,
            ],
            [
                'name' => 'Geral',
                'slug' => 'geral',
                'description' => 'Notícias gerais e comunicados da igreja.',
                'show_in_menu' => true,
                'display_order' => 7,
            ],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'show_in_menu' => $category['show_in_menu'],
                    'display_order' => $category['display_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
