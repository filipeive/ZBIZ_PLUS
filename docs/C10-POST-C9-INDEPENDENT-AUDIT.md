# C10 — Auditoria independente e validação pós-C9

**Data:** 2026-12-19 · **Ramo:** `feature/security-data-integrity` · **Base auditada:** `8716943`
**Âmbito:** verificação independente das correcções C9.1–C9.5 (Phase A), compatibilidade de base de dados, regressões operacionais e riscos remanescentes.
**Regra desta fase:** não foram feitas correcções funcionais. Foram acrescentados apenas testes isolados e documentação. Os achados novos ficam documentados com evidência e uma proposta de correcção, à espera de autorização.

---

## 1. Resumo executivo

As cinco correcções C9 estão no código e, nos caminhos para que foram desenhadas, funcionam. A auditoria independente encontrou formas de as contornar e riscos que o C9 não cobria. Isto impede declarar a Phase A concluída do ponto de vista de segurança:

| ID | Severidade | Resumo |
|---|---|---|
| C10-F03 | **Crítico (potencial)** | `SuperAdminSeeder` cria o super admin com uma palavra-passe por omissão escrita no código e publicada no README. Cada `db:seed` repõe essa palavra-passe e imprime-a na consola. O guia de instalação manda correr `db:seed --force`. **Não verificado em produção** (acesso proibido nesta fase). |
| C10-F01 | **Alto** | O C9.2 pode ser contornado em MySQL/MariaDB. `POST /admin/settings` aceita `CLOUD_SYNC_TOKEN`, `"cloud_sync_token "` ou `Cloud_Sync_Url`. O middleware só remove as chaves exactas, mas a colação `utf8mb4_unicode_ci` trata estas variantes como a mesma chave e sobrescreve o token e o URL do tenant sem `manage_integrations`. |
| C10-F02 | **Alto** | Quem tem `manage_settings` concede a si próprio `manage_integrations` via `role_permissions` (`POST /settings`), em todos os motores. A separação de permissões do C9.2 fica sem efeito. |
| C10-F09 | **Alto** | A página `/profile`, sem permissão específica, mostra a chave de licença completa a qualquer utilizador do tenant (por exemplo, um caixa). Essa chave autentica o ingest da nuvem, mesmo expirada. Contradiz a garantia C9.2 de que "o segredo nunca chega ao browser". |
| C10-F10 | **Alto (multi-empresa)** | `GET /admin/logs` e `DELETE /admin/logs/clear` lêem e apagam o `laravel.log` **global**. O administrador da empresa A vê linhas de B e pode apagar o log da plataforma. |
| C10-F04 | Médio | Um lote rejeitado pela nuvem (HTTP 4xx/5xx) ou uma falha de rede termina com código 0 e a interface mostra "sucesso". Os dados não se perdem. |
| C10-F08 / E4 | Médio | Numa instalação com uma só empresa, ficheiros antigos são adoptados como backup do tenant sem prova do conteúdo, e o dump do tenant inclui linhas sem `tenant_id` (como o super admin). |
| C10-E2 | Médio | Os tokens Sanctum não expiram. Não são revogados ao mudar a palavra-passe nem ao desactivar a conta. Uma conta desactivada continua a ler `/api/v1/dashboard/*`. |
| C10-E1 | Médio | O `license_meta` da resposta de sync não é assinado e prolonga a licença local. Continuam os riscos C8-04 a C8-09. |
| C10-F05 / F06 / F07 | Baixo | O limite de resposta só é aplicado via Content-Length. `HTTP(S)_PROXY` no ambiente anula a fixação de IP. O ingest aceita o token na query string. |

A compatibilidade com **Percona/MySQL 5.7.44 está NÃO VALIDADA EM EXECUÇÃO**: não há Docker, Podman nem um binário 5.7 disponível. Foi validada em execução a MariaDB 10.11.14 (suite completa, migração existente, rollback e reaplicação do C9).

**Conclusão:** **NÃO APTO** para produção (ver §13).

---

## 2. Estado inicial

| Item | Esperado | Observado |
|---|---|---|
| HEAD | `8716943` | `8716943` ✔ |
| Ramo | `feature/security-data-integrity` | ✔ |
| Base C9 anterior | `e79af7f` | presente no histórico ✔ |
| Ramo de auditoria | `b0c9c63` | `feature/product-maturity-audit` = `b0c9c63` ✔ |
| Worktree kilo | `b0e43aa` | `b0e43aa` (detached) ✔ |
| Working tree | só os 10 ficheiros preservados + `__pycache__/`, `marketing/` | ✔ |
| Checksums dos 10 preservados | iguais ao registo da Phase 1 | 10/10 OK ✔ |

O estado inicial correspondia ao esperado. O mesmo controlo no fim deu os mesmos resultados (§8.4).

---

## 3. Metodologia

