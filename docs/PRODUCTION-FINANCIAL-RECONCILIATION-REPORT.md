# Auditoria financeira da cópia de produção (C7) — só leitura

Data da auditoria: 2026-12-19. Ramo: `feature/security-data-integrity`. Ficheiro de consultas: `docs/sql/financial-reconciliation-audit.sql`, executado sem alterações (blob `e4f7c65`).

**Resultado:** na cópia analisada o razão está consistente. Não há lançamentos sem tenant, contas partilhadas, órfãos, duplicados nem divergências de saldo. **Não há nada a reconciliar nos dados históricos desta cópia.**

O módulo financeiro continua **não aprovado para produção**. Ficam em aberto as divergências de data (§4.2), as lacunas de provisionamento de contas (§6) e as migrações pendentes que não foram validadas em MySQL 5.7 (§8).

As secções seguem a separação pedida: observado (§3–§4), sintético (§5), inferências (§4.3), não identificado (§4.4), recomendações não aprovadas (§6–§7).

---

## 1. Origem da cópia

| Item | Valor |
|---|---|
| Ficheiro | `backup_t0_2026-12-19_14-35-01.sql` (fornecido pelo utilizador na conversa; 135 368 bytes) |
| SHA-256 | `1e4e27406fb7802a1ad388b2f7ec6c4c98d6d24b1b85486ba0efcd793a589cfc` (igual antes e depois) |
| Ferramenta e servidor de origem | `mysqldump` 10.13, **Percona Server / MySQL 5.7.44-48** |
| Base de origem | base alojada com o prefixo típico de conta de alojamento partilhado (nome omitido) |
| Data da exportação | 2026-12-19. O rodapé indica 11:35:01 na hora do servidor (fuso não declarado); o nome do ficheiro indica 14-35-01 |
| Último dado financeiro | lançamento criado a 2026-12-15 12:17:22 |
| Migrações aplicadas | 64; a última é `2026_12_03_123000_create_landing_sections_table` |
| Conteúdo executável | nenhum trigger, procedimento, função ou evento |

**Confirmação de que é produção:** foi dada pelo utilizador. Os indícios são compatíveis: base alojada, registo de empresa através do site, SMS entregues, licença emitida e activada, URL de sincronização com o domínio público. Não é possível confirmá-lo de forma independente a partir do ficheiro.

## 2. Ambiente e garantia de só leitura

1. **Instância isolada:** MariaDB 10.11.14 nova, com directório de dados próprio no scratchpad da sessão e `skip_networking = 1`: sem porta TCP, só socket local. A ligação à produção nunca foi usada e não foram usadas credenciais de produção.
2. **Base nova:** o dump foi importado numa base nova e vazia (`zbiz_c7_prodcopy`). Não foi importado sobre nenhuma base existente, e a base de desenvolvimento `zbizplus_db` não foi consultada. A importação é a única escrita feita, e foi na cópia.
3. **Utilizador de auditoria:** só com `GRANT SELECT` na base da cópia. A palavra-passe foi gerada aleatoriamente e não está registada aqui.
4. **Prova de que as escritas são recusadas:**
   - o utilizador de auditoria, numa sessão `READ ONLY`, recebeu `ERROR 1142 UPDATE command denied`;
   - o mesmo utilizador sem `READ ONLY` recebeu `ERROR 1142` no `UPDATE` e no `CREATE TABLE`;
   - o administrador da instância, numa sessão `READ ONLY`, recebeu `ERROR 1792 Cannot execute statement in a READ ONLY transaction` (só a sessão, sem privilégios a bloquear).

   O `UPDATE` de teste era neutro (`x = x`).
5. **Execução da auditoria:** utilizador `c7_audit`, `@@tx_read_only = 1`, transacção terminada com `ROLLBACK`.
6. **Escrita indirecta:** o ficheiro de consultas não contém nenhuma instrução de escrita (`INSERT/UPDATE/DELETE/REPLACE/CREATE/DROP/ALTER/TRUNCATE/GRANT/INTO/CALL`) fora de comentários. `CHECKSUM TABLE … EXTENDED` das **56 tabelas** deu valores **idênticos antes e depois** da auditoria.

## 3. Consultas executadas (dados observados)

As 11 consultas correram. A tabela mostra as linhas devolvidas por cada uma, segundo a saída verbosa do cliente:

