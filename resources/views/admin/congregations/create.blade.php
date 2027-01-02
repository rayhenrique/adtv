@extends('layouts.admin')

@section('title', 'Nova Congregação')
@section('page_title', 'Nova Congregação')

@section('content')
<form method="POST" action="{{ route('admin.congregations.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @csrf
    <div class="lg:col-span-8 rounded-lg border border-slate-200 bg-white p-5 space-y-4">
        <x-ui.input label="Nome" name="name" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.input label="Bairro / Povoado" name="neighborhood" required />
            <x-ui.input label="Pastor / Dirigente" name="pastor_name" />
        </div>
        <x-ui.input label="Endereço completo" name="address" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.input label="Telefone / WhatsApp" name="phone" />
            <x-ui.input label="Link Google Maps" name="maps_url" type="url" />
        </div>
        <div>
            <label for="service_schedule" class="block text-xs font-semibold text-ink-600">Horários de Cultos (um por linha)</label>
            <textarea id="service_schedule" name="service_schedule" rows="4" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-ink-900">{{ old('service_schedule') }}</textarea>
        </div>
        <x-admin.rich-editor
            name="description"
            label="Histórico / Descrição da Congregação"
            :value="old('description', '')"
            rows="6"
            min-height="min-h-[180px]"
            placeholder="Conte um pouco da história, departamentos e atividades da congregação..."
        />
    </div>

    <div class="lg:col-span-4 space-y-5">
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <h3 class="font-display text-sm font-bold text-ink-900">Exibição &amp; Fachada</h3>
            <div>
                <label for="photo" class="block text-xs font-semibold text-ink-600">Foto da Fachada</label>
                <input id="photo" name="photo" type="file" accept="image/*" class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:text-xs file:font-semibold">
            </div>
            <x-ui.input label="Ordem" name="display_order" type="number" :value="10" />
            <div class="space-y-2 pt-1 border-t border-slate-100">
                <label class="flex items-center gap-2 text-xs font-medium text-ink-900"><input type="checkbox" name="is_headquarters" value="1" class="rounded border-slate-300"> Templo Sede</label>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-900"><input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300"> Ativa no portal</label>
            </div>
        </div>
        <div class="flex gap-2">
            <x-ui.button type="submit" class="flex-1">Salvar Congregação</x-ui.button>
            <x-ui.button variant="secondary" :href="route('admin.congregations.index')">Cancelar</x-ui.button>
        </div>
    </div>
</form>
@endsection
