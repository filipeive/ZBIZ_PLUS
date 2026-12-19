# Pagamentos de vendas e razão financeiro (Workstream C3/C5)

Ramo `feature/security-data-integrity`. Estado: implementado e testado localmente; não publicado.
Nenhuma regra fiscal foi alterada (IVA, numeração de facturas, tipos de factura).

## C3 — Pagamentos

### Regra

O total é sempre calculado no servidor. O valor pago é declarado pelo operador e validado contra esse total (`App\Services\Sales\SalePaymentService`, aritmética decimal):

| Meio | Regra | Antes |
|---|---|---|
| A pronto (numerário, cartão, M-Pesa, e-Mola, transferência, misto) | Valor pago ≥ total; troco = diferença | Valor inferior era elevado em silêncio até ao total |
| Crédito (fiado) | Entrada entre 0 e o total | Entrada acima do total era limitada em silêncio |
| Qualquer | Nunca negativo | — |

Pagamento insuficiente → HTTP 422 (`amount_paid`) e nada é gravado: venda, stock, dívida e razão.

Valor pago omitido (venda manual e API v1): pagamento exacto (a pronto) ou sem entrada (crédito). No POS o campo é obrigatório.

### O cliente não declara uma venda paga

- API v1 `PATCH /sales/{id}/payment-status` e `PUT /sales/{id}`: o meio de pagamento tem de ser um dos aceites; **não é possível passar de/para crédito** (a dívida e o razão ficariam inconsistentes). Entre meios a pronto, o recebimento é relançado na conta certa.
- Edição web da venda: a mesma regra de crédito. A validação passa a aceitar M-Pesa e e-Mola, que o formulário já oferecia (antes dava erro de validação).
- Desconto pós-venda (web e API) em vendas a crédito: recusado, porque alteraria o total sem acertar a dívida.

### M-Pesa e e-Mola

A integração com o gateway (`MpesaDriver`, webhook) serve apenas as **subscrições** e não foi alterada. Nas vendas, "M-Pesa" e "e-Mola" são o meio declarado pelo operador autenticado; não existe confirmação do operador de pagamento para vendas. O recebimento é lançado na conta `carteira-movel` do tenant.

### Idempotência

- POS online e offline: chave `offline_id` por venda (índice único `(tenant_id, offline_id)`); uma segunda submissão devolve a venda original, sem novo recebimento.
- Pagamentos de dívidas: lock da dívida e limite ao saldo em aberto; uma segunda submissão sobre uma dívida liquidada é recusada. Não há chave de idempotência por pagamento parcial (ver limitações).

### API v1 — consistência financeira

- Vendas a pronto passam a gerar o recebimento no razão (antes não geravam nenhum lançamento).
- Vendas a crédito passam a gerar a dívida (e a entrada, se houver), como no POS.
- Desconto e remoção de desconto passam a relançar o recebimento com o novo total e ficam auditados.
- Eliminar uma venda estorna o recebimento (antes ficava órfão).

## C5 — `finances:sync-missing-sales`

### Problema encontrado

O comando procurava vendas de todos os tenants e lançava cada uma em `FinancialAccount::where('slug', …)->first()`, sem tenant nem filial, com `tenant_id` da transacção vindo do contexto (nulo na consola). Num teste com o código antigo, a venda do tenant A foi lançada na conta #1 "Caixa Principal" **sem tenant**, criada pela migração `2026_04_15_120000_add_financial_account_id_to_expenses_table` quando a tabela de contas estava vazia, e a transacção ficou com `tenant_id` nulo. Essa conta é partilhada por todas as empresas.

### Correcção

- `FinancialAccountResolver`: regra única para recebimentos (usada pelo POS, venda manual, API, dívidas e pelo comando):
  1. conta activa do tenant com o slug do meio de pagamento, na filial da venda;
  2. a mesma ao nível do tenant (sem filial);
  3. recurso: qualquer conta activa do tenant na filial da venda ou ao nível do tenant (comportamento anterior, agora em log).
  Nunca usa contas de outro tenant nem de outra filial, e nunca cria contas.
- Sem conta aplicável: não há lançamento, fica um erro em log (`tenant_id`, `branch_id`, `sale_id`, meio) e o comando termina com código de erro.
- Os lançamentos levam explicitamente o tenant e a filial da venda.
- Guarda no razão (`createTransaction`/`recordTransaction`): recusa lançar numa conta de outro tenant.
- `SaleLedgerBackfillService`: cada venda numa transacção própria, com lock da venda e nova verificação; repetir o comando não duplica. Uma falha numa venda não afecta as outras; as vendas em falta são lançadas numa execução posterior.
- Nova opção `--tenant=ID`; `--dry-run` mostra a conta de destino de cada venda.

### Execução

O comando **não foi executado** fora da base de dados de teste descartável. Antes de o executar em produção:

1. Correr as verificações só de leitura abaixo.
2. Correr com `--dry-run` (por tenant) e confirmar a coluna "Conta de destino".
3. Corrigir manualmente, com aprovação, os lançamentos antigos encontrados.

### Verificações de dados (só leitura)

```sql
-- Contas sem tenant (criadas pela migração de 2026-04-15 em instalações vazias)
SELECT id, name, slug, current_balance FROM financial_accounts WHERE tenant_id IS NULL;

-- Lançamentos sem tenant
SELECT id, financial_account_id, reference_type, reference_id, amount
FROM financial_transactions WHERE tenant_id IS NULL AND deleted_at IS NULL;

-- Lançamentos numa conta de outro tenant
SELECT t.id, t.tenant_id, a.tenant_id AS conta_tenant, t.amount
FROM financial_transactions t JOIN financial_accounts a ON a.id = t.financial_account_id
WHERE t.deleted_at IS NULL AND (a.tenant_id IS NULL OR a.tenant_id <> t.tenant_id);

-- Recebimentos de venda com tenant diferente da venda
SELECT t.id, t.tenant_id, s.tenant_id AS venda_tenant
FROM financial_transactions t JOIN sales s ON s.id = t.reference_id
WHERE t.reference_type = 'App\\Models\\Sale' AND t.deleted_at IS NULL
  AND (t.tenant_id IS NULL OR t.tenant_id <> s.tenant_id);
```

Lançamentos antigos sem tenant contam como "já lançados" (o comando não os duplica). A sua correcção é manual e não foi feita.

## Limitações conhecidas

- Vendas "misto" (`split`) não têm repartição por meio; o recebimento vai para `caixa-principal`. Na venda manual, `split` antes não gerava lançamento; agora gera (regra única).
- Pagamento a pronto acima do total em M-Pesa/e-Mola/cartão continua aceite, com troco (comportamento anterior).
- Pagamentos parciais de dívidas não têm chave de idempotência: um duplo clique com saldo suficiente regista dois pagamentos.
- Eliminar uma venda pela API não repõe stock nem anula a dívida (comportamento anterior; stock é Workstream D).
- Desconto pós-venda não altera `amount_paid`/troco.
- Validação em SQLite e MariaDB 10.11 descartável; **não substitui validação em MySQL 8.0**.
