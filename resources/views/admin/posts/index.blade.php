@extends('layouts.admin')

@section('title', 'Publicações')
@section('page_title', auth()->user()->isCorrespondente() ? 'Meus Envios' : 'Publicações')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.posts.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <x-ui.icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-400" />
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Buscar por título..."
                    class="h-9 w-56 rounded-md border border-slate-300 bg-white pl-8 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:outline-none"
                >
            </div>
            <select name="type" class="form-select-clean h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                <option value="">Todos os tipos</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select-clean h-9 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                <option value="">Todos os status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary">Filtrar</x-ui.button>
        </form>

        <x-ui.button :href="route('admin.posts.create')">
            <x-ui.icon name="plus" class="h-4 w-4" />
            <span>Nova Publicação</span>
        </x-ui.button>
    </div>

    <x-ui.table :headers="['Publicação', 'Tipo', 'Categoria', 'Status', 'Autor', 'Ações']">
        @forelse ($posts as $post)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        @if ($post->cover_image_path)
                            <img src="{{ asset('storage/'.$post->cover_image_path) }}" alt="" class="h-9 w-12 shrink-0 rounded object-cover border border-slate-200">
                        @endif
                        <div class="min-w-0">
                            <p class="font-medium text-ink-900 line-clamp-1">{{ $post->title }}</p>
                            @if ($post->review_notes && $post->status->value === 'rejected')
                                <p class="mt-0.5 text-xs text-[#B91C1C]">Devolução: {{ $post->review_notes }}</p>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $post->type->label() }}</td>
                <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $post->category?->name ?? '—' }}</td>
                <td class="px-4 py-3 whitespace-nowrap"><x-ui.badge :color="$post->status->badgeColor()">{{ $post->status->label() }}</x-ui.badge></td>
                <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $post->creator?->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">
                    <div class="flex items-center gap-1.5">
                        @can('update', $post)
                            <x-ui.button variant="secondary" size="xs" :href="route('admin.posts.edit', $post)" title="Editar">
                                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                <span>Editar</span>
                            </x-ui.button>
                        @endcan
                        @can('submitForReview', $post)
                            <form method="POST" action="{{ route('admin.posts.submit', $post) }}">
                                @csrf
                                <x-ui.button type="submit" size="xs">Enviar p/ Revisão</x-ui.button>
                            </form>
                        @endcan
                        @can('delete', $post)
                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Confirma remover esta publicação?');">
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
                    <x-ui.empty-state
                        icon="file-text"
                        title="Nenhuma publicação encontrada"
                        description="Comece cadastrando uma notícia, artigo ou relatório de missões."
                        action-label="Nova Publicação"
                        :action-href="route('admin.posts.create')"
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    {{ $posts->links() }}
</div>
@endsection