1. **Leitura do código** dos fluxos C9 (`app/Support/Sync/*`, `SecretSettings`, `ProtectIntegrationSettings`, `SyncSettingsController`, `SettingsPageController`, `BackupService`, `BackupController`, `SyncPushCommand`, `SyncIngestController`, `Api/V1/AuthController`) e de todos os caminhos alternativos que escrevem ou lêem as mesmas chaves (`grep` de `cloud_sync_token`, `cloud_sync_url`, `services.sync.token`, `key_code`, `Setting::`).
2. **Varrimento de rotas** dentro da aplicação: para cada rota, `class_exists` e `method_exists`, mais a lista das rotas que chegam ao `AdminController`.
3. **Testes de ataque executados**, não apenas inspecção:
   - servidores HTTP locais controlados (`php -S 127.0.0.1:<porta efémera>`) com curl real;
   - nomes sintéticos `*.c10.test` que não existem no DNS: só são alcançados se o IP validado for fixado (prova directa de `CURLOPT_RESOLVE`);
   - nenhum pedido a serviços externos.
4. **Execução em dois motores:** SQLite `:memory:` e uma MariaDB 10.11.14 descartável (datadir no scratchpad, porta 3399, base `zbiz_phase1_test`; a ligação efectiva é verificada por um teste-sonda antes de cada execução).
5. **Testes de caracterização:** cada achado tem um teste que afirma o comportamento **actual** (inseguro), marcado `CARACTERIZAÇÃO C10-Fxx`. Passa hoje e deve ser invertido quando a correcção for autorizada, como no C8.
6. **Controlo de integridade** no início e no fim: checksums dos preservados, de `__pycache__/` e `marketing/`, do backup real em `storage/app/backups`, dos commits de referência e do `laravel.log` real (o teste de logs usa armazenamento temporário).

Testes novos (grupo `c10-audit`, 35 testes):

| Ficheiro | Conteúdo |
|---|---|
| `tests/Feature/Security/C10SyncHttpLocalServerTest.php` | Matriz SSRF/fixação/redireccionamento/limites com curl real; sync-push ponta a ponta (sucesso, falhas, `license_meta`) |
| `tests/Support/C10/sync-router.php` | Router do servidor local (regista só o sha256 do token) |
| `tests/Feature/Security/C10SettingsBypassAuditTest.php` | C9.2: controlos positivos, F01 (dependente do motor), F02, F09 |
| `tests/Feature/Security/C10AuthLifecycleAuditTest.php` | A5, E2, A1 (query string), E3 (rota sem método), F03, F10 |
| `tests/Feature/Security/C10BackupAuditTest.php` | Matriz de identificadores/travessia em backups, F08, E4 |

---

## 4. Revisão C9.1–C9.5

### 4.1 C9.1 — Token mestre

| Verificação | Resultado | Evidência |
|---|---|---|
| Sem token fixo nem fallback | ✔ nos caminhos activos. `config/services.php` não tem valor por omissão; `MasterSyncToken::configured()` recusa vazio e o antigo valor público (comparado por sha256). | `MasterSyncTokenTest`, C8-01 invertido |
| Falha fechada sem `CLOUD_SYNC_TOKEN` | ✔ O ingest devolve 401 sem token, com token vazio e com token arbitrário. | `C10AuthLifecycleAuditTest::test_ingest_rejects_missing_and_wrong_tokens_when_master_unset` |
| Comparação em tempo constante | ✔ `hash_equals` em `MasterSyncToken::matches`. A procura de licença por `key_code` é uma consulta SQL, que não é tempo constante (aceitável, porque a chave tem alta entropia). | código |
| Sem exposição em logs/respostas | ✔ para o token mestre. ✘ para a chave de licença: está em claro na BD e nos logs de auditoria (C8-06/07) e é visível em `/profile` (**C10-F09**). | testes C8, F09 |
| Sem envio sem credencial | ✔ `SyncPushCommand` não envia e termina em FAILURE. O token do ambiente só vai para o host de `CLOUD_SYNC_URL`. | `MasterSyncTokenTest`, `SyncTargetPolicyTest` |
| Sem caminho alternativo que aceite o token antigo | ✔ em caminhos alcançáveis. Os métodos mortos `AdminController::pushBackupToCloud` (l. 481) e `testSyncConnection` (l. 578) ainda têm o fallback literal antigo, mas **não têm rota** (varrimento de rotas). Risco residual: `SettingsPageController` herda de `AdminController`, por isso uma rota futura para esses métodos reactivaria o fallback. | varrimento §3.2 |
| CLI/API/serviços consistentes | ✔ `SyncPushCommand`, `BackupCloudPushCommand`, `CloudBackupUploader` e `SyncConnectionController` usam `SyncCredentials` e `SyncTargetPolicy`. `OfflineSetupCommand` só escreve o token quando é passado. | código |
| Token fora do URL | Cliente ✔ (só cabeçalho `X-Sync-Token`). Servidor ✘: o ingest e o `uploadBackup` também aceitam `sync_token` no corpo **e na query string** (**C10-F07**). | `test_characterization_ingest_accepts_token_in_query_string` |

**Estado C9.1: CORRIGIDO**, com o residual baixo F07 e o risco de reactivação do código morto.

