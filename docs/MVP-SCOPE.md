# MVP-SCOPE — Portal Institucional e CMS AD Teotônio Vilela

## 1. Escopo Aprovado para Entrega Imediata (MVP v1.0)

### 1.1 Arquitetura & Infraestrutura
- Monólito **Laravel (última versão estável) + MySQL 8.0+**.
- Frontend público e Painel Admin **100% uniformes em Blade + Tailwind CSS + Alpine.js** (sem Livewire e sem Filament).
- Setup local nativo (sem Docker) e deploy nativo como **Site PHP no CloudPanel**.
- Cache automático das consultas da Home e menus com invalidação via Eloquent Observers.
- Otimização automática de imagens no upload (conversão para WebP e redimensionamento no disco local).

### 1.2 Portal Público (`adteotoniovilela.com.br`)
- Identidade visual e organização inspiradas no portal da **AD Alagoas**, adaptadas à realidade municipal de **Teotônio Vilela**:
  - Cabeçalho com logo, redes sociais, busca global (`/busca`) e menu completo (`AD Teotônio Vilela ▾`, `Congregações`, `Notícias ▾`, `TV AD`, `Missões`, `Eventos`, `Artigos`, `Contato`, `LGPD`).
  - **Home:** Hero Slider, Últimas Notícias (grade assimétrica 1+4), card TV AD + Banner lateral de campanha/aviso, faixa de Contas Bancárias + PIX com cópia em 1 clique, Próximos Eventos (badge DIA/MÊS) + Missões, faixa de Congregações e carrossel de Artigos (exibido apenas se houver publicação).
  - Páginas internas completas: Notícias (com galeria de fotos e lightbox), Congregações (diretório + página individual vinculando notícias e eventos), Missões, Artigos, Lições Bíblicas (opcional), Eventos, TV AD / Vídeos, Páginas Institucionais dinâmicas, Busca Global e Contato.
  - SEO completo: slugs amigáveis, OpenGraph para WhatsApp/redes sociais, `robots.txt` e `/sitemap.xml` dinâmico.

### 1.3 Painel Admin CMS (`/admin`)
- Autenticação segura e RBAC com 3 perfis via Policies:
  - **`admin`:** Controle total do portal, usuários, configurações, contas/PIX, horários da Sede, banners, páginas institucionais, congregações e auditoria.
  - **`editor`:** Gestão editorial completa (notícias, artigos, missões, lições, categorias, autores, eventos, vídeos) e aprovação/devolução da fila de correspondentes.
  - **`correspondente`:** Criação/edição de rascunhos próprios (notícias/artigos + galeria de fotos) e submissão para aprovação (`pending_review`), com visualização de motivo caso devolvido (`rejected`).
- **TV AD Híbrida:** Sincronização automática via Feed RSS do YouTube (Cron) + cadastro manual + escolha do destaque da Home.
- **Auditoria:** Trilha de ações críticas no `/admin`.

### 1.4 Migração de Conteúdo do Supabase
- Roteiro de exportação das notícias do Supabase (somente notícias/categorias, **sem usuários**).
- Comando Artisan idempotente `php artisan app:import-supabase-news` com download automático das imagens para o storage local e preservação integral dos `slugs` e datas originais.

---

## 2. Explicitamente Descartado / Postergado (Future Scope)

Os itens abaixo **NÃO** fazem parte do MVP v1.0 e não devem ser implementados nesta fase:

- **Cadastro público/aberto de correspondentes:** No MVP, contas de correspondentes são criadas exclusivamente pelo `admin` no painel (interessados podem solicitar acesso via página de Contato).
- **Área do Membro / Secretaria Eclesiástica:** Carteirinha digital, cadastro de membros, emissão de cartas de mudança, histórico de dízimos logado ou controle financeiro interno.
- **Interação social pública:** Comentários em notícias, curtidas autenticadas ou fórum.
- **Mensageria em massa:** Disparo de newsletters, integração ativa com WhatsApp/bot ou notificações Web Push.
- **Integrações pagas ou infra externa:** YouTube Data API v3 (com cota/credencial Google Cloud), armazenamento S3/Cloudflare R2, Docker obrigatório ou arquitetura desacoplada com Astro/Next.js.
- **Módulos estaduais sem aplicação local:** *Guia de Construção*, *Transparência Salarial* e *10 Anos de Vitória* (caso alguma página especial surja no futuro, será criada via módulo genérico de **Páginas Institucionais**).

---

## 3. Métricas de Sucesso Técnico e Funcional

### Sucesso Funcional
- Um `correspondente` consegue criar uma notícia com galeria de 5 fotos pelo celular e enviar para revisão em menos de 3 minutos; um `editor` revisa e publica em 1 clique.
- 100% das notícias exportadas do Supabase aparecem no novo portal com os mesmos `slugs` e todas as fotos carregando localmente (zero dependência de URLs do Supabase).
- A equipe da igreja consegue alterar banners, contas/PIX, horários de cultos da Sede, páginas institucionais e congregações sem editar código.
- Novos vídeos publicados no canal do YouTube aparecem automaticamente na página **TV AD** em até 1 hora via Cron.

### Sucesso Técnico
- **Zero erros** na suite de testes automatizados (`php artisan test`), cobrindo 100% das regras de permissão dos 3 perfis e do workflow de aprovação.
- **Zero queries N+1** na Home e nas páginas de listagem (validado em desenvolvimento).
- **Performance no CloudPanel:** Tempo de resposta do servidor (TTFB) inferior a 200ms na Home com cache aquecido e imagens servidas em WebP otimizado.
- **Uniformidade de Código:** 100% do projeto em Laravel + Blade + Tailwind CSS + Alpine.js, sem pacotes pesados concorrentes e com `npm run build` limpo.