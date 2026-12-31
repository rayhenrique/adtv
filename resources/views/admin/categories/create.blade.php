@extends('layouts.admin')

@section('title', 'Nova Categoria')
@section('page_title', 'Nova Categoria')

@section('content')
<form method="POST" action="{{ route('admin.categories.store') }}" class="max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf
    <x-ui.input label="Nome" name="name" required />
    <x-ui.input label="Slug (opcional)" name="slug" />
    <x-ui.input label="Descrição curta (SEO)" name="description" />
    <x-ui.input label="Ordem" name="display_order" type="number" :value="10" />
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_in_menu" value="1" checked> Exibir no menu</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Ativa</label>
    </div>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.categories.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
