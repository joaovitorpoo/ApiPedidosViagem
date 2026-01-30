# Pedidos de Viagem

API para gestão de pedidos de viagem, com autenticação via Laravel Sanctum, roles de usuário (admin/usuário comum) e endpoints REST para CRUD de pedidos e alteração de status.

---

## Caminhos e decisões

- **Framework:** Laravel 12 com PHP 8.3;
- **Autenticação:** Sanctum (token Bearer); 
- **Testes:** PHPUnit 11
---

## Executar o serviço localmente com Docker

O projeto inclui `Dockerfile` e `docker-compose.yml` com três serviços: **app** (PHP-FPM), **nginx** e **mysql**.

### 1. Subir os containers

```bash
docker compose up -d --build
```

### 2. Entrar no container da aplicação e instalar dependências

```bash
docker compose exec app bash
```

Dentro do container:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
exit
```

### 3. Acesso

- **API:** [http://localhost:8080/api](http://localhost:8080/api)
- **MySQL:** `localhost:3306` (credenciais definidas no `docker-compose.yml` e no `.env`)

Para parar:

```bash
docker compose down
```

## Configuração do ambiente

### Variáveis de ambiente

Crie o arquivo `.env` a partir do exemplo:

```bash
cp .env.example .env
php artisan key:generate
```

Principais variáveis:

| Variável | Descrição | Exemplo (Docker) |
|----------|------------|-------------------|
| `APP_KEY` | Chave da aplicação | Gerada com `php artisan key:generate` |
| `APP_ENV` | Ambiente | `local` / `production` |
| `APP_DEBUG` | Modo debug | `true` em desenvolvimento |
| `DB_CONNECTION` | Driver do banco | `mysql` |
| `DB_HOST` | Host do MySQL | `mysql` (nome do serviço no Docker) |
| `DB_PORT` | Porta | `3306` |
| `DB_DATABASE` | Nome do banco | `laravel` |
| `DB_USERNAME` | Usuário | `laravel` |
| `DB_PASSWORD` | Senha | `secret` |

Esses valores devem bater com o serviço **mysql** do `docker-compose.yml`:

- Database: `laravel`
- User: `laravel`
- Password: `secret`

### Banco de dados

Com os containers em execução e `.env` configurado:

```bash
# Dentro do container
php artisan migrate
```

## Executar os testes

```bash
php artisan test
```

Os testes cobrem:

- **User:** cadastro, login, respostas da API.
- **PedidoViagem:** listagem (autenticado/admin), criação, exibição, atualização de status e regras de permissão (admin vs usuário comum).

---

## Documentação da API

**Base URL:** `/api` (ex.: `http://localhost:8080/api`)

**Autenticação:** Endpoints protegidos exigem o header `Authorization: Bearer {token}`. O token é retornado em **Cadastrar** e **Login**.

### Autenticação (públicos)

#### POST `/api/cadastrar`

Cadastra um novo usuário e retorna um token de acesso.

| Campo      | Tipo    | Obrigatório | Descrição                          |
|------------|---------|-------------|------------------------------------|
| `name`     | string  | sim         | Nome (máx. 255 caracteres)         |
| `email`    | string  | sim         | E-mail único                       |
| `password` | string  | sim         | Senha (mín. 8 caracteres)          |
| `admin`    | boolean | não         | Se é administrador (padrão: false) |

**Resposta 201:** `{ "status": 201, "message": "...", "data": { "usuario": "...", "token": "..." } }`  
**Resposta 422:** Erros de validação em `errors`.

---

#### POST `/api/login`

Autentica e retorna um token.

| Campo      | Tipo   | Obrigatório | Descrição |
|------------|--------|-------------|-----------|
| `email`    | string | sim         | E-mail    |
| `password` | string | sim         | Senha     |

**Resposta 201:** `{ "status": 201, "message": "...", "data": { "usuario": "...", "token": "..." } }`  
**Resposta 401:** `{ "status": 401, "message": "Usuário ou senha inválidos." }`  
**Resposta 422:** Erros de validação.

