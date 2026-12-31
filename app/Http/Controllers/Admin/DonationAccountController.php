<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\DonationAccountType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DonationAccountRequest;
use App\Models\DonationAccount;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DonationAccountController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', DonationAccount::class);

        return view('admin.donations.index', [
            'accounts' => DonationAccount::query()->ordered()->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', DonationAccount::class);

        return view('admin.donations.create', [
            'types' => DonationAccountType::cases(),
        ]);
    }

    public function store(DonationAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $account = DonationAccount::query()->create($data);

        $this->auditLogService->record($request->user(), 'donation_account.created', "Cadastrou conta/PIX '{$account->institution_name}'.", $account);

        return redirect()->route('admin.donations.index')->with('status', 'Conta/PIX cadastrada com sucesso.');
    }

    public function edit(DonationAccount $donation): View
    {
        Gate::authorize('update', $donation);

        return view('admin.donations.edit', [
            'account' => $donation,
            'types' => DonationAccountType::cases(),
        ]);
    }

    public function update(DonationAccountRequest $request, DonationAccount $donation): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $donation->update($data);

        $this->auditLogService->record($request->user(), 'donation_account.updated', "Atualizou conta/PIX '{$donation->institution_name}'.", $donation);

        return redirect()->route('admin.donations.index')->with('status', 'Conta/PIX atualizada com sucesso.');
    }

    public function destroy(Request $request, DonationAccount $donation): RedirectResponse
    {
        Gate::authorize('delete', $donation);

        $name = $donation->institution_name;
        $donation->delete();

        $this->auditLogService->record($request->user(), 'donation_account.deleted', "Removeu conta/PIX '{$name}'.", $donation);

        return redirect()->route('admin.donations.index')->with('status', 'Conta/PIX removida com sucesso.');
    }
}
