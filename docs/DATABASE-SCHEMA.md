# DATABASE-SCHEMA — Portal & CMS AD Teotônio Vilela (MySQL 8.0+)

Banco de dados relacional **MySQL 8.0+**, engine **InnoDB**, charset `utf8mb4` e collation `utf8mb4_unicode_ci`.

---

## 1. Diagrama Textual de Entidades e Relacionamentos

Relacionamentos principais do domínio:

- congregations (1) ──< (N) users
  (Um correspondente pode ser vinculado a uma congregação padrão; `users.congregation_id` é nullable.)

- congregations (1) ──< (N) posts
  (Uma notícia, missão ou artigo pode ser vinculado a uma congregação específica; nullable.)

- congregations (1) ──< (N) events
  (Um evento pode acontecer em uma congregação específica ou local externo; nullable.)

- categories (1) ──< (N) posts
  (Um post pertence a uma categoria editorial; nullable para tipos que não exijam categoria.)

- authors (1) ──< (N) posts
  (Um artigo ou lição bíblica pode ser assinado por um colunista/pastor cadastrado em `authors` com foto circular; nullable.)

- users (1) ──< (N) posts [created_by]
  (Todo post registra qual usuário do CMS o criou.)

- users (1) ──< (N) posts [reviewed_by]
  (Todo post aprovado/devolvido registra qual `admin` ou `editor` realizou a revisão; nullable.)

- posts (1) ──< (N) post_images
  (Um post pode ter múltiplas fotos de galeria ordenadas; exclusão em cascata.)

- users (1) ──< (N) events [created_by]
  (Registra quem cadastrou o evento.)

- users (1) ──< (N) pages [updated_by]
  (Registra o último administrador que atualizou a página institucional.)

- users (1) ──< (N) audit_logs [user_id]
  (Trilha de auditoria das ações administrativas; `nullOnDelete` preserva o histórico caso o usuário seja removido.)

- Tabelas independentes de configuração/conteúdo:
  - videos (TV AD / YouTube RSS + manual)
  - banners (Hero Slider e Banner Lateral de Campanha)
  - donation_accounts (Contas Bancárias e Chaves PIX)
  - site_settings (Chave-valor de configurações gerais da Sede e do Portal)
  - contact_messages (Mensagens enviadas pelo formulário `/contato`)

---

## 2. Definição Detalhada das Tabelas

### 2.1 `congregations`
Armazena as congregações e pontos de pregação do campo de Teotônio Vilela.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `name` | `string(150)` | NOT NULL | Nome da congregação (ex.: Congregação Parque do Futuro) |
| `slug` | `string(160)` | UNIQUE, NOT NULL | Slug para URL `/congregacoes/{slug}` |
| `neighborhood` | `string(120)` | NOT NULL, INDEX | Bairro ou povoado |
| `address` | `string(255)` | NOT NULL | Endereço completo |
| `pastor_name` | `string(150)` | NULL | Nome do pastor/dirigente local |
| `phone` | `string(30)` | NULL | Telefone ou WhatsApp |
| `service_schedule` | `text` | NULL | Horários de cultos (uma linha por culto) |
| `maps_url` | `string(500)` | NULL | Link do Google Maps |
| `photo_path` | `string(255)` | NULL | Caminho local em `storage/app/public` (WebP) |
| `description` | `text` | NULL | Informações adicionais / histórico breve |
| `is_headquarters` | `boolean` | DEFAULT `false` | Indica se é o Templo Sede |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Controle de exibição pública |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordenação manual na listagem |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |
| `deleted_at` | `softDeletes` | NULL | Exclusão lógica |

---

