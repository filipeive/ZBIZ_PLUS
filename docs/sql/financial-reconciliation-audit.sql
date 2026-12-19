-- =============================================================================
-- ZBIZ+ — Auditoria de reconciliação financeira (C6.1)
--
-- SÓ LEITURA. Este ficheiro contém exclusivamente SELECT. Não altera contas,
-- transacções, saldos nem movimentos. Não atribui tenants.
--
-- Executar numa CÓPIA da base (exportação restaurada), nunca directamente em
-- produção. Sugestão (MariaDB/MySQL):
--   SET SESSION TRANSACTION READ ONLY;  START TRANSACTION;
--   SOURCE financial-reconciliation-audit.sql;
--   ROLLBACK;
-- (a sessão READ ONLY faz o servidor recusar qualquer escrita acidental.)
--
-- Compatível com MariaDB 10.11 (validado em base descartável). Não usa CTE nem
-- funções de janela. MySQL 8.0: sintaxe padrão, mas NÃO validado.
--
-- Referências polimórficas usadas pela aplicação (reference_type):
--   App\Models\Sale, App\Models\DebtPayment, App\Models\Debt,
--   App\Models\Expense, App\Models\SalaryPayment (reference_id pode ser NULL).
-- =============================================================================

-- Q1. Contas sem tenant, com utilização --------------------------------------
SELECT a.id                AS conta_id,
       a.name              AS conta,
       a.slug,
       a.branch_id,
       a.opening_balance,
       a.current_balance,
       COUNT(t.id)                                        AS transaccoes,
       COUNT(DISTINCT t.tenant_id)                        AS tenants_distintos_nas_transaccoes,
       SUM(CASE WHEN t.id IS NOT NULL AND t.tenant_id IS NULL THEN 1 ELSE 0 END) AS transaccoes_sem_tenant
FROM financial_accounts a
LEFT JOIN financial_transactions t ON t.financial_account_id = a.id
WHERE a.tenant_id IS NULL
GROUP BY a.id, a.name, a.slug, a.branch_id, a.opening_balance, a.current_balance
ORDER BY a.id;

-- Q2. Transacções sem tenant ------------------------------------------------
SELECT t.id AS transaccao_id, t.financial_account_id AS conta_id, a.tenant_id AS tenant_da_conta,
       t.type, t.direction, t.amount, t.status, t.deleted_at,
       t.reference_type, t.reference_id, t.user_id, t.transaction_date
FROM financial_transactions t
LEFT JOIN financial_accounts a ON a.id = t.financial_account_id
WHERE t.tenant_id IS NULL
ORDER BY t.id;

-- Q3. Contas usadas por mais de um tenant ------------------------------------
-- (tenant da transacção OU tenant do documento de origem, quando é uma venda)
SELECT a.id AS conta_id, a.name AS conta, a.tenant_id AS tenant_da_conta,
       COUNT(DISTINCT COALESCE(s.tenant_id, t.tenant_id)) AS tenants_distintos,
       GROUP_CONCAT(DISTINCT s.tenant_id) AS tenants_das_vendas,
       GROUP_CONCAT(DISTINCT t.tenant_id) AS tenants_das_transaccoes
FROM financial_accounts a
JOIN financial_transactions t ON t.financial_account_id = a.id
LEFT JOIN sales s ON t.reference_type = 'App\\Models\\Sale' AND s.id = t.reference_id
GROUP BY a.id, a.name, a.tenant_id
HAVING COUNT(DISTINCT COALESCE(s.tenant_id, t.tenant_id)) > 1
    OR SUM(CASE WHEN a.tenant_id IS NOT NULL AND COALESCE(s.tenant_id, t.tenant_id) <> a.tenant_id THEN 1 ELSE 0 END) > 0;

-- Q4. Transacções ligadas a vendas de outra empresa ou filial ----------------
SELECT t.id AS transaccao_id, t.financial_account_id AS conta_id,
       t.tenant_id AS tenant_transaccao, a.tenant_id AS tenant_conta, s.tenant_id AS tenant_venda,
       t.branch_id AS filial_transaccao, a.branch_id AS filial_conta, s.branch_id AS filial_venda,
       s.id AS venda_id, t.amount
