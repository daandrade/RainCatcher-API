# Water Trap API

Oi! 👋 Esse projeto é uma API simples desenvolvida com Laravel para resolver um problema clássico de lógica: calcular a quantidade de água que ficaria acumulada entre silhuetas com diferentes alturas (tipo um gráfico de barras).

A ideia aqui foi desenvolver algo com uma estrutura limpa, clara e que demonstrasse boas práticas de código — mas sem complicar demais. Direto ao ponto, funcional e organizado.

## 🚀 Tecnologias

- Laravel 10 (PHP 8.2)
- Docker e Docker Compose
- Swagger / OpenAPI para documentação da API
- PHPUnit para testes automatizados

## 💡 Como funciona?

Você envia um array com os valores das alturas e a API devolve quanto de "água" ficaria retido entre essas silhuetas. Simples assim.

### Exemplo de requisição:

```http
POST /api/water-trap
```

```json
{
  "heights": [7, 10, 2, 5, 13, 3, 4, 1, 5, 9]
}
```

### Resposta:

```json
{
  "accumulatedWater": 36
}
```

A resposta é o DTO `WaterTrapResultDTO` serializado em JSON — a chave é `accumulatedWater` (camelCase), definida pela propriedade `public readonly int $accumulatedWater` do DTO.

## 🏛️ Arquitetura

Mesmo sendo uma API pequena, a separação de responsabilidades segue o mesmo padrão que uso em sistemas maiores: o controller só conhece HTTP, o cálculo vive num service puro e o resultado atravessa a borda da aplicação num DTO imutável.

```mermaid
flowchart LR
    Client[Cliente HTTP] --> Route[POST /api/water-trap<br/>routes/api.php]
    Route --> Controller[WaterTrapController<br/>Valida e responde]
    Controller --> Service[WaterTrapService<br/>Algoritmo de dois passes]
    Controller --> Job[ProcessWaterTrapJob<br/>Reprocessa e registra em log]
    Service --> DTO[WaterTrapResultDTO<br/>readonly int accumulatedWater]
    DTO --> JSON[Resposta JSON<br/>accumulatedWater]
    Job --> Log[Log da aplicação]
```

### Fluxo de uma requisição

1. A rota `POST /api/water-trap` (`routes/api.php`) aponta para `WaterTrapController::calculate`.
2. O controller valida a entrada com `$request->validate()`: `heights` é obrigatório, deve ser um array com ao menos 1 item e cada altura deve ser um inteiro maior ou igual a zero (`heights.* => required|integer|min:0`).
3. O controller delega o cálculo a `WaterTrapService::calculate()` (injetado pelo construtor) e devolve o resultado num `WaterTrapResultDTO`.
4. Em paralelo, o controller despacha `ProcessWaterTrapJob` com as mesmas alturas: o job recalcula o volume e registra o resultado no log (`Water trapped: ...`), sem bloquear a resposta HTTP.

### O algoritmo

`WaterTrapService::calculate()` resolve o problema clássico em dois passes sobre o array:

1. **Primeiro passe** (da esquerda para a direita): para cada posição, guarda a maior altura vista até ali (`leftMax`).
2. **Segundo passe** (da direita para a esquerda): guarda a maior altura vista a partir da direita (`rightMax`).
3. Para cada posição, a água retida é `min(leftMax[i], rightMax[i]) - heights[i]` — a água só fica retida até a altura do menor dos dois "muros" laterais.

Complexidade: **O(n) de tempo** e **O(n) de espaço** (os dois arrays de máximos). Entrada vazia é rejeitada com `InvalidWaterTrapInputException`, antes de qualquer cálculo.

Trecho real de `app/Services/WaterTrapService.php`:

```php
public function calculate(array $heights): int
{
    if (empty($heights)) {
        throw new InvalidWaterTrapInputException('Heights array cannot be empty.');
    }

    $leftMax = [];
    $rightMax = [];
    $accumulatedWater = 0;
    $n = count($heights);

    $maxLeft = 0;
    for ($i = 0; $i < $n; $i++) {
        $maxLeft = max($maxLeft, $heights[$i]);
        $leftMax[$i] = $maxLeft;
    }

    $maxRight = 0;
    for ($i = $n - 1; $i >= 0; $i--) {
        $maxRight = max($maxRight, $heights[$i]);
        $rightMax[$i] = $maxRight;
    }

    for ($i = 0; $i < $n; $i++) {
        $accumulatedWater += min($leftMax[$i], $rightMax[$i]) - $heights[$i];
    }

    return $accumulatedWater;
}
```

### Responsabilidade de cada camada

