<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuthorRequest;
use App\Models\Author;
use App\Services\AuditLogService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function __construct(
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Author::class);

        return view('admin.authors.index', [
            'authors' => Author::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Author::class);

        return view('admin.authors.create');
    }

    public function store(AuthorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->imageOptimizer->optimizeUpload($request->file('photo'), 'authors', 'avatar');
        }
        unset($data['photo']);

        $author = Author::query()->create($data);

        $this->auditLogService->record($request->user(), 'author.created', "Cadastrou autor '{$author->name}'.", $author);

        return redirect()->route('admin.authors.index')->with('status', 'Autor cadastrado com sucesso.');
    }

    public function edit(Author $author): View
    {
        Gate::authorize('update', $author);

        return view('admin.authors.edit', ['author' => $author]);
    }

    public function update(AuthorRequest $request, Author $author): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            $this->imageOptimizer->delete($author->photo_path);
            $data['photo_path'] = $this->imageOptimizer->optimizeUpload($request->file('photo'), 'authors', 'avatar');
        }
        unset($data['photo']);

        $author->update($data);

        $this->auditLogService->record($request->user(), 'author.updated', "Atualizou autor '{$author->name}'.", $author);

        return redirect()->route('admin.authors.index')->with('status', 'Autor atualizado com sucesso.');
    }

    public function destroy(Request $request, Author $author): RedirectResponse
    {
        Gate::authorize('delete', $author);

        $name = $author->name;
        $this->imageOptimizer->delete($author->photo_path);
        $author->delete();

        $this->auditLogService->record($request->user(), 'author.deleted', "Removeu autor '{$name}'.", $author);

        return redirect()->route('admin.authors.index')->with('status', 'Autor removido com sucesso.');
    }
}