FROM financial_transactions t
JOIN sales s ON t.reference_type = 'App\\Models\\Sale' AND s.id = t.reference_id
LEFT JOIN financial_accounts a ON a.id = t.financial_account_id
WHERE (t.tenant_id IS NULL OR t.tenant_id <> s.tenant_id)
   OR (a.tenant_id IS NULL OR a.tenant_id <> s.tenant_id)
   OR (a.branch_id IS NOT NULL AND s.branch_id IS NOT NULL AND a.branch_id <> s.branch_id)
ORDER BY t.id;

-- Q5. Movimentos sem origem identificável ------------------------------------
--  a) referência a documento que não existe (venda eliminada, pagamento apagado...)
SELECT t.id AS transaccao_id, t.financial_account_id AS conta_id, t.tenant_id, t.type, t.direction,
       t.amount, t.status, t.reference_type, t.reference_id, 'documento inexistente' AS problema
FROM financial_transactions t
LEFT JOIN sales s          ON t.reference_type = 'App\\Models\\Sale'        AND s.id  = t.reference_id
LEFT JOIN debt_payments dp ON t.reference_type = 'App\\Models\\DebtPayment' AND dp.id = t.reference_id
LEFT JOIN debts d          ON t.reference_type = 'App\\Models\\Debt'        AND d.id  = t.reference_id
LEFT JOIN expenses e       ON t.reference_type = 'App\\Models\\Expense'     AND e.id  = t.reference_id
WHERE t.reference_type IN ('App\\Models\\Sale','App\\Models\\DebtPayment','App\\Models\\Debt','App\\Models\\Expense')
  AND t.reference_id IS NOT NULL
  AND s.id IS NULL AND dp.id IS NULL AND d.id IS NULL AND e.id IS NULL
UNION ALL
--  b) tipo gerado pelo sistema mas sem referência (ou com tipo de referência desconhecido)
SELECT t.id, t.financial_account_id, t.tenant_id, t.type, t.direction, t.amount, t.status,
       t.reference_type, t.reference_id,
       CASE WHEN t.reference_type IS NULL THEN 'tipo de sistema sem referência'
            ELSE 'referência sem id ou tipo desconhecido' END
FROM financial_transactions t
WHERE (t.reference_type IS NULL AND t.type IN ('sale_receipt','expense_payment','money_debt_disbursement'))
   OR (t.reference_type IS NOT NULL AND t.reference_id IS NULL)
   OR (t.reference_type IS NOT NULL AND t.reference_type NOT IN
        ('App\\Models\\Sale','App\\Models\\DebtPayment','App\\Models\\Debt','App\\Models\\Expense','App\\Models\\SalaryPayment'))
ORDER BY 1;

-- Q6. Saldos por conta (saldo guardado vs saldo recalculado) -----------------
-- Recalculado = saldo de abertura + entradas - saídas, só transacções activas
-- (status <> 'reversed' e não eliminadas).
SELECT a.id AS conta_id, a.tenant_id, a.branch_id, a.name AS conta, a.opening_balance, a.current_balance,
       a.opening_balance
         + COALESCE(SUM(CASE WHEN t.direction = 'in'  THEN t.amount ELSE 0 END), 0)
         - COALESCE(SUM(CASE WHEN t.direction = 'out' THEN t.amount ELSE 0 END), 0) AS saldo_recalculado,
       a.current_balance - (a.opening_balance
         + COALESCE(SUM(CASE WHEN t.direction = 'in'  THEN t.amount ELSE 0 END), 0)
         - COALESCE(SUM(CASE WHEN t.direction = 'out' THEN t.amount ELSE 0 END), 0)) AS diferenca
FROM financial_accounts a
LEFT JOIN financial_transactions t
       ON t.financial_account_id = a.id AND t.status <> 'reversed' AND t.deleted_at IS NULL
