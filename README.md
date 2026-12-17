# Clínica Arte Estética — API

API REST do site e do painel da clínica (`../arteEstetica`). Laravel 13, Sanctum, rotas em `/api/v1`.

## Instalar e rodar

Requisitos: PHP 8.4+ com GD (com WebP; `exif` para girar fotos de celular), Composer e MySQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
# crie o banco e preencha DB_*, ADMIN_EMAIL e ADMIN_PASSWORD no .env
php artisan migrate --seed
php artisan storage:link
php artisan serve          # http://localhost:8000
```

O seed cria o administrador (só se `ADMIN_EMAIL` e `ADMIN_PASSWORD` estiverem preenchidos), os dados da empresa, procedimentos, perguntas e textos do site.

## Variáveis de ambiente

Além das padrão do Laravel (`APP_*`, `DB_*` etc., em `.env.example`):

| Variável | Uso |
| --- | --- |
| `APP_URL` | Endereço da API; base das URLs das fotos |
| `ADMIN_NOME` | Nome do administrador criado pelo seed |
| `ADMIN_EMAIL` | E-mail de login desse administrador |
| `ADMIN_PASSWORD` | Senha dele (10 ou mais caracteres). Secreta |
| `CORS_ALLOWED_ORIGINS` | Origens liberadas, separadas por vírgula. Padrão: `http://localhost:3000` |
| `SANCTUM_STATEFUL_DOMAINS` | Configuração do Sanctum. O painel autentica por token Bearer |
| `TRUSTED_PROXIES` | IPs do servidor do site em produção, separados por vírgula, para o limite de requisições ver o IP do visitante |

## Endpoints

Prefixo `/api/v1`. Health check em `/up`.

Públicos (600 req/min por IP):

| Rota | Retorno |
| --- | --- |
| `GET /empresa` | Dados da clínica |
| `GET /textos` | Textos e fotos do site |
| `GET /servicos` | Procedimentos ativos |
| `GET /perguntas` | Perguntas ativas |
| `GET /galeria` | Categorias com fotos ativas |
| `GET /posts` | Posts ativos com data de publicação já chegada |
| `GET /posts/{slug}` | Um post publicado |

Todos, exceto `/posts/{slug}`, ficam em cache por até 300 s.

Autenticação:

| Rota | Uso |
| --- | --- |
| `POST /auth/login` | Corpo `email`, `senha`. Devolve `data.token`, válido por 12 h |
| `GET /auth/me` | Usuário do token |
| `POST /auth/logout` | Revoga o token atual |

Painel (`Authorization: Bearer <token>`, 240 req/min por usuário):

| Rota | Uso |
| --- | --- |
| `GET /admin/resumo` | Contagens do dashboard |
| `GET, PUT /admin/empresa` | Dados da clínica |
| `GET, PUT /admin/textos` | Textos do site |
| `/admin/servicos` | CRUD de procedimentos |
| `/admin/perguntas` | CRUD de perguntas |
| `/admin/categorias-galeria`, `/admin/fotos-galeria` | CRUD da galeria |
| `/admin/categorias-blog`, `/admin/posts` | CRUD do blog |
| `POST /admin/posts/imagens` | Envia imagem (campo `foto`) para o corpo de um post |
| `/admin/usuarios` | CRUD de administradores |

CRUD = `GET`, `POST` na coleção e `GET`, `PUT`/`PATCH`, `DELETE` em `/{id}`.

Uploads: JPG, PNG ou WebP, até 8 MB e 5000x5000. São salvos em WebP com no máximo 1600 px. Para enviar arquivo numa edição, use `POST` com `_method=PUT`.

Exemplo:

```bash
curl http://localhost:8000/api/v1/servicos

curl -X POST http://localhost:8000/api/v1/auth/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"<ADMIN_EMAIL>","senha":"<ADMIN_PASSWORD>"}'
```

## Testes

```bash
composer test
```

Rodam em SQLite em memória (`phpunit.xml`); não tocam no MySQL.

## O que se edita pelo painel

O painel fica no site, em `/admin`. O menu mostra: textos do site, procedimentos, perguntas, dados da empresa e usuários. Blog e galeria existem na API e têm telas, mas estão fora do menu.
