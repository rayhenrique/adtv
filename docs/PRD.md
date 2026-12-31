# PRD — Portal Institucional e CMS AD Teotônio Vilela

## 1. Visão Geral do Produto

O **Portal AD Teotônio Vilela** (`adteotoniovilela.com.br`) é o portal oficial e CMS dedicado da **Igreja Evangélica Assembleia de Deus em Teotônio Vilela – AL**, afiliada à Assembleia de Deus no Estado de Alagoas (IEADAL).

### 1.1 Problema Resolvido e Objetivo da Migração
O portal atual foi construído em Next.js + Supabase, gerando dependência de infraestrutura externa (BaaS + processo Node.js contínuo) e uma estrutura visual que não reflete o padrão editorial da igreja matriz estadual (`adalagoas.com.br`).

O objetivo deste projeto é **reescrever e redesenhar** o portal como um **monólito Laravel + MySQL** 100% nativo para hospedagem em **Site PHP no CloudPanel**, mantendo:
- A identidade visual e organização editorial inspirada na **AD Alagoas**, adaptada à realidade de um **campo eclesiástico municipal** (com congregações locais, agenda do campo e correspondentes locais).
- Um **CMS completo e uniforme** (100% Blade + Tailwind CSS + Alpine.js, sem Livewire e sem Filament) para que a secretaria, editores e correspondentes das congregações alimentem todo o portal sem depender de intervenção técnica.
- Preservação do acervo histórico de notícias e do SEO atual mediante importação automatizada das notícias do Supabase (sem importar usuários).

---

## 2. Perfis de Acesso e Matriz de Permissões (RBAC)

O sistema possui **3 perfis** definidos via `UserRole` Enum e autorizados exclusivamente por **Laravel Policies**:

| Funcionalidade / Módulo | `admin` | `editor` | `correspondente` |
|---|:---:|:---:|:---:|
| Acesso ao Dashboard `/admin` | Completo | Editorial | Meus Envios |
| Criar/Editar **Notícias** e **Artigos** próprios | Sim (publica direto) | Sim (publica direto) | Sim (apenas `draft` ou `rejected`) |
| Enviar **Galeria de Fotos** em matérias próprias | Sim | Sim | Sim (apenas antes da aprovação) |
| Submeter matéria para aprovação (`pending_review`) | N/A | N/A | Sim |
| **Aprovar / Publicar / Devolver** fila de correspondentes | Sim | Sim | Não |
| Editar/Excluir matérias de terceiros | Sim | Sim | Não |
| Gerenciar **Missões** e **Lições Bíblicas** | Sim | Sim | Não |
| Gerenciar **Categorias** e **Autores/Colunistas** | Sim | Sim | Não |
| Gerenciar **Eventos (Agenda)** e **Vídeos / TV AD** | Sim | Sim | Não |
| Gerenciar **Congregações** | Sim | Visualizar | Visualizar |
| Gerenciar **Banners** (Hero e Campanha Lateral) | Sim | Não | Não |
| Gerenciar **Páginas Institucionais** (Histórico, Cremos, LGPD, etc.) | Sim | Não | Não |
| Gerenciar **Contas Bancárias / PIX** e **Configurações da Sede** | Sim | Não | Não |
| Visualizar/Responder **Mensagens de Contato** | Sim | Visualizar | Não |
| Gerenciar **Usuários e Perfis** | Sim | Não | Não |
| Visualizar **Log de Auditoria** | Sim | Não | Não |

---

## 3. Requisitos Funcionais por Módulo

### RF-01 — Portal Público: Cabeçalho, Navegação e Rodapé
- **Topo:** Logo oficial AD Teotônio Vilela, ícones de redes sociais (Instagram, Facebook, YouTube, WhatsApp), campo de busca global (`/busca`) e menu principal responsivo.
- **Menu Principal:**
  - `AD Teotônio Vilela` (dropdown dinâmico com páginas institucionais publicadas: *Histórico*, *Cremos*, *Diretoria*, *Galeria de Pastores*, *Departamentos*).
  - `Congregações` (`/congregacoes`).
  - `Notícias` (dropdown com link *Últimas Notícias* + categorias ativas).
  - `TV AD` (`/videos`).
  - `Missões` (`/missoes`).
  - `Eventos` (`/eventos`).
  - `Artigos` (`/artigos`).
  - `Contato` (`/contato`).
  - `LGPD` (`/pagina/lgpd`).