### 2.2 `users`
Usuários autenticáveis do CMS (`admin`, `editor`, `correspondente`).

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `name` | `string(150)` | NOT NULL | Nome completo |
| `email` | `string(190)` | UNIQUE, NOT NULL | E-mail de login |
| `password` | `string(255)` | NOT NULL | Hash seguro da senha |
| `role` | `enum('admin','editor','correspondente')` | DEFAULT `'correspondente'`, INDEX | Perfil de acesso RBAC |
| `congregation_id` | `foreignId` | NULL, FK -> `congregations.id` (`nullOnDelete`) | Congregação padrão do correspondente |
| `phone` | `string(30)` | NULL | Contato interno/WhatsApp |
| `avatar_path` | `string(255)` | NULL | Foto de perfil opcional |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Permite bloquear acesso sem apagar histórico |
| `last_login_at` | `timestamp` | NULL | Data do último acesso |
| `remember_token` | `string(100)` | NULL | Token de sessão Laravel |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.3 `categories`
Categorias editoriais exibidas no dropdown de Notícias e filtros do portal.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `name` | `string(100)` | NOT NULL | Nome da categoria (ex.: Sede, Jovens, Círculo de Oração, Missões, Convenção) |
| `slug` | `string(120)` | UNIQUE, NOT NULL | Slug único |
| `description` | `string(255)` | NULL | Descrição curta para SEO |
| `show_in_menu` | `boolean` | DEFAULT `true`, INDEX | Exibe no dropdown "Notícias" do header |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordem no menu |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Ativo/Inativo |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.4 `authors`
Colunistas, pastores e pregadores exibidos no carrossel de **Artigos** (com foto circular) e **Lições Bíblicas**.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `name` | `string(150)` | NOT NULL | Nome de exibição (ex.: Pr. Fulano de Tal) |
| `slug` | `string(160)` | UNIQUE, NOT NULL | Slug para filtragem por autor |
| `role_title` | `string(120)` | NULL | Cargo/ministério (ex.: Pastor-Presidente, Presbítero) |
| `bio` | `text` | NULL | Minibiografia |
| `photo_path` | `string(255)` | NULL | Foto circular otimizada (WebP) |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Ativo/Inativo |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.5 `posts`
Motor editorial unificado para Notícias, Artigos, Missões e Lições Bíblicas.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `type` | `enum('news','article','mission','bible_lesson')` | DEFAULT `'news'`, INDEX | Tipo editorial |
| `title` | `string(220)` | NOT NULL | Título da publicação |
| `slug` | `string(240)` | UNIQUE, NOT NULL | Slug único (preservado na migração do Supabase) |
| `excerpt` | `string(500)` | NULL | Resumo/linha fina exibida nos cards e SEO |
| `content` | `longText` | NOT NULL | Corpo HTML sanitizado |
| `cover_image_path` | `string(255)` | NULL | Imagem principal otimizada (WebP) |
| `cover_caption` | `string(255)` | NULL | Legenda/crédito da foto de capa |
| `category_id` | `foreignId` | NULL, FK -> `categories.id` (`nullOnDelete`) | Categoria principal |
| `congregation_id` | `foreignId` | NULL, FK -> `congregations.id` (`nullOnDelete`) | Congregação relacionada |
| `author_id` | `foreignId` | NULL, FK -> `authors.id` (`nullOnDelete`) | Colunista/autor (usado em Artigos/Lições) |
| `created_by` | `foreignId` | NOT NULL, FK -> `users.id` (`restrictOnDelete`) | Usuário do CMS que criou a matéria |
| `reviewed_by` | `foreignId` | NULL, FK -> `users.id` (`nullOnDelete`) | Admin/Editor que aprovou ou devolveu |
| `status` | `enum('draft','pending_review','published','rejected','archived')` | DEFAULT `'draft'`, INDEX | Estado do workflow editorial |
| `review_notes` | `text` | NULL | Observação obrigatória ao devolver (`rejected`) |
| `reviewed_at` | `timestamp` | NULL | Data/hora da última revisão |
| `published_at` | `timestamp` | NULL, INDEX | Data/hora de publicação efetiva |
| `is_hero` | `boolean` | DEFAULT `false`, INDEX | Exibir no Hero Slider da Home |
| `is_featured` | `boolean` | DEFAULT `false`, INDEX | Priorizar como destaque principal das Últimas Notícias |
| `views_count` | `unsignedBigInteger` | DEFAULT `0` | Contador simples de visualizações |
| `external_source_id` | `string(120)` | NULL, UNIQUE | ID original do Supabase/Blogger para importação idempotente |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |
| `deleted_at` | `softDeletes` | NULL | Exclusão lógica |

**Índices Compostos Recomendados:**
- `idx_posts_public_feed` em `(type, status, published_at)`
- `idx_posts_hero` em `(status, is_hero, published_at)`
- `idx_posts_congregation` em `(congregation_id, status, published_at)`
- `FULLTEXT idx_posts_search` em `(title, excerpt)`

