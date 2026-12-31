@extends('layouts.admin')

@section('title', 'Meu Perfil')
@section('page_title', 'Meu Perfil')

@section('content')
<div class="max-w-3xl space-y-6">
    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="font-display text-sm font-bold text-ink-900">Dados da Conta</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
            <div>
                <dt class="text-xs font-semibold text-ink-400">Nome</dt>
                <dd class="mt-0.5 font-medium text-ink-900">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-ink-400">E-mail</dt>
                <dd class="mt-0.5 font-medium text-ink-900">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-ink-400">Perfil</dt>
                <dd class="mt-0.5"><x-ui.badge color="blue">{{ $user->role->label() }}</x-ui.badge></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-ink-400">Congregação</dt>
                <dd class="mt-0.5 font-medium text-ink-900">{{ $user->congregation?->name ?? 'Não vinculada' }}</dd>
            </div>
        </dl>
    </section>

    <section class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="font-display text-sm font-bold text-ink-900">Alterar Senha</h2>
        <p class="mt-1 text-xs text-ink-600">Use uma senha segura com pelo menos 8 caracteres.</p>

        <form method="POST" action="{{ route('admin.profile.password.update') }}" class="mt-5 space-y-4 max-w-md">
            @csrf
            @method('PUT')

            <x-ui.input label="Senha Atual" name="current_password" type="password" required autocomplete="current-password" />
            <x-ui.input label="Nova Senha" name="password" type="password" required autocomplete="new-password" />
            <x-ui.input label="Confirmar Nova Senha" name="password_confirmation" type="password" required autocomplete="new-password" />

            <x-ui.button type="submit">Salvar Nova Senha</x-ui.button>
        </form>
    </section>
</div>
@endsection
