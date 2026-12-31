# Regras de Versionamento e Release (SemVer)

O **Portal e CMS AD Teotônio Vilela** adota estritamente o **Versionamento Semântico (`MAJOR.MINOR.PATCH`)** combinado ao padrão **Keep a Changelog**.

> **Visibilidade:** A versão do sistema, o modal de novidades e a Central de Ajuda são exibidos **exclusivamente** para usuários autenticados no `/admin`. Nenhuma view do portal público deve expor a versão da aplicação ou links para `/admin/ajuda`.

---

## 1. Quando incrementar cada número (`X.Y.Z`)

| Componente | Exemplo | Quando incrementar |
|---|---|---|
| **`MAJOR` (`X.0.0`)** | `1.0.0` → `2.0.0` | Mudanças estruturais incompatíveis, grande reformulação de arquitetura, migração de versão principal de framework com impacto operacional ou redesenho completo do fluxo do CMS. |
| **`MINOR` (`X.Y.0`)** | `1.0.0` → `1.1.0` | Novos módulos, novas funcionalidades no portal público ou no `/admin`, novos relatórios/comandos ou melhorias relevantes compatíveis com a base atual. |
| **`PATCH` (`X.Y.Z`)** | `1.0.0` → `1.0.1` | Correções de bugs, ajustes visuais pontuais, melhorias de segurança/performance ou correções de texto sem novas funcionalidades. |

---

## 2. Checklist Obrigatório a Cada Nova Release

Sempre que uma nova versão for concluída para entrega/deploy:

1. **Atualizar `config/releases.php` (linguagem 100% amigável ao usuário final):**
   - Alterar `'current'` para a nova versão (ex.: `'1.1.0'`).
   - Inserir o novo bloco no **topo** do array `'releases'` contendo `version`, `date` (`YYYY-MM-DD`), `title`, `summary` e as listas `added`, `changed` e `fixed`.
   - **REGRA DE LINGUAGEM:** Todo texto em `config/releases.php` é exibido diretamente no modal de novidades e na Central de Ajuda para secretários, editores e correspondentes da igreja — **escreva sempre em linguagem simples do dia a dia**, sem jargões técnicos (não usar termos como SemVer, Changelog, migration, RBAC, Policy, cache, RSS, slug, WebP, JSON, payload, draft, pending_review, rejected ou review_notes).
2. **Atualizar `CHANGELOG.md` na raiz (referência técnica para desenvolvedores):**
   - Adicionar a seção `## [X.Y.Z] - YYYY-MM-DD` no topo do arquivo seguindo Keep a Changelog + SemVer, mantendo a versão sincronizada com `config/releases.php`.
3. **Atualizar a Central de Ajuda (se houve mudança de fluxo):**
   - Caso a release introduza ou altere alguma tela/workflow, atualizar o guia correspondente em `resources/views/admin/help/index.blade.php`.
4. **Validar:**
   - Rodar `php artisan test`, `.\vendor\bin\pint --test` e `npm run build`.
5. **Efeito automático no `/admin`:**
   - Como `users.last_seen_version` armazena a última versão lida por cada usuário, ao atualizar `'current'` em `config/releases.php`, o modal *"Novidades da Versão"* será exibido automaticamente uma única vez no próximo acesso de cada administrador, editor e correspondente.
