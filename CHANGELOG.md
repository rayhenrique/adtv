# Changelog

Todas as alterações relevantes do **Portal Institucional e CMS AD Teotônio Vilela** são documentadas neste arquivo seguindo o formato [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento [SemVer 2.0.0](https://semver.org/lang/pt-BR/).

## [1.4.0] - 2027-01-01

### Adicionado
- Componente Blade reutilizável `<x-admin.rich-editor />` (`resources/views/components/admin/rich-editor.blade.php`) encapsulando o editor visual Tiptap, barra de formatação, link inline, modal nativo `<dialog>` **"Colar Markdown / Texto"**, modo HTML avançado recolhido por padrão e carregamento único do script via `@pushOnce('scripts')`.
- Suporte a múltiplas instâncias independentes em `resources/js/admin-editor.js` baseado em atributos `data-rich-editor` e `WeakMap` (eliminando IDs fixos), mantendo alias de compatibilidade `window.PostRichEditor` junto a `window.AdminRichEditor`.
- Métodos `Page::renderedContent()`, `Event::renderedDescription()` e `Congregation::renderedDescription()` para sanitização e conversão segura de Markdown/HTML na renderização pública.

### Alterado
- Refatorado `resources/views/admin/posts/_form.blade.php` para usar `<x-admin.rich-editor />` preservando todas as funcionalidades existentes.
- Padronizado `<x-admin.rich-editor />` em Páginas Institucionais (`admin/pages/create.blade.php` e `edit.blade.php`), Eventos (`admin/events/create.blade.php` e `edit.blade.php`) e histórico/descrição de Congregações (`admin/congregations/create.blade.php` e `edit.blade.php`), mantendo campos curtos em texto simples.
- Aplicada sanitização server-side via `HtmlSanitizerService` no `CongregationController` e normalização de descrições vazias no `EventController` e `CongregationController`; renderização pública padronizada com `.prose-editorial` em `portal/pages/show.blade.php`, `portal/events/show.blade.php` e `portal/congregations/show.blade.php`.
- Central de Ajuda (`AdminHelpGuide` e `admin/help/index.blade.php`) atualizada para documentar o editor visual em Eventos, Congregações e Páginas Institucionais.

### Corrigido
- Remoção do valor inicial `<p></p>` em `admin/pages/create.blade.php` e normalização de conteúdos vazios após sanitização em Eventos e Congregações, evitando renderização de blocos vazios no portal.

## [1.3.0] - 2026-12-31

### Adicionado
- Contador de visitas nativo do Laravel: migration `daily_visits`, model `DailyVisit`, serviço `VisitTrackerService` e middleware `TrackPortalVisit` registrado apenas nas rotas públicas do portal (ignorando `/admin*`, bots/crawlers, AJAX/JSON, métodos não-GET e recarregamentos repetidos em janela de 30 minutos via Cache).
- Contagem deduplicada de visualizações individuais em `posts.views_count` ao abrir publicações via `VisitTrackerService::recordPostView()`.
- Cards de **Visitas do Portal** (Hoje, Últimos 7 dias, Últimos 30 dias e Total acumulado) e bloco com o Top 5 de páginas/publicações mais acessadas no `DashboardController` e `resources/views/admin/dashboard.blade.php`.
- Seção **Publicações em Destaque no Hero Slider** em `/admin/banners` (`BannerController@index`) usando o mesmo critério do `HomeDataService::getHeroPosts()`, com rota `PATCH /admin/banners/hero-posts/{post}/remover` protegida por policies (`BannerPolicy` + `PostPolicy`), invalidação de cache da Home e registro em `audit_logs`.

### Alterado
- Unificação canônica de Missões em `/missoes`: `/noticias/categoria/missoes` redireciona permanentemente (`301`) para `/missoes`; escopo `Post::scopeForMissions()` aplicado em `/missoes`, `/missoes/{slug}` e no bloco de Missões da Home (`HomeDataService`) reunindo sem duplicatas `PostType::Mission` e categoria `missoes`.
- Links internos do menu (`layouts/portal.blade.php`), breadcrumbs (`portal/posts/show.blade.php`) e atalhos de busca de banners (`BannerLinkOptionsService`) ajustados para apontar diretamente para `/missoes`.
- Central de Ajuda (`AdminHelpGuide`) atualizada para documentar Visitas do Portal, Missões unificadas e gestão de destaques do Hero em Banners.

### Corrigido
- Busca de conteúdo interno nos Banners (`resources/views/admin/banners/_link-picker.blade.php`): corrigida leitura incorreta de `this.$el.dataset.endpoint` no Alpine.js v3 (que resolvia para `<input>` gerando `/undefined`), alterado endpoint para rota relativa `route('admin.banners.link-options', [], false)` com `credentials: 'same-origin'`, `AbortController`, validação de `Content-Type` JSON e exibição real de erros HTTP/rede em vez de falso estado vazio.

## [1.2.0] - 2026-12-31

### Adicionado
- Editor visual Tiptap (`resources/js/admin-editor.js`, bundle Vite dedicado para o `/admin`) no formulário de postagens com barra de ferramentas (Negrito, Itálico, H2/H3, Citação em bloco, Listas, Link inline e Desfazer/Refazer).
- Atalhos nativos de entrada Markdown (`#`, `##`, `###`, `**...**`, `*...*`, `> `, listas), colagem limpa de Word/Google Docs/ChatGPT e modal **"Colar Markdown / Texto"** (`marked`).
- Conversão segura de Markdown puro no `HtmlSanitizerService` e método `Post::renderedContent()` para renderização segura de conteúdos legados no portal público e na fila de revisão.

### Alterado
- Modo HTML bruto mantido como opção avançada colapsada por padrão em `resources/views/admin/posts/_form.blade.php`, com sincronização bidirecional e preservação de `old('content')`.
- Central de Ajuda (`/admin/ajuda`) atualizada no módulo de Postagens e no Guia do Correspondente orientando sobre o editor visual sem necessidade de HTML.

## [1.1.0] - 2026-12-31

### Adicionado
- Endpoint autenticado `GET /admin/banners/link-options` (`BannerLinkOptionsService`) e componente Alpine.js de busca rápida de conteúdo interno do portal nos formulários de Banners.
- Guia de medidas recomendadas de arte/cartaz (`resources/views/admin/events/_dimension-guide.blade.php`) nos formulários de criação e edição de Eventos.
- Manual completo de perfis (`UserRole`), tabela comparativa de permissões e guia expansível de todos os 15 módulos do CMS em `/admin/ajuda` (`AdminHelpGuide`).

### Alterado
- Limite máximo da galeria de postagens reduzido para 10 fotos (`StorePostRequest`, `UpdatePostRequest` com validação do total após remoções e feedback instantâneo via `DataTransfer` em Alpine.js).

### Corrigido
- Renderização e altura do menu mobile do portal público com `<template x-teleport="body">` fora do `<header>` com `backdrop-blur`.

## [1.0.0] - 2026-12-31

### Adicionado
- Portal público institucional responsivo inspirado na identidade editorial da AD Alagoas, adaptado à AD Teotônio Vilela.
- Motor editorial unificado (`posts`) para Notícias, Artigos, Missões e Lições Bíblicas com galeria de fotos e lightbox em Alpine.js.
- Workflow editorial completo com fila de revisão (`/admin/revisao`) para correspondentes, aprovação em 1 clique e devolução com `review_notes` obrigatório.
- Módulos completos de Congregações, Eventos (Agenda), TV AD (sincronização YouTube RSS + cadastro manual com destaque único), Banners, Contas Bancárias/PIX, Páginas Institucionais, Mensagens de Contato, Configurações e Log de Auditoria.
- Otimização automática de imagens para WebP local (`ImageOptimizationService`) e sanitização HTML server-side (`HtmlSanitizerService`).
- Comando idempotente `app:import-supabase-news` para migração do acervo histórico preservando slugs, datas e mídias locais.
- Central de Ajuda (`/admin/ajuda`) com manual detalhado por perfil e controle interno de versão + modal de novidades no `/admin`.

### Alterado
- Painel `/admin` estruturado em layout claro e minimalista (Blade + Tailwind CSS v4 + Alpine.js, sem Livewire e sem Filament).

### Corrigido
- Blindagem completa de permissões RBAC via Policies, FormRequests em `pt_BR`, rate limiting em `/admin/login` e `/contato`, e encerramento automático de sessão para contas inativas (`EnsureUserIsActive`).
