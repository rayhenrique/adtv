# DESIGN-GUIDE.md — Padrão Visual Editorial & CMS AD Teotônio Vilela

Este documento define o sistema visual oficial do **Portal AD Teotônio Vilela** (área pública) e do **CMS `/admin`**. Todo componente Blade, classe Tailwind e interação deve seguir estritamente estas regras para manter aparência de portal jornalístico institucional real e painel SaaS profissional — **eliminando qualquer estética genérica de template gerado por IA**.

---

## 1. Princípios Anti-IA (Regras Obrigatórias)

### O que é PROIBIDO
- **Fundo cinza chapado com cards flutuantes e `rounded-3xl` no portal público:** O portal segue densidade jornalística sobre fundo **branco puro (`#FFFFFF`)**, com divisórias sutis de `1px` e raios contidos (`rounded-md` / `rounded-lg`).
- **Eyebrows artificiais em caixa alta** sem função real (ex.: *"CAMPO ECLESIÁSTICO"* acima de blocos genéricos).
- **Quadrados chapados improvisados como logo** ou emojis (`↗`, `🔥`, `📢`) dentro de botões, menus ou títulos de interface.
- **Gradientes chamativos, neon, glassmorphism excessivo ou sombras pesadas** (`shadow-2xl` em cards comuns).
- **Scrollbars nativas pesadas do Windows** na sidebar do `/admin` e `<select>` crus sem estilização consistente.
- **Tabelas vazias sem ação** (apenas uma frase solta no meio de um retângulo branco).

### O que é OBRIGATÓRIO
- **Hierarquia fotográfica e tipográfica:** No portal público, a foto jornalística e a manchete comandam a atenção — a interface recua.
- **Dourado cirúrgico:** O dourado do brasão (`#C5962C`) aparece apenas em detalhes de precisão (filete de `2px`, indicador ativo, borda de destaque sutil e marca `ADTV`). Nunca em fundos inteiros de cards ou botões primários.
- **Ícones SVG uniformes:** 100% dos ícones (portal e `/admin`) renderizados via componente `<x-ui.icon name="..." />` no padrão **Lucide** (`stroke-width="1.75"`).
- **Mobile-first real:** Toque confortável (`min-h-10`), menus em *drawer* limpos, zero overflow horizontal (`overflow-x-clip`) e hierarquia priorizando **Notícias + TV AD** na primeira dobra do celular.

---

## 2. Paleta de Cores & Tokens (`resources/css/app.css`)

Configurar em `@theme` no Tailwind CSS v4:

| Token | Hex | Uso Permitido |
|---|---|---|
| `--color-brand-950` | `#072A4A` | Rodapé institucional profundo |
| `--color-brand-900` | `#0B3B66` | Azul institucional principal (faixa PIX, badges de data, botões primários, títulos de destaque) |
| `--color-brand-800` | `#135087` | Hover de botões primários, sub-cabeçalhos institucionais |
| `--color-brand-600` | `#1E6BB8` | Links editoriais em hover, foco de inputs |
| `--color-brand-50` | `#EFF6FF` | Fundo sutil de item ativo no `/admin` e tags leves |
| `--color-gold-500` | `#C5962C` | **Detalhe cirúrgico:** filete fino de 2px, indicador ativo do Hero, acento no `<x-portal.brand-mark />` |
| `--color-gold-600` | `#A87D1E` | Hover pontual em elementos dourados |
| `--color-surface` | `#FFFFFF` | Fundo principal do portal público e cards de conteúdo no `/admin` |
| `--color-surface-subtle` | `#F7F8FA` | Fundo da barra secundária, blocos suaves e fundo geral do `/admin` (`#F8FAFC`) |
| `--color-border` | `#E2E8F0` | Divisórias editoriais e bordas de `1px` no `/admin` |
| `--color-ink-900` | `#0F172A` | Manchetes, títulos principais e texto primário |
| `--color-ink-600` | `#475569` | Resumos, subtítulos, metadados e labels |
| `--color-ink-400` | `#94A3B8` | Datas discretas, placeholders e créditos |

