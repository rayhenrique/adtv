@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<div class="space-y-6">
    @if ($user->isCorrespondente())
        {{-- Visão do Correspondente --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-display text-lg font-bold text-ink-900">Olá, {{ $user->name }}</h2>
                <p class="text-xs text-ink-600">Acompanhe o status editorial das matérias enviadas por você.</p>
            </div>
            <x-ui.button :href="route('admin.posts.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                <span>Nova Matéria</span>
            </x-ui.button>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-400">Rascunhos</p>
                <p class="mt-1.5 font-display text-2xl font-extrabold text-ink-900">{{ $stats['draft'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/60 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#B45309]">Em Revisão</p>
                <p class="mt-1.5 font-display text-2xl font-extrabold text-[#B45309]">{{ $stats['pending_review'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-[#FECACA] bg-[#FEF2F2]/60 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#B91C1C]">Devolvidas</p>
                <p class="mt-1.5 font-display text-2xl font-extrabold text-[#B91C1C]">{{ $stats['rejected'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-[#A7F3D0] bg-[#ECFDF5]/60 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#047857]">Publicadas</p>
                <p class="mt-1.5 font-display text-2xl font-extrabold text-[#047857]">{{ $stats['published'] ?? 0 }}</p>
            </div>
        </div>

        <x-ui.table :headers="['Título', 'Tipo', 'Status', 'Observação da Revisão', 'Ações']">
            @forelse ($myPosts as $post)
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="px-4 py-3 font-medium text-ink-900">{{ $post->title }}</td>
                    <td class="px-4 py-3 text-xs text-ink-600">{{ $post->type->label() }}</td>
                    <td class="px-4 py-3"><x-ui.badge :color="$post->status->badgeColor()">{{ $post->status->label() }}</x-ui.badge></td>
                    <td class="px-4 py-3 text-xs text-[#B91C1C] max-w-xs">{{ $post->review_notes ?? '—' }}</td>
                    <td class="px-4 py-3">
                        @can('update', $post)
                            <x-ui.button variant="secondary" size="xs" :href="route('admin.posts.edit', $post)">
                                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                <span>Editar</span>
                            </x-ui.button>
                        @else
                            <span class="text-xs text-ink-400">Bloqueado</span>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <x-ui.empty-state
                            icon="file-text"
                            title="Nenhuma matéria enviada ainda"
                            description="Crie sua primeira notícia ou artigo para enviar à equipe editorial."
                            action-label="Nova Matéria"
                            :action-href="route('admin.posts.create')"
                        />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
    @else
        {{-- Visão Admin / Editor --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-display text-lg font-bold text-ink-900">Visão Geral do Portal</h2>
                <p class="text-xs text-ink-600">Indicadores editoriais e fila de revisão dos correspondentes.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" :href="route('admin.review.index')">
                    <x-ui.icon name="inbox" class="h-4 w-4" />
                    <span>Fila de Revisão ({{ $stats['pending_review'] ?? 0 }})</span>
                </x-ui.button>
                <x-ui.button :href="route('admin.posts.create')">
                    <x-ui.icon name="plus" class="h-4 w-4" />
                    <span>Nova Publicação</span>
                </x-ui.button>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">Publicadas</span>
                    <x-ui.icon name="file-text" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold text-ink-900">{{ $stats['published_posts'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-[#FDE68A] bg-[#FFFBEB]/60 p-4">
                <div class="flex items-center justify-between text-[#B45309]">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">Fila Revisão</span>
                    <x-ui.icon name="inbox" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold text-[#B45309]">{{ $stats['pending_review'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">Eventos</span>
                    <x-ui.icon name="calendar" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold text-ink-900">{{ $stats['upcoming_events'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">Congregações</span>
                    <x-ui.icon name="map-pin" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold text-ink-900">{{ $stats['congregations'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">TV AD</span>
                    <x-ui.icon name="video" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold text-ink-900">{{ $stats['videos'] ?? 0 }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between text-ink-400">
                    <span class="text-[11px] font-semibold uppercase tracking-wider">Mensagens</span>
                    <x-ui.icon name="mail" class="h-4 w-4" />
                </div>
                <p class="mt-2 font-display text-2xl font-extrabold {{ ($stats['unread_messages'] ?? 0) > 0 ? 'text-[#B91C1C]' : 'text-ink-900' }}">{{ $stats['unread_messages'] ?? 0 }}</p>
            </div>
        </div>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-display text-sm font-bold text-ink-900">Aguardando Revisão Editorial</h3>
                <a href="{{ route('admin.review.index') }}" class="text-xs font-semibold text-brand-900 hover:underline">Ver fila completa</a>
            </div>

            <x-ui.table :headers="['Título', 'Correspondente', 'Congregação', 'Enviado em', 'Ação']">
                @forelse ($pendingPosts as $post)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-4 py-3 font-medium text-ink-900">{{ $post->title }}</td>
                        <td class="px-4 py-3 text-xs text-ink-600">{{ $post->creator?->name }}</td>
                        <td class="px-4 py-3 text-xs text-ink-600">{{ $post->congregation?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs text-ink-400">{{ $post->updated_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.button size="xs" :href="route('admin.review.show', $post)">
                                <x-ui.icon name="eye" class="h-3.5 w-3.5" />
                                <span>Revisar</span>
                            </x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-ui.empty-state
                                icon="check-circle"
                                title="Fila de revisão em dia"
                                description="Não há matérias de correspondentes aguardando aprovação no momento."
                            />
                        </td>
                    </tr>
                @endforelse
            </x-ui.table>
        </div>
    @endif
</div>
@endsection
