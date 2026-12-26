# Pix API Demo

API pequena em **Laravel** que simula cobranças Pix: cria a cobrança, recebe o aviso de pagamento e mostra o status.

O foco é um problema comum em integrações de pagamento: **o banco pode enviar o mesmo aviso mais de uma vez, e o pagamento só pode contar uma vez.**

**[Testar no navegador](https://maykel131.github.io/pix-checkout-demo/)**: a demonstração usa dados simulados com as mesmas regras desta API. A tela, em React, está no [pix-checkout-demo](https://github.com/maykel131/pix-checkout-demo) e também se conecta a esta API no seu computador.

> Projeto de demonstração. Não se conecta a nenhum banco e não movimenta dinheiro.

## Como rodar

Você só precisa do Docker:

```bash
docker compose up --build
```

A API fica em `http://localhost:8000`.

## Como testar

**1. Crie uma cobrança de R$ 25,90**

```bash
curl -X POST http://localhost:8000/api/charges \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"amount_cents": 2590, "description": "Pedido 42"}'
```

**2. Simule o banco avisando o pagamento três vezes** (use o `id` da resposta anterior)

```bash
docker compose exec app php artisan pix:pay ID_DA_COBRANCA --times=3
```

```
Aviso 1: HTTP 200 {"result":"confirmed"}
Aviso 2: HTTP 200 {"result":"already_processed"}
Aviso 3: HTTP 200 {"result":"already_processed"}
```

**3. Consulte a cobrança**

```bash
curl http://localhost:8000/api/charges/ID_DA_COBRANCA
```

## Rotas

| Método | Rota | O que faz |
|---|---|---|
| `POST` | `/api/charges` | Cria uma cobrança |
| `GET` | `/api/charges/{id}` | Consulta uma cobrança |
| `POST` | `/api/webhooks/pix` | Recebe o aviso de pagamento assinado |

## Decisões técnicas

- **Aviso repetido:** a cobrança só muda para paga se ainda estiver pendente, tudo em um único `UPDATE`. Mesmo com dois avisos simultâneos, só um é aplicado. O código está em [`ConfirmPayment`](app/Actions/ConfirmPayment.php).
- **Um pagamento, uma cobrança:** o identificador do pagamento (`end_to_end_id`) tem índice único no banco.
- **Aviso falso:** o webhook só aceita requisições com assinatura HMAC-SHA256 válida.
- **Valor em centavos:** números inteiros evitam erros de arredondamento.

## Respostas do webhook

| Situação | HTTP |
|---|---|
| Pagamento confirmado ou aviso repetido | `200` |
| Assinatura inválida | `401` |
| Cobrança não encontrada | `404` |
| Pagamento já usado, ou cobrança paga por outro pagamento | `409` |
| Dados inválidos ou valor diferente | `422` |

## Testes

```bash
docker compose exec app php artisan test
```

## O que faltaria para produção

- Autenticação nas rotas de cobrança.
- Integração com um banco ou provedor real, com BR Code válido.
- PostgreSQL ou MySQL no lugar do SQLite.
- Um servidor web de produção no lugar do servidor embutido do PHP.
- Vencimento de cobranças e devoluções.