---

### 2.6 `post_images`
Galeria de fotos vinculada a um post (com suporte a envios de correspondentes).

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `post_id` | `foreignId` | NOT NULL, FK -> `posts.id` (`cascadeOnDelete`) | Post proprietário |
| `image_path` | `string(255)` | NOT NULL | Caminho local otimizado (WebP) |
| `caption` | `string(255)` | NULL | Legenda opcional da foto |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordem no carrossel/lightbox |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

**Índice:** `(post_id, display_order)`

---

### 2.7 `events`
Agenda oficial de eventos da Sede e das Congregações.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `title` | `string(200)` | NOT NULL | Nome do evento (ex.: Congresso de Jovens, Santa Ceia Geral) |
| `slug` | `string(220)` | UNIQUE, NOT NULL | Slug para `/eventos/{slug}` |
| `excerpt` | `string(400)` | NULL | Resumo exibido no card da Home |
| `description` | `longText` | NULL | Detalhes completos em HTML sanitizado |
| `cover_image_path` | `string(255)` | NULL | Arte/cartaz do evento (WebP) |
| `starts_at` | `datetime` | NOT NULL, INDEX | Data e hora de início |
| `ends_at` | `datetime` | NULL | Data e hora de término |
| `congregation_id` | `foreignId` | NULL, FK -> `congregations.id` (`nullOnDelete`) | Congregação anfitriã |
| `location_name` | `string(200)` | NULL | Local alternativo (se fora de congregação cadastrada) |
| `external_url` | `string(500)` | NULL | Link opcional de inscrição ou transmissão |
| `is_published` | `boolean` | DEFAULT `true`, INDEX | Visibilidade pública |
| `created_by` | `foreignId` | NOT NULL, FK -> `users.id` (`restrictOnDelete`) | Usuário que cadastrou |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |
| `deleted_at` | `softDeletes` | NULL | Exclusão lógica |

**Índice Composto:** `(is_published, starts_at)`

---

