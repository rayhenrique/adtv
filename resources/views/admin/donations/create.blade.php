@extends('layouts.admin')

@section('title', 'Nova Conta / PIX')
@section('page_title', 'Nova Conta Bancária / PIX')

@section('content')
<form method="POST" action="{{ route('admin.donations.store') }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="type" class="block text-sm font-medium text-slate-700">Tipo *</label>
            <select id="type" name="type" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach ($types as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.input label="Instituição / Rótulo" name="institution_name" required placeholder="Ex.: PIX Oficial, Banco do Brasil" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.input label="Agência" name="agency" />
        <x-ui.input label="Operação" name="operation" />
        <x-ui.input label="Conta" name="account_number" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="Chave PIX" name="pix_key" />
        <x-ui.input label="Tipo da Chave PIX" name="pix_key_type" placeholder="CNPJ, E-mail, Telefone" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="Favorecido" name="holder_name" />
        <x-ui.input label="Ordem" name="display_order" type="number" :value="1" />
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Ativa</label>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.donations.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
