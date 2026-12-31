@extends('layouts.admin')

@section('title', 'Novo Evento')
@section('page_title', 'Novo Evento')

@section('content')
<form method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @csrf
    <div class="lg:col-span-8 rounded-lg border border-slate-200 bg-white p-5 space-y-4">
        <x-ui.input label="Título do Evento" name="title" required />
        <x-ui.input label="Resumo curto" name="excerpt" />
        <div>
            <label for="description" class="block text-xs font-semibold text-ink-600">Descrição completa</label>
            <textarea id="description" name="description" rows="6" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink-900">{{ old('description') }}</textarea>
        </div>
        <x-ui.input label="Link Externo (inscrição ou transmissão)" name="external_url" type="url" />
    </div>

    <div class="lg:col-span-4 space-y-5">
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <h3 class="font-display text-sm font-bold text-ink-900">Data, Local &amp; Cartaz</h3>
            <x-ui.input label="Início" name="starts_at" type="datetime-local" required />
            <x-ui.input label="Término (opcional)" name="ends_at" type="datetime-local" />
            <div>
                <label for="congregation_id" class="block text-xs font-semibold text-ink-600">Congregação</label>
                <select id="congregation_id" name="congregation_id" class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                    <option value="">Outro local</option>
                    @foreach ($congregations as $cong)
                        <option value="{{ $cong->id }}">{{ $cong->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.input label="Local Alternativo" name="location_name" />
            <div>
                <label for="cover_image" class="block text-xs font-semibold text-ink-600">Cartaz / Arte</label>
                <input id="cover_image" name="cover_image" type="file" accept="image/*" class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:text-xs file:font-semibold">
                @error('cover_image')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            @include('admin.events._dimension-guide')
            <label class="flex items-center gap-2 text-xs font-medium text-ink-900 pt-1 border-t border-slate-100"><input type="checkbox" name="is_published" value="1" checked class="rounded border-slate-300"> Publicado</label>
        </div>
        <div class="flex gap-2">
            <x-ui.button type="submit" class="flex-1">Salvar Evento</x-ui.button>
            <x-ui.button variant="secondary" :href="route('admin.events.index')">Cancelar</x-ui.button>
        </div>
    </div>
</form>
@endsection
