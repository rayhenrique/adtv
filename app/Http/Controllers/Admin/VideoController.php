<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VideoRequest;
use App\Models\Video;
use App\Services\AuditLogService;
use App\Services\VideoFeatureService;
use App\Services\YoutubeRssSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class VideoController extends Controller
{
    public function __construct(
        private readonly VideoFeatureService $featureService,
        private readonly YoutubeRssSyncService $syncService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Video::class);

        return view('admin.videos.index', [
            'videos' => Video::query()->orderByDesc('is_featured')->orderByDesc('published_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Video::class);

        return view('admin.videos.create');
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $youtubeId = $this->featureService->extractYoutubeId((string) $data['youtube_url']);

        if ($youtubeId === null) {
            return back()
                ->withInput()
                ->withErrors(['youtube_url' => 'Não foi possível extrair um ID válido do YouTube.']);
        }

        $video = Video::query()->updateOrCreate(
            ['youtube_id' => $youtubeId],
            [
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'thumbnail_url' => $data['thumbnail_url'] ?? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg",
                'source' => 'manual',
                'is_published' => $request->boolean('is_published', true),
                'published_at' => $data['published_at'] ?? now(),
            ],
        );

        if ($request->boolean('is_featured')) {
            $this->featureService->setFeatured($video, $request->user());
        }

        $this->auditLogService->record($request->user(), 'video.created', "Cadastrou vídeo '{$video->title}'.", $video);

        return redirect()->route('admin.videos.index')->with('status', 'Vídeo salvo com sucesso.');
    }

    public function edit(Video $video): View
    {
        Gate::authorize('update', $video);

        return view('admin.videos.edit', ['video' => $video]);
    }

    public function update(VideoRequest $request, Video $video): RedirectResponse
    {
        $data = $request->validated();
        $youtubeId = $this->featureService->extractYoutubeId((string) $data['youtube_url']) ?? $video->youtube_id;

        $video->update([
            'youtube_id' => $youtubeId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'thumbnail_url' => $data['thumbnail_url'] ?? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg",
            'is_published' => $request->boolean('is_published'),
            'published_at' => $data['published_at'] ?? $video->published_at,
        ]);

        if ($request->boolean('is_featured')) {
            $this->featureService->setFeatured($video, $request->user());
        } else {
            $video->update(['is_featured' => false]);
        }

        $this->auditLogService->record($request->user(), 'video.updated', "Atualizou vídeo '{$video->title}'.", $video);

        return redirect()->route('admin.videos.index')->with('status', 'Vídeo atualizado com sucesso.');
    }

    public function feature(Request $request, Video $video): RedirectResponse
    {
        Gate::authorize('feature', $video);

        $this->featureService->setFeatured($video, $request->user());

        return redirect()->route('admin.videos.index')->with('status', 'Vídeo definido como destaque da TV AD.');
    }

    public function sync(Request $request): RedirectResponse
    {
        Gate::authorize('create', Video::class);

        try {
            $result = $this->syncService->sync();
        } catch (RuntimeException $e) {
            return redirect()->route('admin.videos.index')->withErrors(['sync' => $e->getMessage()]);
        }

        if ($result['error'] !== null) {
            return redirect()->route('admin.videos.index')->withErrors(['sync' => $result['error']]);
        }

        $this->auditLogService->record(
            $request->user(),
            'video.synced',
            "Sincronizou vídeos do YouTube ({$result['created']} novos, {$result['updated']} atualizados).",
        );

        return redirect()
            ->route('admin.videos.index')
            ->with('status', "Sincronização concluída: {$result['created']} novos vídeos, {$result['updated']} atualizados.");
    }

    public function destroy(Request $request, Video $video): RedirectResponse
    {
        Gate::authorize('delete', $video);

        $title = $video->title;
        $video->delete();

        $this->auditLogService->record($request->user(), 'video.deleted', "Removeu vídeo '{$title}'.", $video);

        return redirect()->route('admin.videos.index')->with('status', 'Vídeo removido com sucesso.');
    }
}
