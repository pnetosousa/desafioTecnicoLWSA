# Processador Incremental de Logs e Gerador de Relatórios (CSV)

Serviço em Laravel que processa **incrementalmente** os logs NDJSON do API Gateway,
persiste cada requisição em MySQL com timestamp de geração (`created_at`) e de
ingestão (`processed_at`), e gera relatórios em CSV de volume e latência.

O enunciado completo do teste está em [TASK.md](TASK.md).

## Sumário

- [Arquitetura](#arquitetura)
- [Como rodar (Docker)](#como-rodar-docker)
- [Uso](#uso)
- [Testes](#testes)
- [Decisões de projeto](#decisões-de-projeto)

## Arquitetura

```
app/
├── Console/Commands/         # logs:process e reports:generate
├── Contracts/                # interfaces (DIP) do pipeline de ingestão e relatórios
├── DataTransferObjects/      # objetos imutáveis trocados entre as camadas
├── Exceptions/                
├── Http/Controllers/         # ReportsController (rota /reports)
├── Models/                   # GatewayLog, LogIngestionState
├── Repositories/             # implementações Eloquent dos contratos
└── Services/
    ├── LogProcessing/        # leitura em streaming, parsing, orquestração incremental
    └── Reporting/            # geração de CSV, um ReportGenerator por relatório
```

- **Leitura em streaming** (`StreamLogLineReader`): lê o arquivo linha a linha via
  `fopen`/`fgets`, nunca carregando o arquivo inteiro em memória — essencial para o
  `logs.txt` de ~118MB / 100k linhas do teste.
- **Processamento incremental**: a tabela `log_ingestion_states` guarda o offset de
  bytes/linhas já processados por arquivo. Rodar o comando de novo sobre o mesmo
  arquivo só processa o que foi adicionado desde a última execução (append-only). Se
  o arquivo for substituído por um menor, o processamento reinicia do zero.
- **Timestamps**: `created_at` é extraído de `started_at` do log (quando a requisição
  realmente aconteceu no Gateway); `processed_at` é definido no momento do `insert`
  (quando este sistema ingeriu o dado) — conforme os critérios de aceite.
- **Relatórios**: cada relatório é uma classe `ReportGenerator` registrada via tag no
  container (`AppServiceProvider`). Adicionar um novo relatório não exige alterar o
  `GatewayReportService` (Open/Closed).
- **Robustez de parsing**: o `logs.txt` real difere do exemplo do enunciado em dois
  pontos, tratados no parser: `authenticated_entity.consumer_id` pode vir como string
  ou como `{"uuid": "..."}`, e `started_at` pode vir em segundos ou em milissegundos.

## Como rodar (Docker)

Pré-requisitos: Docker e Docker Compose.

```bash
# 1. Build + sobe app (Laravel) e mysql
docker compose up -d --build
```

O `entrypoint.sh` do container aguarda o MySQL ficar disponível e roda as migrations
automaticamente. Quando os logs pararem de repetir "MySQL ainda não está pronto...",
a aplicação está no ar em **http://localhost:8000/reports**.

```bash
# 2. Processar o arquivo de logs (caminho é relativo à raiz do projeto,
#    montada em /var/www/html dentro do container)
docker compose exec app php artisan logs:process logs.txt/logs.txt

# 3. Gerar os relatórios CSV
docker compose exec app php artisan reports:generate
```

Abra **http://localhost:8000/reports** para ver o resumo (total de registros,
consumidores/serviços distintos, última ingestão) e baixar os CSVs gerados.

> O arquivo de logs não é versionado no repositório (é grande e foi fornecido à parte
> no teste). Coloque-o em `logs.txt/logs.txt` na raiz do projeto — esse caminho já é
> montado no container — ou passe qualquer outro caminho absoluto acessível dentro
> do container para `logs:process`.

Rodar o comando de processamento de novo sobre o mesmo arquivo é seguro e não
duplica registros (processamento incremental):

```bash
docker compose exec app php artisan logs:process logs.txt/logs.txt
# Nenhuma linha nova encontrada — arquivo já estava totalmente processado.
```

## Uso

| Comando | Descrição |
|---|---|
| `php artisan logs:process {path}` | Processa incrementalmente um arquivo de log NDJSON. |
| `php artisan reports:generate` | Gera/atualiza os 3 relatórios CSV em `storage/app/private/reports`. |

Relatórios gerados:

1. **`requests_by_consumer.csv`** — total de requisições por `consumer_id`.
2. **`requests_by_service.csv`** — total de requisições por `service.name`.
3. **`latency_avg_by_service.csv`** — latência média (`request`, `proxy`, `gateway`) por serviço.

## Testes

A suíte usa o **arquivo de log real e completo** (100.000 linhas) para validar a
ingestão ponta a ponta e o comportamento incremental — não uma amostra reduzida — além
de testes unitários para o parser, o leitor de arquivo e o writer de CSV.

Como o container de produção é construído com `composer install --no-dev`, os testes
não rodam dentro dele (não há PHPUnit lá por design). Para rodar a suíte:

```bash
composer install   # instala dependências, incluindo as de desenvolvimento
vendor/bin/phpunit
```

Por padrão os testes rodam em SQLite em memória (`phpunit.xml`), então não é preciso
subir o MySQL do Docker para testar. Os testes que dependem do `logs.txt` real são
puladas automaticamente (`markTestSkipped`) se o arquivo não existir em
`logs.txt/logs.txt`.

> **`vendor/bin/phpunit` em vez de `php artisan test`:** o comando `artisan test`
> (via `nunomaduro/collision`) roda o PHPUnit num **processo filho separado**. Se a
> extensão `pdo_sqlite` do seu PHP não estiver habilitada por padrão no `php.ini`
> (comum em instalações Windows, onde o `.dll` existe mas não vem ativado), `artisan
> test` falha com `could not find driver` mesmo passando `-d extension=pdo_sqlite`
> na linha de comando — a flag não é herdada pelo subprocesso. `vendor/bin/phpunit`
> roda no mesmo processo, então a flag funciona:
> `php -d extension=pdo_sqlite vendor/bin/phpunit`.

## Decisões de projeto

- **MySQL em produção, SQLite em memória nos testes**: mantém a suíte rápida e
  portátil. O único ponto onde isso importava (formatação de `AVG()` arredondado,
  que o MySQL retorna como `DECIMAL` de 2 casas e o SQLite como `FLOAT`) foi corrigido
  formatando a média em PHP (`number_format`) em vez de depender do driver de banco.
- **Sem frontend**: a página `/reports` é uma única view Blade com CSS inline, sem
  build step (Vite/Node) — apenas para visualizar o resultado localmente, conforme
  combinado (o enunciado não exige nem avalia interface).
- **Chunked insert**: os registros são inseridos em lotes de 1000 (configurável via
  `GATEWAY_LOGS_CHUNK_SIZE`), e o checkpoint de incrementalidade é salvo a cada lote —
  se o processo for interrompido no meio de um arquivo grande, a próxima execução
  retoma próximo de onde parou, não do zero.