GROUP BY a.id, a.tenant_id, a.branch_id, a.name, a.opening_balance, a.current_balance
ORDER BY a.tenant_id, a.branch_id, a.id;

-- Q6b. Movimentos activos por tenant da transacção, filial e conta -------------
SELECT t.tenant_id, t.branch_id, t.financial_account_id AS conta_id,
       SUM(CASE WHEN t.direction = 'in'  THEN t.amount ELSE 0 END) AS entradas,
       SUM(CASE WHEN t.direction = 'out' THEN t.amount ELSE 0 END) AS saidas,
       COUNT(*) AS transaccoes
FROM financial_transactions t
WHERE t.status <> 'reversed' AND t.deleted_at IS NULL
GROUP BY t.tenant_id, t.branch_id, t.financial_account_id
ORDER BY t.tenant_id, t.branch_id, t.financial_account_id;

-- Q7. Razão vs documentos de origem ----------------------------------------
--  a) vendas pagas (não crédito, não liquidação de dívida) sem recebimento activo ou com valor diferente
SELECT s.id AS venda_id, s.tenant_id, s.branch_id, s.payment_method, s.total_amount,
       COALESCE(SUM(t.amount), 0) AS recebido_no_razao,
       s.total_amount - COALESCE(SUM(t.amount), 0) AS diferenca
FROM sales s
LEFT JOIN financial_transactions t
       ON t.reference_type = 'App\\Models\\Sale' AND t.reference_id = s.id
      AND t.status <> 'reversed' AND t.deleted_at IS NULL AND t.direction = 'in'
WHERE s.payment_method NOT IN ('credit', 'debt_settlement')
GROUP BY s.id, s.tenant_id, s.branch_id, s.payment_method, s.total_amount
HAVING COALESCE(SUM(t.amount), 0) <> s.total_amount
ORDER BY s.id;

--  b) amortizações de dívida sem recebimento activo ou com valor diferente
SELECT dp.id AS pagamento_id, dp.debt_id, d.tenant_id, d.branch_id, dp.payment_method, dp.amount,
       COALESCE(SUM(t.amount), 0) AS recebido_no_razao,
       dp.amount - COALESCE(SUM(t.amount), 0) AS diferenca
FROM debt_payments dp
JOIN debts d ON d.id = dp.debt_id
LEFT JOIN financial_transactions t
       ON t.reference_type = 'App\\Models\\DebtPayment' AND t.reference_id = dp.id
      AND t.status <> 'reversed' AND t.deleted_at IS NULL AND t.direction = 'in'
WHERE dp.payment_method NOT IN ('credit', 'debt_settlement')
GROUP BY dp.id, dp.debt_id, d.tenant_id, d.branch_id, dp.payment_method, dp.amount
HAVING COALESCE(SUM(t.amount), 0) <> dp.amount
ORDER BY dp.id;

--  c) recebimentos em duplicado para o mesmo documento
SELECT t.reference_type, t.reference_id, COUNT(*) AS lancamentos_activos, SUM(t.amount) AS total
FROM financial_transactions t
WHERE t.reference_type IN ('App\\Models\\Sale', 'App\\Models\\DebtPayment')
  AND t.status <> 'reversed' AND t.deleted_at IS NULL AND t.direction = 'in'
GROUP BY t.reference_type, t.reference_id
HAVING COUNT(*) > 1;

