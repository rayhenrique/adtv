@extends('layouts.admin')

@section('title', 'Páginas Institucionais')
@section('page_title', 'Páginas Institucionais')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Histórico, Cremos, Diretoria, Galeria de Pastores, Departamentos e LGPD.</p>
        <x-ui.button :href="route('admin.pages.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Nova Página</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Título', 'URL', 'Local no Menu', 'Status', 'Ações']">
        @forelse ($pages as $page)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $page->title }}</td>
                <td class="px-4 py-3 font-mono text-xs text-ink-400">/pagina/{{ $page->slug }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $page->menu_group->label() }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$page->is_published ? 'emerald' : 'slate'">{{ $page->is_published ? 'Publicada' : 'Rascunho' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.pages.edit', $page)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Remover página?');">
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
                        icon="file"
                        title="Nenhuma página cadastrada"
                        description="Crie páginas institucionais para o menu superior ou rodapé."
                        action-label="Nova Página"
                        :action-href="route('admin.pages.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $pages->links() }}
</div>
@endsection
