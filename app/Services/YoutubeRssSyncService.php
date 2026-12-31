<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\Video;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class YoutubeRssSyncService
{
    private const RSS_ENDPOINT = 'https://www.youtube.com/feeds/videos.xml';

    private const DATA_API_PLAYLIST_ITEMS_ENDPOINT = 'https://www.googleapis.com/youtube/v3/playlistItems';

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private const RSS_ACCEPT_HEADER = 'application/atom+xml, application/xml, text/xml;q=0.9, */*;q=0.8';

    private const FRIENDLY_UNAVAILABLE_MESSAGE = 'O YouTube está temporariamente indisponível para sincronização no momento. Tente novamente em alguns minutos ou cadastre o vídeo manualmente.';

    /**
     * @return array{synced: int, created: int, updated: int, error: ?string}
     *
     * @throws RuntimeException
     */
    public function sync(?string $channelId = null): array
    {
        $resolvedChannelId = trim((string) ($channelId ?? SiteSetting::query()->where('key', 'youtube_channel_id')->value('value') ?? ''));

        if ($resolvedChannelId === '') {
            return [
                'synced' => 0,
                'created' => 0,
                'updated' => 0,
                'error' => 'O ID do canal do YouTube não está configurado. Acesse Configurações Gerais para informar o canal.',
            ];
        }

        $uploadsPlaylistId = $this->resolveUploadsPlaylistId($resolvedChannelId);
        $apiKey = trim((string) (SiteSetting::query()->where('key', 'youtube_api_key')->value('value') ?? ''));
        $attempts = [];

        if ($apiKey !== '' && $uploadsPlaylistId !== null) {
            $apiVideos = $this->fetchVideosFromDataApi($uploadsPlaylistId, $apiKey, $attempts);

            if ($apiVideos !== null) {
                return $this->persistVideos($apiVideos);
            }
        }

        $rssAttempt = $this->fetchVideosFromRss(['channel_id' => $resolvedChannelId], 'rss_channel', $attempts);

        if ($rssAttempt['videos'] !== null) {
            return $this->persistVideos($rssAttempt['videos']);
        }

        $shouldTryUploadsPlaylist = str_starts_with($resolvedChannelId, 'UC')
            && $uploadsPlaylistId !== null
            && ($rssAttempt['status'] === null || $rssAttempt['status'] >= 500 || $rssAttempt['status'] === 404 || $rssAttempt['invalid_xml']);

        if ($shouldTryUploadsPlaylist) {
            $fallbackAttempt = $this->fetchVideosFromRss(['playlist_id' => $uploadsPlaylistId], 'rss_playlist', $attempts);

            if ($fallbackAttempt['videos'] !== null) {
                return $this->persistVideos($fallbackAttempt['videos']);
            }
        }

        Log::warning('Erro na sincronização de vídeos do YouTube.', [
            'channel_id' => $resolvedChannelId,
            'playlist_id' => $uploadsPlaylistId,
            'used_api_key' => $apiKey !== '',
            'attempts' => $attempts,
        ]);

        throw new RuntimeException(self::FRIENDLY_UNAVAILABLE_MESSAGE);
    }

    private function resolveUploadsPlaylistId(string $channelId): ?string
    {
        if (str_starts_with($channelId, 'UC') && strlen($channelId) > 2) {
            return 'UU'.substr($channelId, 2);
        }

        if (str_starts_with($channelId, 'UU') && strlen($channelId) > 2) {
            return $channelId;
        }

        return null;
    }

    private function buildHttpClient(string $accept): PendingRequest
    {
        return Http::timeout(15)
            ->connectTimeout(5)
            ->retry(
                3,
                700,
                static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && ($exception->response->serverError() || $exception->response->status() === 429)),
                throw: false,
            )
            ->withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => $accept,
                'Accept-Language' => 'pt-BR,pt;q=0.9',
            ]);
    }

    /**
     * @param  list<array<string, mixed>>  $attempts
     * @return list<array{youtube_id: string, title: string, description: ?string, thumbnail_url: string, published_at: Carbon}>|null
     */
    private function fetchVideosFromDataApi(string $playlistId, string $apiKey, array &$attempts): ?array
    {
        try {
            $response = $this->buildHttpClient('application/json')
                ->get(self::DATA_API_PLAYLIST_ITEMS_ENDPOINT, [
                    'part' => 'snippet,contentDetails',
                    'playlistId' => $playlistId,
                    'maxResults' => 15,
                    'key' => $apiKey,
                ]);

            if (! $response->successful()) {
                $attempts[] = [
                    'source' => 'youtube_data_api_v3',
                    'status' => $response->status(),
                    'error' => $this->sanitizeSensitiveText((string) (data_get($response->json(), 'error.message') ?? mb_substr($response->body(), 0, 300)), $apiKey),
                ];

                return null;
            }

            $items = $response->json('items');

            if (! is_array($items)) {
                $attempts[] = [
                    'source' => 'youtube_data_api_v3',
                    'status' => $response->status(),
                    'error' => 'Resposta JSON sem lista de vídeos (items).',
                ];

                return null;
            }

            $videos = [];

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $snippet = is_array($item['snippet'] ?? null) ? $item['snippet'] : [];
                $contentDetails = is_array($item['contentDetails'] ?? null) ? $item['contentDetails'] : [];
                $resourceId = is_array($snippet['resourceId'] ?? null) ? $snippet['resourceId'] : [];

                $youtubeId = trim((string) ($resourceId['videoId'] ?? $contentDetails['videoId'] ?? ''));

                if ($youtubeId === '') {
                    continue;
                }

                $title = mb_substr(trim((string) ($snippet['title'] ?? 'Vídeo TV AD')), 0, 220);
                if ($title === '') {
                    $title = 'Vídeo TV AD';
                }

                $publishedRaw = trim((string) ($contentDetails['videoPublishedAt'] ?? $snippet['publishedAt'] ?? ''));
                $publishedAt = $publishedRaw !== '' ? Carbon::parse($publishedRaw) : now();

                $rawDescription = trim((string) ($snippet['description'] ?? ''));
                $description = $rawDescription !== '' ? $rawDescription : null;

                $thumbnails = is_array($snippet['thumbnails'] ?? null) ? $snippet['thumbnails'] : [];
                $thumbnailUrl = trim((string) (
                    $thumbnails['high']['url']
                    ?? $thumbnails['medium']['url']
                    ?? $thumbnails['default']['url']
                    ?? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg"
                ));

                if ($thumbnailUrl === '') {
                    $thumbnailUrl = "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg";
                }

                $videos[] = [
                    'youtube_id' => $youtubeId,
                    'title' => $title,
                    'description' => $description,
                    'thumbnail_url' => $thumbnailUrl,
                    'published_at' => $publishedAt,
                ];
            }

            return $videos;
        } catch (Throwable $e) {
            $attempts[] = [
                'source' => 'youtube_data_api_v3',
                'status' => null,
                'error' => $this->sanitizeSensitiveText($e->getMessage(), $apiKey),
            ];

            return null;
        }
    }

    /**
     * @param  array<string, string>  $query
     * @param  list<array<string, mixed>>  $attempts
     * @return array{videos: ?list<array{youtube_id: string, title: string, description: ?string, thumbnail_url: string, published_at: Carbon}>, status: ?int, invalid_xml: bool}
     */
    private function fetchVideosFromRss(array $query, string $source, array &$attempts): array
    {
        try {
            $response = $this->buildHttpClient(self::RSS_ACCEPT_HEADER)
                ->get(self::RSS_ENDPOINT, $query);

            if (! $response->successful()) {
                $attempts[] = [
                    'source' => $source,
                    'status' => $response->status(),
                    'body_excerpt' => mb_substr(trim($response->body()), 0, 300),
                ];

                return [
                    'videos' => null,
                    'status' => $response->status(),
                    'invalid_xml' => false,
                ];
            }

            $videos = $this->parseRssXml($response->body());

            if ($videos === null) {
                $attempts[] = [
                    'source' => $source,
                    'status' => $response->status(),
                    'error' => 'Resposta XML inválida recebida do YouTube.',
                    'body_excerpt' => mb_substr(trim($response->body()), 0, 300),
                ];

                return [
                    'videos' => null,
                    'status' => $response->status(),
                    'invalid_xml' => true,
                ];
            }

            return [
                'videos' => $videos,
                'status' => $response->status(),
                'invalid_xml' => false,
            ];
        } catch (Throwable $e) {
            $attempts[] = [
                'source' => $source,
                'status' => null,
                'error' => $e->getMessage(),
            ];

            return [
                'videos' => null,
                'status' => null,
                'invalid_xml' => false,
            ];
        }
    }

    /**
     * @return list<array{youtube_id: string, title: string, description: ?string, thumbnail_url: string, published_at: Carbon}>|null
     */
    private function parseRssXml(string $xmlString): ?array
    {
        $previousErrors = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        if ($xml === false) {
            return null;
        }

        $videos = [];

        foreach ($xml->entry as $entry) {
            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');

            $youtubeId = trim((string) ($yt->videoId ?? ''));

            if ($youtubeId === '') {
                continue;
            }

            $title = mb_substr(trim((string) ($entry->title ?? 'Vídeo TV AD')), 0, 220);
            if ($title === '') {
                $title = 'Vídeo TV AD';
            }

            $publishedRaw = trim((string) ($entry->published ?? ''));
            $publishedAt = $publishedRaw !== '' ? Carbon::parse($publishedRaw) : now();

            $description = null;
            $thumbnailUrl = "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg";

            if (isset($media->group)) {
                $mediaDescription = trim((string) ($media->group->description ?? ''));
                if ($mediaDescription !== '') {
                    $description = $mediaDescription;
                }

                if (isset($media->group->thumbnail)) {
                    $thumbAttr = (string) ($media->group->thumbnail->attributes()->url ?? '');
                    if ($thumbAttr !== '') {
                        $thumbnailUrl = $thumbAttr;
                    }
                }
            }

            $videos[] = [
                'youtube_id' => $youtubeId,
                'title' => $title,
                'description' => $description,
                'thumbnail_url' => $thumbnailUrl,
                'published_at' => $publishedAt,
            ];
        }

        return $videos;
    }

    /**
     * @param  list<array{youtube_id: string, title: string, description: ?string, thumbnail_url: string, published_at: Carbon}>  $videos
     * @return array{synced: int, created: int, updated: int, error: ?string}
     */
    private function persistVideos(array $videos): array
    {
        $created = 0;
        $updated = 0;

        foreach ($videos as $item) {
            $existing = Video::query()->where('youtube_id', $item['youtube_id'])->first();

            if ($existing === null) {
                Video::query()->create([
                    'youtube_id' => $item['youtube_id'],
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'thumbnail_url' => $item['thumbnail_url'],
                    'source' => 'rss',
                    'is_featured' => false,
                    'is_published' => true,
                    'published_at' => $item['published_at'],
                ]);
                $created++;
            } else {
                $existing->update([
                    'title' => $item['title'],
                    'description' => $item['description'] ?? $existing->description,
                    'thumbnail_url' => $item['thumbnail_url'],
                    'published_at' => $item['published_at'],
                ]);
                $updated++;
            }
        }

        return [
            'synced' => $created + $updated,
            'created' => $created,
            'updated' => $updated,
            'error' => null,
        ];
    }

    private function sanitizeSensitiveText(string $text, string $secret): string
    {
        if ($secret === '') {
            return $text;
        }

        return str_replace($secret, '[REDACTED]', $text);
    }
}
