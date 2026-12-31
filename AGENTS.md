# AGENTS.md — Regras de Engenharia e Contexto do Repositório

Este arquivo define as diretrizes obrigatórias para qualquer agente de IA (Codex, Antigravity, OpenCode, Copilot, Cursor, etc.) que opere neste repositório.

---

## 1. Contexto do Projeto

- **Produto:** Portal Institucional e CMS Dedicado da **AD Teotônio Vilela** (`adteotoniovilela.com.br`).
- **Referência Visual:** Layout editorial inspirado na AD Alagoas (`adalagoas.com.br`), adaptado à realidade de campo eclesiástico municipal (com congregações, agenda local e correspondentes).
- **Documentos de Verdade Única:** Leia `PRD.md`, `DATABASE-SCHEMA.md`, `MVP-SCOPE.md` e `TASKS.md` antes de escrever código.

---

## 2. Stack Obrigatória e Restrições de Arquitetura

- **Backend:** **Laravel (última versão estável disponível)** + PHP na versão estável mais recente compatível com o framework.
- **Banco de Dados:** **MySQL 8.0+** (InnoDB, `utf8mb4_unicode_ci`).
- **Frontend Público & Painel Admin:** **100% Blade + Tailwind CSS (última versão estável) + Alpine.js**.
  - **PROIBIDO** instalar ou introduzir **Filament**, **Livewire**, **Inertia**, **React** ou **Vue**. O projeto exige uniformidade arquitetural total em Blade + Tailwind + Alpine.js.
- **Ambiente Local:** Priorize **setup local nativo** (PHP, Composer, Node/Vite e MySQL nativos). **NÃO** exija Docker, Laravel Sail ou WSL como pré-requisito.
- **Hospedagem Alvo:** **CloudPanel (Site PHP)** com Nginx + PHP-FPM + MySQL local + Cron nativo.
- **Pacotes de Terceiros:** Antes de instalar qualquer pacote via Composer ou npm, verifique compatibilidade explícita com a versão atual do Laravel/PHP instalada no projeto. Evite pacotes abandonados ou redundantes.

---

## 3. Convenções de Código PHP / Laravel

1. **Strict Types & PSR-12:**
   - Todo arquivo PHP criado deve iniciar com `declare(strict_types=1);`.
   - Siga PSR-12 / Laravel Pint e use tipagem estrita em parâmetros, retornos e propriedades.
   - Utilize PHP Backed Enums (`app/Enums/*`) para papéis, tipos e status em vez de strings mágicas espalhadas pelo código.
2. **Separação de Responsabilidades (REGRA CRÍTICA):**
   - **Nunca coloque lógica de negócios pesada dentro de rotas, views Blade ou controllers.**
   - **Controllers** devem ser magros: autorizam, recebem `FormRequest`, delegam para uma classe de `Service` ou `Action` em `app/Services/` e retornam a `View` ou `RedirectResponse`.
   - **Views Blade** não devem executar queries Eloquent diretamente.
3. **Scaffolding Padrão:**
   - Utilize comandos `php artisan make:model`, `make:migration`, `make:controller`, `make:request`, `make:policy`, `make:observer`, `make:command` e `make:test` para manter estrutura e namespaces consistentes.
4. **Banco de Dados & Eloquent:**
   - Migrations com tipos explícitos, chaves estrangeiras declaradas (`constrained()->nullOnDelete()` / `cascadeOnDelete()` / `restrictOnDelete()`) e índices nas colunas de filtro/ordenação.
   - Models com `$fillable` explícito (nunca `$guarded = []` em models expostas a formulários) e `casts()` declarados.
   - Prevenir N+1 utilizando `with()` em listagens públicas e administrativas.
   - Nunca usar `Model::all()` em tabelas dinâmicas (`posts`, `events`, `videos`, `audit_logs`, `contact_messages`) — sempre paginar ou limitar.

---

## 4. Segurança e Validação Obrigatórias