### 4.2 C9.2 — SecretSettings e permissões

| Verificação | Resultado |
|---|---|
| O segredo nunca chega ao browser | ✔ token de sync em `/settings` e `/api/admin/settings`; `Tenant::$hidden = ['settings']`. ✘ **chave de licença** em `/profile` (**C10-F09**). |
| Valor mascarado não reconstrói o segredo | ✔ Só o estado "Configurado" e os 4 últimos caracteres da licença em `/settings`. |
| Sem `manage_integrations` não vê nem altera | Ver: ✔. Alterar: ✘ em MySQL/MariaDB via variantes de chave (**C10-F01**) e em todos os motores via auto-concessão (**C10-F02**). |
| Protecção no servidor | ✔ middleware e permissão de rota. Mas o middleware é uma lista negra de chaves exactas, e `AdminController::saveSettings` (l. 232) grava **qualquer chave** de `$request->all()`. |
| Endpoints antigos que alteram segredos | `POST /settings` e `POST /admin/settings` filtram as chaves exactas. Não há outro endpoint. `LicenseService` (l. 303–313) escreve `cloud_sync_token`/`cloud_sync_url` ao activar uma licença: legítimo, mas fora do controlo `manage_integrations`. |
| Admin / gerente / caixa / super admin | Admin e super admin têm todas as permissões. O gerente sem `manage_integrations` é recusado no endpoint dedicado (403 JSON, redirect com erros no web), mas contorna-o via F01/F02. O caixa não acede a `/settings`, mas vê a licença em `/profile`. |
| Instalações existentes | Sem bloqueio indevido. `manage_integrations` está em `introduced_permissions` e nos padrões do admin, e `isAdmin()` concede tudo. Só perdem o acesso os papéis não-admin que antes configuravam o sync (comportamento pretendido). Não há migração de permissões. |

**Estado C9.2: PARCIALMENTE CORRIGIDO** (F01, F02, F09).

### 4.3 C9.3 — SSRF/DNS

Ver a §5. **Estado: CORRIGIDO para o modelo de ameaça "destino controlado pelo tenant"**, com residuais baixos (F05, F06) e o efeito de F01/F02, que permite a um gerente escolher **outro host da allowlist**.

### 4.4 C9.4 — Backups

Ver a §6. **Estado: CORRIGIDO para servidores com várias empresas.** Fica **PARCIAL** em instalações com uma só empresa (F08, E4).

### 4.5 C9.5 — Registo público da API

| Verificação | Resultado | Evidência |
|---|---|---|
| Resposta consistente / sem enumeração | ✔ `register` devolve sempre 403 sem validar. O login API dá a mesma resposta (422) para email inexistente e palavra-passe errada. | `ApiRegistrationTest`, `test_api_login_gives_same_answer_for_unknown_email_and_wrong_password` |
| Sem escolha arbitrária de tenant | ✔ `register` ignora `tenant_id`; `updateProfile` só aceita `name`/`email`/`phone` (testado com `tenant_id`, `role_id` e `is_active` injectados). | `test_api_update_profile_cannot_change_tenant_role_or_status` |
| Rate limit | ✔ login `throttle:10,1` (11.º pedido devolve 429); register, forgot e reset `throttle:5,1`; login web com 5 tentativas (`LoginRequest`). | `test_api_login_is_rate_limited` |
| Rotas alternativas | O registo web (`RegisterController`, público) continua a criar empresa e admin (intencional). `POST /register/verify-admin` aponta para um método inexistente (HTTP 500, ver E3). | varrimento |
| Regressões | Nenhuma. Registo web, criação de utilizadores pelo admin e login API passam nas suites. | §8 |
| Observação | Login timing: sem `Hash::check` quando o email não existe, o que permite enumeração por tempo (Baixo). `forgot`/`reset` da API continuam a devolver um falso sucesso (R14). | código |

**Estado C9.5: CORRIGIDO.**

---

## 5. SSRF/DNS — matriz de ataque

Executada com curl real contra servidores locais (`C10SyncHttpLocalServerTest`) e com o resolvedor de testes (`SyncTargetPolicyTest`, 28 casos C9). Nos testes locais, `allow_private_targets=true` é necessário para alcançar 127.0.0.1. O teste "loopback por omissão" prova o bloqueio sem essa opção.

