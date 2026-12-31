@extends('layouts.admin')

@section('title', 'Editar Vídeo')
@section('page_title', 'Editar Vídeo — TV AD')

@section('content')
<form method="POST" action="{{ route('admin.videos.update', $video) }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf @method('PUT')
    <x-ui.input label="URL ou ID do YouTube" name="youtube_url" :value="$video->youtube_id" required />
    <x-ui.input label="Título" name="title" :value="$video->title" required />
    <div>
        <label for="description" class="block text-sm font-medium text-slate-700">Descrição</label>
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('description', $video->description) }}</textarea>
    </div>
    <x-ui.input label="Data de Publicação" name="published_at" type="datetime-local" :value="$video->published_at?->format('Y-m-d\TH:i')" />
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $video->is_featured))> Destacar na Home (TV AD)</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $video->is_published))> Publicado</label>
    </div>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar Alterações</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.videos.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
