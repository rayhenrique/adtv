<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($siteSettings['site_name'] ?? 'AD Teotônio Vilela').' — Portal Oficial')</title>
    <meta name="description" content="@yield('meta_description', $siteSettings['site_slogan'] ?? 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- OpenGraph --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $siteSettings['site_name'] ?? 'AD Teotônio Vilela' }}">
    <meta property="og:title" content="@yield('og_title', ($siteSettings['site_name'] ?? 'AD Teotônio Vilela').' — Portal Oficial')">
    <meta property="og:description" content="@yield('og_description', $siteSettings['site_slogan'] ?? 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif

    {{-- Tipografia Editorial: Plus Jakarta Sans, Inter e Lora --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/portal.js'])
    @stack('head')
</head>
<body class="min-h-screen overflow-x-clip bg-surface font-sans text-ink-900 antialiased flex flex-col">
    @php
        $institutionalPages = $portalNavigation['institutionalPages'] ?? collect();
        $footerPages = $portalNavigation['footerPages'] ?? collect();
        $menuCategories = $portalNavigation['menuCategories'] ?? collect();
        $lgpdPage = $footerPages->firstWhere('slug', 'lgpd');
        $hasSocial = ! empty($siteSettings['social_facebook'])
            || ! empty($siteSettings['social_instagram'])
            || ! empty($siteSettings['social_youtube'])
            || ! empty($siteSettings['social_whatsapp']);
    @endphp

    {{-- Filete superior institucional (azul + dourado cirúrgico) --}}
    <div class="h-[3px] w-full bg-gradient-to-r from-brand-900 via-brand-800 to-gold-500" aria-hidden="true"></div>

    {{-- Header em 2 Faixas (Desktop) / Barra Compacta + Drawer (Mobile) --}}
    <header
        x-data="{ mobileMenuOpen: false, mobileSearch: false }"
        x-effect="document.body.classList.toggle('overflow-hidden', mobileMenuOpen)"
        @keydown.escape.window="mobileMenuOpen = false; mobileSearch = false"
        @resize.window="if (window.innerWidth >= 1024) mobileMenuOpen = false"
        class="sticky top-0 z-40 bg-surface/95 backdrop-blur-xs border-b border-slate-200"
    >
        {{-- Faixa 1: Marca + Sociais + Busca --}}
        <div class="mx-auto max-w-6xl px-4 sm:px-6 h-16 sm:h-[74px] flex items-center justify-between gap-4">
            <a href="{{ route('portal.home') }}" class="focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 rounded-md">
                <x-portal.brand-mark variant="header" />
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                @if ($hasSocial)
                    <div class="hidden md:flex items-center gap-1 text-ink-600">
                        @if (! empty($siteSettings['social_facebook']))
                            <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-subtle hover:text-brand-900 transition-colors">
                                <x-ui.icon name="facebook" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_instagram']))
                            <a href="{{ $siteSettings['social_instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-subtle hover:text-brand-900 transition-colors">
                                <x-ui.icon name="instagram" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_youtube']))
                            <a href="{{ $siteSettings['social_youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-subtle hover:text-brand-900 transition-colors">
                                <x-ui.icon name="youtube" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_whatsapp']))
                            <a href="{{ $siteSettings['social_whatsapp'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" class="flex h-8 w-8 items-center justify-center rounded-md hover:bg-surface-subtle hover:text-brand-900 transition-colors">
                                <x-ui.icon name="whatsapp" class="h-4 w-4" />
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Busca Desktop --}}
                <form action="{{ route('portal.search') }}" method="GET" class="hidden md:flex items-center">
                    <div class="relative">
                        <input
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="O que você procura?"
                            aria-label="Buscar no portal"
                            class="h-9 w-60 lg:w-64 rounded-md border border-slate-300 bg-surface-subtle pl-3.5 pr-9 text-[13px] text-ink-900 placeholder:text-ink-400 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-600/15 transition-colors"
                        >
                        <button type="submit" aria-label="Pesquisar" class="absolute inset-y-0 right-0 flex items-center px-2.5 text-ink-400 hover:text-brand-900 cursor-pointer">
                            <x-ui.icon name="search" class="h-4 w-4" />
                        </button>
                    </div>
                </form>

                {{-- Ações Mobile --}}
                <button
                    type="button"
                    @click="mobileSearch = !mobileSearch"
                    aria-label="Abrir busca"
                    class="md:hidden flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 text-ink-600 hover:bg-surface-subtle cursor-pointer"
                >
                    <x-ui.icon name="search" class="h-4 w-4" />
                </button>
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="portal-mobile-drawer"
                    aria-label="Abrir menu"
                    class="lg:hidden flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 text-ink-900 hover:bg-surface-subtle cursor-pointer"
                >
                    <x-ui.icon name="menu" class="h-5 w-5" />
                </button>
            </div>
        </div>

        {{-- Busca expansível mobile --}}
        <div x-cloak x-show="mobileSearch" x-transition class="md:hidden border-t border-slate-200 bg-surface-subtle px-4 py-3">
            <form action="{{ route('portal.search') }}" method="GET" class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="O que você procura?"
                    class="h-10 flex-1 rounded-md border border-slate-300 bg-white px-3 text-sm text-ink-900"
                >
                <button type="submit" class="h-10 rounded-md bg-brand-900 px-4 text-xs font-semibold text-white">Buscar</button>
            </form>
        </div>

        {{-- Faixa 2: Navegação Principal (Desktop) --}}
        <nav aria-label="Navegação principal" class="hidden lg:block border-t border-slate-200/80 bg-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 flex items-center justify-center gap-6 h-11 text-[13.5px] font-semibold text-ink-900">
                @if ($institutionalPages->isNotEmpty())
                    <div x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="relative h-full flex items-center">
                        <button type="button" @click="open = !open" class="inline-flex items-center gap-1 hover:text-brand-800 transition-colors cursor-pointer">
                            <span>AD Teotônio Vilela</span>
                            <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 text-ink-400" />
                        </button>
                        <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="absolute left-0 top-full pt-1 z-50 w-56">
                            <div class="rounded-md border border-slate-200 border-t-2 border-t-gold-500 bg-white py-1.5 shadow-md">
                                @foreach ($institutionalPages as $instPage)
                                    <a href="{{ route('portal.pages.show', $instPage->slug) }}" class="block px-4 py-2 text-[13px] font-medium text-ink-900 hover:bg-surface-subtle hover:text-brand-900">
                                        {{ $instPage->title }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('portal.congregations.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.congregations.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    Congregações
                </a>

                <div x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="relative h-full flex items-center">
                    <button type="button" @click="open = !open" class="inline-flex items-center gap-1 hover:text-brand-800 transition-colors cursor-pointer {{ request()->routeIs('portal.news.*') ? 'text-brand-900' : '' }}">
                        <span>Notícias</span>
                        <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 text-ink-400" />
                    </button>
                    <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="absolute left-0 top-full pt-1 z-50 w-52">
                        <div class="rounded-md border border-slate-200 border-t-2 border-t-gold-500 bg-white py-1.5 shadow-md">
                            <a href="{{ route('portal.news.index') }}" class="block px-4 py-2 text-[13px] font-semibold text-brand-900 hover:bg-surface-subtle">
                                Últimas Notícias
                            </a>
                            @if ($menuCategories->isNotEmpty())
                                <div class="my-1 border-t border-slate-100"></div>
                                @foreach ($menuCategories as $cat)
                                    @php($catUrl = $cat->slug === 'missoes' ? route('portal.missions.index') : route('portal.news.category', $cat->slug))
                                    <a href="{{ $catUrl }}" class="block px-4 py-1.5 text-[13px] font-medium text-ink-600 hover:bg-surface-subtle hover:text-brand-900">
                                        {{ $cat->name }}
                                    </a>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>

                <a href="{{ route('portal.videos.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.videos.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    TV AD
                </a>

                <a href="{{ route('portal.missions.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.missions.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    Missões
                </a>

                <a href="{{ route('portal.events.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.events.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    Eventos
                </a>

                <a href="{{ route('portal.articles.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.articles.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    Artigos
                </a>

                @if (! empty($portalNavigation['hasBibleLessons']))
                    <a href="{{ route('portal.bible-lessons.index') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.bible-lessons.*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                        Lições Bíblicas
                    </a>
                @endif

                <a href="{{ route('portal.contact') }}" class="hover:text-brand-800 transition-colors {{ request()->routeIs('portal.contact*') ? 'text-brand-900 underline decoration-gold-500 decoration-2 underline-offset-8' : '' }}">
                    Contato
                </a>

                @if ($lgpdPage)
                    <a href="{{ route('portal.pages.show', $lgpdPage->slug) }}" class="hover:text-brand-800 transition-colors">
                        LGPD
                    </a>
                @endif
            </div>
        </nav>

        {{-- Drawer Mobile (teleportado para <body> para não ficar preso ao backdrop-blur do <header>) --}}
        <template x-teleport="body">
            <div
                id="portal-mobile-drawer"
                x-cloak
                x-show="mobileMenuOpen"
                class="lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Navegação"
            >
                <div
                    x-cloak
                    x-show="mobileMenuOpen"
                    x-transition.opacity.duration.200ms
                    @click="mobileMenuOpen = false"
                    class="fixed inset-0 z-[60] bg-slate-900/60"
                    aria-hidden="true"
                ></div>

                <aside
                    x-cloak
                    x-show="mobileMenuOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                    class="fixed inset-y-0 right-0 z-[70] flex h-[100dvh] w-80 max-w-[85vw] flex-col bg-white shadow-2xl"
                >
                    <div class="shrink-0 flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <span class="font-display text-sm font-extrabold text-brand-900">Navegação</span>
                        <button
                            type="button"
                            @click="mobileMenuOpen = false"
                            aria-label="Fechar menu"
                            class="flex h-9 w-9 items-center justify-center rounded-md text-ink-600 hover:bg-surface-subtle hover:text-ink-900 cursor-pointer"
                        >
                            <x-ui.icon name="close" class="h-5 w-5" />
                        </button>
                    </div>

                    <nav aria-label="Navegação mobile" class="flex-1 min-h-0 overflow-y-auto px-3 py-4">
                        <div class="space-y-1 text-sm font-semibold text-ink-900">
                            <a
                                href="{{ route('portal.home') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.home') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Início
                            </a>

                            @if ($institutionalPages->isNotEmpty())
                                <div x-data="{ open: {{ request()->routeIs('portal.pages.*') ? 'true' : 'false' }} }">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        class="flex min-h-10 w-full items-center justify-between rounded-md px-3 text-left text-ink-900 hover:bg-surface-subtle hover:text-brand-900 transition-colors cursor-pointer"
                                    >
                                        <span>AD Teotônio Vilela</span>
                                        <span class="inline-flex transition-transform duration-150" :class="open ? 'rotate-180 text-brand-900' : 'text-ink-400'">
                                            <x-ui.icon name="chevron-down" class="h-4 w-4" />
                                        </span>
                                    </button>
                                    <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="mt-1 ml-3 space-y-0.5 border-l-2 border-gold-500/60 pl-3 font-medium">
                                        @foreach ($institutionalPages as $instPage)
                                            <a
                                                href="{{ route('portal.pages.show', $instPage->slug) }}"
                                                @click="mobileMenuOpen = false"
                                                class="flex min-h-9 items-center rounded-md px-2.5 text-[13px] text-ink-600 hover:bg-surface-subtle hover:text-brand-900 transition-colors"
                                            >
                                                {{ $instPage->title }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <a
                                href="{{ route('portal.congregations.index') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.congregations.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Congregações
                            </a>

                            @if ($menuCategories->isNotEmpty())
                                <div x-data="{ open: {{ request()->routeIs('portal.news.*') ? 'true' : 'false' }} }">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        :aria-expanded="open.toString()"
                                        class="flex min-h-10 w-full items-center justify-between rounded-md px-3 text-left transition-colors cursor-pointer {{ request()->routeIs('portal.news.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                                    >
                                        <span>Notícias</span>
                                        <span class="inline-flex transition-transform duration-150" :class="open ? 'rotate-180 text-brand-900' : 'text-ink-400'">
                                            <x-ui.icon name="chevron-down" class="h-4 w-4" />
                                        </span>
                                    </button>
                                    <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="mt-1 ml-3 space-y-0.5 border-l-2 border-gold-500/60 pl-3 font-medium">
                                        <a
                                            href="{{ route('portal.news.index') }}"
                                            @click="mobileMenuOpen = false"
                                            class="flex min-h-9 items-center rounded-md px-2.5 text-[13px] font-semibold text-brand-900 hover:bg-surface-subtle transition-colors"
                                        >
                                            Últimas Notícias
                                        </a>
                                        @foreach ($menuCategories as $cat)
                                            @php($catUrl = $cat->slug === 'missoes' ? route('portal.missions.index') : route('portal.news.category', $cat->slug))
                                            <a
                                                href="{{ $catUrl }}"
                                                @click="mobileMenuOpen = false"
                                                class="flex min-h-9 items-center rounded-md px-2.5 text-[13px] text-ink-600 hover:bg-surface-subtle hover:text-brand-900 transition-colors"
                                            >
                                                {{ $cat->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a
                                    href="{{ route('portal.news.index') }}"
                                    @click="mobileMenuOpen = false"
                                    class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.news.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                                >
                                    Notícias
                                </a>
                            @endif

                            <a
                                href="{{ route('portal.videos.index') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.videos.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                TV AD
                            </a>

                            <a
                                href="{{ route('portal.missions.index') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.missions.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Missões
                            </a>

                            <a
                                href="{{ route('portal.events.index') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.events.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Eventos
                            </a>

                            <a
                                href="{{ route('portal.articles.index') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.articles.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Artigos
                            </a>

                            @if (! empty($portalNavigation['hasBibleLessons']))
                                <a
                                    href="{{ route('portal.bible-lessons.index') }}"
                                    @click="mobileMenuOpen = false"
                                    class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.bible-lessons.*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                                >
                                    Lições Bíblicas
                                </a>
                            @endif

                            <a
                                href="{{ route('portal.contact') }}"
                                @click="mobileMenuOpen = false"
                                class="flex min-h-10 items-center rounded-md px-3 transition-colors {{ request()->routeIs('portal.contact*') ? 'bg-brand-50 text-brand-900' : 'text-ink-900 hover:bg-surface-subtle hover:text-brand-900' }}"
                            >
                                Contato
                            </a>

                            @if ($lgpdPage)
                                <a
                                    href="{{ route('portal.pages.show', $lgpdPage->slug) }}"
                                    @click="mobileMenuOpen = false"
                                    class="flex min-h-10 items-center rounded-md px-3 text-ink-900 hover:bg-surface-subtle hover:text-brand-900 transition-colors"
                                >
                                    LGPD
                                </a>
                            @endif
                        </div>
                    </nav>

                    <div class="shrink-0 border-t border-slate-200 px-5 py-4 bg-white">
                        <a
                            href="{{ route('admin.login') }}"
                            @click="mobileMenuOpen = false"
                            class="flex h-10 w-full items-center justify-center gap-2 rounded-md border border-slate-300 text-xs font-semibold text-ink-900 hover:bg-surface-subtle transition-colors"
                        >
                            <x-ui.icon name="lock" class="h-3.5 w-3.5 text-brand-900" />
                            <span>Área Restrita</span>
                        </a>
                    </div>
                </aside>
            </div>
        </template>
    </header>

    {{-- Conteúdo Principal --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Rodapé Institucional (Azul Profundo #072A4A + filete dourado 2px) --}}
    <footer class="mt-14 bg-brand-950 text-slate-200">
        <div class="h-[2px] w-full bg-gold-500/75" aria-hidden="true"></div>

        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-12 grid grid-cols-1 gap-8 md:grid-cols-12">
            {{-- Coluna 1: Marca, Endereço e Sociais --}}
            <div class="md:col-span-4 space-y-4">
                <x-portal.brand-mark variant="footer" />

                @if (! empty($siteSettings['headquarters_address']))
                    <p class="text-[13px] leading-relaxed text-slate-300">
                        <span class="font-semibold text-white">Templo Sede:</span><br>
                        {{ $siteSettings['headquarters_address'] }}
                    </p>
                @endif

                @if ($hasSocial)
                    <div class="flex items-center gap-2 pt-1 text-slate-300">
                        @if (! empty($siteSettings['social_facebook']))
                            <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="flex h-8 w-8 items-center justify-center rounded-md border border-white/15 hover:border-gold-500 hover:text-white transition-colors">
                                <x-ui.icon name="facebook" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_instagram']))
                            <a href="{{ $siteSettings['social_instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="flex h-8 w-8 items-center justify-center rounded-md border border-white/15 hover:border-gold-500 hover:text-white transition-colors">
                                <x-ui.icon name="instagram" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_youtube']))
                            <a href="{{ $siteSettings['social_youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="flex h-8 w-8 items-center justify-center rounded-md border border-white/15 hover:border-gold-500 hover:text-white transition-colors">
                                <x-ui.icon name="youtube" class="h-4 w-4" />
                            </a>
                        @endif
                        @if (! empty($siteSettings['social_whatsapp']))
                            <a href="{{ $siteSettings['social_whatsapp'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" class="flex h-8 w-8 items-center justify-center rounded-md border border-white/15 hover:border-gold-500 hover:text-white transition-colors">
                                <x-ui.icon name="whatsapp" class="h-4 w-4" />
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Coluna 2: Horário de Cultos --}}
            <div class="md:col-span-4">
                <h2 class="font-display text-xs font-extrabold uppercase tracking-[0.12em] text-white">Horário de Cultos</h2>
                @php($scheduleLines = array_filter(array_map('trim', explode("\n", (string) ($siteSettings['headquarters_service_schedule'] ?? '')))))
                @if ($scheduleLines !== [])
                    <ul class="mt-3.5 space-y-2 text-[13px] text-slate-300">
                        @foreach ($scheduleLines as $line)
                            <li class="leading-snug">{{ $line }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3.5 text-[13px] text-slate-300">Consulte os horários junto à secretaria do Templo Sede.</p>
                @endif
            </div>

            {{-- Coluna 3: Contato & Links --}}
            <div class="md:col-span-4 space-y-4">
                <h2 class="font-display text-xs font-extrabold uppercase tracking-[0.12em] text-white">Contato &amp; Links</h2>

                <div class="space-y-2 text-[13px]">
                    @if (! empty($siteSettings['contact_phone']))
                        <p class="flex items-center gap-2 font-display text-base font-bold text-white">
                            <x-ui.icon name="phone" class="h-4 w-4 text-gold-500" />
                            <span>{{ $siteSettings['contact_phone'] }}</span>
                        </p>
                    @endif
                    @if (! empty($siteSettings['contact_email']))
                        <p class="flex items-center gap-2 text-slate-300">
                            <x-ui.icon name="mail" class="h-4 w-4 text-gold-500" />
                            <a href="mailto:{{ $siteSettings['contact_email'] }}" class="hover:text-white transition-colors">
                                {{ $siteSettings['contact_email'] }}
                            </a>
                        </p>
                    @endif
                </div>

                <ul class="space-y-1.5 text-[13px] text-slate-300">
                    <li><a href="{{ route('portal.congregations.index') }}" class="hover:text-white transition-colors">Congregações</a></li>
                    <li><a href="{{ route('portal.events.index') }}" class="hover:text-white transition-colors">Agenda de Eventos</a></li>
                    <li><a href="{{ route('portal.contact') }}" class="hover:text-white transition-colors">Fale Conosco</a></li>
                    @foreach ($footerPages as $footerPage)
                        <li>
                            <a href="{{ route('portal.pages.show', $footerPage->slug) }}" class="hover:text-white transition-colors">
                                {{ $footerPage->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="pt-1">
                    <a href="{{ route('admin.login') }}" class="inline-flex h-9 items-center gap-2 rounded-md border border-white/20 bg-white/5 px-3.5 text-xs font-semibold text-white hover:border-gold-500/70 hover:bg-white/10 transition-colors">
                        <x-ui.icon name="lock" class="h-3.5 w-3.5 text-gold-500" />
                        <span>Área Restrita</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-left text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} {{ $siteSettings['site_full_name'] ?? 'Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL' }}. Todos os direitos reservados.</p>
                <p class="shrink-0">
                    Desenvolvido por
                    <a
                        href="https://kltecnologia.com"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-medium text-slate-200 hover:text-white hover:underline underline-offset-4 decoration-gold-500/80 transition-colors"
                    >KL Tecnologia</a>
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
