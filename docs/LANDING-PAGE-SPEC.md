# LANDING-PAGE-SPEC.md — Especificação Visual, Narrativa e Motion (AD Teotônio Vilela)

## 1. Visão Geral & Objetivo da Experiência

A página inicial (`resources/views/portal/home.blade.php`) e o layout público (`resources/views/layouts/portal.blade.php`) devem transmitir imediatamente a credibilidade de um **portal institucional jornalístico consolidado**, espelhando a estrutura de blocos da **AD Alagoas** adaptada à realidade municipal de **Teotônio Vilela**.

- **Público prioritário:** Membros e visitantes acessando majoritariamente via **smartphone** (links compartilhados em WhatsApp e Instagram).
- **Prioridade absoluta na 1ª dobra (mobile e desktop):** **Últimas Notícias** + **TV AD (Culto Online)**.
- **Regra de ouro de integridade:** Nenhuma rota, variável de Controller ou Policy já implementada nas Fases 1–5 deve ser quebrada; blocos opcionais sem conteúdo publicado degradam sem exibir caixas vazias.

---

## 2. Estrutura Narrativa da Home (Ordem e Grid)

### Bloco 0 — Header em 2 Faixas (Desktop) / Barra Compacta + Drawer (Mobile)
- **Filete superior institucional:** `h-[3px] bg-gradient-to-r from-brand-900 via-brand-800 to-gold-500` (discreto, dá assinatura imediata sem pesar).
- **Faixa 1 (Utilitária — `bg-white`):**
  - Esquerda: `<x-portal.brand-mark variant="header" />`.
  - Direita (desktop): Ícones sociais em SVG Lucide (Facebook, Instagram, YouTube, WhatsApp — só renderiza os configurados em `site_settings`) + campo de busca elegante (`O que você procura?` enviando para `route('portal.search')`).
  - Direita (mobile): Botão ícone de busca expansível + botão hambúrguer abrindo *drawer* lateral em Alpine.js.
- **Faixa 2 (Navegação Principal — `border-y border-slate-200 bg-white`):**
  - Links centralizados/alinhados ao container (`text-[13.5px] font-semibold text-ink-900`):
    `AD Teotônio Vilela ▾` | `Congregações` | `Notícias ▾` | `TV AD` | `Missões` | `Eventos` | `Artigos` | `Contato` | `LGPD`.
  - Dropdowns com transição Alpine.js, borda `1px`, sombra sutil e linha superior dourada de `2px`.

### Bloco 1 — Hero Slider Editorial (`data-gsap="hero"`)
- Alinhado ao container `max-w-6xl`, margem superior curta (`mt-5`).
- Consome os itens combinados de banners `hero` + posts com `is_hero = true`.
- **Visual:** Foto full-bleed `rounded-lg overflow-hidden`, degradê escuro restrito ao terço inferior, tag discreta de categoria (com pequeno ponto dourado `#C5962C`), manchete em `Plus Jakarta Sans` branca forte, subtítulo curto em 1–2 linhas, botões discretos `‹ ›` nas laterais e indicadores tipo pílula na base (item ativo em `#C5962C` / branco).
- Suporte a swipe/toque no mobile e pausa ao passar o mouse.

### Bloco 2 — Últimas Notícias + Coluna Lateral (TV AD + Palavra do Pastor / Campanha)
*Este é o coração visual da Home, espelhado na referência da AD Alagoas.*
- **Grid Desktop (`lg:grid-cols-12 gap-7 mt-9`):**
  - **Esquerda (`lg:col-span-8`):**
    - Cabeçalho da seção: `ÚLTIMAS NOTÍCIAS` (com sublinhado curto dourado/azul) + link `Ver mais ›`.
    - **Sub-grid assimétrico (`grid-cols-1 md:grid-cols-12 gap-4`):**
      - **Destaque 1 (`md:col-span-5`):** Card vertical fotográfico (`min-h-[340px] lg:h-full`), foto preenchendo 100%, degradê inferior, título forte em branco + data discreta + nome da congregação/categoria.
      - **4 Notícias Secundárias (`md:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4`):** Cada item com foto `aspect-[16/10] rounded-md`, título em `line-clamp-2` (ou `3`) e data formatada `d/m/Y`. No mobile, a lista empilha limpa com miniaturas rápidas de escanear.
  - **Direita (`lg:col-span-4 flex flex-col gap-5`):**
    - **Card 1 — TV AD Teotônio Vilela:** Frame `rounded-lg overflow-hidden bg-brand-950`, thumbnail do vídeo em destaque com ícone play circular centralizado, botão compacto *ASSISTIR* e rodapé do card com ícone play + `TV AD TEOTÔNIO VILELA` + título curto do culto.
    - **Card 2 — Palavra do Pastor / Campanha do Campo:** Consome o banner ativo `sidebar_campaign` (ou, na ausência de banner, o artigo/lição mais recente marcado em destaque). Arte limpa `aspect-[16/10]` acima de barra branca `border-t` com label `PALAVRA DO PASTOR` (ou rótulo do banner) à esquerda e `Leia mais →` em `text-brand-900 font-semibold` à direita.

