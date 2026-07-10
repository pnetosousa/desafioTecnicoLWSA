# Épico: Monitoramento e Análise do API Gateway
## Tarefa: Processador Incremental de Logs e Gerador de Relatórios (CSV)

### 📖 Contexto
Atualmente, nosso API Gateway gera logs detalhados de cada requisição em arquivos de texto (formato NDJSON). Precisamos de um serviço estruturado que processe esse arquivo de forma **incremental**, garantindo que a persistência no banco de dados mantenha o histórico de quando a informação foi processada. Isso permitirá que a equipe de Produto e Infraestrutura analise métricas de volume e latência com base tanto no momento da requisição original quanto no momento da ingestão dos dados.

### 👤 User Story
> **Como** Analista de Dados,
> **Quero que** o sistema processe arquivos de log do API Gateway de forma incremental e os armazene em um banco de dados incluindo um timestamp de processamento,
> **Para que** eu possa extrair relatórios em formato CSV com métricas precisas e auditáveis de uso e performance.

### ✅ Critérios de Aceite (Acceptance Criteria)

1. **Processamento Incremental e Persistência:**
   * O sistema deve ler o arquivo `logs.txt` (enviado junto no arquivo ZIP do teste, onde cada linha é um JSON) e processá-lo de forma incremental.
   * **Timestamp de Inclusão:** Cada registro salvo no banco de dados deve conter obrigatoriamente  os seguintes campos de data: `created_at` (timestamp da geração do log); `processed_at` (timestamp da inserção do log no banco de dados).
   * Se o sistema processar um log hoje, o banco deve refletir essa data de inclusão, independente de quando o log ocorreu originalmente.

2. **Geração de Relatórios (Exportação em CSV):**
   * O sistema deve gerar um relatório CSV contendo o **total de requisições agrupadas por consumidor** (`consumer_id`).
   * O sistema deve gerar um relatório CSV contendo o **total de requisições agrupadas por serviço** (`service.name`).
   * O sistema deve gerar um relatório CSV contendo o **tempo médio de latência** detalhado (`request`, `proxy` e `gateway`) **agrupado por serviço**.

### 🛠️ Especificações Técnicas e Regras de Negócio

* **Stack:** PHP/Laravel; Banco MySQL.
* **Mapeamento de Datas:**
   * `started_at`: Representa a data/hora em que a requisição ocorreu originalmente no Gateway (extraído do log).
   * **Data de Inclusão**: Representa o momento do processamento pelo seu sistema (gerado no momento do `insert`).
* **Mapeamento de Latências:**
   * `proxy`: Tempo de processamento no serviço final.
   * `gateway`: Tempo de execução dos plugins no API Gateway.
   * `request`: Tempo total da requisição (útil para identificar lentidão no cliente).

#### 💡 Exemplo de Payload Completo (Referência)

```json
{
    "request": {
        "method": "GET",
        "uri": "/get",
        "url": "[http://httpbin.org:8000/get](http://httpbin.org:8000/get)",
        "size": "75",
        "querystring": {},
        "headers": {
            "accept": "*/*",
            "host": "httpbin.org",
            "user-agent": "curl/7.37.1"
        }
    },
    "upstream_uri": "/",
    "response": {
        "status": 200,
        "size": "434",
        "headers": {
            "Content-Length": "197",
            "via": "gateway/0.3.0",
            "Connection": "close",
            "access-control-allow-credentials": "true",
            "Content-Type": "application/json",
            "server": "nginx",
            "access-control-allow-origin": "*"
        }
    },
    "authenticated_entity": {
        "consumer_id": "80f74eef-31b8-45d5-c525-ae532297ea8e"
    },
    "route": {
        "created_at": 1521555129,
        "hosts": null,
        "id": "75818c5f-202d-4b82-a553-6a46e7c9a19e",
        "methods": ["GET","POST","PUT","DELETE","PATCH","OPTIONS","HEAD"],
        "paths": ["/example-path"],
        "preserve_host": false,
        "protocols": ["http", "https"],
        "regex_priority": 0,
        "service": {
            "id": "0590139e-7481-466c-bcdf-929adcaaf804"
        },
        "strip_path": true,
        "updated_at": 1521555129
    },
    "service": {
        "connect_timeout": 60000,
        "created_at": 1521554518,
        "host": "example.com",
        "id": "0590139e-7481-466c-bcdf-929adcaaf804",
        "name": "myservice",
        "path": "/",
        "port": 80,
        "protocol": "http",
        "read_timeout": 60000,
        "retries": 5,
        "updated_at": 1521554518,
        "write_timeout": 60000
    },
    "latencies": {
        "proxy": 1430,
        "gateway": 9,
        "request": 1921
    },
    "client_ip": "127.0.0.1",
    "started_at": 1433209822425
}
```

### 🎯 Definition of Done (DoD)
* **Qualidade:** Código limpo, seguindo SOLID e Design Patterns.
* **Processamento:** Lógica de inserção garantindo o timestamp de inclusão correto.
* **Geração de relatórios:** Lógica de geração de relatórios.
* **Testes:** Cobertura de testes completa.
* **Infraestrutura:** Projeto "Dockerizado" (docker-compose).
* **Documentação:** `README.md` com instruções de execução via Docker.
* **Entrega:** Projeto funcional com o `commit` de todos os passos do desenvolvimento ([conventional commits](https://www.conventionalcommits.org/pt-br/v1.0.0/)) em um ***git público*** de sua preferência e disponibilize apenas o link para o repositório. _Não é necessário efetuar o commit do arquivo de logs, visto o tamanho dele. Você pode assumir que o caminho do arquivo será dado como entrada para seu programa._

### 💡 Dicas

Considere encontrar um balanço entre qualidade de código, performance e utilização de recursos (CPU, Memória).

O uso de IA é permitido desde que se tenha compreensão do código que está sendo entregue.

A criação de interface (frontend) não é obrigatória e não será avaliada.
