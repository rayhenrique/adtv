@extends('layouts.admin')

@section('title', 'Editar Autor')
@section('page_title', 'Editar Autor / Colunista')

@section('content')
<form method="POST" action="{{ route('admin.authors.update', $author) }}" enctype="multipart/form-data" class="max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf @method('PUT')
    <x-ui.input label="Nome" name="name" :value="$author->name" required />
    <x-ui.input label="Cargo / Ministério" name="role_title" :value="$author->role_title" />
    <div>
        <label for="bio" class="block text-sm font-medium text-slate-700">Minibiografia</label>
        <textarea id="bio" name="bio" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('bio', $author->bio) }}</textarea>
    </div>
    <div>
        <label for="photo" class="block text-sm font-medium text-slate-700">Nova Foto (opcional)</label>
        <input id="photo" name="photo" type="file" accept="image/*" class="mt-1 block w-full text-xs text-slate-600">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $author->is_active))> Ativo</label>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar Alterações</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.authors.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
