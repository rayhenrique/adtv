@extends('layouts.admin')

@section('title', 'Editar Conta / PIX')
@section('page_title', 'Editar Conta Bancária / PIX')

@section('content')
<form method="POST" action="{{ route('admin.donations.update', $account) }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf @method('PUT')
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="type" class="block text-sm font-medium text-slate-700">Tipo *</label>
            <select id="type" name="type" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected(old('type', $account->type->value) === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.input label="Instituição / Rótulo" name="institution_name" :value="$account->institution_name" required />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.input label="Agência" name="agency" :value="$account->agency" />
        <x-ui.input label="Operação" name="operation" :value="$account->operation" />
        <x-ui.input label="Conta" name="account_number" :value="$account->account_number" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="Chave PIX" name="pix_key" :value="$account->pix_key" />
        <x-ui.input label="Tipo da Chave PIX" name="pix_key_type" :value="$account->pix_key_type" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="Favorecido" name="holder_name" :value="$account->holder_name" />
        <x-ui.input label="Ordem" name="display_order" type="number" :value="$account->display_order" />
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active))> Ativa</label>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Salvar Alterações</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.donations.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