| Consulta | Objectivo | Linhas |
|---|---|---|
| Q1 | Contas sem tenant | **3** |
| Q2 | Lançamentos sem tenant | 0 |
| Q3 | Contas usadas por mais de um tenant | 0 |
| Q4 | Recebimentos ligados a venda de outra empresa ou filial | 0 |
| Q5 | Movimentos sem origem identificável | 0 |
| Q6 | Saldo guardado vs recalculado, por conta | 5 (todas com diferença 0.00) |
| Q6b | Movimentos por tenant, filial e conta | 2 |
| Q7a | Vendas pagas sem recebimento ou com valor diferente | 0 |
| Q7b | Amortizações sem recebimento ou com valor diferente | 0 (não há amortizações) |
| Q7c | Recebimentos duplicados | 0 |
| Q8 | Tabela de reconciliação (anomalias de tenant) | 0 |

Repeti as 11 consultas com o `sql_mode` por omissão do MySQL 5.7 (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`, …) e todas correram sem erro. **Não foram validadas num servidor MySQL 5.7 real**, que não existe nesta máquina.

Nenhuma consulta precisou de ser alterada para o esquema real.

## 4. Resultados (moeda: MZN, metical)

### 4.1 Relatório executivo

| # | Indicador | Valor |
|---|---|---|
| 1 | Data da cópia | 2026-12-19 |
| 2 | Contas | 5 |
| 3 | Contas sem tenant | 3 (#1 Caixa Principal, #2 Carteira Móvel, #3 Conta Bancária), sem movimentos e com saldo 0.00 |
| 4 | Lançamentos sem tenant | 0 |
| 5 | Contas partilhadas entre tenants | 0 |
| 6 | Recebimentos duplicados | 0 |
| 7 | Vendas pagas sem recebimento | 0 |
| 8 | Divergências de saldo | 0 |
| — | Tenants / filiais | 1 / 1 |
| — | Lançamentos / vendas / despesas / dívidas / amortizações | 6 / 3 / 3 / 0 / 0 |

**Totais por tenant, filial e conta (Q6/Q6b):**

| Tenant | Filial | Conta | Entradas | Saídas | Saldo guardado | Saldo recalculado | Diferença |
|---|---|---|---|---|---|---|---|
| 1 | 1 | #4 Caixa Principal | 90.00 | 55.00 | 35.00 | 35.00 | 0.00 |
| 1 | 1 | #5 Carteira Móvel | 637.50 | 100.00 | 537.50 | 537.50 | 0.00 |
| **1** | **1** | **Total** | **727.50** | **155.00** | **572.50** | **572.50** | **0.00** |
| — | — | #1, #2, #3 (sem tenant) | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 |

Conferência com os documentos:

- 3 vendas pagas, que somam 727.50: o mesmo valor que as entradas, todas `sale_receipt`;
- 3 despesas, que somam 155.00: o mesmo valor que as saídas, todas `expense_payment`;
- cada despesa está na conta do seu meio de pagamento.

**Totais por classificação de confiança (Q8):**

| Classe | Lançamentos | Montante |
|---|---|---|
| ALTA | 0 | 0.00 |
| CONFLITO | 0 | 0.00 |
| MÉDIA | 0 | 0.00 |
| BAIXA | 0 | 0.00 |
| NENHUMA | 0 | 0.00 |
| Sem anomalia (não listados pela Q8) | 6 | 882.50 movimentados (727.50 entradas + 155.00 saídas) |

Montantes por categoria:

- reconciliável com confiança alta: **0.00**;
- exige confirmação manual (CONFLITO, MÉDIA, BAIXA): **0.00**;
- sem origem comprovada (NENHUMA): **0.00**.

**Tabela de reconciliação:** a Q8 não devolveu linhas. Para dar evidência, a tabela seguinte mostra os 6 lançamentos e a razão pela qual nenhum precisa de acção:

| Conta | Lançamento | Tenant | Filial | Documento | Valor | Natureza | Confiança | Evidência | Recomendação |
|---|---|---|---|---|---|---|---|---|---|
| #5 Carteira Móvel | 1 | 1 | 1 | Venda #1 | 637.50 | entrada | — (sem anomalia) | documento existe (Q5); tenant do lançamento = conta = venda (Q2, Q4, Q8); valor = total da venda (Q7a) | nenhuma |
| #4 Caixa Principal | 2 | 1 | 1 | Venda #2 | 76.00 | entrada | — | idem | nenhuma (ver §4.2) |
| #4 Caixa Principal | 3 | 1 | 1 | Venda #3 | 14.00 | entrada | — | idem | nenhuma |
| #4 Caixa Principal | 4 | 1 | 1 | Despesa #1 | 20.00 | saída | — | documento existe (Q5); tenant do lançamento = conta = despesa; conta da despesa = conta do lançamento | nenhuma |
| #5 Carteira Móvel | 5 | 1 | 1 | Despesa #2 | 100.00 | saída | — | idem | nenhuma |
| #4 Caixa Principal | 6 | 1 | 1 | Despesa #3 | 35.00 | saída | — | idem | nenhuma |

### 4.2 Observações fora das consultas (lidas directamente do dump)

1. **Divergência de datas venda/recebimento.**
   - As vendas #1 (637.50) e #2 (76.00) têm data 2026-11-12, mas os recebimentos estão datados de 2026-12-15. A venda #3 (14.00) tem venda e recebimento a 2026-11-12. As três foram criadas a 2026-12-15.
   - Efeito nos relatórios por período: novembro mostra vendas de 727.50 e recebimentos de 14.00; dezembro mostra recebimentos de 713.50 e nenhuma venda.
   - Os saldos e os totais não são afectados. A consulta Q7 não detecta isto porque compara valores, não datas.
2. **Despesas:** datas e contas coincidem com os lançamentos. O ficheiro de consultas não tem uma consulta para despesas; a conferência foi feita à mão sobre o dump.
3. **Autoria:** todos os lançamentos, vendas e despesas foram registados pela conta de super administrador da plataforma, que não tem tenant, e não por um utilizador do tenant. Se algum lançamento ficasse sem tenant, o critério BAIXA (tenant do utilizador) não o identificaria.
4. **Turnos de caixa:** nenhum; as vendas não têm `cash_shift_id`.
5. **Stock:** o saldo global do produto #3 (2 500 − 470 = 2 030) bate com os movimentos. `product_branches` está vazia, porque as três vendas usaram a baixa global (motivo "Venda (via …)").
6. **Dados sensíveis na cópia:** a cópia tem hashes de palavras-passe, tokens de sessão persistente e, numa definição (`cloud_sync_token`), a chave de licença em texto simples. O ficheiro e a cópia devem ser tratados como confidenciais.

### 4.3 Inferências (não confirmadas)

- **Origem da divergência de datas:** o código actual (`FinancialService::syncSaleTransaction`) usa `sale_date` como data do recebimento, e a venda #3 confirma esse comportamento. As vendas #1 e #2 sugerem que foram lançadas por outro caminho ou por uma versão anterior do código. `updated_at = created_at` nessas vendas indica que não foram editadas depois.
- **Contas sem tenant:** foram criadas a 2026-12-03 13:58:57, à hora da instalação, pelas migrações (ver §6). Nunca receberam movimentos nesta instalação.

### 4.4 Não identificado

- A causa da divergência de datas das vendas #1 e #2.
- A versão do código em produção, que o dump não contém.
- Se existem outras bases de produção, por exemplo instalações offline de clientes. Este relatório cobre apenas a cópia fornecida.

## 5. Resultados sintéticos (não são dados de produção)

O cenário sintético da C6.1 (`docs/FINANCIAL-DATA-RECONCILIATION.md` §1.4) continua a ser a única evidência de que as consultas detectam anomalias. Na cópia de produção não houve anomalias a detectar.

## 6. C7.4 — Proposta: contas globais e provisionamento (NÃO aprovada, nada alterado)

### 6.1 Situação no código

| Origem | Efeito |
|---|---|
| `2026_04_15_120000_add_financial_account_id_to_expenses_table` | numa tabela vazia, insere `caixa-principal` e `carteira-movel` **sem tenant** |
| `2026_04_28_120000_restore_bank_account_if_missing` | se não existir o slug, insere `conta-bancaria` **sem tenant**; acontece sempre numa base nova. A documentação C6 atribuía esta conta à migração 04_15; foi corrigida |
| `2026_09_15_180000_ensure_emola_and_mpesa_accounts_per_branch` | cria contas apenas para as filiais que existem no momento da migração; numa instalação nova não cria nenhuma |
| Registo (`RegisterController`) e `CreateClientTenant` | criam `caixa-principal` e `carteira-movel` por tenant e filial principal, com `create` (não idempotente) |
| `OfflineSetupCommand` | cria só `caixa-principal` (`firstOrCreate` por tenant e slug); não cria carteira móvel |
| **Consola do dono** (`TenantControlCenterController::store`) | cria tenant e filial **sem contas** |
| **Nova filial** (`BranchController::store`) | cria a filial **sem contas** |

Consequência para os dois últimos casos: desde o C5, uma venda numa empresa criada pela consola do dono, ou numa filial nova, não encontra conta. O recebimento não é lançado e fica registado um erro no log. Antes do C5, o recebimento ia parar às contas globais.

### 6.2 Proposta

1. **Provisionamento único e idempotente.** Um novo `TenantFinancialAccountProvisioner::ensureDefaults(tenant, branch)`:
   - `firstOrCreate` por `(tenant_id, branch_id, slug)` para `caixa-principal` e `carteira-movel`, com saldo 0;
   - nunca altera contas existentes;
   - chamado no registo, em `CreateClientTenant`, em `OfflineSetupCommand`, na consola do dono e na criação de filiais.
2. **Instalações existentes:** comando `finances:ensure-accounts {--tenant=} {--dry-run} {--force}`. Lista as contas em falta por tenant e filial e só as cria com `--force`, depois de aprovado. Não mexe em saldos nem em lançamentos.
3. **Instalações novas:** deixar de criar contas sem tenant. Há duas opções:
   - **(a) recomendada:** tornar as inserções das migrações 04_15 e 04_28 inactivas. Só afecta bases novas, porque o Laravel não volta a correr migrações já registadas. Exige aprovar a alteração de migrações antigas;
   - (b) manter as migrações e acrescentar uma migração posterior que desactiva as contas sem tenant (ver 4). A instalação nova fica com três contas inactivas.
4. **Bases com contas já criadas:** **desactivar, nunca apagar**, as contas sem tenant que cumpram todas as condições:
   - nenhum lançamento, incluindo eliminados;
   - `current_balance` e `opening_balance` iguais a 0;
   - nenhuma referência em `expenses`, `cash_shifts` ou `salary_payments`.

   Uma conta sem tenant que tenha movimentos fica intacta e segue o plano C6.2. **Na cópia observada as contas #1, #2 e #3 cumprem as quatro condições**: as despesas apontam para #4 e #5, e `cash_shifts` e `salary_payments` estão vazias.
5. **Integridade:** índice único `(tenant_id, branch_id, slug)`, só depois de uma consulta de duplicados. Na cópia não há duplicados. O MySQL aceita vários NULL num índice único, por isso as contas sem tenant não o impedem.
6. **Testes:**
   - uma instalação nova não tem contas sem tenant;
   - provisionar duas vezes dá o mesmo número de contas;
   - uma empresa criada pela consola do dono e uma filial nova têm contas;
   - o dry-run não escreve;
   - a desactivação ignora contas com movimentos ou referências;
   - validação em MySQL 5.7, o motor de produção.
7. **Dependências:** toca na consola do dono (Workstream B) e na criação de filiais. Desactivar contas é uma alteração de dados em produção e precisa de autorização própria.

## 7. C7.5 — Data da migração `2026_12_20_100000_add_idempotency_key_to_debt_payments_table`

- **Foi intencional?** Não, no sentido de data real. A migração foi criada a 2026-12-19, no commit `ff5511f`, e o prefixo foi escolhido para ordenar depois de `2026_12_19_110000`. Usar o dia seguinte foi um desvio da convenção (data e hora de criação).
- **A ordenação está correcta?** Sim. O Laravel ordena pelo nome. Face à cópia de produção, cuja última migração é `2026_12_03_123000`, ficam pendentes e correm por esta ordem:
  1. `2026_12_19_100000_create_sale_adjustment_audits_table`
  2. `2026_12_19_110000_create_offline_sync_attempts_table`
  3. `2026_12_20_100000_add_idempotency_key_to_debt_payments_table`

  Não dependem umas das outras, e nenhuma das outras migrações pendentes toca em `debt_payments`.
- **Há risco de conflito?** Baixo. Uma migração criada mais tarde com um carimbo anterior, por exemplo `2026_12_19_…`, corre normalmente em bases existentes, mas fica numa ordem diferente em instalações novas. Só seria um problema se dependesse da coluna `idempotency_key`.
- **Deve mudar antes da produção?** Recomenda-se renomear para `2026_12_19_120000_add_idempotency_key_to_debt_payments_table.php` **antes do merge e antes de qualquer execução fora de testes**. Neste momento é seguro:
  - só correu em bases descartáveis de teste;
  - não consta da cópia de produção;
  - a base de desenvolvimento não foi consultada (por autorização), portanto o seu estado é **desconhecido**.

  Se já tiver corrido em algum ambiente, renomear exige actualizar a linha correspondente na tabela `migrations` desse ambiente. **Não renomeado; aguarda aprovação.**
- **Motor:** a produção usa **MySQL 5.7 (Percona 5.7.44)** e não MySQL 8.0. As três migrações pendentes **não foram validadas em MySQL 5.7**. O MySQL 5.7 está fora de suporte oficial desde Outubro de 2023.

## 8. Riscos e limitações

1. A cópia representa um único tenant com 6 lançamentos. O resultado não se pode generalizar a outras bases, por exemplo instalações offline.
2. O ficheiro de consultas não confere despesas nem datas. Proposta, não aplicada: acrescentar Q7d (despesas vs `expense_payment`) e Q10 (data do documento ≠ data do lançamento).
3. Divergência de datas nas vendas #1 e #2, sem causa identificada.
4. Contas em falta nos tenants da consola do dono e nas filiais novas (§6.1).
5. Consultas e migrações não validadas em MySQL 5.7 real.
6. A cópia contém dados pessoais e segredos e deve ser apagada do ambiente de auditoria quando já não for precisa.
