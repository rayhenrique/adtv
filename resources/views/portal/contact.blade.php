@extends('layouts.portal')

@section('title', 'Contato — '.($siteSettings['site_name'] ?? 'AD Teotônio Vilela'))

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 py-8">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="lg:col-span-5 space-y-5">
            <div class="border-b border-slate-200 pb-4">
                <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-ink-900">Fale Conosco</h1>
                <p class="mt-2 text-sm text-ink-600">
                    Envie sua mensagem, pedido de oração ou solicitação de informações para a secretaria da AD Teotônio Vilela.
                </p>
            </div>

            <div class="rounded-lg border border-slate-200 bg-surface-subtle p-5 space-y-4 text-sm">
                @if (! empty($siteSettings['headquarters_address']))
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="map-pin" class="h-4 w-4 text-brand-900 mt-0.5 shrink-0" />
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Templo Sede</p>
                            <p class="text-ink-900">{{ $siteSettings['headquarters_address'] }}</p>
                        </div>
                    </div>
                @endif
                @if (! empty($siteSettings['contact_phone']))
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="phone" class="h-4 w-4 text-brand-900 mt-0.5 shrink-0" />
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Telefone</p>
                            <p class="font-semibold text-ink-900">{{ $siteSettings['contact_phone'] }}</p>
                        </div>
                    </div>
                @endif
                @if (! empty($siteSettings['contact_email']))
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="mail" class="h-4 w-4 text-brand-900 mt-0.5 shrink-0" />
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-400">E-mail</p>
                            <p class="text-brand-900 font-medium">{{ $siteSettings['contact_email'] }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-7">
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                @if (session('status'))
                    <div class="mb-4 flex items-center gap-2 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                        <x-ui.icon name="check-circle" class="h-4 w-4 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('portal.contact.store') }}" class="space-y-4">
                    @csrf

                    <div class="hidden" aria-hidden="true">
                        <label for="website">Não preencha este campo</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <x-ui.input label="Nome completo" name="name" required />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="E-mail" name="email" type="email" required />
                        <x-ui.input label="Telefone / WhatsApp" name="phone" />
                    </div>

                    <x-ui.input label="Assunto" name="subject" required />

                    <div>
                        <label for="message" class="block text-xs font-semibold text-ink-600">
                            Mensagem <span class="text-rose-600">*</span>
                        </label>
                        <textarea
                            id="message"
                            name="message"
                            rows="5"
                            required
                            class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-ink-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-ui.button type="submit" size="lg">Enviar Mensagem</x-ui.button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
