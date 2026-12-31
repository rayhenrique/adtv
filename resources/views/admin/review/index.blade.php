@extends('layouts.admin')

@section('title', 'Fila de Revisão')
@section('page_title', 'Fila de Revisão')

@section('content')
<div class="space-y-4">
    <p class="text-xs text-ink-600">Matérias enviadas pelos correspondentes aguardando aprovação ou devolução com orientações.</p>

    <x-ui.table :headers="['Título', 'Tipo', 'Correspondente', 'Congregação', 'Categoria', 'Enviado em', 'Ação']">
        @forelse ($posts as $post)
            <tr class="hover:bg-slate-50/70 transition-colors">
                <td class="px-4 py-3 font-medium text-ink-900">{{ $post->title }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $post->type->label() }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $post->creator?->name }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $post->congregation?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-xs text-ink-600">{{ $post->category?->name ?? '—' }}</td>
                <td class="px-4 py-3 text-xs text-ink-400">{{ $post->updated_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3">
                    <x-ui.button size="xs" :href="route('admin.review.show', $post)">
                        <x-ui.icon name="eye" class="h-3.5 w-3.5" />
                        <span>Analisar</span>
                    </x-ui.button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-ui.empty-state
                        icon="check-circle"
                        title="Nenhuma matéria pendente"
                        description="Todas as matérias submetidas pelos correspondentes já foram revisadas."
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    {{ $posts->links() }}
</div>
@endsection
