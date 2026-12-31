@extends('layouts.admin')

@section('title', 'Congregações')
@section('page_title', 'Congregações')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Templo Sede e congregações do campo eclesiástico de Teotônio Vilela.</p>
        @can('create', \App\Models\Congregation::class)
            <x-ui.button :href="route('admin.congregations.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                <span>Nova Congregação</span>
            </x-ui.button>
        @endcan
    </div>

    <x-ui.table :headers="['Congregação', 'Bairro', 'Dirigente', 'Status', 'Ações']">
        @forelse ($congregations as $cong)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">
                    <div class="flex items-center gap-2">
                        <span>{{ $cong->name }}</span>
                        @if ($cong->is_headquarters) <x-ui.badge color="blue">Sede</x-ui.badge> @endif
                    </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $cong->neighborhood }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $cong->pastor_name ?? '—' }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$cong->is_active ? 'emerald' : 'slate'">{{ $cong->is_active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        @can('update', $cong)
                            <x-ui.button variant="secondary" size="xs" :href="route('admin.congregations.edit', $cong)">
                                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                <span>Editar</span>
                            </x-ui.button>
                        @endcan
                        @can('delete', $cong)
                            <form method="POST" action="{{ route('admin.congregations.destroy', $cong) }}" onsubmit="return confirm('Remover congregação?');">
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
                <td colspan="5">
                    <x-ui.empty-state
                        icon="map-pin"
                        title="Nenhuma congregação cadastrada"
                        description="Cadastre o Templo Sede e as congregações de Teotônio Vilela."
                        action-label="Nova Congregação"
                        :action-href="route('admin.congregations.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $congregations->links() }}
</div>
@endsection
