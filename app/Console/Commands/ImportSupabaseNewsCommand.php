<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SupabaseNewsImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportSupabaseNewsCommand extends Command
{
    protected $signature = 'app:import-supabase-news
        {file : Caminho do arquivo JSON exportado do Supabase}
        {--dry-run : Simula a importação sem gravar no banco ou baixar imagens}';

    protected $description = 'Importa notícias do Supabase (JSON) para o MySQL local com download de imagens em WebP e preservação de slugs.';

    public function handle(SupabaseNewsImportService $importService): int
    {
        $fileArg = (string) $this->argument('file');
        $resolvedPath = is_file($fileArg) ? $fileArg : base_path($fileArg);
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Modo --dry-run ativado: nenhuma alteração será gravada.');
        }

        try {
            $stats = $importService->importFromFile($resolvedPath, $dryRun);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Total no JSON', (string) $stats['total']],
                ['Importadas', (string) $stats['imported']],
                ['Ignoradas (já existentes)', (string) $stats['skipped']],
                ['Falhas', (string) $stats['failed']],
                ['Categorias criadas', (string) $stats['categories_created']],
                ['Imagens baixadas/WebP', (string) $stats['images_downloaded']],
            ],
        );

        foreach ($stats['errors'] as $error) {
            $this->warn($error);
        }

        return $stats['failed'] > 0 && $stats['imported'] === 0 ? self::FAILURE : self::SUCCESS;
    }
}
