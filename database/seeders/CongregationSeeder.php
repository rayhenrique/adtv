<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CongregationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('congregations')->updateOrInsert(
            ['slug' => 'templo-sede'],
            [
                'name' => 'Templo Sede — AD Teotônio Vilela',
                'neighborhood' => 'Centro',
                'address' => 'Av. Maria Jeanne Moreira Sampaio, nº 1.169, Centro — Teotônio Vilela/AL',
                'pastor_name' => null,
                'phone' => null,
                'service_schedule' => implode("\n", [
                    'Domingo — 09h00: Escola Bíblica Dominical (EBD)',
                    'Domingo — 18h30: Culto da Família / Evangelístico',
                    'Terça-feira — 19h00: Culto de Doutrina',
                    'Quinta-feira — 19h00: Culto de Oração e Libertação',
                    'Sexta-feira — 19h00: Culto de Ensino / Departamentos',
                ]),
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Av.+Maria+Jeanne+Moreira+Sampaio+1169+Teotonio+Vilela+AL',
                'photo_path' => null,
                'description' => 'Templo Sede da Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL, filiada à IEADAL.',
                'is_headquarters' => true,
                'is_active' => true,
                'display_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
