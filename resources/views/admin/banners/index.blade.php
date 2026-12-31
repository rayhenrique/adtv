@extends('layouts.admin')

@section('title', 'Banners')
@section('page_title', 'Banners')

@section('content')
<div class="space-y-8">
    {{-- Seção 1: Banners Cadastrados --}}
    <section class="space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="font-display text-sm font-bold text-ink-900">Banners Cadastrados</h2>
                <p class="text-xs text-ink-600">Artes cadastradas manualmente para o Hero Slider e para a campanha lateral na página inicial.</p>
            </div>
            <x-ui.button :href="route('admin.banners.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                <span>Novo Banner</span>
            </x-ui.button>
        </div>

        <x-ui.table :headers="['Banner', 'Posição', 'Ordem', 'Status', 'Ações']">
            @forelse ($banners as $banner)
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/'.$banner->image_path) }}" alt="" class="h-9 w-16 shrink-0 rounded object-cover border border-slate-200">
                            <span class="font-medium text-ink-900">{{ $banner->title }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $banner->position->label() }}</td>
                    <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">{{ $banner->display_order }}</td>
                    <td class="px-4 py-3 whitespace-nowrap"><x-ui.badge :color="$banner->is_active ? 'emerald' : 'slate'">{{ $banner->is_active ? 'Ativo' : 'Inativo' }}</x-ui.badge></td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <x-ui.button variant="secondary" size="xs" :href="route('admin.banners.edit', $banner)">
                                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                <span>Editar</span>
                            </x-ui.button>
                            <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Remover banner?');">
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
                            icon="image"
                            title="Nenhum banner cadastrado"
                            description="Adicione banners para o Hero Slider ou para o espaço lateral de campanhas."
                            action-label="Novo Banner"
                            :action-href="route('admin.banners.create')"
                        />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
        {{ $banners->links() }}
    </section>

    {{-- Seção 2: Publicações em Destaque no Hero Slider --}}
    <section class="space-y-4 border-t border-slate-200 pt-6">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-display text-sm font-bold text-ink-900">Publicações em Destaque no Hero Slider</h2>
                    <x-ui.badge color="blue">{{ $heroPosts->count() }}</x-ui.badge>
                </div>
                <p class="mt-0.5 text-xs text-ink-600">
                    Notícias e publicações marcadas para aparecer automaticamente no carrossel do topo da página inicial (até {{ \App\Services\HomeDataService::HERO_POSTS_LIMIT }} mais recentes).
                </p>
            </div>
            <x-ui.button variant="secondary" size="sm" :href="route('admin.posts.index')">
                <x-ui.icon name="file-text" class="h-3.5 w-3.5" />
                <span>Ver Publicações</span>
            </x-ui.button>
        </div>

        <x-ui.table :headers="['Publicação', 'Tipo / Categoria', 'Status', 'Ações']">
            @forelse ($heroPosts as $heroPost)
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            @if ($heroPost->cover_image_path)
                                <img src="{{ asset('storage/'.$heroPost->cover_image_path) }}" alt="" class="h-9 w-16 shrink-0 rounded object-cover border border-slate-200">
                            @else
                                <div class="flex h-9 w-16 shrink-0 items-center justify-center rounded border border-slate-200 bg-brand-50 font-display text-[10px] font-bold text-brand-900">
                                    ADTV
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="font-medium text-ink-900 line-clamp-1">{{ $heroPost->title }}</p>
                                @if ($heroPost->published_at)
                                    <p class="text-[11px] text-ink-400">Publicado em {{ $heroPost->published_at->format('d/m/Y \à\s H:i') }}</p>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-xs text-ink-600 whitespace-nowrap">
                        <span class="font-medium text-ink-900">{{ $heroPost->type->label() }}</span>
                        @if ($heroPost->category)
                            <span class="text-ink-400">&middot; {{ $heroPost->category->name }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <x-ui.badge :color="$heroPost->status->badgeColor()">{{ $heroPost->status->label() }}</x-ui.badge>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <x-ui.button variant="secondary" size="xs" :href="route('admin.posts.edit', $heroPost)">
                                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                <span>Editar publicação</span>
                            </x-ui.button>
                            <form
                                method="POST"
                                action="{{ route('admin.banners.hero-posts.remove', $heroPost) }}"
                                onsubmit="return confirm('Remover esta publicação do destaque principal no topo da página inicial? A publicação continuará no ar normalmente.');"
                            >
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="ghost" size="xs" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                    <x-ui.icon name="close" class="h-3.5 w-3.5" />
                                    <span>Remover do Hero</span>
                                </x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">
                        <x-ui.empty-state
                            icon="star"
                            title="Nenhuma publicação destacada no Hero Slider"
                            description="Ao editar uma notícia ou publicação, marque a opção 'Destacar no Hero Slider' para exibi-la no topo da página inicial."
                            action-label="Ir para Publicações"
                            :action-href="route('admin.posts.index')"
                        />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    </section>
</div>
@endsection
