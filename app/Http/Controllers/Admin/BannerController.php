<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BannerPosition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Models\Post;
use App\Services\AuditLogService;
use App\Services\BannerLinkOptionsService;
use App\Services\HomeDataService;
use App\Services\ImageOptimizationService;
use App\Support\PortalCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
        private readonly BannerLinkOptionsService $linkOptionsService,
        private readonly HomeDataService $homeDataService,
    ) {}

    public function linkOptions(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Banner::class);

        $query = trim((string) $request->query('q', ''));

        return response()->json([
            'items' => $this->linkOptionsService->search($query),
        ]);
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Banner::class);

        return view('admin.banners.index', [
            'banners' => Banner::query()->orderBy('position')->orderBy('display_order')->paginate(20),
            'heroPosts' => $this->homeDataService->getHeroPosts(),
        ]);
    }

    public function removeHeroPost(Request $request, Post $post): RedirectResponse
    {
        Gate::authorize('viewAny', Banner::class);
        Gate::authorize('update', $post);

        if ($post->is_hero) {
            $post->update(['is_hero' => false]);
            PortalCache::forgetHome();

            $this->auditLogService->record(
                $request->user(),
                'post.removed_from_hero',
                "Removeu '{$post->title}' dos destaques do Hero Slider.",
                $post,
            );
        }

        return redirect()
            ->route('admin.banners.index')
            ->with('status', 'Publicação removida do destaque principal da página inicial.');
    }

    public function create(): View
    {
        Gate::authorize('create', Banner::class);

        return view('admin.banners.create', [
            'positions' => BannerPosition::cases(),
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['image_path'] = $this->imageOptimizer->optimizeUpload($request->file('image'), 'banners', 'banner');
        $data['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $data['is_active'] = $request->boolean('is_active', true);
        unset($data['image']);

        $banner = Banner::query()->create($data);

        $this->auditLogService->record($request->user(), 'banner.created', "Criou banner '{$banner->title}'.", $banner);

        return redirect()->route('admin.banners.index')->with('status', 'Banner criado com sucesso.');
    }

    public function edit(Banner $banner): View
    {
        Gate::authorize('update', $banner);

        return view('admin.banners.edit', [
            'banner' => $banner,
            'positions' => BannerPosition::cases(),
        ]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();
        $data['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $this->imageOptimizer->delete($banner->image_path);
            $data['image_path'] = $this->imageOptimizer->optimizeUpload($request->file('image'), 'banners', 'banner');
        }
        unset($data['image']);

        $banner->update($data);

        $this->auditLogService->record($request->user(), 'banner.updated', "Atualizou banner '{$banner->title}'.", $banner);

        return redirect()->route('admin.banners.index')->with('status', 'Banner atualizado com sucesso.');
    }

    public function destroy(Request $request, Banner $banner): RedirectResponse
    {
        Gate::authorize('delete', $banner);

        $title = $banner->title;
        $this->imageOptimizer->delete($banner->image_path);
        $banner->delete();

        $this->auditLogService->record($request->user(), 'banner.deleted', "Removeu banner '{$title}'.", $banner);

        return redirect()->route('admin.banners.index')->with('status', 'Banner removido com sucesso.');
    }
}