### Bloco 3 — Faixa de Contribuição (Contas Bancárias + PIX)
- Renderiza somente se houver `donation_accounts` ativos.
- **Visual (fiel à barra azul da referência):** Container `bg-brand-900 text-white rounded-lg px-5 py-4 mt-9` com filete superior dourado sutil (`border-t-2 border-gold-500`), grid horizontal (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 divide-y sm:divide-y-0 sm:divide-x divide-white/15`).
- Cada conta exibe ícone/sigla limpa da instituição, agência/conta ou chave PIX.
- Para itens `pix`, inclui botão compacto **Copiar PIX** (Alpine.js `navigator.clipboard.writeText`) com ícone `copy` → `check` e feedback `"Copiado!"`.

### Bloco 4 — Bloco Duplo: Próximos Eventos (5 cols) + Missões (7 cols)
- **Grid Desktop (`lg:grid-cols-12 gap-8 mt-10`):**
  - **Esquerda (`lg:col-span-5` — Próximos Eventos):**
    - Cabeçalho `PRÓXIMOS EVENTOS` + `Ver mais ›`.
    - Lista de até 4 eventos no mesmo estilo visual das *Lições Bíblicas* da AD Alagoas: à esquerda, **badge quadrado `w-13 h-13 rounded-md bg-brand-900 text-white`** exibindo dia em bold (`text-lg leading-none`) + mês abreviado (`text-[10px] uppercase tracking-wider text-gold-500/95` ou branco); à direita, título em negrito, congregação/local e resumo curto.
  - **Direita (`lg:col-span-7` — Missões):**
    - Cabeçalho `MISSÕES` + `Ver mais ›`.
    - Grid `grid-cols-1 sm:grid-cols-2 gap-5` com 2 cards editoriais: foto `aspect-[16/10] rounded-md`, título `font-bold`, resumo em 2–3 linhas e botão compacto `Saiba mais` (`bg-brand-900 text-white text-xs font-semibold px-3.5 py-2 rounded-md`).

### Bloco 5 — Faixa Compacta de Congregações em Teotônio Vilela
- Faixa editorial discreta (`mt-10 bg-surface-subtle border border-slate-200 rounded-lg px-5 py-5`), **sem eyebrow artificial de IA**.
- Alinha título objetivo (*"Encontre uma congregação em Teotônio Vilela"* + contagem real de templos cadastrados) à esquerda e seletor estilizado de bairro/povoado + botão `Localizar Congregação` à direita.

### Bloco 6 — Artigos & Devocionais (Carrossel Horizontal Condicional)
- Renderiza somente quando existir ao menos 1 artigo publicado.
- Cabeçalho `Artigos.` (ponto final em `#C5962C` — detalhe sutil de assinatura editorial) + `Ver todos ›` + botões circulares `‹ ›` controlados por Alpine.js.
- Cards (`bg-white border border-slate-200/90 rounded-lg p-5`) contendo no topo **avatar circular `w-12 h-12`** + nome do colunista em `text-xs font-bold uppercase tracking-wide text-ink-600`, seguido do título do artigo em `font-display font-bold` e data discreta. No mobile, suporta rolagem horizontal com `snap-x snap-mandatory`.

### Bloco 7 — Rodapé Institucional (`bg-brand-950 text-slate-200 mt-14`)
- Filete dourado fino (`h-[2px] bg-gold-500/70`) separando o conteúdo branco do rodapé azul profundo.
- 3 colunas (`grid-cols-1 md:grid-cols-12 gap-8 py-12`):
  1. (`md:col-span-4`): `<x-portal.brand-mark variant="footer" />`, endereço da Sede e ícones sociais discretos.
  2. (`md:col-span-4`): `HORÁRIO DE CULTOS` em lista limpa e legível.
  3. (`md:col-span-4`): `CONTATO & LINKS` (telefone/WhatsApp, e-mail, Congregações, Agenda, LGPD e botão discreto com ícone de cadeado **Área Restrita** → `/admin/login`).
- Barra inferior (`border-t border-white/10 py-4 text-xs text-slate-400`) com copyright e cidade/UF.

---

## 3. Roteiro Cirúrgico de Animações (GSAP + ScrollTrigger)

- **Isolamento obrigatório:** Criar ponto de entrada separado no Vite (`resources/js/portal.js`) importando `gsap` e `ScrollTrigger` e carregá-lo **apenas** em `layouts/portal.blade.php`. O painel `/admin` usa apenas `resources/js/app.js` (Alpine.js), ficando instantâneo.
- **Acessibilidade obrigatória:** Envolver todas as animações em `gsap.matchMedia()` verificando `(prefers-reduced-motion: no-preference)`.
- **Coreografia permitida (limpa e discreta — zero exageros):**
  1. **Hero Slide Transition:** Ao trocar slide (via evento customizado do Alpine.js), aplicar leve zoom-out na imagem (`scale: 1.04 → 1`, `duration: 0.75`, `ease: "power2.out"`) e entrada suave do texto (`y: 12 → 0`, `opacity: 0 → 1`, `duration: 0.45`).
  2. **Scroll Reveal de Seções (`[data-reveal]`):** `from({ y: 16, opacity: 0, duration: 0.5, ease: "power2.out" })` disparado em `start: "top 88%"` com `once: true`.
  3. **Stagger Leve em Grades (`[data-stagger-group]`):** Cards filhos (`[data-stagger-item]`) entram com `stagger: 0.06`, `y: 14`, `duration: 0.45`, `once: true`.
  4. **Micro-interações CSS:** Zoom suave `group-hover:scale-[1.03] duration-500` nas fotografias dentro de `overflow-hidden`.

---

## 4. Especificação do `DemoContentSeeder` (Apenas Desenvolvimento Local)

Arquivo: `database/seeders/DemoContentSeeder.php` (chamado **manualmente** via `php artisan db:seed --class=DemoContentSeeder` — nunca incluído no `DatabaseSeeder` padrão de produção).

- **Segurança de ambiente:** Bloquear execução em `app()->isProduction()` com aviso no console.
- **Imagens locais WebP via GD (zero links externos quebrados):** Helper interno que gera imagens WebP nítidas com composição tipográfica/geométrica sob medida em `storage/app/public/demo/` para capas, banners, avatares e congregações (usando `intervention/image` / GD já instalado).
- **Volume realista para validar 100% da Home e Páginas Internas:**
  - **5 Congregações** reais/verossímeis de Teotônio Vilela (Templo Sede Centro + 4 bairros/povoados com horários e dirigentes).
  - **3 Destaques Hero** (2 banners `hero` + notícias com `is_hero = true`).
  - **1 Banner Lateral** (`sidebar_campaign` — *"Palavra do Pastor"* / Campanha do Campo).
  - **8 Notícias publicadas** (1 com `is_featured = true`, 2 com galeria de 4 fotos em `post_images`, e 2 vinculadas a congregações) + **2 posts em `pending_review`** e **1 em `rejected`** (para testar a Fila de Revisão no `/admin`).
  - **3 Matérias de Missões** publicadas.
  - **4 Colunistas (`authors`)** com avatar circular gerado + **4 Artigos** publicados.
  - **4 Próximos Eventos** futuros em datas distintas (para validar os badges `DIA / MÊS`).
  - **4 Vídeos TV AD** (1 marcado `is_featured = true`).
  - **3 Contas de Contribuição** (2 contas bancárias + 1 chave PIX oficial).