- **Rodapé Institucional:** Brasão e endereço do Templo Sede, **Horários de Cultos da Sede** (gerenciáveis no CMS), telefone/e-mail de contato, links rápidos (incluindo LGPD e link discreto **Área Restrita** apontando para `/admin/login`) e créditos.

### RF-02 — Página Inicial (Home no Padrão AD Alagoas adaptado ao Município)
1. **Hero Slider:** Carrossel full-width exibindo itens ativos de `banners` (`position = hero`) e/ou notícias marcadas como `is_hero = true`, ordenados por prioridade/data, com título, subtítulo, link e botão de ação.
2. **Bloco Últimas Notícias + Coluna Lateral:**
   - **Esquerda (Grade Assimétrica):** 1 notícia em destaque principal (card vertical grande com foto e texto sobreposto) + 4 notícias secundárias em grade 2x2 com miniatura, título e data. Link "Ver mais >".
   - **Direita:** Card **TV AD Teotônio Vilela** exibindo o vídeo em destaque (`is_featured = true` ou mais recente) com botão "Assista" + abaixo, **Banner de Campanha/Aviso do Campo** (`position = sidebar_campaign`), exibido somente se houver banner ativo no período.
3. **Faixa de Contribuição (Dízimos, Ofertas e Missões):** Barra destacada em azul institucional exibindo contas bancárias ativas e chave **PIX** com botão interativo "Copiar PIX" (Alpine.js + feedback visual). Só renderiza se houver contas ativas.
4. **Bloco Duplo — Próximos Eventos + Missões:**
   - **Esquerda (Próximos Eventos):** Até 4 próximos eventos futuros ordenados por data, com badge azul no formato **DIA / MÊS** (mesmo padrão visual de *Lições Bíblicas* da referência), título, congregação/local e resumo. Se houver *Lições Bíblicas* publicadas, pode haver link/seção acessível no menu ou aba complementar.
   - **Direita (Missões):** Até 2 destaques mais recentes do tipo `mission` com foto, título, resumo e botão "Saiba mais".
5. **Faixa Congregações em Teotônio Vilela:** Bloco compacto convidando o visitante a localizar a congregação mais próxima por bairro/povoado, com busca rápida ou seletor e CTA para `/congregacoes`.
6. **Bloco Artigos & Devocionais:** Carrossel horizontal com cards contendo foto circular do colunista/autor, nome em destaque, título do artigo e data. **Regra:** Só renderiza na Home se existir ao menos 1 artigo publicado.

### RF-03 — Motor Editorial Unificado (`posts`) e Workflow de Aprovação
- Gerencia 4 tipos editoriais: `news` (Notícias), `article` (Artigos), `mission` (Missões) e `bible_lesson` (Lições Bíblicas — opcional).
- Campos: título, slug único, subtítulo/resumo (`excerpt`), conteúdo HTML sanitizado (editor rich-text leve), imagem de capa, legenda/crédito da capa, categoria, congregação vinculada (opcional), autor/colunista (opcional para artigos), flag de destaque no Hero (`is_hero`), flag de destaque nas Últimas Notícias (`is_featured`), status editorial e data de publicação (`published_at`).
- **Galeria de Fotos (`post_images`):** Upload múltiplo de imagens com legenda e ordenação. Na página pública de leitura, exibe carrossel/grid com **lightbox** em Alpine.js.
- **Estados do Workflow Editorial:**
  - `draft`: Rascunho privado do autor (ou criado pelo editor/admin).
  - `pending_review`: Enviado pelo `correspondente` aguardando revisão.
  - `published`: Aprovado e visível no portal público (se `published_at <= now()`).
  - `rejected`: Devolvido ao `correspondente` com campo obrigatório `review_notes` (motivo do ajuste), permitindo correção e reenvio.
  - `archived`: Retirado do ar sem exclusão definitiva.