### Cores Semânticas (`/admin` — Badges de Status)
- **Publicado (`published`):** Fundo `#ECFDF5`, texto `#047857`, borda `#A7F3D0`
- **Aguardando Revisão (`pending_review`):** Fundo `#FFFBEB`, texto `#B45309`, borda `#FDE68A`
- **Rascunho (`draft`):** Fundo `#F1F5F9`, texto `#475569`, borda `#CBD5E1`
- **Devolvido (`rejected`):** Fundo `#FEF2F2`, texto `#B91C1C`, borda `#FECACA`
- **Arquivado (`archived`):** Fundo `#F8FAFC`, texto `#64748B`, borda `#E2E8F0`

---

## 3. Tipografia Editorial

Carregar via Google Fonts no `<head>` (`display=swap`) e mapear no `@theme` do Tailwind v4:

- **Display / Manchetes (`--font-display`):** `Plus Jakarta Sans` (pesos `600`, `700`, `800`).
  - Manchete Hero: `text-2xl sm:text-3xl lg:text-[2rem] font-bold leading-tight tracking-[-0.02em]`
  - Título de Seção (padrão AD Alagoas): `text-lg sm:text-xl font-extrabold uppercase tracking-[0.04em] text-ink-900` com filete inferior curto de `2px` em `brand-900` ou `gold-500`.
  - Título de Card de Notícia: `text-sm sm:text-[15px] font-bold leading-snug text-ink-900 group-hover:text-brand-800`
- **Interface & Corpo (`--font-sans`):** `Inter` (pesos `400`, `500`, `600`, `700`).
  - Menus, formulários, tabelas, filtros, metadados e corpo das notícias.
- **Leitura Longa (`--font-editorial`):** `Lora` (pesos `400`, `500`, `600`, itálico).
  - Aplicada em páginas de leitura de **Artigos**, **Palavra do Pastor** e citações (`blockquote`) dentro de `.prose-editorial`.

---

## 4. Marca Provisória `ADTV` (`<x-portal.brand-mark />`)

Enquanto a arte final do brasão não é enviada, **não usar** quadrado azul chapado. Implementar `<x-portal.brand-mark variant="header|footer|admin" />`:

- **Verifica automaticamente** se existe `public/images/logo.png`: se existir, renderiza o brasão real com `alt="AD Teotônio Vilela"`.
- **Fallback tipográfico institucional (enquanto `logo.png` não existe):**
  - Monograma limpo `ADTV` em `Plus Jakarta Sans` (`font-extrabold tracking-tight`) dentro de emblema sutil com borda fina (`1px`) e filete dourado `#C5962C` na base ou lateral.
  - Separador vertical fino de `1px` (`bg-gold-500/70`).
  - Texto em 2 linhas: linha superior `IGREJA EVANGÉLICA` (`text-[10px] uppercase tracking-[0.14em] text-ink-600`) + linha principal `ASSEMBLEIA DE DEUS` (`text-sm sm:text-base font-extrabold text-brand-900 leading-none`) + sublinha `Teotônio Vilela · AL` (`text-[11px] font-medium text-ink-600`).
- **Versão `footer`:** Adaptada para fundo `#072A4A` (texto branco + filete dourado `#C5962C`).
- **Versão `admin`:** Compacta (`h-8`), monograma `ADTV` + label `CMS` discreto em `text-xs font-semibold text-ink-600`.

---

## 5. Proporções de Mídia, Bordas e Espaçamento (Portal Público)

- **Container padrão:** `max-w-6xl mx-auto px-4 sm:px-6` (espelhando o ritmo enxuto e focado da AD Alagoas, sem esticar demais em monitores ultrawide).
- **Raios de borda:**
  - Imagens editoriais e Hero: `rounded-lg` (`8px`).
  - Cards internos, inputs e botões: `rounded-md` (`6px`).
  - Avatares de colunistas: `rounded-full ring-2 ring-white shadow-xs`.
