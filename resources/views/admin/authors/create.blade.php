@extends('layouts.admin')

@section('title', 'Novo Autor')
@section('page_title', 'Novo Autor / Colunista')

@section('content')
<form method="POST" action="{{ route('admin.authors.store') }}" enctype="multipart/form-data" class="max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf
    <x-ui.input label="Nome" name="name" required />
    <x-ui.input label="Cargo / Ministério" name="role_title" placeholder="Ex.: Pastor-Presidente, Presbítero" />
    <div>
        <label for="bio" class="block text-sm font-medium text-slate-700">Minibiografia</label>
        <textarea id="bio" name="bio" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('bio') }}</textarea>
    </div>
    <div>
        <label for="photo" class="block text-sm font-medium text-slate-700">Foto (Avatar circular)</label>
        <input id="photo" name="photo" type="file" accept="image/*" class="mt-1 block w-full text-xs text-slate-600">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Ativo</label>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.authors.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
