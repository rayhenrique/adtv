# TASKS — Plano de Execução Sequencial (Portal & CMS AD Teotônio Vilela)

> **Instrução para o Agente de IA:** Execute as tarefas em ordem sequencial. A cada subitem concluído, marque `[x]` neste arquivo, rode os testes correspondentes e garanta que não há regressões antes de avançar.

---

## Fase 1: Setup Local Nativo, Dependências, Envs, Migrations e Seeders

- [x] **1.1** Verificar versões locais nativas de PHP, Composer, Node.js, npm e MySQL 8.0+ (sem exigir Docker/WSL).
- [x] **1.2** Criar projeto Laravel na **última versão estável disponível** (`composer create-project laravel/laravel`), configurar `.env` para MySQL local (`utf8mb4_unicode_ci`), timezone `America/Maceio` e locale `pt_BR`.
- [x] **1.3** Configurar Tailwind CSS (última versão estável) + Alpine.js + Vite em `package.json` e `resources/css/app.css` / `resources/js/app.js` (confirmar ausência de Livewire e Filament).
- [x] **1.4** Verificar compatibilidade com a versão instalada do Laravel e instalar apenas pacotes estritamente necessários:
  - Manipulação de imagens (`intervention/image` v3+ com driver GD/Imagick ou serviço nativo GD/Imagick com suporte WebP).
  - Sanitização de HTML server-side (ex.: `mews/purifier` ou `symfony/html-sanitizer` compatível).
  - Framework de testes (`pestphp/pest` ou `phpunit` nativo do Laravel).
- [x] **1.5** Criar todas as migrations com tipagem estrita, chaves estrangeiras e índices conforme `DATABASE-SCHEMA.md`:
  - `congregations`
  - atualização da tabela `users` (`role`, `congregation_id`, `phone`, `avatar_path`, `is_active`, `last_login_at`)
  - `categories`
  - `authors`
  - `posts`
  - `post_images`
  - `events`
  - `videos`
  - `banners`
  - `donation_accounts`
  - `pages`
  - `site_settings`
  - `contact_messages`
  - `audit_logs`
- [x] **1.6** Criar Seeders iniciais (`DatabaseSeeder`, `SiteSettingSeeder`, `InitialPagesSeeder`, `CategorySeeder`, `CongregationSeeder`, `AdminUserSeeder`) populando:
  - Usuário `admin` inicial (credenciais via `.env` ou padrão de desenvolvimento documentado).
  - Templo Sede (Av. Maria Jeanne Moreira Sampaio, nº 1.169, Centro — Teotônio Vilela/AL) e horários iniciais de cultos.
  - Páginas institucionais base (`historico`, `cremos`, `diretoria`, `galeria-de-pastores`, `departamentos`, `lgpd`).
  - Categorias base (`Sede`, `Congregações`, `Jovens`, `Círculo de Oração`, `Missões`, `Convenção`, `Geral`).
- [x] **1.7** Rodar `php artisan migrate:fresh --seed` e `php artisan storage:link`, validando integridade do schema no MySQL.

---

## Fase 2: Enums, Models, Relacionamentos, Casts, Observers e Factories

- [x] **2.1** Criar PHP Backed Enums (`declare(strict_types=1);`):
  - `App\Enums\UserRole` (`admin`, `editor`, `correspondente`)
  - `App\Enums\PostType` (`news`, `article`, `mission`, `bible_lesson`)
  - `App\Enums\PostStatus` (`draft`, `pending_review`, `published`, `rejected`, `archived`)
  - `App\Enums\BannerPosition` (`hero`, `sidebar_campaign`)
  - `App\Enums\DonationAccountType` (`bank`, `pix`)
  - `App\Enums\PageMenuGroup` (`institutional_dropdown`, `footer`, `standalone`)
  - `App\Enums\ContactMessageStatus` (`unread`, `read`, `archived`)
- [x] **2.2** Implementar todas as Eloquent Models com `$fillable`, `casts()` (incluindo Enums), relacionamentos tipados, scopes de consulta (`published()`, `upcoming()`, `active()`, `forHome()`) e `SoftDeletes` onde especificado.
- [x] **2.3** Criar Observers (`PostObserver`, `BannerObserver`, `CategoryObserver`, `PageObserver`, `VideoObserver`, `EventObserver`, `DonationAccountObserver`, `SiteSettingObserver`) para invalidação automática de chaves de cache da Home e navegação.
- [x] **2.4** Criar Factories completas para todas as Models principais visando testes automatizados e seeding de desenvolvimento.

