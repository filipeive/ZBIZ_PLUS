# C13 — Auditoria de base de dados

Data: 2026-12-20. Base: HEAD `97ab995`.

**Método:**
- esquema gerado por `migrate:fresh` numa base **descartável** (MariaDB 10.11, `zbiz_test`/`zbiz_conc`, 60 tabelas);
- consultas a `information_schema`;
- leitura das migrações.

**Não houve nenhum acesso à base do servidor e nenhuma migração foi executada fora da base descartável.**

Plano de migração de motor já existente: `docs/C12B-DB-ENGINE-MIGRATION-PLAN.md`.

## Actualização de estado — remediação local pós-C13 (2026-12-20)

Esta secção foi acrescentada depois da auditoria. **O texto original abaixo mantém-se como registo da descoberta e da evidência.**

**Base local:** ramo `feature/security-data-integrity`, commits `fc61a91`…`c324384` (sem push, sem deploy).

**Detalhe técnico** (correcção, testes, mutações, riscos residuais): `docs/C13-P0-SECURITY-FIXES.md`.

**Reavaliação:** `agents/C13-SECURITY-REASSESSMENT.md`.

**Estados usados nesta actualização:**
- **OPEN:** por corrigir.
- **FIXED LOCALLY:** corrigido no código local; a validação está incompleta.
- **VERIFIED LOCALLY:** corrigido localmente, com testes que reproduzem o cenário original, que falham contra o código anterior e passam em SQLite e MariaDB.
- **VERIFIED IN PRODUCTION:** não usado; nada foi publicado.
- **ACCEPTED RISK:** risco aceite.
- **NOT VERIFIED:** não foi possível verificar.

O estado no servidor publicado (`c28ad5b` + alterações do dono) **não mudou**. Nenhuma correcção foi publicada, por isso todos os achados abaixo continuam abertos no servidor.

### Estado dos achados de base de dados
- **DB-01 a DB-10:** OPEN, sem alteração. Nenhuma migração nova; nenhum esquema alterado.
- **Nova observação de teste:** o SQLite trata `"coluna_inexistente"` como texto literal. Por isso FUN-10 (filtro por `categories.status`) passava em SQLite e falhava em MariaDB. Reforça P1-1 (CI com MariaDB).
- **Motor:** a recomendação mantém-se (MariaDB 10.11 LTS). A suite com as correcções passa em MariaDB 10.11 (806/806). Percona 5.7 e MySQL 8.4 continuam sem teste.

---

## 1. Resumo do esquema

| Indicador | Valor |
|---|---|
| Migrações | 71 (no servidor falta só `2026_12_23_100000`, do C12-B) |
| Tabelas | 60 |
| Chaves estrangeiras | 86 |
| Colunas FLOAT/DOUBLE | 0 |
| Valores monetários | DECIMAL(10–15, 2/3) |
| Tabelas com `deleted_at` | 4 (products, license_keys, debts, financial_transactions) |
| Migrações com `down()` vazio | 5 (ver C13-CONTINUITY-AUDIT) |

## 2. Achados

### DB-01 — `tenant_id` sem chave estrangeira e anulável nas tabelas centrais
- **Severidade:** Medium.
- **Evidência:**
  - `tenant_id` sem FK em `sales`, `products`, `financial_transactions`, `users`, `expenses`, `debts`, `stock_movements`, `settings` (consulta a `information_schema.KEY_COLUMN_USAGE`).
  - A coluna é anulável nestas mesmas tabelas.
- **Impacto:**
  - Linhas órfãs ou sem tenant são possíveis.
  - O isolamento depende só da aplicação; uma linha com `tenant_id` NULL é invisível para os tenants mas visível ao super admin e à consola (ARC-05).
- **Causa:** a multi-tenancy foi acrescentada depois da criação das tabelas.
- **Recomendação:**
  1. Medir no servidor (consulta só de leitura, autorizada) quantas linhas têm `tenant_id` NULL ou órfão.
  2. Corrigir os dados.
  3. Tornar `NOT NULL` e acrescentar FK, tabela a tabela, com migração reversível e janela de manutenção.
- **Teste necessário:** inserir uma linha sem tenant falha; a migração é reversível numa cópia da base.
- **Estado:** aberto.

### DB-02 — Outras referências sem FK
- **Severidade:** Low.
- **Evidência:** `financial_transactions.financial_account_id`, `debts.sale_id`, `sales.customer_id`, entre outras.
- **Impacto:** a integridade referencial depende do código; eliminações podem deixar órfãos.
- **Recomendação:** o mesmo procedimento de DB-01, por prioridade financeira.
- **Estado:** aberto.

### DB-03 — Sem índice único para o número de factura
- **Severidade:** Medium.
- **Evidência:** não há `UNIQUE (tenant_id, invoice_number)` em `sales`. Ver FUN-02.
- **Recomendação:** depois de verificar os duplicados, criar o índice.
- **Estado:** aberto.

### DB-04 — Unicidade global onde devia ser por tenant
- **Severidade:** Low.
- **Evidência:** `users.email` e `roles.name` são únicos em toda a plataforma.
- **Impacto:**
  - Uma pessoa não pode ter conta em duas empresas com o mesmo e-mail.
  - Um nome de papel personalizado colide entre tenants.
- **Recomendação:** é uma decisão de produto; documentar ou mudar para `(tenant_id, …)`.
- **Estado:** aberto (decisão).

