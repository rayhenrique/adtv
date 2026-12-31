<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Congregation;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->with('congregation:id,name')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => UserRole::cases(),
            'congregations' => Congregation::query()->active()->ordered()->get(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $managedUser = User::query()->create($data);

        $this->auditLogService->record(
            $request->user(),
            'user.created',
            "Cadastrou usuário '{$managedUser->name}' ({$managedUser->role->value}).",
            $managedUser,
        );

        return redirect()->route('admin.users.index')->with('status', 'Usuário criado com sucesso.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.edit', [
            'managedUser' => $user,
            'roles' => UserRole::cases(),
            'congregations' => Congregation::query()->active()->ordered()->get(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        $this->auditLogService->record(
            $request->user(),
            'user.updated',
            "Atualizou usuário '{$user->name}' ({$user->role->value}).",
            $user,
        );

        return redirect()->route('admin.users.index')->with('status', 'Usuário atualizado com sucesso.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->delete();

        $this->auditLogService->record($request->user(), 'user.deleted', "Removeu usuário '{$name}'.", $user);

        return redirect()->route('admin.users.index')->with('status', 'Usuário removido com sucesso.');
    }
}
