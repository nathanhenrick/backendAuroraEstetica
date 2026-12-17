# Deploy

Troque `SEU-DOMINIO.com.br` (site) e `api.SEU-DOMINIO.com.br` (API) pelos domínios reais.

O `deploy.sh` é o mesmo nos dois projetos: atualiza a **API primeiro** e depois o front. Ele espera o código em `/var/www/backendArteEstetica` e `/var/www/arteEstetica`, cada um clonado com `origin` e branch `main`.

## Primeira vez

1. Servidor: PHP 8.4 (com `gd` com WebP e `exif`), Composer, MySQL, Node, pm2, nginx e certificado HTTPS nos dois domínios.
2. Crie o `.env` da API no servidor a partir do `.env.example` e rode `php artisan key:generate`. Valores que mudam:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.SEU-DOMINIO.com.br
   LOG_LEVEL=warning
   CORS_ALLOWED_ORIGINS=https://SEU-DOMINIO.com.br
   SANCTUM_STATEFUL_DOMAINS=SEU-DOMINIO.com.br
   TRUSTED_PROXIES=IP_DO_SERVIDOR_DO_NUXT
   ```

   Preencha também `DB_*` (usuário próprio, não `root`) e `ADMIN_*`. Segredos ficam só no servidor.
3. Crie o `.env` do front no servidor (é lido no build):

   ```env
   NUXT_PUBLIC_API_BASE_URL=https://api.SEU-DOMINIO.com.br/api/v1
   NUXT_PUBLIC_SITE_URL=https://SEU-DOMINIO.com.br
   ```

4. Na API: `composer install --no-dev`, `php artisan migrate --force`, `php artisan db:seed --force` (cria o admin e o conteúdo inicial), `php artisan storage:link`. Depois apague o valor de `ADMIN_PASSWORD` do `.env`.
5. No front: `npm install`, `npm run build` e
   `HOST=127.0.0.1 PORT=3000 pm2 start .output/server/index.mjs --name arte-estetica-nuxt`, depois `pm2 save`. Se a porta 3000 já estiver em uso no servidor, escolha outra e use a mesma no nginx.

## TRUSTED_PROXIES

É o IP com que o Nuxt **chega na API**, não o do visitante. Na mesma VPS, chamando a API pelo domínio público, costuma ser o IP público da VPS (inclua o IPv6, separado por vírgula, se houver). Confira no access log do nginx da API ao tentar um login no painel. Com o IP errado, o limite de tentativas de login conta todos os visitantes como um só. Não use `*`.

## nginx e PHP

Nos **dois** `server` (site e API):

```nginx
client_max_body_size 20M;
```

No `location` que faz o proxy para o Nuxt:

```nginx
proxy_pass http://127.0.0.1:3000;
proxy_set_header Host $host;
proxy_set_header X-Forwarded-Host $host;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

O `root` da API é `/var/www/backendArteEstetica/public`. No `php.ini` do FPM: `upload_max_filesize = 10M` e `post_max_size = 20M` (o padrão de 2M recusa as fotos do painel, que aceitam até 8 MB).

## Cada deploy

```bash
bash /var/www/backendArteEstetica/deploy.sh
```

O script para antes de instalar ou migrar se `APP_DEBUG` não for `false`, se `TRUSTED_PROXIES` estiver vazio ou se sobrar `SEU-DOMINIO` nos `.env`. Ele roda `cache:clear`, porque o conteúdo público da API fica em cache.

## Depois de publicar

- Entrar em `https://SEU-DOMINIO.com.br/admin/empresa` e preencher **WhatsApp** (vem vazio) e conferir o **Instagram** (o seeder grava um). Preencher também telefone, endereço e horário.
- Enviar uma foto pelo painel e ver se aparece no site (testa upload, `storage:link` e CORS/URL da API).