- **Aspect Ratios fixos (evita CLS e cards desalinhados):**
  - Hero Slider: `aspect-[16/10] sm:aspect-[16/9] lg:aspect-[21/9]` (altura máxima `460px` no desktop).
  - Destaque Principal de Notícias (coluna vertical esquerda): `aspect-[4/5] lg:h-full lg:min-h-[380px]`.
  - Miniaturas das 4 Notícias Secundárias: `aspect-[16/10]`.
  - Card TV AD: `aspect-video` (`16:9`).
  - Card Palavra do Pastor / Campanha Lateral: `aspect-[16/10]`.
  - Cards de Missões: `aspect-[16/10]`.
- **Degradê de leitura sobre foto:** Usar apenas `bg-gradient-to-t from-slate-950/90 via-slate-950/45 to-transparent` nos terços inferiores — nunca escurecer a foto inteira.

---

## 6. Padrão Visual do Painel `/admin` (Claro / Minimalista — Linear & Tailwind UI)

- **Layout:**
  - **Sidebar fixa (desktop `w-64`) e drawer deslizante (mobile):** fundo `#F8FAFC`, borda direita `1px solid #E2E8F0`, zero fundo azul pesado.
  - **Scrollbar customizada:** classe `.admin-scroll` com largura `5px`, trilho transparente e thumb `rgba(148, 163, 184, 0.35)` aparecendo apenas no hover.
  - **Agrupamento limpo na sidebar:**
    - *Principal:* Dashboard, Fila de Revisão (com pill numérica âmbar quando `> 0`)
    - *Editorial:* Publicações, Categorias, Autores / Colunistas, Eventos (Agenda), TV AD / Vídeos
    - *Campo & Portal:* Congregações, Banners, Contas / PIX, Páginas Institucionais
    - *Sistema:* Mensagens (com contador de não lidas), Usuários, Configurações, Auditoria
  - **Rodapé da sidebar:** Link limpo com ícone `external-link` (*Ver Portal Público*) sem emoji + perfil resumido.
  - **Item ativo:** `bg-brand-50 text-brand-900 font-semibold` com indicador vertical de `2.5px` à esquerda em `bg-gold-500` ou `bg-brand-900`.
- **Topbar (`/admin`):** `h-14 bg-white/95 backdrop-blur border-b border-slate-200`, botão hambúrguer no mobile, título da seção + breadcrumb discreto à esquerda, badge de perfil + botão *Sair* discreto à direita.
- **Barra de Filtros e Ações:** Em linha única flexível (`flex-wrap items-center justify-between gap-3`) com inputs de altura padronizada (`h-9 text-sm`), ícone de lupa interno, `<select>` com seta SVG limpa e botão primário `+ Nova Publicação` em `bg-brand-900 hover:bg-brand-800 text-white h-9 px-3.5 rounded-md text-sm font-medium`.
- **Tabelas & Mobile:**
  - Cabeçalho `bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200`.
  - Linhas com `hover:bg-slate-50/70 transition-colors`, avatar/miniatura na primeira coluna quando aplicável e ações com ícones Lucide + tooltips claros.
  - No mobile (`< md`): wrapper horizontal suave ou apresentação compacta das colunas secundárias para não esmagar o texto.
  - **Estado vazio útil:** Ícone Lucide em círculo suave + título curto + frase explicativa + botão de ação direta.
- **Formulários de Edição/Criação:**
  - Grade de 2 colunas no desktop (`lg:grid-cols-12 gap-6`): coluna principal (`lg:col-span-8`) para título, resumo, editor rich-text e galeria; coluna lateral (`lg:col-span-4`) para status/publicação, imagem de capa com preview instantâneo (Alpine.js), categoria, congregação, autor e flags de destaque.