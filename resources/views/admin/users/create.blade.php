@extends('layouts.admin')

@section('title', 'Novo Usuário')
@section('page_title', 'Novo Usuário')

@section('content')
<form method="POST" action="{{ route('admin.users.store') }}" class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    @csrf
    <x-ui.input label="Nome completo" name="name" required />
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="E-mail" name="email" type="email" required />
        <x-ui.input label="Telefone / WhatsApp" name="phone" />
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="role" class="block text-sm font-medium text-slate-700">Perfil *</label>
            <select id="role" name="role" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="congregation_id" class="block text-sm font-medium text-slate-700">Congregação padrão</label>
            <select id="congregation_id" name="congregation_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Nenhuma</option>
                @foreach ($congregations as $cong)
                    <option value="{{ $cong->id }}">{{ $cong->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.input label="Senha inicial" name="password" type="password" required />
        <x-ui.input label="Confirmar senha" name="password_confirmation" type="password" required />
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Conta ativa</label>
    <div class="flex gap-2 pt-2">
        <x-ui.button type="submit">Criar Usuário</x-ui.button>
        <x-ui.button variant="secondary" :href="route('admin.users.index')">Cancelar</x-ui.button>
    </div>
</form>
@endsection