### DB-05 — Faltam índices compostos para consultas por período
- **Severidade:** Medium (desempenho).
- **Evidência:**
  - Todos os `tenant_id` têm índice simples.
  - Não há `(tenant_id, sale_date)`, `(tenant_id, expense_date)` nem `(tenant_id, created_at)` em `stock_movements`/`financial_transactions`.
  - Os relatórios filtram sempre por tenant **e** período.
- **Impacto:** varrimento de todas as linhas do tenant à medida que o histórico cresce.
- **Recomendação:** acrescentar os índices compostos (migração não destrutiva). Medir com `EXPLAIN` antes e depois na base descartável.
- **Estado:** aberto.

### DB-06 — Eliminação física em dados financeiros e fiscais
- **Severidade:** High (ligado a FUN-01).
- **Evidência:**
  - `sales` e `sale_items` não têm `deleted_at`.
  - `SaleDeletionService` apaga as linhas.
  - `debt_payments`, `expenses` e `stock_movements` também não têm soft delete.
- **Recomendação:** anulação lógica para documentos fiscais (FUN-01); trilho de auditoria para o resto.
- **Estado:** aberto.

### DB-07 — Migrações com data futura e `down()` vazio
- **Severidade:** Low.
- **Evidência:**
  - Migrações `2026_12_21`–`2026_12_23` (hoje é 2026-12-20). A ordem funciona, mas uma migração criada hoje com a data real seria ordenada **antes** destas.
  - Cinco migrações têm `down()` sem efeito.
- **Recomendação:** novas migrações com data a partir de `2026_12_24`; documentar que essas 5 não se revertem e que o rollback é feito pelo backup.
- **Estado:** aberto.

### DB-08 — Transacções e bloqueios
- **Severidade:** Informational (positivo, com uma ressalva).
- **Evidência:**
  - Vendas, POS, sincronização, pagamentos de dívida e M-Pesa usam `DB::transaction` e `lockForUpdate`.
  - Os testes de concorrência em processos paralelos passam.
  - **Ressalva:** os caminhos antigos de pagamento de dívida (ARC-02) não usam bloqueio nem idempotência.
- **Estado:** aberto (ressalva).

### DB-09 — Consultas N+1 e carga em memória
- **Severidade:** Medium.
- **Evidência:** `ReportController@salesReport` carrega todas as vendas do período com itens (`->get()`), cerca de 38 consultas, mas a memória cresce linearmente (PERF-01). As exportações são `FromCollection`.
- **Recomendação:** agregação em SQL (`SUM`/`GROUP BY`) e `chunk`/`lazy` nas exportações.
- **Estado:** aberto.

### DB-10 — Compatibilidade SQL
- **Severidade:** Informational.
- **Evidência:**
  - A suite completa passa em MariaDB 10.11 nos modos Percona e nativo.
  - Não foram encontradas funções específicas do MySQL 5.7 (por exemplo, `GROUP BY` implícito): a suite passa com `ONLY_FULL_GROUP_BY` (Laravel `strict`).
  - O backup é compatível com MariaDB (C12-B, `--set-gtid-purged` condicional).
  - **MySQL 8.4 não foi testado.**

## 3. Motor de base de dados — comparação

**Situação:** o alojamento usa Percona Server 5.7.44, sem suporte (a linha 5.7 terminou em 2023).

**Fontes** (consultadas na fase C12-B/C13): endoflife.date, mariadb.org e o blog da Oracle.

| Critério | Percona 5.7.44 (actual) | MariaDB 10.11 LTS | MariaDB 11.4 LTS | MySQL 8.4 LTS |
|---|---|---|---|---|
| Suporte / correcções de segurança | **Terminado** | até fev. 2028 | até mai. 2029 | até abr. 2032 |
| Compatibilidade Laravel 12 | sim | sim (driver `mariadb`) | sim | sim |
| Validado com esta suite | em produção, sem suite | **702/702 (dois modos)** | não testado | não testado |
| Disponibilidade em cPanel partilhado | actual | comum (cPanel oferece MariaDB 10.x/11.x) | crescente | menos comum em partilhado |
| Custo | incluído no plano | normalmente incluído | normalmente incluído | pode exigir VPS |
| Operação | conhecida | semelhante; ferramentas `mariadb-dump` | semelhante | autenticação `caching_sha2_password` por omissão (verificar o PHP) |
| Backups | `mysqldump` actual | dump do 5.7 importa no 10.11 (validado no C12-B) | idem, não validado | dump do 5.7 → 8.4 exige revisão de colações (`utf8mb4_0900_ai_ci`) |
| Rollback | — | voltar ao 5.7 exige dump lógico (sem downgrade binário) | idem | idem |
| Risco de downtime | — | baixo, se a migração for feita pelo fornecedor com dump/restore | baixo/médio | médio |

**Recomendação:** **MariaDB 10.11 LTS** como alvo imediato.
- Já está validada com a suite completa e com reposição de backup.
- É a oferta habitual em cPanel.
- Avaliar 11.4 LTS depois, se o fornecedor a oferecer, para suporte até 2029.

A migração é feita pelo fornecedor ou por janela de manutenção com dump e restore, seguindo `docs/C12B-DB-ENGINE-MIGRATION-PLAN.md`. **Não foi executada nesta fase.**

Pré-requisito: um backup verificado e um ensaio de reposição (OPS-02).

## 4. Conclusão
O esquema guarda dinheiro correctamente (DECIMAL) e usa transacções onde importa.

Os riscos para produção são:
- a integridade referencial dependente só da aplicação (DB-01 e DB-02);
- a eliminação física de documentos fiscais (DB-06);
- a falta de índices compostos (DB-05);
- o motor sem suporte.
