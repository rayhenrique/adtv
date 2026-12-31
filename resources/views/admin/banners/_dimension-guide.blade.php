<div class="rounded-md border border-slate-200 bg-surface-subtle p-3 space-y-2.5 text-xs text-ink-600">
    <p class="font-semibold text-ink-900">Tamanhos recomendados para a imagem</p>

    <div
        :class="position === 'hero' ? 'border-brand-600/40 bg-brand-50/70' : 'border-slate-200 bg-white'"
        class="rounded-md border p-2.5 transition-colors space-y-1"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-ink-900">Topo (Destaque Principal)</span>
            <span
                x-show="position === 'hero'"
                class="rounded bg-brand-900 px-1.5 py-0.5 text-[10px] font-semibold text-white"
            >Selecionado</span>
        </div>
        <p class="leading-relaxed">
            Tamanho recomendado: <strong class="text-ink-900">1920 &times; 720 px</strong> (também compatível com <strong class="text-ink-900">1920 &times; 600 px</strong> ou <strong class="text-ink-900">1920 &times; 800 px</strong>).
        </p>
        <p class="text-[11px] leading-relaxed text-ink-600">
            <strong>Dica:</strong> mantenha rostos e textos nos 70% centrais e evite informações nos 20% inferiores, onde aparecem o título e os controles.
        </p>
    </div>

    <div
        :class="position === 'sidebar_campaign' ? 'border-brand-600/40 bg-brand-50/70' : 'border-slate-200 bg-white'"
        class="rounded-md border p-2.5 transition-colors space-y-1"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-ink-900">Lateral / Campanha</span>
            <span
                x-show="position === 'sidebar_campaign'"
                x-cloak
                class="rounded bg-brand-900 px-1.5 py-0.5 text-[10px] font-semibold text-white"
            >Selecionado</span>
        </div>
        <p class="leading-relaxed">
            Tamanho recomendado: <strong class="text-ink-900">800 &times; 600 px</strong> (ou <strong class="text-ink-900">1080 &times; 1080 px</strong>, formato quadrado de Instagram).
        </p>
        <p class="text-[11px] leading-relaxed text-ink-600">
            <strong>Dica:</strong> evite textos colados na borda inferior.
        </p>
    </div>

    <p class="border-t border-slate-200 pt-2 text-[11px] leading-relaxed text-ink-600">
        <strong class="text-ink-900">Formato:</strong> envie em <strong>PNG</strong> (para artes com texto) ou <strong>JPG</strong> (para fotos), de preferência abaixo de 2 MB — o portal otimiza a imagem automaticamente para carregar rápido no celular.
    </p>
</div>