### 2.8 `videos`
Acervo da **TV AD Teotônio Vilela** (sincronizado via Feed RSS do YouTube + cadastro manual).

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `youtube_id` | `string(32)` | UNIQUE, NOT NULL | ID do vídeo no YouTube (ex.: `dQw4w9WgXcQ`) |
| `title` | `string(220)` | NOT NULL | Título do culto/vídeo |
| `description` | `text` | NULL | Descrição breve |
| `thumbnail_url` | `string(500)` | NULL | Thumbnail oficial do YouTube ou upload local |
| `source` | `enum('rss','manual')` | DEFAULT `'manual'` | Origem do registro |
| `is_featured` | `boolean` | DEFAULT `false`, INDEX | Vídeo exibido no card TV AD da Home (máx. 1 ativo) |
| `is_published` | `boolean` | DEFAULT `true`, INDEX | Permite ocultar um vídeo importado do RSS sem apagar |
| `published_at` | `timestamp` | NOT NULL, INDEX | Data de publicação do vídeo |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.9 `banners`
Banners gerenciáveis para o Hero Slider e para o espaço de Campanha/Aviso Lateral da Home.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `position` | `enum('hero','sidebar_campaign')` | NOT NULL, INDEX | Posição na Home |
| `title` | `string(200)` | NOT NULL | Título principal (ou texto alternativo) |
| `subtitle` | `string(300)` | NULL | Subtítulo exibido sobre o banner (no `hero`) |
| `image_path` | `string(255)` | NOT NULL | Imagem otimizada (WebP) |
| `link_url` | `string(500)` | NULL | URL de destino ao clicar |
| `button_label` | `string(60)` | NULL | Rótulo opcional do botão (ex.: "Saiba mais") |
| `open_in_new_tab` | `boolean` | DEFAULT `false` | Abrir em nova aba |
| `starts_at` | `datetime` | NULL | Início da veiculação |
| `ends_at` | `datetime` | NULL | Fim da veiculação |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordem de exibição |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Status ativo/inativo |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.10 `donation_accounts`
Contas bancárias e chaves PIX exibidas na faixa azul de contribuição da Home.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `type` | `enum('bank','pix')` | NOT NULL, INDEX | Conta bancária tradicional ou chave PIX |
| `institution_name` | `string(100)` | NOT NULL | Ex.: Banco do Brasil, Caixa, PIX Oficial |
| `bank_code` | `string(20)` | NULL | Código/identificador visual do banco (ex.: `bb`, `caixa`, `bradesco`, `pix`) |
| `agency` | `string(30)` | NULL | Número da agência |
| `account_number` | `string(40)` | NULL | Número da conta |
| `operation` | `string(20)` | NULL | Operação (ex.: `003` na Caixa) |
| `pix_key` | `string(190)` | NULL | Chave PIX (CNPJ, e-mail, telefone ou aleatória) |
| `pix_key_type` | `string(40)` | NULL | Rótulo da chave (ex.: CNPJ, E-mail) |
| `holder_name` | `string(150)` | NULL | Favorecido |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordem na faixa |
| `is_active` | `boolean` | DEFAULT `true`, INDEX | Exibição ativa |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.11 `pages`
Páginas institucionais dinâmicas (Histórico, Cremos, Diretoria, Galeria de Pastores, Departamentos, LGPD).

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `title` | `string(180)` | NOT NULL | Título da página |
| `slug` | `string(190)` | UNIQUE, NOT NULL | Slug para `/pagina/{slug}` |
| `subtitle` | `string(300)` | NULL | Subtítulo opcional |
| `content` | `longText` | NOT NULL | Conteúdo HTML sanitizado |
| `cover_image_path` | `string(255)` | NULL | Banner/imagem de topo opcional |
| `menu_group` | `enum('institutional_dropdown','footer','standalone')` | DEFAULT `'institutional_dropdown'`, INDEX | Posição automática na navegação |
| `display_order` | `unsignedInteger` | DEFAULT `0` | Ordem no menu |
| `is_published` | `boolean` | DEFAULT `true`, INDEX | Visibilidade pública |
| `updated_by` | `foreignId` | NULL, FK -> `users.id` (`nullOnDelete`) | Último admin que editou |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.12 `site_settings`
Configurações globais do portal (chave-valor cacheadas).

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `group` | `string(50)` | NOT NULL, INDEX | Grupo (`general`, `social`, `schedule`, `youtube`, `home`) |
| `key` | `string(100)` | UNIQUE, NOT NULL | Chave única (ex.: `headquarters_address`, `youtube_channel_id`) |
| `value` | `text` | NULL | Valor configurado |
| `type` | `enum('string','text','boolean','json')` | DEFAULT `'string'` | Tipo para cast no serviço de configurações |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.13 `contact_messages`
Mensagens recebidas via formulário `/contato`.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `name` | `string(150)` | NOT NULL | Nome do remetente |
| `email` | `string(190)` | NOT NULL | E-mail do remetente |
| `phone` | `string(30)` | NULL | Telefone/WhatsApp opcional |
| `subject` | `string(180)` | NOT NULL | Assunto |
| `message` | `text` | NOT NULL | Conteúdo da mensagem |
| `status` | `enum('unread','read','archived')` | DEFAULT `'unread'`, INDEX | Controle de leitura pela secretaria |
| `ip_address` | `string(45)` | NULL | IP de origem (antispam) |
| `read_at` | `timestamp` | NULL | Data/hora de leitura |
| `created_at` / `updated_at` | `timestamps` | NULL | Controle temporal |

---

### 2.14 `audit_logs`
Trilha de auditoria das operações realizadas no `/admin`.

| Coluna | Tipo MySQL / Laravel | Restrições / Padrão | Descrição |
|---|---|---|---|
| `id` | `bigIncrements` | PK | Identificador único |
| `user_id` | `foreignId` | NULL, FK -> `users.id` (`nullOnDelete`) | Autor da ação |
| `action` | `string(80)` | NOT NULL, INDEX | Ex.: `post.approved`, `post.rejected`, `user.created`, `settings.updated` |
| `auditable_type` | `string(150)` | NULL, INDEX | Classe da model afetada |
| `auditable_id` | `unsignedBigInteger` | NULL, INDEX | ID do registro afetado |
| `description` | `string(255)` | NOT NULL | Resumo legível para o painel |
| `metadata` | `json` | NULL | Payload enxuto (ex.: status anterior/novo, motivo da devolução) |
| `ip_address` | `string(45)` | NULL | IP da requisição |
| `created_at` | `timestamp` | NOT NULL, INDEX | Data/hora do evento (append-only) |