# Guia de Deploy em Produção — CloudPanel (Site PHP)

Este guia descreve o passo a passo completo para publicar e atualizar o **Portal Institucional e CMS AD Teotônio Vilela** (`https://adteotoniovilela.com.br`) no **CloudPanel** (Nginx + PHP-FPM 8.2 + MySQL + Cron nativo), sem necessidade de Docker.

### Dados do Ambiente no CloudPanel

| Item | Valor configurado |
|---|---|
| Domínio | `adteotoniovilela.com.br` (SSL Let's Encrypt ativo em `https://adteotoniovilela.com.br`) |
| Usuário SSH / Site | `adtv` |
| Pasta raiz do projeto | `/home/adtv/htdocs/adteotoniovilela.com.br` |
| Document Root (Diretório raiz) | `adteotoniovilela.com.br/public` (`/home/adtv/htdocs/adteotoniovilela.com.br/public`) |
| PHP | `8.2` |
| Banco de Dados MySQL | Banco `adtv` · Usuário `adtv` · Host `127.0.0.1` · Porta `3306` |
| Repositório Git (público) | `https://github.com/rayhenrique/adtv.git` |

---

## 1. Pré-requisitos conferidos no CloudPanel

Antes de rodar os comandos de instalação, confira no painel do CloudPanel (**Sites > adteotoniovilela.com.br**):

1. **Aba Definições > Configurações do PHP:**
   - **Versão do PHP:** `8.2`
   - **Diretório raiz (Document Root):** `adteotoniovilela.com.br/public`
   - Em **Configurações adicionais do PHP**, inclua o fuso horário de Alagoas:
     ```ini
     date.timezone=America/Maceio;
     ```
2. **Aba SSL/TLS:**
   - Certificado **Let's Encrypt** emitido e ativo em `https://adteotoniovilela.com.br`.
3. **Aba Bancos de dados:**
   - Banco MySQL `adtv` e usuário `adtv` já criados (tenha em mãos a senha do banco definida na criação).
4. **Aba Varnish Cache:**
   - Mantenha o **Varnish desativado** para evitar conflito com sessões, cookies CSRF e login do `/admin`.

---

## 2. Instalação inicial passo a passo (do zero)

### 2.1. Conectar via SSH como usuário `adtv`

Abra o terminal (PowerShell / Windows Terminal) e acesse a VPS com o usuário do site:

```bash
ssh adtv@72.60.142.2
```

Entre na pasta raiz do site:

```bash
cd /home/adtv/htdocs/adteotoniovilela.com.br
```

### 2.2. Aviso crítico: limpar a pasta padrão criada pelo CloudPanel

O CloudPanel cria automaticamente uma pasta `public/` (e arquivos padrão) dentro do diretório do site. Se ela não for removida antes do clone, o `git clone` falhará dizendo que o diretório não está vazio.

Execute exatamente:

```bash
rm -rf /home/adtv/htdocs/adteotoniovilela.com.br/* /home/adtv/htdocs/adteotoniovilela.com.br/.[!.]*
```

### 2.3. Clonar o repositório público

```bash
git clone https://github.com/rayhenrique/adtv.git .
```

### 2.4. Instalar dependências PHP e compilar os assets (CSS/JS)

1. **Dependências PHP (produção):**
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

2. **Assets frontend (Tailwind CSS v4 + Alpine.js + Vite):**
   Primeiro valide se o Node/npm está disponível para o usuário `adtv`:
   ```bash
   node -v && npm -v
   ```
   Se ambos responderem com a versão, execute:
   ```bash
   npm ci && npm run build
   ```
   > **E se `node` ou `npm` não estiverem no `PATH` do usuário `adtv`?**
   > - Verifique se o NVM está instalado (`export PATH="$HOME/.nvm/versions/node/$(ls $HOME/.nvm/versions/node | tail -n 1)/bin:$PATH"` ou `which node` via `root`).
   > - Como alternativa emergencial, você pode rodar `npm run build` no seu computador local, compactar a pasta `public/build/` em `build.zip`, enviar pela aba **Arquivos** do CloudPanel para `public/` e extrair lá (mantendo `public/build/manifest.json` e `public/build/assets/*`).

---

## 3. Como criar e preencher o `.env` pela parte visual do CloudPanel (sem usar nano/vim)

Você não precisa usar editores de terminal como `nano` ou `vim`. Faça tudo pelo gerenciador visual do CloudPanel:

1. No painel do CloudPanel, acesse **Sites > `adteotoniovilela.com.br`**.
2. Clique na aba **Arquivos** (File Manager).
3. Navegue até a pasta **`htdocs`** e depois entre na pasta **`adteotoniovilela.com.br`**.
4. Clique no botão azul **`Adicionar novo`** e escolha **`Novo arquivo`**.
5. Nomeie o arquivo exatamente como **`.env`** (com o ponto na frente) e confirme.
6. Clique sobre o arquivo **`.env`** recém-criado para abri-lo no editor visual do CloudPanel, cole o modelo abaixo, substitua `COLOQUE_A_SENHA_DO_BANCO_AQUI` pela senha real do banco `adtv` e clique em **Salvar**:

```dotenv
APP_NAME="AD Teotônio Vilela"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://adteotoniovilela.com.br

APP_TIMEZONE=America/Maceio
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=adtv
DB_USERNAME=adtv
DB_PASSWORD=COLOQUE_A_SENHA_DO_BANCO_AQUI
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="contato@adteotoniovilela.com.br"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"
```

7. Após salvar o `.env` visualmente, volte ao terminal SSH na pasta `/home/adtv/htdocs/adteotoniovilela.com.br` e gere a chave de criptografia da aplicação automaticamente:

```bash
php artisan key:generate --force
```

Esse comando preenche o campo `APP_KEY=` dentro do seu `.env` automaticamente.

---

## 4. Banco de dados e migração das 347 imagens WebP + conteúdo real

Escolha uma das duas opções abaixo conforme o objetivo do primeiro deploy:

### Opção A (Recomendada) — Subir o portal já 100% populado do local para a VPS

Ideal para manter todas as notícias importadas, congregações, páginas institucionais, configurações e as **347 imagens WebP** já prontas.

1. **Gerar o dump SQL no computador local (Windows / WampServer):**
   - Pelo **phpMyAdmin local** (`http://localhost/phpmyadmin`): selecione o banco `adtv`, clique em **Exportar > Rápido > SQL > Executar** e salve como `adtv-backup.sql`.
   - Ou via terminal do MySQL do WampServer:
     ```powershell
     mysqldump -u root --default-character-set=utf8mb4 adtv > adtv-backup.sql
     ```
2. **Importar o banco na VPS (CloudPanel):**
   - **Visualmente:** no CloudPanel, acesse **Sites > `adteotoniovilela.com.br` > aba Bancos de dados > botão phpMyAdmin**, selecione o banco `adtv`, clique em **Importar**, selecione `adtv-backup.sql` e clique em **Executar**.
   - **Ou via SSH** (se enviou `adtv-backup.sql` para `/home/adtv/tmp/`):
     ```bash
     mysql -u adtv -p adtv < /home/adtv/tmp/adtv-backup.sql
     rm -f /home/adtv/tmp/adtv-backup.sql
     ```
3. **Enviar as 347 imagens WebP (`storage/app/public/`):**
   - No seu Windows, abra a pasta local `storage\app\public\`, selecione todas as subpastas de mídia (`posts`, `banners`, `congregations`, `authors`, etc.) e compacte em um arquivo `public-media.zip` (atenção: compacte o **conteúdo** de `storage/app/public/`, não a pasta `storage` inteira).
   - No CloudPanel, abra **Sites > `adteotoniovilela.com.br` > aba Arquivos**, navegue até `htdocs/adteotoniovilela.com.br/storage/app/public/`.
   - Clique em **Carregar** (Upload) e envie `public-media.zip`.
   - Clique com o botão direito (ou menu de ações) sobre `public-media.zip` e selecione **Extrair**.
   - Depois de confirmar que as pastas (`posts/`, `banners/`, etc.) estão dentro de `storage/app/public/`, **apague** o arquivo `public-media.zip`.

### Opção B — Instalação limpa (sem dump do local)

Caso deseje iniciar o banco vazio apenas com os dados base institucionais (usuário admin inicial, páginas institucionais, categorias e configurações):

```bash
php artisan migrate --force
php artisan db:seed --force
```

> **Atenção:** nunca execute `DemoContentSeeder` em produção.

### Finalização obrigatória (para Opção A e Opção B)

Execute na raiz `/home/adtv/htdocs/adteotoniovilela.com.br`:

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
php artisan optimize
```

Acesse `https://adteotoniovilela.com.br` e `https://adteotoniovilela.com.br/admin` para confirmar que o portal, as imagens e o login estão operando normalmente.

---

## 5. Cron Job pela parte visual do CloudPanel (TV AD automática)

Para que o Laravel sincronize os vídeos da **TV AD** automaticamente de hora em hora:

1. No CloudPanel, acesse **Sites > `adteotoniovilela.com.br` > aba Cron Jobs**.
2. Clique em **Adicionar Cron Job**.
3. Configure:
   - **Minuto / Hora / Dia / Mês / Dia da semana:** `* * * * *` (a cada minuto — ou selecione *Every Minute* na interface).
   - **Usuário:** `adtv`
   - **Comando:**
     ```bash
     /usr/bin/php8.2 /home/adtv/htdocs/adteotoniovilela.com.br/artisan schedule:run >> /dev/null 2>&1
     ```
4. Clique em **Adicionar** para salvar.

### Lembretes importantes de segurança pós-deploy

- **Chave da YouTube Data API v3:** se você configurou a chave opcional em `/admin/settings`, acesse o **Google Cloud Console > APIs e serviços > Credenciais**, edite a chave e restrinja o uso por **Endereço IP** para **`72.60.142.2`** e restrinja a API exclusivamente para **YouTube Data API v3**.
- **Senha do Administrador:** acesse `https://adteotoniovilela.com.br/admin/perfil` logo após o primeiro login e altere a senha padrão para uma senha forte e exclusiva.

---

## 6. Como atualizar o site em produção quando houver novas versões (`git pull`)

### 6.1. No computador local (antes de atualizar a VPS)

Após concluir as alterações, atualizar `config/releases.php` + `CHANGELOG.md` e validar os testes (`php artisan test`):

```powershell
git add .
git commit -m "feat: descricao da nova versao"
git tag v1.1.0
git push origin main --tags
```

### 6.2. Na VPS via SSH (como usuário `adtv`)

Conecte-se via `ssh adtv@72.60.142.2` e execute o bloco abaixo:

```bash
# (Opcional recomendado) Backup rápido do banco antes de atualizar
mysqldump -u adtv -p adtv > ~/backup-adtv-$(date +%F-%H%M).sql

cd /home/adtv/htdocs/adteotoniovilela.com.br
php artisan down --retry=60
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan up
```

*(Dica: `npm ci && npm run build` só precisa ser rodado quando houver alterações em views Blade, CSS ou JS.)*

### 6.3. Solução rápida de problemas comuns no `git pull`

- **`Your local changes to the following files would be overwritten by merge`:**
  1. Confira primeiro o que foi alterado no servidor sem apagar nada:
     ```bash
     git status
     git diff
     ```
  2. Se forem apenas alterações acidentais em arquivos versionados do código (nunca afeta `.env` nem `storage/app/public/`, pois ambos estão no `.gitignore`), restaure os arquivos rastreados com segurança e tente novamente:
     ```bash
     git checkout -- .
     git pull origin main
     ```
- **Alterações visuais não apareceram após o deploy:**
  - Confirme se `npm run build` rodou sem erros e execute `php artisan view:clear && php artisan optimize`.
- **Site preso em modo de manutenção (503):**
  - Execute `php artisan up` dentro de `/home/adtv/htdocs/adteotoniovilela.com.br`.
