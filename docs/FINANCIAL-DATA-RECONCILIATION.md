# Reconciliação de dados financeiros e integridade de pagamentos (Workstream C6)

Ramo: `feature/security-data-integrity`. Estado: **não pronto para produção**. Os dados históricos estão por reconciliar e há riscos em aberto, listados na secção 7.

| Parte | Conteúdo | Estado |
|---|---|---|
| C6.1 | Auditoria de contas e lançamentos sem tenant | Consultas prontas e validadas numa base descartável; **não executadas sobre dados reais** |
| C6.2 | Plano de migração histórica | Plano escrito; **não executado** |
| C6.3 | Idempotência de pagamentos de dívidas | Implementado e testado |
| C6.4 | Eliminação de vendas | Implementado e testado (serviço único web/API) |
| C6.5 | Preços em cotações, encomendas e dívidas | Só auditoria e proposta; fluxos **não alterados** |

---

## 1. C6.1 — Auditoria histórica (só leitura)

### 1.1 Origem do problema

- A migração `2026_04_15_120000_add_financial_account_id_to_expenses_table` insere contas **sem tenant** ("Caixa Principal", "Carteira Móvel") quando `financial_accounts` está vazia. A migração `2026_04_28_120000_restore_bank_account_if_missing` insere "Conta Bancaria", também sem tenant, quando o slug não existe. Correcção C7: a versão anterior deste documento atribuía as três contas à migração 04_15. Numa base nova isto acontece sempre: foi confirmado num `migrate:fresh` na base descartável, que criou as contas 1, 2 e 3 com `tenant_id` NULL.
- Até ao C5, o comando `finances:sync-missing-sales` e o lançamento das vendas escolhiam "a primeira conta com o slug". O resultado era um recebimento do tenant A numa conta sem tenant ou de outro tenant, com `tenant_id` NULL na transacção.
- A migração `2026_09_15_180000_ensure_emola_and_mpesa_accounts_per_branch` cria contas **com** tenant e filial. Não é origem do problema.

### 1.2 Consultas

Estão no ficheiro `docs/sql/financial-reconciliation-audit.sql`, que só contém `SELECT`. O padrão `*.sql` está no `.gitignore` e o ficheiro foi adicionado de forma explícita.

| Consulta | Pergunta |
|---|---|
| Q1 | Contas sem tenant e quantas transacções têm |
| Q2 | Transacções sem tenant |
| Q3 | Contas usadas por mais de um tenant (tenant da transacção ou da venda de origem) |
| Q4 | Transacções ligadas a vendas de outra empresa ou de outra filial |
| Q5 | Movimentos sem origem identificável: documento inexistente, tipo de sistema sem referência, referência sem id |
| Q6 / Q6b | Saldo guardado vs saldo recalculado por conta; totais por tenant, filial e conta |
| Q7 | Razão vs documentos: vendas pagas sem recebimento ou com valor diferente, amortizações idem, recebimentos duplicados |
| Q8 | **Tabela de reconciliação** com o tenant proposto, o critério e a confiança |

Como executar, sempre numa **cópia** da base:

```sql
SET SESSION TRANSACTION READ ONLY;
START TRANSACTION;
SOURCE docs/sql/financial-reconciliation-audit.sql;
ROLLBACK;
```

Na sessão `READ ONLY` o servidor recusa qualquer escrita. Foi verificado em MariaDB 10.11: um `UPDATE` devolve `ERROR 1792 (25006) Cannot execute statement in a READ ONLY transaction` e o saldo fica inalterado.

### 1.3 Critérios de identificação e níveis de confiança (Q8)

| Confiança | Critério | Acção recomendada |
|---|---|---|
| ALTA | O documento de origem existe (venda, amortização→dívida, dívida, despesa) e tem tenant | Conta sem tenant: transferir para a conta do tenant do documento (estorno + relançamento, C6.2). Conta do tenant certo: preencher o tenant e a filial da transacção |
| CONFLITO | O documento é de um tenant e a conta de outro | Revisão manual. Nunca automático |
| MÉDIA | Sem documento, mas a conta tem tenant | Confirmar com o tenant antes de preencher |
| BAIXA | Sem documento, conta sem tenant, utilizador que lançou pertence a um tenant | Conta transitória "por reconciliar" até haver confirmação |
| NENHUMA | Documento inexistente, ou sem documento, conta e utilizador | Conta transitória "por reconciliar". **Não atribuir** |

