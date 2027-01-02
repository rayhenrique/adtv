<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CongregationRequest;
use App\Models\Congregation;
use App\Services\AuditLogService;
use App\Services\HtmlSanitizerService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CongregationController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Congregation::class);

        return view('admin.congregations.index', [
            'congregations' => Congregation::query()->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Congregation::class);

        return view('admin.congregations.create');
    }

    public function store(CongregationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $sanitizedDescription = isset($data['description'])
            ? $this->htmlSanitizer->sanitize((string) $data['description'])
            : '';
        $data['description'] = $sanitizedDescription !== '' ? $sanitizedDescription : null;
        $data['is_headquarters'] = $request->boolean('is_headquarters');
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->imageOptimizer->optimizeUpload($request->file('photo'), 'congregations', 'congregation');
        }
        unset($data['photo']);

        $congregation = Congregation::query()->create($data);

        $this->auditLogService->record($request->user(), 'congregation.created', "Cadastrou congregação '{$congregation->name}'.", $congregation);

        return redirect()->route('admin.congregations.index')->with('status', 'Congregação cadastrada com sucesso.');
    }

    public function edit(Congregation $congregation): View
    {
        Gate::authorize('update', $congregation);

        return view('admin.congregations.edit', ['congregation' => $congregation]);
    }

    public function update(CongregationRequest $request, Congregation $congregation): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        $sanitizedDescription = isset($data['description'])
            ? $this->htmlSanitizer->sanitize((string) $data['description'])
            : '';
        $data['description'] = $sanitizedDescription !== '' ? $sanitizedDescription : null;
        $data['is_headquarters'] = $request->boolean('is_headquarters');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            $this->imageOptimizer->delete($congregation->photo_path);
            $data['photo_path'] = $this->imageOptimizer->optimizeUpload($request->file('photo'), 'congregations', 'congregation');
        }
        unset($data['photo']);

        $congregation->update($data);

        $this->auditLogService->record($request->user(), 'congregation.updated', "Atualizou congregação '{$congregation->name}'.", $congregation);

        return redirect()->route('admin.congregations.index')->with('status', 'Congregação atualizada com sucesso.');
    }

    public function destroy(Request $request, Congregation $congregation): RedirectResponse
    {
        Gate::authorize('delete', $congregation);

        $name = $congregation->name;
        $congregation->delete();

        $this->auditLogService->record($request->user(), 'congregation.deleted', "Removeu congregação '{$name}'.", $congregation);

        return redirect()->route('admin.congregations.index')->with('status', 'Congregação removida com sucesso.');
    }
}
