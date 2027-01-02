<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventRequest;
use App\Models\Congregation;
use App\Models\Event;
use App\Services\AuditLogService;
use App\Services\HtmlSanitizerService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly ImageOptimizationService $imageOptimizer,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Event::class);

        return view('admin.events.index', [
            'events' => Event::query()
                ->with(['congregation:id,name'])
                ->orderByDesc('starts_at')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('admin.events.create', [
            'congregations' => Congregation::query()->active()->ordered()->get(),
        ]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        $sanitizedDescription = isset($data['description'])
            ? $this->htmlSanitizer->sanitize((string) $data['description'])
            : '';
        $data['description'] = $sanitizedDescription !== '' ? $sanitizedDescription : null;
        $data['is_published'] = $request->boolean('is_published', true);
        $data['created_by'] = $request->user()->getKey();

        if ($request->hasFile('cover_image')) {
            $data['cover_image_path'] = $this->imageOptimizer->optimizeUpload($request->file('cover_image'), 'events', 'event');
        }
        unset($data['cover_image']);

        $event = Event::query()->create($data);

        $this->auditLogService->record($request->user(), 'event.created', "Cadastrou evento '{$event->title}'.", $event);

        return redirect()->route('admin.events.index')->with('status', 'Evento cadastrado com sucesso.');
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('admin.events.edit', [
            'event' => $event,
            'congregations' => Congregation::query()->active()->ordered()->get(),
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        $sanitizedDescription = isset($data['description'])
            ? $this->htmlSanitizer->sanitize((string) $data['description'])
            : '';
        $data['description'] = $sanitizedDescription !== '' ? $sanitizedDescription : null;
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('cover_image')) {
            $this->imageOptimizer->delete($event->cover_image_path);
            $data['cover_image_path'] = $this->imageOptimizer->optimizeUpload($request->file('cover_image'), 'events', 'event');
        }
        unset($data['cover_image']);

        $event->update($data);

        $this->auditLogService->record($request->user(), 'event.updated', "Atualizou evento '{$event->title}'.", $event);

        return redirect()->route('admin.events.index')->with('status', 'Evento atualizado com sucesso.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $title = $event->title;
        $event->delete();

        $this->auditLogService->record($request->user(), 'event.deleted', "Removeu evento '{$title}'.", $event);

        return redirect()->route('admin.events.index')->with('status', 'Evento removido com sucesso.');
    }
}
