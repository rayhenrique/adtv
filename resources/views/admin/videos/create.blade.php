@extends('layouts.admin')

@section('title', 'Novo Vídeo')
@section('page_title', 'Novo Vídeo — TV AD')

@section('content')
<form method="POST" action="{{ route('admin.videos.store') }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf
    <x-ui.input label="URL ou ID do YouTube" name="youtube_url" required placeholder="https://www.youtube.com/watch?v=..." />
    <x-ui.input label="Título" name="title" required />
    <div>
        <label for="description" class="block text-sm font-medium text-slate-700">Descrição</label>
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('description') }}</textarea>
    </div>
    <x-ui.input label="Data de Publicação" name="published_at" type="datetime-local" />
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1"> Destacar na Home (TV AD)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" checked> Publicado</label>
    </div>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar Vídeo</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.videos.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
