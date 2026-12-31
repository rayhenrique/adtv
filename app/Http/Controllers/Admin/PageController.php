<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PageMenuGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\AuditLogService;
use App\Services\HtmlSanitizerService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Page::class);

        return view('admin.pages.index', [
            'pages' => Page::query()->with('updatedBy:id,name')->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Page::class);

        return view('admin.pages.create', [
            'menuGroups' => PageMenuGroup::cases(),
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        $data['content'] = $this->htmlSanitizer->sanitize((string) $data['content']);
        $data['is_published'] = $request->boolean('is_published', true);
        $data['updated_by'] = $request->user()->getKey();

        if ($request->hasFile('cover_image')) {
            $data['cover_image_path'] = $this->imageOptimizer->optimizeUpload($request->file('cover_image'), 'pages', 'page');
        }
        unset($data['cover_image']);

        $page = Page::query()->create($data);

        $this->auditLogService->record($request->user(), 'page.created', "Criou página institucional '{$page->title}'.", $page);

        return redirect()->route('admin.pages.index')->with('status', 'Página criada com sucesso.');
    }

    public function edit(Page $page): View
    {
        Gate::authorize('update', $page);

        return view('admin.pages.edit', [
            'page' => $page,
            'menuGroups' => PageMenuGroup::cases(),
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        $data['content'] = $this->htmlSanitizer->sanitize((string) $data['content']);
        $data['is_published'] = $request->boolean('is_published');
        $data['updated_by'] = $request->user()->getKey();

        if ($request->hasFile('cover_image')) {
            $this->imageOptimizer->delete($page->cover_image_path);
            $data['cover_image_path'] = $this->imageOptimizer->optimizeUpload($request->file('cover_image'), 'pages', 'page');
        }
        unset($data['cover_image']);

        $page->update($data);

        $this->auditLogService->record($request->user(), 'page.updated', "Atualizou página institucional '{$page->title}'.", $page);

        return redirect()->route('admin.pages.index')->with('status', 'Página atualizada com sucesso.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        Gate::authorize('delete', $page);

        $title = $page->title;
        $this->imageOptimizer->delete($page->cover_image_path);
        $page->delete();

        $this->auditLogService->record($request->user(), 'page.deleted', "Removeu página institucional '{$title}'.", $page);

        return redirect()->route('admin.pages.index')->with('status', 'Página removida com sucesso.');
    }
}