O tenant que a Q8 apresenta é uma **proposta**: nenhuma consulta atribui tenants.

### 1.4 Resultado no cenário sintético (base descartável)

O cenário reproduz os padrões do código antigo: duas empresas (A=1, B=2), as três contas legadas criadas pela migração e nove situações. A Q8 devolveu:

| Conta | Transacção | Tenant / filial identificados | Origem | Valor e natureza | Critério | Confiança | Acção |
|---|---|---|---|---|---|---|---|
| 1 | 1 | 1 / 1 | Sale #1 | 100.00 in / sale_receipt | tenant do documento | ALTA | transferir para a conta do tenant |
| 2 | 2 | 2 / 2 | Sale #2 | 50.00 in / sale_receipt | tenant do documento | ALTA | transferir para a conta do tenant |
| 1 | 5 | 1 / 1 | manual (owner_investment) | 500.00 in | tenant do utilizador | BAIXA | conta transitória até confirmação |
| 5 | 4 | 1 / 1 | Sale #4 | 30.00 in / sale_receipt | documento e conta de tenants diferentes | CONFLITO | revisão manual |
| 1 | 6 | — | manual (cash_adjustment_out) | 20.00 out | nenhum | NENHUMA | conta transitória; não atribuir |
| 1 | 7 | — | Sale #99999 (inexistente) | 40.00 in / sale_receipt | documento inexistente | NENHUMA | conta transitória; não atribuir |

As outras consultas detectaram:

- **Q6:** uma diferença de −70.00 na conta 4, com saldo guardado de 70 e recalculado de 140.
- **Q7a:** a venda 5 sem recebimento e a venda 3 recebida em dobro.
- **Q7c:** o duplicado da venda 3.
- **Q5:** o órfão #7.
- **Q3:** a conta 5 (do tenant 2) com uma venda do tenant 1.

### 1.5 Dados reais

**Actualização C7:** as consultas foram executadas, só em leitura, sobre uma cópia exportada da produção a 2026-12-19 (MySQL 5.7). Resultado: 3 contas sem tenant, sem movimentos e com saldo 0, e nenhuma anomalia nos 6 lançamentos. Ver `docs/PRODUCTION-FINANCIAL-RECONCILIATION-REPORT.md`. O texto abaixo descreve a situação antes da C7.

**Não foram consultados.** O ambiente local aponta para uma base de desenvolvimento MySQL (`zbizplus_db`) e não há acesso à produção. Pelas regras desta fase, a execução sobre dados reais precisa de autorização explícita e de uma indicação de qual base usar (por exemplo, uma exportação de produção restaurada numa máquina isolada). Até lá:

- **o número de contas e lançamentos sem tenant em produção é desconhecido;**
- a tabela de reconciliação real está por produzir.

---

## 2. C6.2 — Plano de migração histórica (NÃO executado)

Objectivo: separar as contas globais por empresa sem perder histórico, sem duplicar lançamentos, sem alterar saldos contabilísticos e sem atribuir movimentos sem origem provada.

### 2.1 Princípios

1. **Nada é apagado nem reescrito.** Um lançamento que muda de conta faz-se por estorno na conta antiga mais relançamento na conta certa. Os dois movimentos ligam-se por `reversal_of` e por uma referência ao lote de migração.
2. **Só se move o que tem origem provada:** confiança ALTA, e MÉDIA depois de confirmada pelo tenant. CONFLITO, BAIXA e NENHUMA vão para uma conta transitória "Por reconciliar".
3. **Uma execução por lote, com registo próprio.** Uma tabela nova, `financial_reconciliation_batches`/`_items`, guarda a situação antes e depois, a regra aplicada, o utilizador e o lote. É essa tabela que permite auditar e reverter.
4. **Idempotência:** cada item tem uma chave (transacção de origem + lote). Repetir a execução não volta a mover nada.

### 2.2 Passos

