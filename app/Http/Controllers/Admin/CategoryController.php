<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        return view('admin.categories.index', [
            'categories' => Category::query()->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $data['show_in_menu'] = $request->boolean('show_in_menu', true);
        $data['is_active'] = $request->boolean('is_active', true);

        $category = Category::query()->create($data);

        $this->auditLogService->record($request->user(), 'category.created', "Criou categoria '{$category->name}'.", $category);

        return redirect()->route('admin.categories.index')->with('status', 'Categoria criada com sucesso.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $data['show_in_menu'] = $request->boolean('show_in_menu');
        $data['is_active'] = $request->boolean('is_active');

        $category->update($data);

        $this->auditLogService->record($request->user(), 'category.updated', "Atualizou categoria '{$category->name}'.", $category);

        return redirect()->route('admin.categories.index')->with('status', 'Categoria atualizada com sucesso.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $name = $category->name;
        $category->delete();

        $this->auditLogService->record($request->user(), 'category.deleted', "Removeu categoria '{$name}'.", $category);

        return redirect()->route('admin.categories.index')->with('status', 'Categoria removida com sucesso.');
    }
}
