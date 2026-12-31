@extends('layouts.admin')

@section('title', 'Editar Banner')
@section('page_title', 'Editar Banner')

@section('content')
<form
    method="POST"
    action="{{ route('admin.banners.update', $banner) }}"
    enctype="multipart/form-data"
    x-data="{ position: @js(old('position', $banner->position->value)) }"
    class="grid grid-cols-1 lg:grid-cols-12 gap-6"
>
    @csrf @method('PUT')
    <div class="lg:col-span-8 rounded-lg border border-slate-200 bg-white p-5 space-y-4">
        <div>
            <label for="position" class="block text-xs font-semibold text-ink-600">Posição <span class="text-rose-600">*</span></label>
            <select id="position" name="position" x-model="position" required class="form-select-clean mt-1 block h-9 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900">
                @foreach ($positions as $pos)
                    <option value="{{ $pos->value }}" @selected(old('position', $banner->position->value) === $pos->value)>{{ $pos->label() }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.input label="Título" name="title" :value="$banner->title" required />
        <x-ui.input label="Subtítulo (Hero)" name="subtitle" :value="$banner->subtitle" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.input label="Link de Destino" name="link_url" type="url" :value="$banner->link_url" />
            <x-ui.input label="Texto do Botão" name="button_label" :value="$banner->button_label" />
        </div>
    </div>

    <div class="lg:col-span-4 space-y-5">
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
            <h3 class="font-display text-sm font-bold text-ink-900">Arte &amp; Veiculação</h3>
            <img src="{{ asset('storage/'.$banner->image_path) }}" alt="" class="w-full rounded-md object-cover aspect-[16/10] border border-slate-200">
            <div>
                <label for="image" class="block text-xs font-semibold text-ink-600">Nova Imagem (opcional)</label>
                <input id="image" name="image" type="file" accept="image/*" class="mt-1 block w-full text-xs text-ink-600 file:mr-3 file:h-8 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:text-xs file:font-semibold">
            </div>
            @include('admin.banners._dimension-guide')
            <x-ui.input label="Início" name="starts_at" type="datetime-local" :value="$banner->starts_at?->format('Y-m-d\TH:i')" />
            <x-ui.input label="Fim" name="ends_at" type="datetime-local" :value="$banner->ends_at?->format('Y-m-d\TH:i')" />
            <x-ui.input label="Ordem" name="display_order" type="number" :value="$banner->display_order" />
            <div class="space-y-2 pt-1 border-t border-slate-100">
                <label class="flex items-center gap-2 text-xs font-medium text-ink-900"><input type="checkbox" name="open_in_new_tab" value="1" @checked(old('open_in_new_tab', $banner->open_in_new_tab)) class="rounded border-slate-300"> Abrir em nova aba</label>
                <label class="flex items-center gap-2 text-xs font-medium text-ink-900"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active)) class="rounded border-slate-300"> Ativo</label>
            </div>
        </div>
        <div class="flex gap-2">
            <x-ui.button type="submit" class="flex-1">Salvar Alterações</x-ui.button>
            <x-ui.button variant="secondary" :href="route('admin.banners.index')">Cancelar</x-ui.button>
        </div>
    </div>
</form>
@endsection