| # | Passo | Validação |
|---|---|---|
| 0 | Janela de manutenção. Parar o POS, as filas e a sincronização offline. Nenhum lançamento novo durante a execução | `SHOW PROCESSLIST` sem escritas da aplicação |
| 1 | **Backup completo** (`mysqldump --single-transaction --routines --triggers`) e checksum do ficheiro. Restaurar o backup numa base de ensaio e comparar contagens | Contagens e somas por tabela iguais à origem |
| 2 | Correr `financial-reconciliation-audit.sql` na base de ensaio e guardar o resultado (Q1–Q8) como **linha de base** | Ficheiro de resultados arquivado |
| 3 | Revisão humana da Q8 com cada tenant afectado: confirmar MÉDIA, decidir CONFLITO, aceitar a conta transitória para o resto | Decisões assinadas, uma por transacção |
| 4 | Criar, por tenant e filial em falta, as contas `caixa-principal`/`carteira-movel` (sem saldo de abertura) e uma conta "Por reconciliar" por tenant. Para movimentos sem tenant nenhum, criar uma conta global "Por reconciliar (sem empresa)" | As contas novas têm saldo 0 |
| 5 | **Dry-run** do comando de migração (a escrever, `finances:reconcile-legacy --dry-run --batch=...`). Lista cada movimento, a conta de destino, a regra e a confiança, sem escrever | Somas do dry-run conferidas com a Q8 |
| 6 | Execução na base de ensaio: por transacção, uma transacção de base de dados com lock da conta de origem e de destino; estorno + relançamento; registo do item | Invariantes 2.3 verificados depois de cada lote |
| 7 | Repetir a auditoria (Q1–Q8) na base de ensaio e comparar com a linha de base | Q1/Q2 só com a conta "sem empresa"; Q3/Q4 vazias excepto os CONFLITOs decididos |
| 8 | Só com aprovação: repetir 1–7 em produção, na janela de manutenção | As mesmas validações |
| 9 | Manter as contas legadas **inactivas** (`is_active = 0`) e não as apagar. O saldo de cada uma deve ficar igual à soma dos movimentos sem origem que lá permaneçam | Q6 sem diferenças |

### 2.3 Invariantes (verificados antes e depois de cada lote)

- A soma de `current_balance` de todas as contas não muda: o lote só transfere valor entre contas.
- Por documento: o total de recebimentos activos é igual antes e depois. Q7 sem duplicados novos.
- Q6: `current_balance = opening_balance + entradas − saídas` em todas as contas tocadas.
- Nenhuma transacção activa fica com `tenant_id` diferente do da sua conta.
- O número de transacções novas é 2 × (itens movidos), e nunca há outras.

### 2.4 Rollback

- **Antes do passo 8:** basta descartar a base de ensaio.
- **Depois do passo 8, rollback lógico:** a tabela de lote permite estornar cada relançamento e reactivar o lançamento original, com o mesmo mecanismo e por ordem inversa, e reactivar as contas legadas.
- **Rollback físico:** restaurar o backup do passo 1. Só é possível se não houver lançamentos novos desde a janela de manutenção. Caso contrário, aplica-se o rollback lógico.

### 2.5 Dependências e riscos do plano

- **Conta transitória:** os movimentos sem origem ficam numa conta "Por reconciliar" e continuam a contar nos relatórios do tenant (se tiverem tenant) ou em nenhum (se não tiverem). É preciso decidir como os relatórios a mostram.
- **Saldos já comunicados:** os saldos que os tenants já viram vão mudar. É preciso comunicar antes.
- **Compatibilidade de bases:** a validação foi feita em MariaDB 10.11. **MySQL 8.0 não foi validado.**
- **Fecho de caixa:** os relatórios de fecho de turno (`cash_shifts`) de períodos passados não são recalculados. A divergência entre o fecho histórico e o razão corrigido tem de ficar documentada por tenant.

---

## 3. C6.3 — Idempotência dos pagamentos de dívidas

Ver `docs/PAGAMENTOS-E-RAZAO-FINANCEIRO.md`, secção "C6.3". Resumo:

- chave de idempotência por pagamento, com índice único `(debt_id, idempotency_key)`;
- lock da dívida e saldo validado em decimal dentro da transacção;
- um recebimento por operação;
- resposta igual a um pedido repetido;
- a API passou a usar a mesma acção que a web.

---

## 4. C6.4 — Eliminação e reversão de vendas

### 4.1 Problemas encontrados

| Canal | Ledger | Stock | Dívidas e pagamentos | Auditoria | Concorrência |
|---|---|---|---|---|---|
| Web `DELETE /sales/{id}` | estornado | repunha só o stock **global**; o POS tinha descontado global **e filial**, por isso a filial ficava sem o stock | a dívida da venda a crédito ficava órfã, com os seus recebimentos no razão sem documento | nenhuma | sem lock: dois pedidos simultâneos repunham o stock duas vezes |
| API `DELETE /api/v1/sales/{id}` | estornado (C3) | **não repunha stock** | igual à web | nenhuma | igual à web |
| API `PATCH /debts/{id}/cancel` | — | não devolvia o stock das dívidas de produtos | cancelava qualquer dívida, **incluindo pagas** | — | — |
| API `DELETE /debts/{id}` | — | — | eliminava dívidas activas ou com pagamentos (recebimentos sem documento) | — | — |