-- Q8. Tabela de reconciliação ------------------------------------------------
-- Uma linha por transacção que exige atenção: sem tenant, numa conta sem tenant,
-- ou com tenant diferente do da conta/documento. O tenant "identificado" é uma
-- PROPOSTA; nada é atribuído.
SELECT
  t.financial_account_id                                   AS conta_id,
  t.id                                                     AS transaccao_id,
  COALESCE(doc.tenant_id, a.tenant_id, u.tenant_id)        AS tenant_identificado,
  COALESCE(doc.branch_id, a.branch_id, u.branch_id)        AS filial_identificada,
  CASE WHEN t.reference_type IS NULL THEN CONCAT('manual/sem referência (', t.type, ')')
       ELSE CONCAT(SUBSTRING_INDEX(t.reference_type, '\\', -1), ' #', COALESCE(t.reference_id, '?')) END AS origem,
  t.amount                                                 AS valor,
  CONCAT(t.direction, ' / ', t.type, ' / ', t.status)      AS natureza,
  CASE
    WHEN doc.tenant_id IS NOT NULL AND a.tenant_id IS NOT NULL AND doc.tenant_id <> a.tenant_id
      THEN 'documento e conta de tenants diferentes'
    WHEN doc.tenant_id IS NOT NULL THEN 'tenant do documento de origem'
    WHEN t.reference_type IS NOT NULL AND t.reference_id IS NOT NULL THEN 'documento de origem inexistente'
    WHEN a.tenant_id IS NOT NULL THEN 'tenant da conta (sem documento)'
    WHEN u.tenant_id IS NOT NULL THEN 'tenant do utilizador que lançou'
    ELSE 'nenhum'
  END                                                      AS criterio,
  CASE
    WHEN doc.tenant_id IS NOT NULL AND a.tenant_id IS NOT NULL AND doc.tenant_id <> a.tenant_id THEN 'CONFLITO'
    WHEN doc.tenant_id IS NOT NULL THEN 'ALTA'
    WHEN t.reference_type IS NOT NULL AND t.reference_id IS NOT NULL THEN 'NENHUMA'
    WHEN a.tenant_id IS NOT NULL THEN 'MEDIA'
    WHEN u.tenant_id IS NOT NULL THEN 'BAIXA'
    ELSE 'NENHUMA'
  END                                                      AS confianca,
  CASE
    WHEN doc.tenant_id IS NOT NULL AND a.tenant_id IS NOT NULL AND doc.tenant_id <> a.tenant_id
      THEN 'revisão manual: lançamento na conta de outra empresa'
    WHEN doc.tenant_id IS NOT NULL AND a.tenant_id IS NULL
      THEN 'transferir para a conta do tenant do documento (estorno + relançamento, plano C6.2)'
    WHEN doc.tenant_id IS NOT NULL
      THEN 'preencher tenant/filial da transacção (plano C6.2)'
    WHEN a.tenant_id IS NOT NULL
      THEN 'confirmar com o tenant; preencher tenant após confirmação'
    WHEN u.tenant_id IS NOT NULL
      THEN 'confirmar com o tenant do utilizador; até lá, conta transitória por reconciliar'
    ELSE 'conta transitória por reconciliar; não atribuir'
  END                                                      AS accao_recomendada
FROM financial_transactions t
LEFT JOIN financial_accounts a ON a.id = t.financial_account_id
LEFT JOIN users u ON u.id = t.user_id
LEFT JOIN (
    SELECT 'App\\Models\\Sale' AS rt, s.id AS rid, s.tenant_id, s.branch_id FROM sales s
    UNION ALL
    SELECT 'App\\Models\\DebtPayment', dp.id, d.tenant_id, d.branch_id FROM debt_payments dp JOIN debts d ON d.id = dp.debt_id
    UNION ALL
    SELECT 'App\\Models\\Debt', d.id, d.tenant_id, d.branch_id FROM debts d
    UNION ALL
    SELECT 'App\\Models\\Expense', e.id, e.tenant_id, e.branch_id FROM expenses e
) doc ON doc.rt = t.reference_type AND doc.rid = t.reference_id
WHERE t.tenant_id IS NULL
   OR a.tenant_id IS NULL
   OR t.tenant_id <> a.tenant_id
   OR (doc.tenant_id IS NOT NULL AND doc.tenant_id <> t.tenant_id)
ORDER BY confianca, t.financial_account_id, t.id;

-- Nota: a Q8 trata a atribuição de tenant. Duplicados, recebimentos em falta e
-- diferenças de valor (na conta certa) aparecem na Q7; desvios de saldo na Q6.
