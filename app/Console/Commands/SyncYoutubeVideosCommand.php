<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\YoutubeRssSyncService;
use Illuminate\Console\Command;
use RuntimeException;

class SyncYoutubeVideosCommand extends Command
{
    protected $signature = 'app:sync-youtube-videos {--channel= : Sobrescreve o youtube_channel_id configurado}';

    protected $description = 'Sincroniza vídeos recentes da TV AD Teotônio Vilela via Feed RSS do YouTube.';

    public function handle(YoutubeRssSyncService $syncService): int
    {
        $channelOption = $this->option('channel');
        $channelId = is_string($channelOption) && trim($channelOption) !== '' ? trim($channelOption) : null;

        try {
            $result = $syncService->sync($channelId);
        } catch (RuntimeException $e) {
            $this->warn('Sincronização YouTube não executada: '.$e->getMessage());

            return self::SUCCESS;
        }

        if ($result['error'] !== null) {
            $this->warn('Sincronização YouTube não executada: '.$result['error']);

            return self::SUCCESS;
        }

        $this->info("Sincronização concluída: {$result['synced']} vídeos processados ({$result['created']} novos, {$result['updated']} atualizados).");

        return self::SUCCESS;
    }
}