---

## Fase 3: Autenticação, Middlewares e Policies de Autorização

- [x] **3.1** Implementar fluxo de autenticação customizado em Blade + Tailwind (`/admin/login`, `/admin/logout`, alteração de senha em `/admin/perfil`) com rate limiting e atualização de `last_login_at`.
- [x] **3.2** Criar middleware `EnsureUserIsActive` (impede acesso de contas com `is_active = false` encerrando sessão).
- [x] **3.3** Implementar e registrar todas as Policies (`PostPolicy`, `CategoryPolicy`, `AuthorPolicy`, `CongregationPolicy`, `EventPolicy`, `VideoPolicy`, `BannerPolicy`, `DonationAccountPolicy`, `PagePolicy`, `UserPolicy`, `SiteSettingPolicy`, `ContactMessagePolicy`, `AuditLogPolicy`).
- [x] **3.4** Garantir rigorosamente na `PostPolicy`:
  - `correspondente` só cria `news` e `article`.
  - `correspondente` só visualiza/edita/exclui seus próprios posts enquanto estiverem em `draft` ou `rejected`.
  - Apenas `admin` e `editor` têm permissão `approve` e `reject` na fila de revisão.

---

## Fase 4: Form Requests, Services, Artisan Commands e Controllers

- [x] **4.1** Implementar Services essenciais:
  - `ImageOptimizationService`: valida MIME real, redimensiona por perfil (`hero`, `cover`, `gallery`, `avatar`, `congregation`), converte para WebP e salva em `storage/app/public`.
  - `HtmlSanitizerService`: sanitiza conteúdo HTML do editor rich-text prevenindo XSS.
  - `PostWorkflowService`: encapsula criação, atualização, submissão (`pending_review`), aprovação (`published`), devolução com motivo (`rejected`), gerenciamento de galeria (`post_images`) e gravação de auditoria.
  - `YoutubeRssSyncService`: consome `feeds/videos.xml?channel_id=...`, trata timeouts/erros sem derrubar a aplicação e faz upsert idempotente em `videos`.
  - `VideoFeatureService`: garante atomicamente apenas 1 vídeo `is_featured = true`.
  - `HomeDataService`: consolida e cacheia os dados da Home e menus globais (View Composer).
  - `AuditLogService`: grava eventos de auditoria de forma consistente.
  - `SupabaseNewsImportService`: importa JSON exportado do Supabase, cria categorias faltantes, baixa e otimiza imagens localmente para `storage/app/public/posts` preservando slugs e datas, de forma 100% idempotente.
- [x] **4.2** Criar Artisan Commands:
  - `php artisan app:sync-youtube-videos` (e registrá-lo no Scheduler do Laravel em `routes/console.php` para rodar a cada hora).
  - `php artisan app:import-supabase-news {file} {--dry-run}` + documentação do passo a passo de exportação SQL/JSON no Supabase (`docs/MIGRACAO-SUPABASE.md`).
- [x] **4.3** Criar todos os `FormRequest` com regras estritas e mensagens em `pt_BR` para cada operação de escrita do portal público e do `/admin`.
- [x] **4.4** Implementar Controllers magros (públicos e `/admin`), separando rotas públicas em `routes/web.php` e rotas administrativas autenticadas em `routes/admin.php` (ou grupo prefixado com middleware `auth` + `active`).
- [x] **4.5** Implementar rota `/sitemap.xml` dinâmica (cacheada) e `public/robots.txt`.

---

## Fase 5: Views Blade + Tailwind CSS + Alpine.js (Portal Público + Admin CMS)

- [x] **5.1** Criar biblioteca de componentes Blade reutilizáveis (`resources/views/components/ui/*` e `resources/views/components/portal/*`) garantindo 100% de uniformidade visual.
- [x] **5.2** Construir Layout Público (`layouts/portal.blade.php`) seguindo a identidade visual da **AD Alagoas adaptada à AD Teotônio Vilela**:
  - Paleta azul institucional (`#0B3B66` / `#135087`), fundo branco/cinza suave, tipografia editorial limpa e excelente legibilidade mobile.
  - Header com logo, redes sociais, busca global e menu com dropdowns (Alpine.js).
  - Rodapé institucional com Templo Sede, horários de cultos, contato, links rápidos e Área Restrita.
