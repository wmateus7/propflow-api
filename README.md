# PropFlow API

API REST desenvolvida em **CodeIgniter 4** como parte de um teste técnico para Desenvolvedor Full Stack.

O projeto implementa o gerenciamento de clientes e propostas comerciais, incluindo regras de transição de status, controle de concorrência otimista, idempotência, auditoria, filtros, paginação, ordenação, testes automatizados e documentação OpenAPI/Swagger.

## Tecnologias

- PHP 8.2
- CodeIgniter 4.7
- MySQL 8
- PHPUnit
- OpenAPI 3.0
- Swagger UI
- Docker
- Docker Compose

## Principais funcionalidades

### Clientes

- Cadastro de clientes
- Listagem de clientes
- Consulta por ID
- Validação dos dados de entrada

### Propostas

- Cadastro de propostas
- Consulta por ID
- Listagem com paginação
- Filtro por status
- Filtro por origem
- Ordenação configurável
- Atualização de propostas
- Transições de status
- Controle de versão
- Idempotência na criação
- Auditoria das alterações

## Regras de negócio

As propostas possuem os seguintes estados:

- `DRAFT`
- `SUBMITTED`
- `APPROVED`
- `REJECTED`
- `CANCELED`

As transições de estado são controladas pela aplicação para impedir alterações inválidas.

A versão da proposta é incrementada durante alterações relevantes e utilizada para controle de concorrência otimista.

## Idempotência

A criação de propostas utiliza o header:

`Idempotency-Key`

Quando uma requisição é repetida com a mesma chave e os mesmos dados, a API retorna a resposta previamente armazenada sem criar uma nova proposta.

Caso a mesma chave seja reutilizada com dados diferentes, a API retorna:

`409 Conflict`

## Concorrência otimista

As atualizações utilizam o campo `versao`.

Quando a versão enviada pelo cliente não corresponde à versão atual da proposta, a operação é rejeitada com:

`409 Conflict`

Isso evita que uma atualização sobrescreva alterações realizadas por outra requisição.

## Auditoria

As principais operações realizadas sobre propostas geram registros de auditoria contendo informações como:

- proposta
- ator
- evento
- payload
- data/hora

Isso permite consultar o histórico das alterações realizadas na proposta.

## Executando com Docker

### Pré-requisitos

- Docker
- Docker Compose

### Executar o projeto

```bash
docker compose up -d --build
docker compose ps
```

> Antes de executar as migrations, confirme com `docker compose ps` que o container `propflow_db` está com status `healthy`.

Em seguida:

```bash
docker compose exec app php spark migrate
docker compose exec app php spark db:seed DatabaseSeeder
```

### Acesso

- Swagger UI: `http://localhost:8080/docs/`

## Testes automatizados

O projeto possui testes automatizados utilizando PHPUnit para validar comportamentos importantes da API, incluindo regras de negócio, conflitos de versão e transições de estado.

Para executar os testes:

```bash
docker compose exec app vendor/bin/phpunit tests/PropostaApiTest.php
```

> O aviso `No code coverage driver available` não impede a execução dos testes.

## Documentação da API

A documentação da API foi desenvolvida utilizando OpenAPI 3.0 e Swagger UI.

Com o projeto em execução:

`http://localhost:8080/docs/`

A interface permite consultar e executar os endpoints diretamente pelo navegador.

## Decisões técnicas

- **Idempotência:** evita a criação duplicada de propostas em requisições repetidas.
- **Optimistic Locking:** utiliza o campo `versao` para evitar sobrescrita concorrente de dados.
- **Transações:** operações críticas são executadas de forma transacional para preservar a consistência dos dados.
- **Auditoria:** alterações relevantes de propostas são registradas para rastreabilidade.
- **Docker Compose:** fornece um ambiente reproduzível com aplicação e banco de dados isolados.