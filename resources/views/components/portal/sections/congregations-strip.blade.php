@props([
    'congregationsCount' => 0,
    'neighborhoods',
    'show' => true,
])

@if ($show && $congregationsCount > 0)
    <section data-reveal class="rounded-lg border border-slate-200 bg-surface-subtle px-5 py-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-900 text-white">
                    <x-ui.icon name="map-pin" class="h-4 w-4 text-gold-500" />
                </span>
                <div>
                    <h2 class="font-display text-base sm:text-lg font-bold text-ink-900">
                        Encontre uma congregação em Teotônio Vilela
                    </h2>
                    <p class="text-[13px] text-ink-600">
                        {{ $congregationsCount }} {{ $congregationsCount === 1 ? 'templo cadastrado' : 'templos e congregações cadastradas' }} no município.
                    </p>
                </div>
            </div>

            <form action="{{ route('portal.congregations.index') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-auto">
                @if ($neighborhoods->isNotEmpty())
                    <select name="bairro" aria-label="Selecionar bairro ou povoado" class="form-select-clean h-10 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15">
                        <option value="">Todos os bairros e povoados</option>
                        @foreach ($neighborhoods as $neighborhood)
                            <option value="{{ $neighborhood }}">{{ $neighborhood }}</option>
                        @endforeach
                    </select>
                @endif
                <button type="submit" class="h-10 rounded-md bg-brand-900 px-4 text-sm font-semibold text-white hover:bg-brand-800 transition-colors cursor-pointer">
                    Localizar Congregação
                </button>
            </form>
        </div>
    </section>
@endif
