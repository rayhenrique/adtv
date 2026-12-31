@extends('layouts.admin')

@section('title', 'Editar Categoria')
@section('page_title', 'Editar Categoria')

@section('content')
<form method="POST" action="{{ route('admin.categories.update', $category) }}" class="max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf @method('PUT')
    <x-ui.input label="Nome" name="name" :value="$category->name" required />
    <x-ui.input label="Slug" name="slug" :value="$category->slug" />
    <x-ui.input label="Descrição curta (SEO)" name="description" :value="$category->description" />
    <x-ui.input label="Ordem" name="display_order" type="number" :value="$category->display_order" />
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_in_menu" value="1" @checked(old('show_in_menu', $category->show_in_menu))> Exibir no menu</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Ativa</label>
    </div>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar Alterações</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.categories.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