---

### Pedidos de viagem (exigem autenticação)

Todos os endpoints abaixo exigem `Authorization: Bearer {token}`.

---

#### GET `/api/pedidos-viagem`

Lista pedidos de viagem.

- **Usuário comum:** vê apenas os próprios pedidos.
- **Admin:** vê todos os pedidos.

**Query params (opcionais):**

| Parâmetro             | Tipo   | Descrição                                      |
|-----------------------|--------|------------------------------------------------|
| `status`              | string | Filtrar por status: `solicitado`, `aprovado`, `cancelado` |
| `destino`             | string | Busca parcial no destino                       |
| `data_ida_inicio`     | string | Data de ida a partir de (formato `d/m/Y`)      |
| `data_ida_fim`        | string | Data de ida até (formato `d/m/Y`)             |
| `data_criacao_inicio` | string | Data de criação a partir de (`d/m/Y`)          |
| `data_criacao_fim`    | string | Data de criação até (`d/m/Y`)                 |

**Resposta 200:** `{ "status": 200, "data": [ {...}, ... ], "total": N }`  
Cada item em `data`: `id`, `id_user`, `nome_solicitante`, `destino`, `data_ida`, `data_volta`, `status`, `created_at` (datas em `d/m/Y` ou `d/m/Y H:i`).

---

#### GET `/api/pedidos-viagem/{id}`

Retorna um pedido pelo ID.

- **Usuário comum:** só acessa pedidos próprios (caso contrário: 404).
- **Admin:** só acessa pedidos próprios (mesma regra).

**Resposta 200:** `{ "status": 200, "data": { "id", "nome_solicitante", "destino", "data_ida", "data_volta", "status", "created_at" } }`  
**Resposta 404:** `{ "status": 404, "message": "Pedido de viagem não encontrado." }`

---

#### POST `/api/pedidos-viagem`

Cria um novo pedido de viagem. O pedido fica vinculado ao usuário autenticado.

| Campo        | Tipo   | Obrigatório | Descrição                                              |
|--------------|--------|-------------|--------------------------------------------------------|
| `destino`    | string | sim         | Destino (máx. 255 caracteres)                          |
| `data_ida`   | string | sim         | Data de ida (formato `d/m/Y`)                          |
| `data_volta` | string | sim         | Data de volta (`d/m/Y`), deve ser ≥ data de ida        |
| `status`     | string | não         | `solicitado`, `aprovado` ou `cancelado` (padrão: `solicitado`) |

**Resposta 201:** `{ "status": 201, "message": "...", "data": { "id", "id_user", "nome_solicitante", "destino", "data_ida", "data_volta", "status", "created_at" } }`  
**Resposta 422:** Erros de validação (ex.: data de volta anterior à data de ida).

---

#### PATCH `/api/pedidos-viagem/{id}/status`

Atualiza o status de um pedido. **Apenas administradores.**

Status permitidos na alteração: `aprovado`, `cancelado`. Não é possível cancelar um pedido já aprovado.

| Campo   | Tipo   | Obrigatório | Descrição     |
|---------|--------|-------------|---------------|
| `status`| string | sim         | `aprovado` ou `cancelado` |

**Resposta 200:** `{ "status": 200, "message": "...", "data": { pedido atualizado } }`  
**Resposta 403:** `{ "status": 403, "message": "Apenas administradores podem alterar o status do pedido." }`  
**Resposta 404:** Pedido não encontrado.  
**Resposta 422:** Ex.: tentativa de cancelar pedido já aprovado ou status inválido.

Ao alterar o status, um e-mail é enviado ao solicitante (se configurado).

---

### Respostas de erro comuns

| Código | Significado                          |
|--------|--------------------------------------|
| 401    | Não autenticado ou token inválido    |
| 403    | Sem permissão (ex.: não admin)        |
| 404    | Recurso não encontrado               |
| 422    | Validação falhou (`errors` no body)  |
| 500    | Erro interno do servidor             |