| # | Ataque | Esperado | Observado | Estado |
|---|---|---|---|---|
| 1 | `file://`, `ftp://` (testados); `gopher://`, `dict://` (por código: só `http`/`https` são aceites) | recusa | recusa (`Protocolo não permitido`) | ✔ C9 |
| 2 | `http://` para host não listado em `SYNC_INSECURE_HTTP_HOSTS` | recusa | recusa | ✔ C9 |
| 3 | `https://user:pass@host` | recusa | recusa | ✔ C9 |
| 4 | Host fora da allowlist, sufixo (`zbizplus.online.evil.tld`), subdomínio (`a.zbizplus.online`), prefixo (`evilzbizplus.online`) | recusa | recusa (igualdade exacta, minúsculas, ponto final removido) | ✔ C9 |
| 5 | Porta diferente no mesmo host autorizado | — | **aceite**: a allowlist não restringe a porta | Informativo |
| 6 | IP literal privado, loopback, link-local, CGNAT, 198.18/15, multicast, reservado; `::1`, `fc00::/7`, `fe80::/10`; `::ffff:127.0.0.1` | recusa | recusa | ✔ C9 |
| 7 | Nome autorizado que resolve (também) para IP interno | recusa | recusa (todos os A/AAAA verificados) | ✔ C9 |
| 8 | Loopback por omissão (sem `SYNC_ALLOW_PRIVATE_TARGETS`) | recusa antes de qualquer ligação | recusa; o servidor local não recebeu nada | ✔ C10 |
| 9 | DNS rebinding (segunda resolução diferente) | ligação ao IP validado | O nome `.test` não existe no DNS e mesmo assim o pedido chegou ao IP fixado, com `Host` correcto: a ligação usa o IP validado e não há segunda resolução | ✔ C10 |
| 10 | Redirect 302 para outro host/porta | não seguir; token não reenviado | 302 devolvido; o segundo servidor não recebeu nada | ✔ C10 |
| 11 | Destino `https` servido em `http` (downgrade) | falha; token não enviado em claro | falha TLS; nenhum pedido registou o token | ✔ C10 |
| 12 | Resposta com Content-Length acima de `SYNC_MAX_RESPONSE_BYTES` | recusa | excepção, resposta recusada | ✔ C10 |
| 13 | Resposta grande **sem** Content-Length | recusa | **aceite**: 2 MiB lidos com um limite de 1 MiB | ✘ **C10-F05** |
| 14 | Servidor lento | timeout | timeout total aplicado (< 5 s com timeout 2 s) | ✔ C10 |
| 15 | `HTTP_PROXY`/`HTTPS_PROXY` no ambiente do processo | fixação mantida | **o pedido vai para o proxy** (pedido em forma absoluta), que resolve o nome por si e recebe o token | ✘ **C10-F06** |
| 16 | URL/token enviados pelo browser no teste de ligação | ignorados | ignorados (C8-03 invertido) | ✔ C9 |
| 17 | Token no URL do pedido de saída | nunca | nunca: só no cabeçalho | ✔ C10 |
| 18 | Logs | sem token | sem token. O corpo da resposta de erro da nuvem é registado por inteiro (`SyncPushCommand` l. 339) e mostrado na interface (truncado a 200 caracteres) | Baixo |
| 19 | Destino muda entre validação e execução | não pode | o destino é lido da configuração do servidor, validado e fixado no mesmo objecto `SyncTarget` | ✔ |
| 20 | Gerente (sem `manage_integrations`) muda o destino | recusa | **aceite em MySQL/MariaDB (F01) e via F02**, mas limitado aos hosts da allowlist | ✘ F01/F02 |

Notas:
- **TLS:** a verificação de certificado é a predefinição do Guzzle (`verify=true`) e não é desactivada em nenhum ponto. O caso 11 confirma que não há downgrade.
- **Fixação:** usa `ips[0]`. Todos os IPs são validados antes, por isso qualquer um seria aceitável. A fixação depende do handler curl. PHP 8.4 com curl 8.20 confirmado; sem a extensão curl, o Guzzle usaria o stream handler e `CURLOPT_RESOLVE` seria ignorado. Não existe fallback explícito que recuse o envio nesse caso (Informativo).

---

## 6. Isolamento de backups

| Verificação | Resultado | Evidência |
|---|---|---|
| Listar, ver, descarregar, apagar e enviar entre tenants | 404 para uuid alheio, uuid de plataforma, nome de ficheiro, id numérico, uuid em maiúsculas, uuid inexistente e `..%2F..%2Fsecret.env` (download, delete, cloud-push); nenhum ficheiro ou registo alterado | `C10BackupAuditTest::test_foreign_identifiers_filenames_and_traversal_are_rejected_on_every_action`, `BackupIsolationTest` |
| UUID não é autorização | ✔ `canAccess` compara `scope` e `tenant_id` com o utilizador | código + testes |
| Nome de ficheiro não é autorização / travessia | ✔ `Str::isUuid` antes da consulta; `pathFor` usa `basename` | idem |
| Backups de plataforma | só o super admin os vê; nunca são enviados para a nuvem | `BackupIsolationTest` |
| Criação num servidor com várias empresas | o admin de um tenant não cria (só de plataforma pelo super admin) | `test_tenant_admin_cannot_create_backup_on_multi_tenant_server` |
| Restauro | **não existe endpoint de restauro** (só manual). O requisito "restauro respeita propriedade" não se aplica | varrimento de rotas |
| Caminhos indirectos de eliminação | não encontrados. Os métodos antigos `AdminController::deleteBackup`/`downloadBackup` não têm rota | varrimento |
| Auditoria | `UserActivity` sem conteúdo sensível (nome do ficheiro e id) | código |
| Backups reais | `storage/app/backups/backup_t1_2026-09-16_12-52-44.sql` com checksum inalterado antes e depois | §8.4 |
| **Instalação com uma só empresa** | ✘ **C10-F08**: um ficheiro antigo sem registo é adoptado como `tenant` só porque hoje existe uma empresa. O conteúdo não é inspeccionado (pode vir de quando havia várias empresas, ou ter sido copiado de outro servidor). ✘ **E4**: o dump do tenant inclui linhas sem `tenant_id`: super admin (hash), definições globais, sessões, `personal_access_tokens`, logs de licença | `test_characterization_legacy_file_is_adopted_as_tenant_backup_without_content_proof`, `test_characterization_sole_tenant_backup_ignores_tenantless_rows` |

