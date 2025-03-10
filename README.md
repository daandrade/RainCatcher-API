# Water Trap API

Oi! 👋 Esse projeto é uma API simples desenvolvida com Laravel para resolver um problema clássico de lógica: calcular a quantidade de água que ficaria acumulada entre silhuetas com diferentes alturas (tipo um gráfico de barras).

A ideia aqui foi desenvolver algo com uma estrutura limpa, clara e que demonstrasse boas práticas de código — mas sem complicar demais. Direto ao ponto, funcional e organizado.

## 💡 Como funciona?

Você envia um array com os valores das alturas e a API devolve quanto de "água" ficaria retido entre essas silhuetas. Simples assim.

### Exemplo de requisição:

POST /api/water-trap
{
"heights": [7, 10, 2, 5, 13, 3, 4, 1, 5, 9]
}

### Resposta:

{
"accumulatedWater": 36
}

## ▶ Como rodar o projeto

Você vai precisar do Docker instalado. Depois é só:
docker-compose up -d

docker exec -it watertrap_app composer install
docker exec -it watertrap_app php artisan key:generate

## 📚 Swagger

A API já está documentada com anotações OpenAPI (Swagger).
