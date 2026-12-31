@extends('layouts.admin')

@section('title', 'Categorias')
@section('page_title', 'Categorias')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Categorias editoriais exibidas nos filtros e no dropdown de Notícias.</p>
        <x-ui.button :href="route('admin.categories.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Nova Categoria</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Nome', 'Slug', 'No Menu', 'Ordem', 'Status', 'Ações']">
        @forelse ($categories as $category)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $category->name }}</td>
                <td class="px-4 py-3 font-mono text-xs text-ink-400">{{ $category->slug }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $category->show_in_menu ? 'Sim' : 'Não' }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $category->display_order }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$category->is_active ? 'emerald' : 'slate'">{{ $category->is_active ? 'Ativa' : 'Inativa' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.categories.edit', $category)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Remover categoria?');">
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
                        icon="folder"
                        title="Nenhuma categoria cadastrada"
                        description="Crie categorias para organizar as notícias do portal."
                        action-label="Nova Categoria"
                        :action-href="route('admin.categories.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $categories->links() }}
</div>
@endsection