Outras observações:

- A venda é eliminada fisicamente. A tabela `sales` não usa `SoftDeletes`, por isso a venda desaparece dos relatórios dos períodos passados.
- O movimento de stock não guarda o tipo de referência, só `reference_id`.

### 4.2 Correcção (`App\Services\Sales\SaleDeletionService`)

O serviço é usado pela web e pela API e corre numa só transacção, com lock da venda:

1. **Recusa (422)** quando a venda tem dívida associada (`debts.sale_id` ou `generated_sale_id`), encomenda (`orders.sale_id`) ou cotação (`quotations.converted_sale_id`). Nesses casos a eliminação deixaria o outro módulo inconsistente; a regularização faz-se na origem.
2. **Repõe exactamente as baixas registadas** para a venda: movimentos `out` com `reference_id` da venda, motivo de um canal de venda e produto da venda ou o seu vinculado.
   - Baixa POS ("Venda POS #…"): repõe o stock global e o da filial.
   - Outros canais: repõe só o global, como foi descontado.
   - Se um produto físico não tem baixa identificável, a eliminação é **recusada** para não repor stock que não saiu.
3. Estorna os lançamentos da venda no razão do tenant da venda.
4. Grava a auditoria em `sale_adjustment_audits` (`type = sale_deleted`): utilizador, canal, valor e motivo opcional.
5. **Idempotência:** um segundo pedido encontra a venda já eliminada (`already_deleted`) e não repete nada. A API devolve 404 a uma repetição posterior (a rota já não encontra a venda).

O cancelamento de dívidas passou para `App\Actions\Debts\CancelDebtAction`, usada pela web e pela API:

- mantém a regra da web: só dívidas activas ou parcialmente pagas; as dívidas de produtos devolvem o stock;
- acrescenta lock, e um segundo cancelamento devolve `already_cancelled`;
- a eliminação de dívidas pela API passa a seguir a regra da web: só dívidas canceladas e sem pagamentos.

**Não foi alterado:**

- a eliminação continua física;
- não foi introduzida nenhuma regra fiscal: as vendas com factura podem continuar a ser eliminadas, como antes;
- os lotes FEFO não são repostos (comportamento anterior).

### 4.3 Proposta para a etapa seguinte (não implementada)

Substituir a eliminação física por **anulação**: um estado `voided` com data, utilizador e motivo, a venda mantida nos relatórios como anulada, e a reversão de stock e do razão pelo mesmo serviço. Depende de:

- uma decisão fiscal sobre as facturas emitidas (nota de crédito ou anulação), que não está no âmbito desta fase;
- ajustes nos relatórios de vendas.

---

## 5. C6.5 — Preços em cotações, encomendas e vendas a crédito (auditoria, sem alterações)

### 5.1 Pontos em que o servidor aceita valores monetários do browser

| # | Fluxo | Valor aceite | Validação existente | Risco |
|---|---|---|---|---|
| 1 | `QuotationController::store` | `items.*.unit_price`, `items.*.discount` | `numeric\|min:0` | Preço livre, sem `override_price` nem motivo. Desconto sem `apply_discount`, sem respeitar "Permitir Descontos" e sem limite (a linha fica a 0). Aritmética em `float` |
| 2 | `QuotationController::convertToSale` | preços congelados da cotação | nenhuma revalidação | A venda herda o preço livre do passo 1. **Não gera recebimento no razão** para pagamentos a pronto. Para crédito, ou `invoice_type = invoice` mesmo com método "cash", cria a dívida com `total_amount`/`paid_amount`, que não estão em `Debt::$fillable` (o `original_amount` provavelmente fica vazio; **a confirmar com teste**). Baixa de stock só global e em inteiros |
| 3 | `OrderController::store` / `update` | `items.*.unit_price`, `estimated_amount`, `advance_payment` | `numeric`; o total estimado pode afastar-se até **5 %** da soma dos itens | Preço livre sem permissão. `advance_payment` não é limitado ao total nem lançado no razão |
| 4 | `OrderController::convertToSale` / `processCompletion` | `total = total_amount ?: estimated_amount` | sem lock no pedido | O total da venda pode diferir da soma das linhas (até 5 %). Dupla conversão possível em pedidos simultâneos. `amount_paid = total` ignora o adiantamento |
| 5 | `DebtController::store` (dívida de produtos) | `products` (JSON): `quantity`, `unit_price` | **nenhuma** por item, porque o JSON é descodificado sem regras | Preço e quantidade livres, até negativos. Total em `float`. Stock global descontado sem lock |
| 6 | `DebtController::store` (`initial_payment`) | valor da entrada | `min:0`; limitado ao total em silêncio | Um valor acima do total é aceite e reduzido sem aviso |
| 7 | `DebtController::storeFromSale` | `products` (JSON) | igual ao 5 | igual ao 5 |
| 8 | `RegisterDebtPaymentAction::createSaleFromDebt` | preços da dívida | — | Herda o 5. O método `debt_settlement` não gera recebimento, por isso não há duplicação no razão |

