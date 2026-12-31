@extends('layouts.admin')

@section('title', 'Revisar: '.$post->title)
@section('page_title', 'Revisão de Matéria')

@section('content')
<div class="max-w-4xl space-y-6">
    <a href="{{ route('admin.review.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-900 hover:text-brand-600">
        <x-ui.icon name="arrow-left" class="h-3.5 w-3.5" />
        <span>Voltar para Fila de Revisão</span>
    </a>

    <div class="rounded-lg border border-slate-200 bg-white p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <div class="flex items-center gap-2">
                    <x-ui.badge color="blue">{{ $post->type->label() }}</x-ui.badge>
                    <x-ui.badge :color="$post->status->badgeColor()">{{ $post->status->label() }}</x-ui.badge>
                </div>
                <h2 class="mt-2 font-display text-xl font-extrabold text-ink-900">{{ $post->title }}</h2>
                <p class="mt-1 text-xs text-ink-600">
                    Enviado por <strong class="text-ink-900">{{ $post->creator?->name }}</strong>
                    @if ($post->congregation) &middot; {{ $post->congregation->name }} @endif
                    @if ($post->category) &middot; {{ $post->category->name }} @endif
                </p>
            </div>
            <x-ui.button variant="secondary" size="sm" :href="route('admin.posts.edit', $post)">
                <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                <span>Editar antes de aprovar</span>
            </x-ui.button>
        </div>

        @if ($post->excerpt)
            <p class="rounded-md border border-slate-200 bg-surface-subtle p-3.5 text-sm text-ink-600">{{ $post->excerpt }}</p>
        @endif

        @if ($post->cover_image_path)
            <img src="{{ asset('storage/'.$post->cover_image_path) }}" alt="{{ $post->title }}" class="max-h-80 w-full rounded-lg object-cover">
        @endif

        <div class="prose-editorial">
            {!! $post->renderedContent() !!}
        </div>

        @if ($post->images->isNotEmpty())
            <div class="pt-4 border-t border-slate-200">
                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-400 mb-3">Galeria de Fotos ({{ $post->images->count() }})</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($post->images as $img)
                        <img src="{{ asset('storage/'.$img->image_path) }}" alt="{{ $img->caption ?? $post->title }}" class="aspect-square w-full rounded-md object-cover border border-slate-200">
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="rounded-lg border border-[#A7F3D0] bg-[#ECFDF5]/60 p-5 space-y-3">
            <h3 class="font-display text-sm font-bold text-[#047857]">Aprovar e Publicar</h3>
            <p class="text-xs text-[#047857]/90">A publicação será liberada imediatamente no portal público.</p>
            <form method="POST" action="{{ route('admin.review.approve', $post) }}">
                @csrf
                <x-ui.button type="submit" variant="success">
                    <x-ui.icon name="check" class="h-4 w-4" />
                    <span>Aprovar e Publicar</span>
                </x-ui.button>
            </form>
        </div>

        <div class="rounded-lg border border-[#FECACA] bg-[#FEF2F2]/60 p-5 space-y-3">
            <h3 class="font-display text-sm font-bold text-[#B91C1C]">Devolver para Ajustes</h3>
            <form method="POST" action="{{ route('admin.review.reject', $post) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="review_notes" class="block text-xs font-semibold text-[#B91C1C]">Motivo / orientações *</label>
                    <textarea id="review_notes" name="review_notes" rows="3" required class="mt-1 block w-full rounded-md border border-[#FECACA] bg-white px-3 py-2 text-sm text-ink-900 focus:border-rose-500 focus:outline-none">{{ old('review_notes') }}</textarea>
                </div>
                <x-ui.button type="submit" variant="danger">Devolver ao Correspondente</x-ui.button>
            </form>
        </div>
    </div>
</div>
@endsection
