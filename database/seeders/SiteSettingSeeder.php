<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $settings = [
            // General
            ['group' => 'general', 'key' => 'site_name', 'value' => 'AD Teotônio Vilela', 'type' => 'string'],
            ['group' => 'general', 'key' => 'site_full_name', 'value' => 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL', 'type' => 'string'],
            ['group' => 'general', 'key' => 'site_slogan', 'value' => 'Pregando a Palavra de Deus e servindo a Teotônio Vilela', 'type' => 'string'],
            ['group' => 'general', 'key' => 'headquarters_address', 'value' => 'Av. Maria Jeanne Moreira Sampaio, nº 1.169, Centro — Teotônio Vilela/AL', 'type' => 'string'],
            ['group' => 'general', 'key' => 'contact_phone', 'value' => '', 'type' => 'string'],
            ['group' => 'general', 'key' => 'contact_whatsapp', 'value' => '', 'type' => 'string'],
            ['group' => 'general', 'key' => 'contact_email', 'value' => 'contato@adteotoniovilela.com.br', 'type' => 'string'],

            // Schedule (Templo Sede)
            [
                'group' => 'schedule',
                'key' => 'headquarters_service_schedule',
                'value' => implode("\n", [
                    'Domingo — 09h00: Escola Bíblica Dominical (EBD)',
                    'Domingo — 18h30: Culto da Família / Evangelístico',
                    'Terça-feira — 19h00: Culto de Doutrina',
                    'Quinta-feira — 19h00: Culto de Oração e Libertação',
                    'Sexta-feira — 19h00: Culto de Ensino / Departamentos',
                ]),
                'type' => 'text',
            ],

            // Social
            ['group' => 'social', 'key' => 'social_instagram', 'value' => '', 'type' => 'string'],
            ['group' => 'social', 'key' => 'social_facebook', 'value' => '', 'type' => 'string'],
            ['group' => 'social', 'key' => 'social_youtube', 'value' => '', 'type' => 'string'],
            ['group' => 'social', 'key' => 'social_whatsapp', 'value' => '', 'type' => 'string'],

            // YouTube / TV AD
            ['group' => 'youtube', 'key' => 'youtube_channel_id', 'value' => '', 'type' => 'string'],
            ['group' => 'youtube', 'key' => 'youtube_api_key', 'value' => '', 'type' => 'string'],

            // Home sections visibility
            ['group' => 'home', 'key' => 'home_show_donations', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'home', 'key' => 'home_show_events', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'home', 'key' => 'home_show_missions', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'home', 'key' => 'home_show_congregations', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'home', 'key' => 'home_show_articles', 'value' => '1', 'type' => 'boolean'],
        ];

        foreach ($settings as $setting) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => $setting['key']],
                [
                    'group' => $setting['group'],
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