| Camada | Arquivo | Responsabilidade |
| --- | --- | --- |
| **Rota** | `routes/api.php` | Expõe `POST /water-trap` e aponta para o controller |
| **Controller** | `app/Http/Controllers/WaterTrapController.php` | Valida a entrada, orquestra service + job e devolve o JSON; não contém o algoritmo |
| **Service** | `app/Services/WaterTrapService.php` | O algoritmo puro, sem dependência de HTTP, banco ou framework |
| **DTO** | `app/DTOs/WaterTrapResultDTO.php` | Transporta o resultado de forma imutável (`readonly`) e define o formato da resposta |
| **Job** | `app/Jobs/ProcessWaterTrapJob.php` | Reprocessa o cálculo em segundo plano e registra o resultado no log |
| **Exceção** | `app/Exceptions/InvalidWaterTrapInputException.php` | Sinaliza entrada inválida (array vazio) com um tipo próprio, em vez de erro genérico |

### Decisões de design

| Decisão | Por quê | Prós | Contras / limites |
| --- | --- | --- | --- |
| **Algoritmo no Service, não no Controller** | O cálculo é regra de negócio pura e deve ser testável sem HTTP | `WaterTrapService` pode ser testado diretamente em testes unitários, reutilizado por outros controllers/jobs e trocado sem tocar na camada HTTP | Para uma API de um endpoint só, é uma camada a mais — o ganho aparece quando o cálculo é reutilizado (como faz o job) |
| **DTO imutável (`readonly`) para a resposta** | O formato da resposta é um contrato da API | A resposta tem um único lugar de definição; `readonly` impede alteração acidental do valor depois de calculado | Um DTO para um único campo pode parecer excesso; aqui ele documenta o contrato e facilita evoluir a resposta |
| **Validação no Controller (`$request->validate`)** | A entrada inválida deve ser barrada na borda da API, antes do cálculo | Erros de validação retornam 422 automaticamente pelo Laravel, com mensagens por campo | Validação espalhada em vários controllers ficaria repetida — com mais endpoints, valeria migrar para Form Requests |
| **Exceção de domínio para entrada vazia** | `[]` não é um cálculo válido, é um erro de entrada | O tipo `InvalidWaterTrapInputException` deixa claro o que aconteceu e protege quem chama o service diretamente (como os testes) | Na prática, o array vazio já é barrado pela validação do controller (`min:1`) antes de chegar ao service |
| **Job despachado pelo Controller** | O reprocessamento e o log não devem atrasar a resposta | A resposta volta rápido e o trabalho secundário acontece em segundo plano (com `php artisan queue:work`) | O job recalcula o mesmo valor já calculado na requisição — num cenário real, o ideal seria persistir o resultado ou enfileirar apenas o que é assíncrono de fato |
| **Documentação OpenAPI junto ao código** | As anotações `@OA\...` vivem no próprio controller, ao lado do endpoint que documentam | Documentação e código andam juntos: mudou o endpoint, muda a anotação; o Swagger UI é gerado com `php artisan l5-swagger:generate` | A anotação de resposta descreve a propriedade como `accumulated_water`, enquanto o DTO serializa `accumulatedWater` — vale alinhar os dois nomes |

## ▶ Como rodar o projeto

Você vai precisar do Docker instalado. Depois é só:

```bash
git clone https://github.com/daandrade/RainCatcher-API.git
cd RainCatcher-API
docker-compose up -d
docker exec -it watertrap_app composer install
docker exec -it watertrap_app php artisan key:generate
```

Para processar os jobs em segundo plano:

```bash
docker exec -it watertrap_app php artisan queue:work
```

## 🧪 Testes

Os testes são unitários e miram diretamente no service, sem subir HTTP:

| Teste | O que verifica |
| --- | --- |
| `test_calculate_accumulated_water` | Para `[7, 10, 2, 5, 13, 3, 4, 1, 5, 9]`, o cálculo retorna `36` |
| `test_empty_input_throws_exception` | `calculate([])` lança `InvalidWaterTrapInputException` |

```bash
docker exec -it watertrap_app php artisan test
```

## 📁 Estrutura do Projeto

```text
app/
├── DTOs/
│   └── WaterTrapResultDTO.php               # Resultado imutável do cálculo
├── Exceptions/
│   └── InvalidWaterTrapInputException.php    # Erro de entrada inválida
├── Http/Controllers/
│   └── WaterTrapController.php              # Endpoint POST /api/water-trap
├── Jobs/
│   └── ProcessWaterTrapJob.php               # Reprocessa o cálculo e registra em log
└── Services/
    └── WaterTrapService.php                 # Algoritmo de dois passes (O(n))
routes/
└── api.php                                  # Rota POST /water-trap
tests/
└── Unit/
    └── WaterTrapServiceTest.php             # Testes unitários do service
```

O restante é a estrutura padrão do Laravel 10 (`bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `storage/`), com `Dockerfile` e `docker-compose.yml` para rodar a API em container.

## 📚 Swagger

A API já está documentada com anotações OpenAPI (Swagger) no controller. Para gerar a documentação:

```bash
docker exec -it watertrap_app php artisan l5-swagger:generate
```

E acesse a documentação interativa em:

[http://localhost/api/documentation](http://localhost/api/documentation)
