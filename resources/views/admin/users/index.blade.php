@extends('layouts.admin')

@section('title', 'Usuários')
@section('page_title', 'Usuários & Perfis')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Gerencie administradores, editores e correspondentes das congregações.</p>
        <x-ui.button :href="route('admin.users.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Novo Usuário</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Usuário', 'E-mail', 'Perfil', 'Congregação', 'Status', 'Ações']">
        @forelse ($users as $u)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $u->name }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $u->email }}</td>
                <td class="px-4 py-3"><x-ui.badge color="blue">{{ $u->role->label() }}</x-ui.badge></td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $u->congregation?->name ?? '—' }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$u->is_active ? 'emerald' : 'rose'">{{ $u->is_active ? 'Ativo' : 'Bloqueado' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.users.edit', $u)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        @can('delete', $u)
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Remover usuário?');">
                                @csrf @method('DELETE')
                                <x-ui.button type="submit" variant="ghost" size="xs" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700" title="Excluir">
                                    <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                </x-ui.button>
                            </form>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state icon="users" title="Nenhum usuário cadastrado" action-label="Novo Usuário" :action-href="route('admin.users.create')" />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $users->links() }}
</div>
@endsection
