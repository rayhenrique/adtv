@extends('layouts.admin')

@section('title', 'TV AD / Vídeos')
@section('page_title', 'TV AD / Vídeos')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Gerencie vídeos manuais ou sincronize automaticamente pelo Feed RSS do YouTube.</p>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.videos.sync') }}">
                @csrf
                <x-ui.button type="submit" variant="secondary">
                    <x-ui.icon name="refresh" class="h-4 w-4" />
                    <span>Sincronizar YouTube agora</span>
                </x-ui.button>
            </form>
            <x-ui.button :href="route('admin.videos.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                <span>Novo Vídeo</span>
            </x-ui.button>
        </div>
    </div>

    <x-ui.table :headers="['Vídeo', 'Origem', 'Destaque Home', 'Status', 'Data', 'Ações']">
        @forelse ($videos as $video)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $video->title }}</td>
                <td class="px-4 py-3 text-xs uppercase text-ink-400">{{ $video->source }}</td>
                <td class="px-4 py-3">
                    @if ($video->is_featured)
                        <x-ui.badge color="blue">Destaque TV AD</x-ui.badge>
                    @else
                        <form method="POST" action="{{ route('admin.videos.feature', $video) }}">
                            @csrf
                            <x-ui.button type="submit" variant="ghost" size="xs">
                                <x-ui.icon name="star" class="h-3.5 w-3.5" />
                                <span>Destacar</span>
                            </x-ui.button>
                        </form>
                    @endif
                </td>
                <td class="px-4 py-3"><x-ui.badge :color="$video->is_published ? 'emerald' : 'slate'">{{ $video->is_published ? 'Publicado' : 'Oculto' }}</x-ui.badge></td>
                <td class="px-4 py-3 text-xs text-ink-400">{{ $video->published_at?->format('d/m/Y') }}</td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.videos.edit', $video)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.videos.destroy', $video) }}" onsubmit="return confirm('Remover vídeo?');">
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
                <td colspan="6">
                    <x-ui.empty-state
                        icon="video"
                        title="Nenhum vídeo cadastrado"
                        description="Cadastre uma transmissão do YouTube manualmente ou sincronize o canal via RSS."
                        action-label="Novo Vídeo"
                        :action-href="route('admin.videos.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $videos->links() }}
</div>
@endsection
