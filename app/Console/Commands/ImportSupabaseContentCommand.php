<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SupabasePortalMigrationService;
use Illuminate\Console\Command;
use Throwable;

class ImportSupabaseContentCommand extends Command
{
    protected $signature = 'app:import-supabase-content
        {file : Caminho do arquivo JSON completo exportado do Supabase}
        {--dry-run : Simula a migração sem gravar no banco ou baixar imagens}';

    protected $description = 'Migra de forma idempotente congregações, páginas, configurações, eventos, banners e notícias do Supabase (JSON) para o MySQL local com imagens em WebP.';

    public function handle(SupabasePortalMigrationService $migrationService): int
    {
        $fileArg = (string) $this->argument('file');
        $resolvedPath = is_file($fileArg) ? $fileArg : base_path($fileArg);
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Modo --dry-run ativado: nenhuma alteração será gravada.');
        }

        try {
            $stats = $migrationService->importFromFile($resolvedPath, $dryRun);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Entidade', 'Total', 'Criados', 'Atualizados', 'Ignorados', 'Falhas'],
            [
                [
                    'Congregações',
                    (string) $stats['congregations']['total'],
                    (string) $stats['congregations']['created'],
                    (string) $stats['congregations']['updated'],
                    (string) $stats['congregations']['skipped'],
                    '0',
                ],
                [
                    'Páginas',
                    (string) $stats['pages']['total'],
                    (string) $stats['pages']['created'],
                    (string) $stats['pages']['updated'],
                    (string) $stats['pages']['skipped'],
                    '0',
                ],
                [
                    'Site Settings',
                    (string) $stats['site_settings']['total'],
                    '0',
                    (string) $stats['site_settings']['updated'],
                    (string) $stats['site_settings']['skipped'],
                    '0',
                ],
                [
                    'Eventos',
                    (string) $stats['events']['total'],
                    (string) $stats['events']['created'],
                    (string) $stats['events']['updated'],
                    (string) $stats['events']['skipped'],
                    '0',
                ],
                [
                    'Banners',
                    (string) $stats['banners']['total'],
                    (string) $stats['banners']['created'],
                    (string) $stats['banners']['updated'],
                    (string) $stats['banners']['skipped'],
                    '0',
                ],
                [
                    'Posts (Notícias + Missões)',
                    (string) $stats['posts']['total'],
                    (string) $stats['posts']['created'],
                    '0',
                    (string) $stats['posts']['skipped'],
                    (string) $stats['posts']['failed'],
                ],
            ],
        );

        $this->table(
            ['Métrica Complementar', 'Valor'],
            [
                ['Posts tipo Notícia', (string) $stats['posts']['news']],
                ['Posts tipo Missão', (string) $stats['posts']['missions']],
                ['Categorias novas criadas', (string) $stats['categories_created']],
                ['Imagens WebP — Congregações', (string) $stats['images']['congregations']],
                ['Imagens WebP — Banners', (string) $stats['images']['banners']],
                ['Imagens WebP — Capas de Posts', (string) $stats['images']['post_covers']],
                ['Imagens WebP — Galeria de Posts', (string) $stats['images']['post_gallery']],
                ['Total de Imagens WebP Baixadas', (string) $stats['images']['total_downloaded']],
                ['Falhas de Download de Imagem', (string) count($stats['images']['failed'])],
            ],
        );

        foreach ($stats['images']['failed'] as $failedUrl) {
            $this->warn("Imagem falhou: {$failedUrl}");
        }

        foreach ($stats['errors'] as $error) {
            $this->warn($error);
        }

        return $stats['posts']['failed'] > 0 && $stats['posts']['created'] === 0 ? self::FAILURE : self::SUCCESS;
    }
}