- [x] **5.3** Construir páginas públicas completas:
  - **Home (`/`):** Hero Slider (Alpine.js), Últimas Notícias assimétricas (1 grande + 4 secundárias) + TV AD + Banner lateral, Faixa Contas/PIX com botão "Copiar PIX", Próximos Eventos (badge DIA/MÊS) + Missões, Faixa Congregações, Carrossel de Artigos (condicional).
  - **Notícias (`/noticias`, `/noticias/categoria/{slug}`, `/noticias/{slug}`):** Leitura com meta OpenGraph, compartilhamento WhatsApp, galeria de fotos com **lightbox Alpine.js** e notícias relacionadas.
  - **Congregações (`/congregacoes`, `/congregacoes/{slug}`):** Busca/filtro por bairro e página individual com notícias e eventos vinculados.
  - **Missões (`/missoes`), Artigos (`/artigos`), Lições (`/licoes`), Eventos (`/eventos`, `/eventos/{slug}`), Vídeos / TV AD (`/videos`), Páginas Institucionais (`/pagina/{slug}`), Busca (`/busca`) e Contato (`/contato`).**
- [x] **5.4** Construir Layout Administrativo (`layouts/admin.blade.php`) minimalista estilo SaaS moderno (sidebar responsiva em Alpine.js, topbar com perfil/notificação de itens na fila de revisão, toasts de feedback).
- [x] **5.5** Construir todas as telas do `/admin`:
  - Dashboard adaptado por perfil (Admin/Editor veem contadores + pendências da fila de revisão; Correspondente vê seus envios por status e avisos de devolução).
  - Fila de Revisão (`/admin/revisao`) com preview completo do texto e da galeria + ações "Aprovar e Publicar" e "Devolver com Observação".
  - CRUD de Posts (com editor rich-text leve como Quill/Trix, preview de capa e upload múltiplo de galeria com reordenação e remoção).
  - CRUDs de Congregações, Eventos, Vídeos (com botão "Sincronizar YouTube agora"), Categorias, Autores/Colunistas, Banners, Contas/PIX, Páginas Institucionais, Usuários, Mensagens de Contato, Configurações Gerais e Log de Auditoria.

---

## Fase 6: Testes Automatizados e Checklist de Deploy (CloudPanel)

- [x] **6.1** Escrever testes de Feature/Unit (Pest ou PHPUnit) cobrindo obrigatoriamente:
  - **RBAC e Workflow Editorial:** `correspondente` cria rascunho, submete para `pending_review`, é bloqueado ao tentar publicar direto ou editar após envio; `editor` devolve com motivo obrigatório; `correspondente` corrige e reenvia; `admin`/`editor` aprova e o post aparece no portal público.
  - **Isolamento de Autor:** `correspondente` não consegue visualizar/editar/excluir posts de outros usuários nem acessar rotas exclusivas de `admin` (`/admin/usuarios`, `/admin/configuracoes`, `/admin/banners`).
  - **Páginas Públicas & Degradação Elegante:** Home carrega com status 200 tanto populada quanto com banco vazio (omitindo blocos vazios); página da congregação lista apenas notícias/eventos daquela congregação; busca global retorna somente conteúdo publicado.
  - **TV AD / Vídeos:** `YoutubeRssSyncService` (com `Http::fake()`) importa vídeos sem duplicar; destaque único funciona corretamente.
  - **Upload & Sanitização:** `ImageOptimizationService` converte imagem fake para WebP; `HtmlSanitizerService` remove `<script>` e atributos maliciosos.
  - **Migração Supabase:** `app:import-supabase-news` (com `Http::fake()`) importa JSON de exemplo preservando `slug`, baixa imagem localmente e mantém idempotência na segunda execução.
  - **Contato:** Formulário valida, aplica honeypot/rate-limit e persiste em `contact_messages`.
- [x] **6.2** Rodar suite completa (`php artisan test`), análise de estilo (`./vendor/bin/pint --test` se instalado) e build de produção (`npm run build`).
- [x] **6.3** Documentar `docs/DEPLOY-CLOUDPANEL.md` com instruções exatas de publicação como **Site PHP** no CloudPanel (Document Root `/public`, permissões `storage/` e `bootstrap/cache/`, `php artisan optimize`, `storage:link` e entrada Cron para `schedule:run`).