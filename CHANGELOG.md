# Changelog

Todas as alterações relevantes do **Portal Institucional e CMS AD Teotônio Vilela** são documentadas neste arquivo seguindo o formato [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento [SemVer 2.0.0](https://semver.org/lang/pt-BR/).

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