- **Validação:** Toda rota de escrita (`POST`, `PUT`, `PATCH`) deve validar dados via `FormRequest` dedicado com mensagens em `pt_BR`.
- **Autorização:** Toda ação do `/admin` deve passar por `Policy` via `$this->authorize(...)` ou middleware `can:...`. Nunca confie apenas em ocultar botões no Blade.
- **Workflow Editorial Blindado:** O perfil `correspondente` nunca pode aprovar, publicar ou alterar o `status` para `published` via manipulação de formulário; imponha a regra no `FormRequest`, na `Policy` e no `PostWorkflowService`.
- **Prevenção de XSS:** Todo conteúdo HTML vindo do editor rich-text deve ser sanitizado server-side pelo `HtmlSanitizerService` antes de persistir ou exibir com `{!! ... !!}`. Para todos os outros campos, use sempre `{{ ... }}`.
- **Prevenção de SQL Injection:** Use exclusivamente Eloquent / Query Builder com bindings parametrizados. Nunca interpole variáveis diretamente em `DB::raw()`.
- **Proteção de Uploads:** Valide MIME real e tamanho máximo no `FormRequest` e processe todas as imagens pelo `ImageOptimizationService` (WebP + redimensionamento). Nunca permita upload de arquivos executáveis.
- **CSRF e Rate Limit:** Mantenha `@csrf` em todos os formulários e rate limiting ativo em `/admin/login` e `/contato`.

---

## 5. Diretrizes de UI / Frontend

- **Portal Público:** Seguir a hierarquia editorial da AD Alagoas adaptada à AD Teotônio Vilela (azul institucional, leitura limpa, responsivo mobile-first). Blocos opcionais sem conteúdo publicado não devem renderizar caixas vazias na Home.
- **Painel Admin (`/admin`):** Clean, minimalista, estilo painel SaaS moderno, construído com componentes Blade reutilizáveis (`<x-ui.button>`, `<x-ui.input>`, `<x-ui.badge>`, `<x-ui.modal>`, `<x-ui.table>`).
- **Alpine.js:** Usar apenas para interações pontuais (menus dropdown, Hero Slider, lightbox da galeria de fotos, botão "Copiar PIX", modais de confirmação, preview de upload e sidebar mobile).

---

## 6. Fluxo Obrigatório de Execução e Testes

1. Consulte `TASKS.md` e trabalhe na próxima tarefa pendente em ordem sequencial.
2. Após concluir cada tarefa ou bloco:
   - Marque o item correspondente com `[x]` em `TASKS.md`.
   - Rode os testes relevantes (`php artisan test --filter=...`) e valide que a suite completa (`php artisan test`) continua passando.
   - Ao alterar assets frontend (Tailwind/JS), valide que `npm run build` compila sem erros.
3. Não dê nenhuma tarefa como concluída sem verificar rotas, migrações e testes automatizados.
4. **Controle de Versão (SemVer):** A cada nova release entregue, mantenha obrigatoriamente `config/releases.php` e `CHANGELOG.md` sincronizados seguindo `docs/RELEASE-RULES.md` (exibindo versão e novidades exclusivamente no `/admin`, nunca no portal público). **Importante:** `config/releases.php` e a Central de Ajuda (`/admin/ajuda`) devem sempre ser escritos em linguagem simples para o usuário final (sem jargões técnicos), enquanto `CHANGELOG.md` mantém o registro técnico para desenvolvedores.

---

## 7. Comandos Úteis do Repositório

- Rodar servidor local: `php artisan serve` + `npm run dev`
- Recriar banco com seeds: `php artisan migrate:fresh --seed`
- Rodar testes: `php artisan test`
- Sincronizar vídeos do YouTube (RSS): `php artisan app:sync-youtube-videos`
- Importar notícias do Supabase: `php artisan app:import-supabase-news storage/app/imports/noticias.json`
- Otimizar caches em produção (CloudPanel): `php artisan optimize`