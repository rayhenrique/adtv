<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ContactMessage::class);

        $messages = ContactMessage::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.messages.index', [
            'messages' => $messages,
            'statuses' => ContactMessageStatus::cases(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        Gate::authorize('view', $message);

        if ($message->status === ContactMessageStatus::Unread && Gate::allows('update', $message)) {
            $message->update([
                'status' => ContactMessageStatus::Read,
                'read_at' => now(),
            ]);
        }

        return view('admin.messages.show', [
            'message' => $message,
        ]);
    }

    public function archive(Request $request, ContactMessage $message): RedirectResponse
    {
        Gate::authorize('update', $message);

        $message->update([
            'status' => ContactMessageStatus::Archived,
            'read_at' => $message->read_at ?? now(),
        ]);

        $this->auditLogService->record($request->user(), 'contact_message.archived', "Arquivou mensagem de '{$message->name}'.", $message);

        return redirect()->route('admin.messages.index')->with('status', 'Mensagem arquivada.');
    }

    public function destroy(Request $request, ContactMessage $message): RedirectResponse
    {
        Gate::authorize('delete', $message);

        $sender = $message->name;
        $message->delete();

        $this->auditLogService->record($request->user(), 'contact_message.deleted', "Excluiu mensagem de '{$sender}'.", $message);

        return redirect()->route('admin.messages.index')->with('status', 'Mensagem excluída.');
    }
}