Não é possível provar a propriedade de todas as linhas de um dump completo, por isso a solução segura proposta (§12) é falhar fechado: os ficheiros antigos ficam sempre como `platform`, e o backup de tenant exige uma classificação explícita ou um dump filtrado.

---

## 7. MySQL 5.7.44

| Item | Estado |
|---|---|
| Docker / Podman / mysqld 5.7 local | **ausentes** (`which docker podman` vazio; único servidor: MariaDB 10.11.14 do sistema, que não foi usado) |
| Percona/MySQL 5.7.44 | **NÃO VALIDADO EM EXECUÇÃO** |
| MariaDB 10.11.14 descartável: suite completa | 502 aprovados, 3 falhas pré-existentes (§8) |
| MariaDB 10.11.14: instalação existente → migração C9 → constraints → rollback só do C9 → reaplicação | ✔ `scripts/security/c9-migration-compat-check.sh` com `COMPAT_DB=zbiz_c10_compat_test` e `DB_SOCKET` apontado para a instância descartável: 71 migrações; `unique(filename)` e FK `tenant_id` recusam inserções inválidas; dados existentes intactos após o rollback; base apagada no fim |
| Outras migrações do ramo (`sale_adjustment_audits`, `offline_sync_attempts`, `idempotency_key` em `debt_payments`) | Executadas em MariaDB em base nova (suite). Sem validação dedicada de instalação existente nem de rollback: incluir na validação 5.7.44 |
| Análise estática para 5.7 | Sem `renameColumn`/`RENAME COLUMN` (MySQL ≥ 8.0), CHECK, colunas geradas, índices funcionais, `fullText`, defaults de expressão, CTE/`WITH`, funções de janela ou `JSON_TABLE` em `database/migrations` nem em `app/`. `backup_records.filename` é `varchar(191)` (índice seguro em utf8mb4) |
| Diferenças que exigem a validação real | Em 5.7 o tipo `JSON` é nativo (em MariaDB é alias de LONGTEXT); `ONLY_FULL_GROUP_BY` e o modo estrito; `utf8mb4_unicode_ci` PAD SPACE (**F01 deverá reproduzir-se em 5.7**, mas é inferência não executada) |

Procedimento reprodutível: correr o script acima contra uma instância 5.7.44 descartável (por exemplo `percona:5.7.44` num host com Docker), seguido de `php vendor/bin/pest -c <phpunit apontado à instância>`. O passo a passo está em `docs/C10-DEPLOY-READINESS-CHECKLIST.md` §3.

---

## 8. Regressão

### 8.1 Suites

| Suite | Antes (início C10) | Depois | Notas |
|---|---|---|---|
| SQLite completa | 467 aprovados, 3 ignorados | **501 aprovados, 3 ignorados** | +34 testes C10 no momento da execução completa. O 35.º (F10) foi executado isoladamente e passou |
| MariaDB 10.11.14 completa | 468 aprovados + 3 falhas (baseline C9) | **502 aprovados, 3 falhas** | As mesmas 3 falhas pré-existentes |
| Grupo `c8-characterization` | 12 | 12 aprovados | |
| Grupo `c9-security` | 70 + 1 ignorado | 70 aprovados + 1 ignorado | o ignorado é o dump real, que só corre em MySQL |
| Grupo `c10-audit` | — | 34 aprovados (SQLite) e 19/19 nos ficheiros executados em MariaDB | |

Falhas MariaDB, todas **pré-existentes** e com a mesma causa do C9:
- `SettingsUpdateTest::tenant and superadmin can update settings…`: `AdminController::updateSettings` usa `tenant_id ?? 1` para o super admin.
- `LocalCloudSyncTest` × 2: FK `license_keys.plan_id`, porque as fixtures usam um `plan_id` fixo que não existe em MariaDB.

Nenhuma expectativa ou fixture existente foi alterada.

### 8.2 Fluxos operacionais

