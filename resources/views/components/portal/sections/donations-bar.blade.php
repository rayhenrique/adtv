@props([
    'donationAccounts',
])

@if ($donationAccounts->isNotEmpty())
    <section data-reveal aria-label="Dízimos, Ofertas e Missões" class="rounded-lg bg-brand-900 border-t-2 border-gold-500 px-5 py-4 text-white">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-2.5">
            <h2 class="font-display text-xs font-extrabold uppercase tracking-[0.1em] text-white">
                Dízimos, Ofertas e Missões
            </h2>
            <span class="text-[11px] text-slate-300">Contas oficiais da AD Teotônio Vilela</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ min(4, max(1, $donationAccounts->count())) }} gap-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15">
            @foreach ($donationAccounts as $account)
                <div class="pt-3 sm:pt-0 sm:pl-4 first:pt-0 first:sm:pl-0 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-gold-500">
                            <x-ui.icon name="landmark" class="h-3.5 w-3.5 shrink-0" />
                            <span class="truncate">
                                {{ $account->type->value === 'pix' ? 'PIX'.($account->pix_key_type ? ' ('.$account->pix_key_type.')' : '') : $account->institution_name }}
                            </span>
                        </p>

                        @if ($account->type->value === 'pix' && $account->pix_key)
                            <p class="mt-0.5 font-mono text-xs sm:text-[13px] font-semibold text-white truncate">
                                {{ $account->pix_key }}
                            </p>
                        @else
                            <p class="mt-0.5 text-xs font-semibold text-white leading-snug">
                                @if ($account->agency) AG. {{ $account->agency }} @endif
                                @if ($account->operation) &middot; OP. {{ $account->operation }} @endif
                                @if ($account->account_number) <br class="hidden lg:inline">C/C {{ $account->account_number }} @endif
                            </p>
                        @endif
                    </div>

                    @if ($account->type->value === 'pix' && $account->pix_key)
                        <button
                            type="button"
                            x-data="{ copied: false }"
                            @click="navigator.clipboard.writeText(@js($account->pix_key)); copied = true; setTimeout(() => copied = false, 2400)"
                            class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md bg-white px-2.5 text-[11px] font-bold text-brand-900 hover:bg-slate-100 transition-colors cursor-pointer"
                        >
                            <x-ui.icon x-show="!copied" name="copy" class="h-3.5 w-3.5" />
                            <x-ui.icon x-cloak x-show="copied" name="check" class="h-3.5 w-3.5 text-emerald-700" />
                            <span x-show="!copied">Copiar PIX</span>
                            <span x-cloak x-show="copied" class="text-emerald-700">Copiado!</span>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
