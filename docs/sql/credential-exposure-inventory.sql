-- =====================================================================
-- ZBIZ+ — Inventário de credenciais antes da rotação (C8)
-- SÓ LEITURA. Devolve apenas CONTAGENS e datas, nunca valores de chaves,
-- tokens, hashes ou dados pessoais. Correr numa CÓPIA da base de dados,
-- numa sessão em modo só de leitura:
--   SET SESSION TRANSACTION READ ONLY;   (MySQL 5.7 / MariaDB)
-- Não usar em produção sem autorização explícita.
-- Compatível com MySQL 5.7 e MariaDB 10.x (sem CTE nem funções de janela).
-- =====================================================================

-- 1. Licenças por estado e validade (quantas o ingest ainda aceita)
SELECT status,
       COUNT(*)                                             AS total,
       SUM(expires_at IS NOT NULL AND expires_at < NOW())   AS expiradas,
       SUM(status IN ('active','issued'))                   AS aceites_pelo_ingest,
       SUM(status IN ('active','issued') AND expires_at < NOW()) AS aceites_mas_expiradas
FROM license_keys
GROUP BY status;

-- 2. Tenants com mais de uma licença aceite pelo ingest (vários tokens de sync válidos)
SELECT COUNT(*) AS tenants_com_varios_tokens_validos
FROM (SELECT tenant_id FROM license_keys
      WHERE status IN ('active','issued')
      GROUP BY tenant_id HAVING COUNT(*) > 1) t;

-- 3. cloud_sync_token por tenant: igual a um key_code? vazio? sem tenant?
SELECT
  COUNT(*)                                                           AS definicoes_cloud_sync_token,
  SUM(s.tenant_id IS NULL)                                           AS sem_tenant,
  SUM(s.value IS NULL OR s.value = '')                               AS vazias,
  SUM(EXISTS (SELECT 1 FROM license_keys l WHERE l.key_code = s.value)) AS iguais_a_um_key_code,
  SUM(EXISTS (SELECT 1 FROM license_keys l WHERE l.key_code = s.value
                                             AND l.tenant_id <> s.tenant_id)) AS key_code_de_outro_tenant,
  SUM(NOT EXISTS (SELECT 1 FROM license_keys l WHERE l.key_code = s.value)
      AND s.value IS NOT NULL AND s.value <> '')                      AS outro_valor_possivel_token_mestre
FROM settings s
WHERE s.`key` = 'cloud_sync_token';

-- 4. Chaves completas repetidas no log de auditoria (exposição em claro)
SELECT event,
       COUNT(*)                     AS linhas,
       SUM(key_code IS NOT NULL)    AS com_key_code
FROM license_audit_logs
GROUP BY event;

-- 5. Tokens Sanctum (API): total, sem expiração, sem uso recente
SELECT COUNT(*)                                                  AS tokens,
       SUM(expires_at IS NULL)                                   AS sem_expiracao,
       SUM(last_used_at IS NULL)                                 AS nunca_usados,
       SUM(last_used_at < NOW() - INTERVAL 90 DAY)               AS sem_uso_90_dias,
       COUNT(DISTINCT tokenable_id)                              AS utilizadores_com_token
FROM personal_access_tokens;

-- 6. Remember tokens ("lembrar-me") e tokens de redefinição de senha
SELECT COUNT(*) AS utilizadores, SUM(remember_token IS NOT NULL) AS com_remember_token FROM users;
SELECT COUNT(*) AS tokens_redefinicao_senha FROM password_reset_tokens;

-- 7. Sessões em base de dados (só relevante se SESSION_DRIVER=database)
SELECT COUNT(*) AS sessoes,
       SUM(user_id IS NOT NULL) AS autenticadas,
       FROM_UNIXTIME(MIN(last_activity)) AS mais_antiga,
       FROM_UNIXTIME(MAX(last_activity)) AS mais_recente
FROM sessions;

-- 8. Senhas temporárias ainda válidas
SELECT COUNT(*) AS temporarias, SUM(expires_at > NOW()) AS ainda_validas FROM temporary_passwords;
