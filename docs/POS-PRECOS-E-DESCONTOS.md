# Integridade de preços e descontos (Workstream C1/C2)

Ramo `feature/security-data-integrity`. Estado: implementado e testado localmente; não publicado.

## Regra geral

O browser deixa de decidir o preço. Em cada venda o servidor calcula o **preço autorizado** de cada artigo e compara-o com o preço enviado.

- Preço autorizado = preço efectivo do produto (`Product::effective_price`): preço de promoção quando a promoção está activa, senão o preço de venda.
- Comparação a 2 casas decimais. Preço omitido (só API v1) = preço autorizado.
- Preço diferente (para cima ou para baixo) só é aceite se o utilizador tiver `override_price` **e** indicar um motivo (`price_override_reason`, obrigatório, validado no servidor). Caso contrário a venda é recusada com 422 e nada é gravado (venda, stock, razão financeiro).
- Toda a alteração aceite fica em `sale_adjustment_audits`.

## Permissões

| Permissão | Para quê | Por defeito |
|---|---|---|
| `override_price` (nova) | Vender a um preço diferente do autorizado | admin, super admin, gerente |
| `apply_discount` (nova) | Desconto de linha, desconto global e desconto pós-venda | admin, super admin, gerente, caixa, staff |

- `apply_discount` foi dada a todos os papéis que já vendiam, para não bloquear a operação actual. Cada tenant pode retirá-la em Definições → Permissões.
- O desconto pós-venda exige `edit_sales` **e** `apply_discount`.
- A definição do tenant "Permitir Descontos e Abatimentos no POS" (`allow_discount`) passa a ser aplicada no servidor nos canais POS (online e offline), incluindo para administradores.

### Compatibilidade com permissões personalizadas

As personalizações de papéis por tenant substituem a lista por defeito. Para que as novas permissões não desapareçam a tenants que personalizaram antes de elas existirem:

- O formulário de permissões grava `role_permissions._known` (lista de permissões que o ecrã conhecia).
- Uma permissão que o tenant não conhecia herda o valor por defeito do papel.
- Personalizações antigas sem `_known` consideram desconhecidas as permissões em `auth_permissions.introduced_permissions` (`apply_discount`, `override_price`).
- A cache de permissões passou à versão `v2` (chave por utilizador e tenant).

## Limites de desconto

- Desconto de linha: entre 0 e o valor bruto da linha (preço × quantidade).
- Desconto global: entre 0 e o subtotal já com descontos de linha. O total nunca é negativo.
- Não há tecto percentual arbitrário: 100% é permitido a quem tem `apply_discount`.
- Valores acima do limite são **recusados** com mensagem clara; deixaram de ser limitados em silêncio.

## Auditoria (`sale_adjustment_audits`)

| Campo | Conteúdo |
|---|---|
| `tenant_id`, `branch_id`, `sale_id`, `sale_item_id`, `product_id` | Contexto |
| `user_id` | Quem alterou |
| `type` | `price_override`, `line_discount`, `sale_discount` |
| `channel` | `pos`, `pos_offline`, `api`, `manual`, `post_sale` |
| `authorized_value` / `applied_value` | Valor antes / depois (preço unitário ou total) |
| `amount` | Diferença aplicada |
| `reason` | Motivo: obrigatório nas alterações de preço; opcional nos descontos |

Modelo com `BelongsToTenant`: cada tenant só vê os seus registos.

## Aritmética

`SalePricingService` usa bcmath: dinheiro com 2 casas (arredondamento half-up), quantidades com 3 casas. Exemplo verificado: 3 × 33,33 = 99,99.

Na venda manual, o desconto geral é repartido pelas linhas em cêntimos inteiros, proporcionalmente ao valor ainda não descontado de cada linha (método do maior resto, `SalePricingService::allocate`). A soma das partes é exactamente o desconto, nenhuma linha fica negativa e a soma dos totais das linhas é igual ao total da venda. Antes, com `float`, podia perder-se ou ganhar-se um cêntimo (ex.: 1,00 repartido dava 1,01).

Nota: a proporção passou a ser sobre o valor ainda não descontado da linha (antes era sobre o valor bruto). Sem descontos de linha, o resultado é igual.

## Vendas offline (C4)

- Uma venda offline com preço desactualizado (ou outra regra violada) é **rejeitada**: `POST /pos/sync-offline` devolve **HTTP 422** quando alguma venda do lote é rejeitada, com um resultado por `offline_id` (`synced`, `status`, `error`, `errors`, `requires_review`, `requires_authorization`). As vendas aceites no mesmo lote são gravadas normalmente.
- Nada é gravado para a venda rejeitada e o preço antigo nunca é aceite em silêncio.
- O POS mantém a venda **integralmente** na fila local (`localStorage`), marca-a "por rever" e deixa de a reenviar automaticamente. Só remove da fila as vendas confirmadas pelo servidor; a fila nunca é esvaziada às cegas. Não há acção para apagar vendas da fila.
- Botão "Rever (N)" no cabeçalho do POS → lista das vendas rejeitadas com o motivo:
  - "Tentar de novo": reenvia sem alterações (ex.: depois de abrir o caixa);
  - "Rever e reenviar (autorizado)": só para utilizadores com `override_price`; pede um motivo e reenvia com os preços praticados offline (`offline_review`, `offline_review_reason` e `price_override_reason` nas linhas).
- O servidor recusa `offline_review` de quem não tem `override_price` e exige o motivo.
- Falhas transitórias (erro de base de dados) não marcam a venda para revisão; continua na fila e é reenviada.
- Rastreabilidade: cada tentativa fica em `offline_sync_attempts` (tenant, filial, utilizador, `offline_id`, estado `accepted`/`rejected`/`failed`, código HTTP, erros de validação, revisão e motivo, venda criada). A alteração de preço aceite fica em `sale_adjustment_audits` (canal `pos_offline`, utilizador que reviu, motivo).
- A fila é por tenant e filial no dispositivo: o gerente revê no mesmo dispositivo onde a venda foi feita.

## Desconto pós-venda

Recalcula o total a partir dos itens. Para não corromper vendas existentes, é recusado quando:

- algum item não tem `original_unit_price` (vendas POS anteriores a esta correcção);
- o desconto da venda difere da soma dos descontos dos itens (desconto global POS não distribuído, ou desconto aplicado pela API).

## Interface (venda manual)

"Ajustar preço" e "Editar Preços" pedem o motivo, que segue no carrinho (`price_override_reason`). Sem motivo, a alteração é cancelada no ecrã; o servidor recusa-a de qualquer forma.

## Limitações conhecidas

- Cotações, encomendas e vendas a crédito (`DebtController`) ainda aceitam preço do cliente.
- O valor pago ainda é elevado em silêncio ao total (tratado em C3).
- Desconto pós-venda pela API v1 não sincroniza o razão financeiro (comportamento anterior, mantido).
- A API v1 resolve o tenant por `user->tenant_id`.
- Validação feita em SQLite e MariaDB 10.11 descartável; não substitui validação em MySQL 8.0.