| Fluxo | Resultado | Evidência |
|---|---|---|
| Login web / registo web de empresa / criação de utilizador pelo admin | ✔ | suites Auth, Registration e `CrossTenantUserAccessTest` |
| Configurar integração (endpoint dedicado) | ✔ admin; ✘ gerente contorna (F01/F02) | `SecretSettingsExposureTest`, `C10SettingsBypassAuditTest` |
| Sync local → nuvem (servidor local real) | ✔ sucesso marca `synced_at` | `test_sync_push_success_marks_records_as_synced` |
| Falhas de comunicação (500, 422, 302, ligação recusada) | ✔ os registos ficam pendentes (`synced_at` nulo) e são reenviados na próxima execução | `test_sync_push_failures_keep_records_pending` |
| Comunicação da falha | ✘ código 0 e "sucesso" na interface (**F04**) | `test_characterization_rejected_push_is_reported_as_success` |
| Backup: criar, enviar, listar, descarregar | ✔ (serviços com dumper falso; o dump real fica coberto pelo teste MySQL do C9) | `BackupIsolationTest`, `SingleTenantBackupTest`, `CloudBackupTest` |
| Dois tenants isolados | ✔ | suites de isolamento |
| Instalação offline | ✔ `OfflineSetupAndSyncModeTest`. Observação: o admin local é criado com uma palavra-passe por omissão quando falta `--admin-password` (E3) | |
| Sem token mestre | ✔ falha fechada (ingest 401; push FAILURE) | `MasterSyncTokenTest` |
| Destino não autorizado | ✔ recusa, código FAILURE | `SyncTargetPolicyTest` |

### 8.3 Compatibilidade

| Motor | Estado |
|---|---|
| SQLite | **VALIDADO** (suite completa) |
| MariaDB 10.11.14 | **VALIDADO** (suite completa + script de migração) |
| Percona/MySQL 5.7.44 | **NÃO VALIDADO EM EXECUÇÃO** |
| MySQL 8.0 | não avaliado; não se declara compatibilidade |

### 8.4 Integridade no fim

Checksums: 10/10 preservados OK. `__pycache__/` e `marketing/` iguais ao início (26 ficheiros). Backup real inalterado. `laravel.log` real inalterado no teste F10. HEAD `8716943` antes dos commits C10; `b0c9c63` e kilo `b0e43aa` inalterados. A MariaDB descartável foi parada; os servidores `php -S` de teste terminam no `tearDown`.

---

## 9. Configuração operacional

Documentada em `docs/C10-DEPLOY-READINESS-CHECKLIST.md` §1: `CLOUD_SYNC_TOKEN`, `CLOUD_SYNC_URL`, `SYNC_ALLOWED_HOSTS`, `SYNC_INSECURE_HTTP_HOSTS`, `SYNC_ALLOW_PRIVATE_TARGETS`, `SYNC_MAX_RESPONSE_BYTES`, `SUPERADMIN_PASSWORD` e as variáveis de proxy. O `.env.example` não foi alterado.

---

## 10. Riscos remanescentes (E1–E4)

### E1 — Licenciamento

| Risco | Severidade | Evidência | Estado |
|---|---|---|---|
| `verify-license` público devolve PII do tenant e o `sync_token` (= key_code) | Alto | C8-04 | aberto |
| Serial usado como token de ingest | Alto | C8-05, F09 | aberto |
| Serial em claro na BD e no log de auditoria; tentativa falhada regista a chave completa | Médio | C8-06, C8-07 | aberto |
| Licença expirada (status `active`/`issued` sem verificar `expires_at`) aceite no ingest e no `uploadBackup` | Alto | C8-05, F09 | aberto |
| Assinaturas sem key id: mudar a chave invalida tokens emitidos | Médio | C8-08 | aberto |
| `license_meta` da resposta de sync não assinado prolonga a licença local (risco real com `SYNC_INSECURE_HTTP_HOSTS` ou com um host da allowlist comprometido) | Médio | `test_characterization_unsigned_license_meta_extends_local_license` | **novo (C10)** |

### E2 — Sanctum

| Risco | Severidade | Evidência |
|---|---|---|
| Tokens sem expiração (`sanctum.expiration = null`) | Médio | `test_characterization_sanctum_tokens_have_no_expiration` |
| Mudar a palavra-passe não revoga os tokens (web e API) | Médio | C8-12, `test_characterization_password_change_does_not_revoke_existing_tokens` |
| Desactivar a conta não revoga os tokens; `/api/v1/auth/user` e `/api/v1/dashboard/*` (sem middleware de permissão) continuam acessíveis | Médio | `test_characterization_deactivated_user_token_is_not_revoked` |
| Nas rotas com permissão, a conta desactivada é recusada com HTTP 500 (`CheckPermissions` chama `Auth::logout()` no guard Sanctum, que não o suporta): falha fechada, mas como erro | Baixo | idem |
| Sem revogação administrativa (nenhum código apaga tokens excepto o logout) | Médio | `grep` |
| Rate limiting consistente | ✔ login, register, forgot e reset na API; login web | §4.5 |

### E3 — Código e rotas

