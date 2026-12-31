@extends('layouts.admin')

@section('title', 'Banners')
@section('page_title', 'Banners')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-ink-600">Banners do Hero Slider e da campanha lateral na página inicial.</p>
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
                        <img src="{{ asset('storage/'.$banner->image_path) }}" alt="" class="h-9 w-16 rounded object-cover border border-slate-200">
                        <span class="font-medium text-ink-900">{{ $banner->title }}</span>
                    </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $banner->position->label() }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $banner->display_order }}</td>
                <td class="px-4 py-3"><x-ui.badge :color="$banner->is_active ? 'emerald' : 'slate'">{{ $banner->is_active ? 'Ativo' : 'Inativo' }}</x-ui.badge></td>
                <td class="px-4 py-3">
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
</div>
@endsection
