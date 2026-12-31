<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('portal.contact');
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        ContactMessage::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => ContactMessageStatus::Unread,
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('portal.contact')
            ->with('status', 'Mensagem enviada com sucesso! Em breve nossa secretaria entrará em contato.');
    }
}
