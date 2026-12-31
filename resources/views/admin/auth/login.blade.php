<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesso Restrito — AD Teotônio Vilela</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-ink-900 antialiased flex flex-col">
    <div class="h-[3px] w-full bg-gradient-to-r from-brand-900 via-brand-800 to-gold-500"></div>

    <main class="flex flex-1 items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex justify-center">
                <a href="{{ route('portal.home') }}">
                    <x-portal.brand-mark variant="header" logo-class="h-12 w-auto object-contain shrink-0" />
                </a>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-xs">
                <div class="mb-5">
                    <h1 class="font-display text-lg font-bold text-ink-900">Acesso ao Painel CMS</h1>
                    <p class="mt-0.5 text-xs text-ink-600">Entre com suas credenciais de administrador, editor ou correspondente.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-4 rounded-md border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-xs text-[#B91C1C]" role="alert">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                    @csrf

                    <x-ui.input label="E-mail" name="email" type="email" required autofocus autocomplete="email" placeholder="seu@email.com.br" />
                    <x-ui.input label="Senha" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" />

                    <label class="inline-flex items-center gap-2 text-xs text-ink-600 cursor-pointer">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-slate-300 text-brand-900 focus:ring-brand-600"
                        >
                        <span>Manter conectado</span>
                    </label>

                    <x-ui.button type="submit" size="lg" class="w-full">
                        <x-ui.icon name="lock" class="h-4 w-4" />
                        <span>Entrar no Painel</span>
                    </x-ui.button>
                </form>
            </div>

            <p class="mt-5 text-center text-xs text-ink-400">
                <a href="{{ route('portal.home') }}" class="inline-flex items-center gap-1 hover:text-brand-900 transition-colors">
                    <x-ui.icon name="arrow-left" class="h-3.5 w-3.5" />
                    <span>Voltar ao Portal Público</span>
                </a>
            </p>
        </div>
    </main>
</body>
</html>