| Risco | Severidade | Evidência |
|---|---|---|
| **`SuperAdminSeeder`**: palavra-passe por omissão no código (publicada no README); `updateOrCreate` repõe-na em cada `db:seed`; é impressa na consola; o guia de instalação manda `db:seed --force`; `OfflineSetupCommand` corre o `DatabaseSeeder` | **Crítico (potencial)** | `test_characterization_super_admin_seeder_uses_and_resets_code_default_password` (C10-F03) |
| `/admin/logs` e `/admin/logs/clear`: log global legível e apagável por qualquer admin de tenant (`view_logs`) | **Alto** (multi-empresa) | `test_characterization_tenant_admin_reads_and_clears_platform_wide_log` (C10-F10) |
| `POST /register/verify-admin` (público, `guest`) aponta para um método inexistente: HTTP 500 | Baixo | `test_characterization_register_verify_admin_route_points_to_missing_method` |
| Outras 17 rotas autenticadas apontam para métodos inexistentes (por exemplo `products/export/{format}`, `sales/{sale}/create-debt`, `suppliers/{supplier}`, `reports/export-pdf`, `admin/logs/export`): HTTP 500 | Baixo (funcional) | varrimento de rotas (§3) |
| Métodos mortos de `AdminController` (`createBackup`, `downloadBackup`, `deleteBackup`, `pushBackupToCloud`, `createAndPushBackup`, `testSyncConnection`) sem rota; dois mantêm o fallback do token antigo. Sem efeito hoje; risco de reactivação por herança (`SettingsPageController extends AdminController`) | Baixo | varrimento |
| `admin_registration_password` (`config/auth_permissions.php`) tem um valor por omissão mas **não é usado** por nenhum código | Informativo | `grep` |
| `OfflineSetupCommand`: admin local com palavra-passe por omissão quando falta `--admin-password`, sem obrigar a mudá-la | Médio | código (l. 219–220) |
| `AdminController.php` **não foi alterado** (ficheiro preservado) | — | checksums |

### E4 — Backup offline com contas sem empresa

O dump completo numa instalação com uma só empresa inclui o super admin (o hash e, com F03, uma palavra-passe conhecida), as definições globais, as sessões e os tokens. O administrador do tenant pode descarregá-lo. Numa instalação offline genuína, a máquina é do cliente e o impacto é **Médio**. Num servidor cloud que tenha, num dado momento, só uma empresa, a classificação automática entrega dados da plataforma ao tenant: **Alto**. Solução mais segura: §12-R6.

---

## 11. Problemas identificados

| ID | Sev. | Ficheiros / fluxo | Impacto | Teste |
|---|---|---|---|---|
| C10-F01 | Alto | `ProtectIntegrationSettings`, `AdminController::saveSettings` (l. 232), `POST /admin/settings`, colação `utf8mb4_unicode_ci` | Gerente sem `manage_integrations` troca o token e o URL de sync (MySQL/MariaDB). Pode desviar os dados da empresa para outra conta da nuvem (com uma chave de licença sua) ou bloquear o sync | `C10SettingsBypassAuditTest::test_characterization_*_variant` |
| C10-F02 | Alto | `AdminController::updateSettings` (l. 103–106), `POST /settings` | Quem tem `manage_settings` concede qualquer permissão, incluindo `manage_integrations`, a qualquer papel do tenant | `test_characterization_manage_settings_can_self_grant_manage_integrations` |
| C10-F03 | Crítico (potencial) | `database/seeders/SuperAdminSeeder.php` (l. 42, 55, 82), `INSTRUCOES_DE_INSTALACAO_E_USO.md` l. 85, README | Comprometimento total da plataforma se o seed tiver corrido sem `SUPERADMIN_PASSWORD`, ou se voltar a correr | `test_characterization_super_admin_seeder_uses_and_resets_code_default_password` |
| C10-F04 | Médio | `SyncPushCommand` (l. 331–346), `AdminController::syncPush` | O operador julga sincronizado o que ficou pendente; o atraso não é detectado | `test_characterization_rejected_push_is_reported_as_success` |
| C10-F05 | Baixo | `SyncHttp::for` (`on_headers`, l. 28) | Um host autorizado comprometido esgota a memória do worker | `test_characterization_body_without_content_length_bypasses_size_limit` |
| C10-F06 | Baixo | `SyncHttp` (proxy do ambiente) | Num ambiente com proxy, a fixação de IP e a protecção contra rebinding dependem do proxy, que recebe o token | `test_characterization_proxy_environment_overrides_ip_pinning` |
| C10-F07 | Baixo | `SyncIngestController` l. 114 e 653 | Token em query string fica em logs de acesso e proxies | `test_characterization_ingest_accepts_token_in_query_string` |
| C10-F08 | Médio | `BackupService::adoptLegacyFiles` | Dump antigo de outras empresas entregue ao tenant único | `C10BackupAuditTest::test_characterization_legacy_file_*` |
| C10-F09 | Alto | `resources/views/profile/edit.blade.php` l. 224 (`/profile`), `SyncIngestController` l. 122 e 661 | Qualquer utilizador do tenant obtém uma credencial de ingest válida mesmo expirada, e pode injectar vendas e stock na nuvem do tenant | `test_characterization_profile_page_reveals_license_key_that_authenticates_ingest` |
| C10-F10 | Alto | `AdminController::getLogs` (l. 256) e `clearLogs` (l. 278), rotas `routes/web.php` l. 661–663 (`view_logs`) | Fuga de dados entre empresas pelo log; apagamento de evidência forense | `test_characterization_tenant_admin_reads_and_clears_platform_wide_log` |

