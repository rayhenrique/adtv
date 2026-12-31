@extends('layouts.admin')

@section('title', 'Eventos (Agenda)')
@section('page_title', 'Eventos (Agenda)')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Agenda oficial do Templo Sede e das congregações.</p>
        <x-ui.button :href="route('admin.events.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Novo Evento</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Evento', 'Data / Hora', 'Local', 'Status', 'Ações']">
        @forelse ($events as $event)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $event->title }}</td>
                <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $event->starts_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $event->congregation?->name ?? $event->location_name ?? '—' }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$event->is_published ? 'emerald' : 'slate'">{{ $event->is_published ? 'Publicado' : 'Oculto' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.events.edit', $event)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Remover evento?');">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="xs" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700" title="Excluir">
                                <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                            </x-ui.button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    <x-ui.empty-state
                        icon="calendar"
                        title="Nenhum evento cadastrado"
                        description="Cadastre congressos, cultos especiais e programações do campo."
                        action-label="Novo Evento"
                        :action-href="route('admin.events.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $events->links() }}
</div>
@endsection
