# Changelog

Todas as alterações relevantes do **Portal Institucional e CMS AD Teotônio Vilela** são documentadas neste arquivo seguindo o formato [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento [SemVer 2.0.0](https://semver.org/lang/pt-BR/).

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