---

## 12. Recomendações (propostas técnicas; nenhuma aplicada)

**Antes da Phase B (bloqueantes):**
- **R1 (F03):**
  - O seeder deve falhar fora de `local`/`testing` quando `SUPERADMIN_PASSWORD` estiver ausente.
  - Usar `firstOrCreate`: a palavra-passe só é definida na criação e nunca reposta.
  - Nunca imprimir a palavra-passe.
  - Marcar a conta para mudança obrigatória da palavra-passe (o middleware `temp.password` já existe).
  - Tirar a palavra-passe do README (é um ficheiro preservado: precisa de autorização própria).
  - **O operador deve verificar já, fora desta auditoria, se o super admin de produção usa a palavra-passe por omissão.** Incluí-la na rotação da Phase B.
- **R2 (F01):**
  - Normalizar as chaves no middleware: `strtolower(trim())` e remover qualquer chave cuja forma normalizada pertença a `INTEGRATION_KEYS`.
  - Em `saveSettings`, aceitar só uma **allowlist** de chaves e o formato `^[a-z0-9_]+$`.
  - `AdminController.php` é um ficheiro preservado: implementar a correcção no middleware, ou mover a rota para um controlador novo.
- **R3 (F02):** alterar `role_permissions` deve exigir a permissão `manage_users` (ou ser exclusivo do admin), e ninguém deve poder conceder uma permissão que não tenha. `manage_integrations` deve ser concedível só pelo admin.
- **R4 (F09 + R9 do C8):**
  - Mostrar só o sufixo da licença em `/profile`.
  - Recusar licenças com `expires_at` no passado no ingest e no `uploadBackup`.
  - A prazo, separar o "token de sync" (aleatório, rotável, guardado como hash) da chave de licença.
- **R5 (F10):** os logs passam a ser exclusivos do super admin; para os tenants, usar uma vista filtrada de `UserActivity`.

**Antes do deploy:**
- **R6 (F08/E4):**
  - Os ficheiros antigos ficam sempre `platform`.
  - O backup `tenant` só existe com `installation_mode=offline`, confirmação explícita do operador, e um dump que exclua (ou pseudonimize) `users` sem `tenant_id`, `sessions`, `personal_access_tokens` e `password_reset_tokens`. Em alternativa, falhar fechado e só permitir backups de plataforma.
- **R7 (E2):**
  - Definir `sanctum.expiration`.
  - Revogar os tokens ao mudar a palavra-passe e ao desactivar a conta.
  - Acrescentar o middleware de conta activa ao grupo da API v1.
  - Corrigir `CheckPermissions` para guards sem estado (responder 403 em vez de chamar `logout()`).
- **R8 (F04):** devolver FAILURE quando um tenant falha (rejeição ou rede) e mostrar "pendente/erro" na interface.
- **R9 (F05/F06/F07):**
  - Limite de bytes efectivo com `CURLOPT_PROGRESSFUNCTION` ou leitura em stream com corte.
  - `'proxy' => ''` (ou proxy explícito e documentado) e recusar o envio quando o handler não for curl.
  - Aceitar o token só no cabeçalho.
- **R10 (E3):** remover ou implementar as 18 rotas sem método; apagar os métodos mortos com o fallback antigo (requer autorização para tocar no `AdminController`).
- **R11:** executar a validação Percona/MySQL 5.7.44 (§7) e incluir o teste F01 nessa execução.

---

## 13. Conclusão sobre prontidão

**NÃO APTO.**

Fundamentação:
1. **C10-F03** (Crítico potencial): pode existir uma credencial de super admin pública. Não foi possível verificar a produção (proibido nesta fase).
2. **C10-F01, F02, F09:** os objectivos do C9.2 (separação de permissões e segredo fora do browser) podem ser contornados por utilizadores autenticados do próprio tenant, com testes que o demonstram.
3. **C10-F10:** há fuga de dados entre empresas pelo log global num servidor com várias empresas.
4. **Percona/MySQL 5.7.44, o motor de produção indicado: NÃO VALIDADO EM EXECUÇÃO.**

Confirmado como corrigido: o fallback do token mestre (C9.1), o SSRF/DNS com destinos controlados pelo tenant (C9.3, com residuais baixos), o isolamento de backups num servidor com várias empresas (C9.4) e o registo público da API (C9.5).

**Antes da Phase B (rotação de credenciais) é preciso resolver:**
- R1 (F03): senão a rotação da palavra-passe do super admin é anulada pelo próximo `db:seed`.
- R2, R3 e R4: senão os tokens rodados voltam a poder ser substituídos ou lidos por utilizadores não autorizados.
- R5.
- Um mecanismo de revogação de tokens Sanctum (R7), sem o qual a invalidação controlada planeada no C8 §6 não pode ser executada de forma fiável.
- A validação em 5.7.44 (R11), antes de qualquer migração em produção.