- **Regras do Correspondente:**
  - Só cria tipos `news` e `article`.
  - Se possuir `congregation_id` padrão no seu cadastro, o formulário já pré-seleciona sua congregação.
  - Ao clicar em "Enviar para Aprovação", o status muda para `pending_review` e o registro fica bloqueado para edição até ser devolvido (`rejected`) ou publicado (`published`).
  - Se um `editor` ou `admin` aprovar, registra `reviewed_by`, `reviewed_at`, define `published_at` (se vazio) e publica.

### RF-04 — Módulo de Congregações
- Diretório público `/congregacoes` com filtro por texto/bairro/localidade.
- Página individual `/congregacoes/{slug}` exibindo: foto da fachada, nome, bairro/localidade, endereço completo, pastor/dirigente, telefone/WhatsApp, horários de cultos, botão "Como chegar" (Google Maps) e listagem automática das **últimas notícias** e **próximos eventos** vinculados àquela congregação.
- CRUD completo no `/admin` para `admin`.

### RF-05 — Módulo de Eventos (Agenda do Campo)
- Listagem pública `/eventos` separando **Próximos Eventos** e **Eventos Realizados** (histórico paginado), com filtro por congregação.
- Campos: título, slug, descrição, imagem de capa opcional, data/hora de início, data/hora de término (opcional), local (texto livre ou vínculo com `congregation_id`), link externo opcional (inscrição/transmissão) e status publicado.

### RF-06 — Módulo TV AD / Vídeos (Híbrido YouTube RSS + Manual)
- **Sincronização Automática:** Comando Artisan `php artisan app:sync-youtube-videos` lê o Feed RSS público do YouTube (`[https://www.youtube.com/feeds/videos.xml?channel_id=](https://www.youtube.com/feeds/videos.xml?channel_id=){id}` configurado em `site_settings`), extrai `youtube_id`, título, descrição, thumbnail e data de publicação, inserindo novos vídeos sem duplicar.
- **Cadastro Manual:** `admin` e `editor` podem colar qualquer URL do YouTube (vídeo normal, shorts ou transmissão ao vivo), editar título/categoria e marcar **Destaque na Home (TV AD)** (garantindo apenas 1 destaque principal ativo por vez).
- Página pública `/videos` com player em destaque + grade paginada de vídeos recentes.

### RF-07 — Páginas Institucionais Dinâmicas
- CRUD no `/admin` para gerenciar páginas institucionais sem alterar código: *Histórico (AD Brasil, AD Alagoas, AD Teotônio Vilela)*, *Cremos*, *Diretoria*, *Galeria de Pastores*, *Departamentos*, *LGPD*, etc.
- Campos: título, slug, subtítulo, conteúdo HTML rico, imagem de capa opcional, local de exibição (`institutional_dropdown`, `footer`, `standalone`), ordem e status publicado.

### RF-08 — Banners, Contas Bancárias/PIX e Configurações Gerais
- **Banners (`banners`):** Gerencia banners do `hero` e `sidebar_campaign`, com imagem desktop/mobile opcional, link de destino, texto alternativo, janela de exibição (`starts_at` / `ends_at`), ordem e ativo/inativo.
- **Contas Bancárias / PIX (`donation_accounts`):** Tipo (`bank` ou `pix`), instituição/rótulo, agência, conta, operação, chave PIX, favorecido/CNPJ, ordem e ativo/inativo.
- **Configurações do Portal (`site_settings`):** Nome do portal, slogan, endereço da Sede, telefone, WhatsApp, e-mail de contato, links das redes sociais, `youtube_channel_id`, texto estruturado dos horários de cultos da Sede e toggles para ocultar/exibir blocos opcionais da Home.

### RF-09 — Busca Global, Contato e SEO
- **Busca Global (`/busca?q=...`):** Pesquisa unificada em títulos/resumos de `posts` publicados, `congregations`, `events` e `pages`, com abas ou agrupamento por tipo.
- **Contato (`/contato`):** Formulário com proteção CSRF, honeypot anti-spam e rate limit. Salva mensagem em `contact_messages` (visível no `/admin` com status `unread`/`read`/`archived`) e dispara notificação por e-mail se SMTP estiver configurado.
- **SEO Técnico:** URLs amigáveis por slug, meta tags `<title>`, `<meta description>`, OpenGraph (`og:title`, `og:description`, `og:image` para preview limpo no WhatsApp/Facebook), `robots.txt` e `/sitemap.xml` dinâmico cacheado.

