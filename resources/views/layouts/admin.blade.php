<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Painel CMS') — AD Teotônio Vilela</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
    class="min-h-screen bg-[#F8FAFC] font-sans text-ink-900 antialiased"
>
    @php
        $authUser = auth()->user();
        $navLinkClass = static function (bool $active): string {
            return $active
                ? 'relative flex items-center justify-between gap-2 rounded-md bg-brand-50 px-2.5 py-1.5 text-[13px] font-semibold text-brand-900 before:absolute before:left-0 before:top-1 before:bottom-1 before:w-[2.5px] before:rounded-full before:bg-gold-500'
                : 'flex items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-[13px] font-medium text-ink-600 hover:bg-slate-200/55 hover:text-ink-900 transition-colors';
        };
    @endphp

    {{-- Backdrop mobile --}}
    <div
        x-cloak
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden"
    ></div>

    {{-- Sidebar Clara / Minimalista (#F8FAFC + borda 1px #E2E8F0) --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-[#F8FAFC] transition-transform duration-200"
    >
        <div class="flex h-14 items-center justify-between border-b border-slate-200 px-4">
            <a href="{{ route('admin.dashboard') }}" class="focus-visible:outline-none">
                <x-portal.brand-mark variant="admin" />
            </a>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden flex h-8 w-8 items-center justify-center rounded-md text-ink-600 hover:bg-slate-200/60 cursor-pointer" aria-label="Fechar menu">
                <x-ui.icon name="close" class="h-4 w-4" />
            </button>
        </div>

        <nav class="admin-scroll flex-1 overflow-y-auto px-2.5 py-3 space-y-3">
            {{-- Grupo: Principal --}}
            <div class="space-y-0.5">
                <p class="px-2.5 pb-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] text-ink-400">Principal</p>

                <a href="{{ route('admin.dashboard') }}" class="{{ $navLinkClass(request()->routeIs('admin.dashboard')) }}">
                    <span class="flex items-center gap-2.5">
                        <x-ui.icon name="dashboard" class="h-4 w-4" />
                        <span>Dashboard</span>
                    </span>
                </a>

                @can('approve', \App\Models\Post::class)
                    <a href="{{ route('admin.review.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.review.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="inbox" class="h-4 w-4" />
                            <span>Fila de Revisão</span>
                        </span>
                        @if (($pendingReviewCount ?? 0) > 0)
                            <span class="rounded-full border border-[#FDE68A] bg-[#FFFBEB] px-2 py-0.5 text-[11px] font-bold text-[#B45309]">{{ $pendingReviewCount }}</span>
                        @endif
                    </a>
                @endcan
            </div>

            {{-- Grupo: Editorial --}}
            <div class="space-y-0.5">
                <p class="px-2.5 pb-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] text-ink-400">Editorial</p>

                <a href="{{ route('admin.posts.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.posts.*')) }}">
                    <span class="flex items-center gap-2.5">
                        <x-ui.icon name="file-text" class="h-4 w-4" />
                        <span>{{ $authUser?->isCorrespondente() ? 'Meus Envios' : 'Publicações' }}</span>
                    </span>
                </a>

                @can('viewAny', \App\Models\Category::class)
                    <a href="{{ route('admin.categories.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.categories.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="folder" class="h-4 w-4" />
                            <span>Categorias</span>
                        </span>
                    </a>
                @endcan

                @can('viewAny', \App\Models\Author::class)
                    <a href="{{ route('admin.authors.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.authors.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="user" class="h-4 w-4" />
                            <span>Autores / Colunistas</span>
                        </span>
                    </a>
                @endcan

                @can('viewAny', \App\Models\Event::class)
                    <a href="{{ route('admin.events.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.events.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="calendar" class="h-4 w-4" />
                            <span>Eventos (Agenda)</span>
                        </span>
                    </a>
                @endcan

                @can('viewAny', \App\Models\Video::class)
                    <a href="{{ route('admin.videos.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.videos.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="video" class="h-4 w-4" />
                            <span>TV AD / Vídeos</span>
                        </span>
                    </a>
                @endcan
            </div>

            {{-- Grupo: Campo & Portal --}}
            @if ($authUser?->isAdmin() || $authUser?->can('viewAny', \App\Models\Congregation::class))
                <div class="space-y-0.5">
                    <p class="px-2.5 pb-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] text-ink-400">Campo &amp; Portal</p>

                    @can('viewAny', \App\Models\Congregation::class)
                        <a href="{{ route('admin.congregations.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.congregations.*')) }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="map-pin" class="h-4 w-4" />
                                <span>Congregações</span>
                            </span>
                        </a>
                    @endcan

                    @if ($authUser?->isAdmin())
                        <a href="{{ route('admin.banners.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.banners.*')) }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="image" class="h-4 w-4" />
                                <span>Banners</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.donations.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.donations.*')) }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="landmark" class="h-4 w-4" />
                                <span>Contas / PIX</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.pages.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.pages.*')) }}">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="file" class="h-4 w-4" />
                                <span>Páginas Institucionais</span>
                            </span>
                        </a>
                    @endif
                </div>
            @endif

            {{-- Grupo: Sistema --}}
            <div class="space-y-0.5">
                <p class="px-2.5 pb-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] text-ink-400">Sistema</p>

                @can('viewAny', \App\Models\ContactMessage::class)
                    <a href="{{ route('admin.messages.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.messages.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="mail" class="h-4 w-4" />
                            <span>Mensagens</span>
                        </span>
                        @if (($unreadMessagesCount ?? 0) > 0)
                            <span class="rounded-full border border-[#FECACA] bg-[#FEF2F2] px-2 py-0.5 text-[11px] font-bold text-[#B91C1C]">{{ $unreadMessagesCount }}</span>
                        @endif
                    </a>
                @endcan

                @if ($authUser?->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.users.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="users" class="h-4 w-4" />
                            <span>Usuários</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.settings.edit') }}" class="{{ $navLinkClass(request()->routeIs('admin.settings.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="settings" class="h-4 w-4" />
                            <span>Configurações</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.audit-logs.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.audit-logs.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <x-ui.icon name="shield" class="h-4 w-4" />
                            <span>Auditoria</span>
                        </span>
                    </a>
                @endif

                <a href="{{ route('admin.help.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.help.*')) }}">
                    <span class="flex items-center gap-2.5">
                        <x-ui.icon name="book-open" class="h-4 w-4" />
                        <span>Ajuda &amp; Manual</span>
                    </span>
                </a>
            </div>
        </nav>

        {{-- Rodapé da Sidebar --}}
        <div class="border-t border-slate-200 p-2.5 space-y-1.5">
            <a href="{{ route('portal.home') }}" target="_blank" rel="noopener noreferrer" class="flex h-8 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-ink-900 hover:border-brand-900/35 hover:text-brand-900 transition-colors">
                <x-ui.icon name="external-link" class="h-3.5 w-3.5 text-ink-400" />
                <span>Ver Portal Público</span>
            </a>

            <div class="flex items-center justify-between gap-2 rounded-md px-2 py-1">
                <a href="{{ route('admin.profile.edit') }}" class="flex min-w-0 items-center gap-2 hover:text-brand-900 transition-colors">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-900 text-[11px] font-bold text-white uppercase">
                        {{ mb_substr($authUser?->name ?? 'AD', 0, 2) }}
                    </span>
                    <div class="min-w-0 leading-tight">
                        <p class="truncate text-xs font-semibold text-ink-900">{{ $authUser?->name }}</p>
                        <p class="truncate text-[11px] text-ink-400">{{ $authUser?->role->label() }}</p>
                    </div>
                </a>
                <a
                    href="{{ route('admin.help.index', ['tab' => 'changelog']) }}"
                    title="Ver atualizações e novidades da versão {{ $currentAppVersion ?? '1.0.0' }}"
                    class="shrink-0 rounded border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-ink-400 hover:border-gold-500 hover:text-brand-900 transition-colors"
                >
                    v{{ $currentAppVersion ?? '1.0.0' }}
                </a>
            </div>
        </div>
    </aside>

    {{-- Área Principal --}}
    <div class="lg:pl-64 flex min-h-screen flex-col">
        {{-- Topbar --}}
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-slate-200 bg-white/95 backdrop-blur-xs px-4 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarOpen = true" class="lg:hidden flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-ink-600 hover:bg-slate-100 cursor-pointer" aria-label="Abrir menu">
                    <x-ui.icon name="menu" class="h-4 w-4" />
                </button>
                <div class="min-w-0">
                    <h1 class="truncate font-display text-base font-bold text-ink-900">@yield('page_title', 'Painel Administrativo')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.profile.edit') }}" class="hidden sm:inline-flex items-center gap-2 text-xs text-ink-600 hover:text-brand-900">
                    <span class="font-medium">{{ $authUser?->name }}</span>
                    <x-ui.badge color="blue">{{ $authUser?->role->label() }}</x-ui.badge>
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" size="sm">
                        <x-ui.icon name="logout" class="h-3.5 w-3.5" />
                        <span>Sair</span>
                    </x-ui.button>
                </form>
            </div>
        </header>

        {{-- Toasts / Alertas --}}
        @if (session('status') || $errors->any())
            <div class="px-4 sm:px-6 pt-4 space-y-2.5">
                @if (session('status'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="flex items-center justify-between gap-3 rounded-md border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-2.5 text-sm text-[#047857]"
                        role="status"
                    >
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="check-circle" class="h-4 w-4 shrink-0" />
                            <span>{{ session('status') }}</span>
                        </span>
                        <button type="button" @click="show = false" aria-label="Fechar aviso" class="text-[#047857] hover:opacity-75 cursor-pointer">
                            <x-ui.icon name="close" class="h-4 w-4" />
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-md border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]" role="alert">
                        <div class="flex items-start gap-2">
                            <x-ui.icon name="alert-circle" class="h-4 w-4 mt-0.5 shrink-0" />
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <main class="flex-1 p-4 sm:p-6">
            @yield('content')
        </main>
    </div>

    {{-- Modal de Novidades da Versão (exibido apenas 1 vez por versão para cada usuário do /admin) --}}
    @if (! empty($shouldShowReleaseModal) && ! empty($currentRelease))
        <div
            x-data="{
                open: true,
                submitting: false,
                async dismiss(redirectUrl = null) {
                    if (this.submitting) return;
                    this.submitting = true;
                    this.open = false;
                    try {
                        await fetch(@js(route('admin.help.dismiss-release')), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': @js(csrf_token()),
                                'Accept': 'application/json',
                            },
                        });
                    } finally {
                        if (redirectUrl) {
                            window.location.href = redirectUrl;
                        }
                    }
                }
            }"
            x-cloak
            x-show="open"
            x-transition.opacity
            @keydown.escape.window="dismiss()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="release-modal-title"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl">
                <div class="h-[3px] w-full bg-gradient-to-r from-brand-900 via-brand-800 to-gold-500"></div>

                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-900">
                                <x-ui.icon name="sparkles" class="h-4 w-4 text-gold-600" />
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-brand-900">v{{ $currentRelease['version'] }}</span>
                                    <span class="text-[11px] text-ink-400">{{ \Illuminate\Support\Carbon::parse($currentRelease['date'])->format('d/m/Y') }}</span>
                                </div>
                                <h2 id="release-modal-title" class="font-display text-base font-bold text-ink-900">
                                    Atualizações e Novidades
                                </h2>
                            </div>
                        </div>

                        <button type="button" @click="dismiss()" aria-label="Fechar novidades" class="flex h-8 w-8 items-center justify-center rounded-md text-ink-400 hover:bg-slate-100 hover:text-ink-900 cursor-pointer">
                            <x-ui.icon name="close" class="h-4 w-4" />
                        </button>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-ink-600">
                        {{ $currentRelease['summary'] }}
                    </p>

                    @if (! empty($currentRelease['added']))
                        <div class="mt-4 rounded-md border border-slate-200 bg-surface-subtle p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-brand-900">O que há de novo</p>
                            <ul class="mt-2 space-y-1.5 text-xs text-ink-600">
                                @foreach (array_slice($currentRelease['added'], 0, 4) as $highlight)
                                    <li class="flex items-start gap-2">
                                        <x-ui.icon name="check" class="h-3.5 w-3.5 text-emerald-600 mt-0.5 shrink-0" />
                                        <span>{{ $highlight }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            @click="dismiss(@js(route('admin.help.index', ['tab' => 'changelog'])))"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-900 hover:text-brand-600 cursor-pointer"
                        >
                            <x-ui.icon name="book-open" class="h-3.5 w-3.5" />
                            <span>Ver manual e atualizações</span>
                        </button>

                        <form method="POST" action="{{ route('admin.help.dismiss-release') }}" @submit.prevent="dismiss()">
                            @csrf
                            <x-ui.button type="submit">Entendi</x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</body>
</html>
