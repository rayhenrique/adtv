@extends('layouts.admin')

@section('title', 'Configurações Gerais')
@section('page_title', 'Configurações Gerais do Portal')

@section('content')
@php
    $groupLabels = [
        'general' => 'Identidade & Templo Sede',
        'schedule' => 'Horários de Cultos da Sede',
        'social' => 'Redes Sociais',
        'youtube' => 'TV AD / YouTube',
        'home' => 'Blocos da Página Inicial',
    ];

    $fieldLabels = [
        'youtube_channel_id' => 'ID do Canal do YouTube',
        'youtube_api_key' => 'Chave da API do YouTube (opcional — recomendada para maior estabilidade)',
    ];

    $fieldHints = [
        'youtube_api_key' => 'Se ficar em branco, o portal usa a sincronização automática padrão. Preencher esta chave garante maior estabilidade nas atualizações da TV AD.',
    ];
@endphp

<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-5">
    @csrf @method('PUT')

    @foreach ($settingsByGroup as $group => $items)
        <section class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <h2 class="font-display text-sm font-bold text-ink-900 border-b border-slate-100 pb-2.5">
                {{ $groupLabels[$group] ?? ucfirst($group) }}
            </h2>

            <div class="grid grid-cols-1 gap-4">
                @foreach ($items as $setting)
                    <div>
                        <label
                            for="setting_{{ $setting->key }}"
                            class="block text-xs font-semibold {{ isset($fieldLabels[$setting->key]) ? 'text-ink-600' : 'uppercase tracking-wider text-ink-400' }}"
                        >
                            {{ $fieldLabels[$setting->key] ?? str_replace('_', ' ', $setting->key) }}
                        </label>
                        @if ($setting->type === 'text')
                            <textarea
                                id="setting_{{ $setting->key }}"
                                name="settings[{{ $setting->key }}]"
                                rows="5"
                                class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink-900 focus:border-brand-600 focus:outline-none"
                            >{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                        @elseif ($setting->type === 'boolean')
                            <select
                                id="setting_{{ $setting->key }}"
                                name="settings[{{ $setting->key }}]"
                                class="form-select-clean mt-1 block h-9 w-48 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900"
                            >
                                <option value="1" @selected(old('settings.'.$setting->key, $setting->value) == '1')>Sim (Exibir)</option>
                                <option value="0" @selected(old('settings.'.$setting->key, $setting->value) == '0')>Não (Ocultar)</option>
                            </select>
                        @else
                            <input
                                id="setting_{{ $setting->key }}"
                                name="settings[{{ $setting->key }}]"
                                type="text"
                                @if ($setting->key === 'youtube_api_key') autocomplete="off" @endif
                                value="{{ old('settings.'.$setting->key, $setting->value) }}"
                                class="mt-1 block h-9 w-full rounded-md border border-slate-300 px-3 text-sm text-ink-900 focus:border-brand-600 focus:outline-none"
                            >
                        @endif

                        @if (isset($fieldHints[$setting->key]))
                            <p class="mt-1 text-xs text-ink-600">{{ $fieldHints[$setting->key] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <x-ui.button type="submit" size="lg">Salvar Configurações</x-ui.button>
</form>
@endsection
