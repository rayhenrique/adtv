@extends('layouts.admin')

@section('title', 'Autores / Colunistas')
@section('page_title', 'Autores / Colunistas')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Pastores, professores e colunistas exibidos nos Artigos e Lições Bíblicas.</p>
        <x-ui.button :href="route('admin.authors.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Novo Autor</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Autor', 'Cargo / Ministério', 'Status', 'Ações']">
        @forelse ($authors as $author)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        @if ($author->photo_path)
                            <img src="{{ asset('storage/'.$author->photo_path) }}" alt="" class="h-8 w-8 rounded-full object-cover border border-slate-200">
                        @endif
                        <span class="font-medium text-ink-900">{{ $author->name }}</span>
                    </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $author->role_title ?? '—' }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$author->is_active ? 'emerald' : 'slate'">{{ $author->is_active ? 'Ativo' : 'Inativo' }}</x-ui.badge></td>
                <td class="px-4 py-3">
                    <div class="flex items-center gap-1.5">
                        <x-ui.button variant="secondary" size="xs" :href="route('admin.authors.edit', $author)">
                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                            <span>Editar</span>
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.authors.destroy', $author) }}" onsubmit="return confirm('Remover autor?');">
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
                <td colspan="4">
                    <x-ui.empty-state
                        icon="user"
                        title="Nenhum autor cadastrado"
                        description="Cadastre pastores e colunistas para assinar artigos e devocionais."
                        action-label="Novo Autor"
                        :action-href="route('admin.authors.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>
    {{ $authors->links() }}
</div>
@endsection
