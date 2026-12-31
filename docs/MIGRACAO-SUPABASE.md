# Guia de Migração de Notícias (Supabase → Laravel / MySQL)

Este documento descreve o procedimento oficial para exportar o acervo de notícias do portal anterior (Next.js + Supabase) e importá-lo de forma **100% idempotente** no novo portal Laravel + MySQL, preservando `slugs`, datas originais (`published_at`) e baixando todas as imagens localmente para `storage/app/public/posts/` em formato **WebP**.

> **Importante:** Usuários do Supabase **não** são importados. Todas as matérias históricas são atribuídas ao usuário `admin` do novo CMS.

---

## 1. Exportação no SQL Editor do Supabase

No painel do Supabase (**SQL Editor**), execute uma consulta adaptada aos nomes das colunas do seu schema antigo para gerar um array JSON. Exemplo:

```sql
SELECT json_agg(row_to_json(t)) AS noticias_json
FROM (
    SELECT
        n.id::text AS id,
        n.title,
        n.slug,
        n.excerpt,
        n.content,
        c.name AS category_name,
        n.cover_image AS cover_image,
        n.gallery AS gallery,
        n.published_at,
        n.created_at
    FROM public.news n
    LEFT JOIN public.categories c ON c.id = n.category_id
    WHERE n.published = true
    ORDER BY COALESCE(n.published_at, n.created_at) ASC
) t;
```

Salve o JSON resultante em:

```text
storage/app/imports/noticias.json
```

### Campos aceitos pelo importador

| Campo no JSON | Sinônimos aceitos | Obrigatório | Observação |
|---|---|:---:|---|
| `id` | — | Não | Gravado em `posts.external_source_id` para idempotência |
| `title` | `titulo` | Sim | Título da notícia |
| `slug` | — | Não | Preservado integralmente (se vazio, gerado a partir do título) |
| `excerpt` | `subtitle`, `resumo` | Não | Resumo exibido nos cards e SEO |
| `content` | `conteudo`, `body` | Não | Sanitizado via `HtmlSanitizerService` |
| `category_name` | `category`, `categoria` | Não | Cria a categoria automaticamente se não existir |
| `cover_image` | `cover_url`, `image_url`, `imagem_capa`, `image` | Não | Baixada e convertida para WebP em `storage/app/public/posts/covers/` |
| `gallery` | `images`, `galeria` | Não | Array de URLs (strings ou `{ "url": "..." }`), salvas em `post_images` |
| `published_at` | `created_at` | Não | Preserva data original de publicação |

---

## 2. Simulação (`--dry-run`)

Antes de gravar no banco, valide o JSON:

```bash
php artisan app:import-supabase-news storage/app/imports/noticias.json --dry-run
```

---

## 3. Execução da Importação

```bash
php artisan app:import-supabase-news storage/app/imports/noticias.json
```

- Rodar o comando novamente sobre o mesmo arquivo **não duplica** registros nem imagens (`external_source_id` e `slug` já existentes são ignorados).
- Após a importação, garanta que o link simbólico público esteja ativo:

```bash
php artisan storage:link
```