### 5.2 Proposta de correcção

1. **Serviço único de preço** para todos os documentos comerciais: reutilizar `SalePricingService::resolveUnitPrice`, `assertLineDiscount` e `assertSaleDiscount` em cotações, encomendas e dívidas de produtos. Preço diferente do produto exige `override_price` e motivo, com auditoria. Descontos com `apply_discount` e "Permitir Descontos". Aritmética em bcmath.
2. **Conversões** (cotação→venda, pedido→venda):
   - recalcular o total pelas linhas;
   - revalidar o preço só se o documento não tiver sido aprovado com override (o override fica gravado na cotação);
   - lock do documento de origem;
   - lançar o recebimento pela `FinancialService::syncSaleTransaction`;
   - criar a dívida com os campos correctos (`original_amount`, `remaining_amount`, `debt_type`, `debt_date`).
3. **Encomendas:** eliminar a tolerância de 5 %; total = soma das linhas; adiantamento ≤ total e lançado no razão como recebimento do pedido, abatido na conversão.
4. **Dívidas de produtos:** validar o JSON com regras por item (`product_id` do tenant, `quantity > 0`, preço pelo serviço de preço); rejeitar a entrada acima do total em vez de a reduzir em silêncio.

### 5.3 Riscos e dependências

- **Cotações já emitidas** com preços negociados: a revalidação na conversão pode bloquear conversões legítimas. É preciso uma regra de "preço aprovado na cotação".
- **Encomendas com adiantamento:** lançar o adiantamento no razão muda os saldos de caixa a partir dessa data. Os adiantamentos anteriores não têm lançamento, por isso é preciso uma regra de transição.
- **Stock:** as conversões usam a baixa global (`Product::updateStock`) e o POS usa a baixa por filial. A unificação é do Workstream D e **não foi iniciada**.
- **Fiscal:** factura a prazo vs factura-recibo não muda. Qualquer alteração aos tipos de documento fica fora do âmbito.

---

## 6. Testes

Os detalhes estão no relatório da fase. Ficheiros:

- `tests/Feature/Finance/DebtPaymentIdempotencyTest.php` (11);
- `tests/Feature/Finance/DebtPaymentConcurrencyTest.php` (2; só MySQL/MariaDB, processos reais com `pcntl_fork`);
- `tests/Feature/Sales/SaleDeletionConsistencyTest.php` (8).

## 7. Riscos em aberto (impedem declarar o módulo financeiro pronto)

1. **Dados históricos por reconciliar.** As consultas não foram executadas sobre dados reais, e o volume de contas e lançamentos sem tenant em produção é desconhecido.
2. **Migração de bases novas:** a `2026_04_15_120000` continua a criar contas sem tenant em bases vazias. Desde o C5 o código já não as usa para vendas, mas os relatórios globais podem mostrá-las. A correcção (não as criar) precisa de aprovação, porque altera uma migração existente.
3. **C6.5:** valores monetários do browser aceites em cotações, encomendas e dívidas de produtos.
4. **Eliminação física de vendas** (relatórios históricos) e **lotes FEFO** não repostos.
5. **`cash_shifts` históricos** não recalculados.
6. **MySQL 8.0 não validado.** A validação foi feita em SQLite e MariaDB 10.11 descartável. A cópia de produção (C7) mostra que o motor em produção é **MySQL 5.7 (Percona 5.7.44)**, que também não foi validado em servidor real.