### RF-10 — Auditoria e Migração de Notícias do Supabase
- **Auditoria (`audit_logs`):** Registra automaticamente ações críticas no `/admin` (quem, ação, entidade, ID, resumo/alterações, IP e data/hora).
- **Migração de Notícias (Supabase → MySQL):** Comando `php artisan app:import-supabase-news {path}` que lê um arquivo JSON exportado da tabela de notícias do Supabase, cria categorias faltantes, importa as notícias preservando exatamente `slug`, `title`, `content`, `published_at`, faz o **download local** da imagem de capa e imagens da galeria para `storage/app/public/posts/`, converte/otimiza para WebP e reescreve os caminhos no banco (sem importar usuários).

---

## 4. Requisitos Não-Funcionais

1. **Performance e Cache:**
   - Queries da Home, menu principal, categorias ativas, contas/PIX e `site_settings` devem usar `Cache::remember()` com invalidação automática via **Eloquent Observers** sempre que houver escrita no CMS.
   - Paginação obrigatória em todas as listagens públicas e administrativas (sem `Model::all()` em tabelas que crescem).
   - Eager loading obrigatório (`with()`) para eliminar queries N+1.
2. **Otimização de Mídia Local:**
   - Toda imagem enviada no CMS (capa, galeria, banner, autor, congregação) passa obrigatoriamente pelo `ImageOptimizationService`: validação de MIME real, redimensionamento máximo (ex.: largura máx. 1600px para hero/capas, 1200px para galeria, 400px para avatares) e conversão para **WebP** com compressão balanceada.
   - Armazenamento 100% local em `storage/app/public` com `php artisan storage:link`.
3. **Segurança:**
   - Sanitização server-side do HTML salvo pelo editor rich-text (permitindo apenas tags seguras de formatação, links, listas, tabelas e embeds do YouTube — bloqueando `<script>`, `onerror`, `<iframe>` arbitrário).
   - Proteção CSRF nativa, rate limiting em `/admin/login` e `/contato`, senhas com bcrypt/argon2id e autorização via Policies em 100% das rotas do `/admin`.
4. **Compatibilidade CloudPanel & Ambiente Local Nativo:**
   - Deve rodar nativamente em ambiente local com PHP + Composer + Node/Vite + MySQL (sem exigir Docker).
   - No CloudPanel, roda como **Site PHP** padrão (Document Root apontando para `/public`), utilizando o Cron nativo do servidor para `php artisan schedule:run` (sincronização YouTube RSS e limpeza de logs antigos).
5. **Backups:**
   - Estrutura compatível com rotinas de dump MySQL (`mysqldump`) + cópia da pasta `storage/app/public`.

---

## 5. Regras de Negócio Críticas

1. **Publicação Exclusiva por Permissão:** Um `correspondente` **nunca** pode definir `status = published` nem alterar `published_at` via payload manipulado; o `FormRequest` e o `PostWorkflowService` ignoram/forçam o estado permitido pelo perfil.
2. **Trava Pós-Envio:** Enquanto um post estiver em `pending_review` ou `published`, o `correspondente` não pode editá-lo ou excluí-lo. Se o editor devolver (`rejected`), o motivo (`review_notes`) é obrigatório e o correspondente volta a poder editar e reenviar.
3. **Unicidade de Destaque TV AD:** Ao marcar um vídeo como `is_featured = true`, o serviço desmarca automaticamente qualquer outro vídeo previamente destacado dentro de uma transação MySQL.
4. **Degradação Elegante de Blocos Vazios:** Blocos opcionais da Home (`Artigos`, `Banner Lateral`, `Contas/PIX`, `Missões`) nunca exibem caixas vazias "Nenhum item cadastrado" — se não houver conteúdo publicado/ativo, a seção é omitida automaticamente mantendo o equilíbrio visual.
5. **Idempotência na Importação e Sincronização:** Tanto `app:import-supabase-news` quanto `app:sync-youtube-videos` devem ser 100% idempotentes (rodar 2x não duplica registros nem imagens).