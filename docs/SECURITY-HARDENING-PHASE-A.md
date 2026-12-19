# Endurecimento de segurança — Fase A (C9)

**Data:** 2026-12-19 · **Ramo:** `feature/security-data-integrity` · **Base:** `e79af7f`
**Âmbito:** as cinco vulnerabilidades críticas da auditoria C8 ([SECURITY-CREDENTIAL-ROTATION.md](SECURITY-CREDENTIAL-ROTATION.md), R1–R5).
**Não incluído:** rotação de credenciais (Fases B e C), alterações à produção, push, deploy.

Todas as protecções estão no servidor. Esconder botões na interface é apenas consequência, nunca a protecção.

---

## 1. Resumo

| C9 | Vulnerabilidade (C8) | Estado | Commit |
|---|---|---|---|
| C9.1 | R1 — token mestre com valor fixo no código | Corrigida | `f8526a6` |
| C9.2 | R2 — token mestre visível nas definições | Corrigida | `b331fb6` |
| C9.3 | R3 — token enviado para URL do pedido (SSRF + exfiltração) | Corrigida | `87c4c45` |
| C9.4 | R4 — backups de todas as empresas acessíveis por qualquer tenant (+ R12, password na linha de comandos) | Corrigida | `34fe688`, `1c44e22` |
| C9.5 | R5 — registo público da API em qualquer tenant | Corrigida (rota desactivada) | `a2745a6` |

**Ficheiro preservado:** `app/Http/Controllers/AdminController.php` tem uma alteração local preexistente e não foi modificado. As rotas vulneráveis passaram para controladores novos. Os métodos antigos (`testSyncConnection`, `pushBackupToCloud`, `createAndPushBackup`, `downloadBackup`, `deleteBackup`, `createBackup`) deixaram de ter rota, ou seja, são código morto. Proposta: removê-los quando a alteração preexistente for integrada ou descartada.

## 2. Arquitectura e alterações

### 2.1 C9.1 — sem token mestre por omissão

- `config/services.php`: `sync.token = env('CLOUD_SYNC_TOKEN', env('SYNC_TOKEN'))`, sem valor por omissão.
- `App\Support\Sync\MasterSyncToken` é o único ponto de verificação:
  - sem configuração, o token mestre fica desactivado (falha fechada);
  - valores vazios, só com espaços ou iguais ao antigo valor público são recusados;
  - o código guarda apenas o sha256 do antigo valor;
  - a comparação é feita em tempo constante.
- `SyncIngestController` (`ingest`, `uploadBackup`) passa a usar `MasterSyncToken`. Com o token mestre, `backup-upload` exige um `tenant_id` explícito e existente; antes usava o tenant 1 por omissão.
- Clientes:
  - `sync:push` e `zbiz:backup-cloud-push` usam o token do tenant ou o do ambiente da instalação; sem token não enviam nada.
  - `zbiz:offline-setup` deixou de escrever um token por omissão e não apaga um `CLOUD_SYNC_TOKEN` existente.

### 2.2 C9.2 — segredos fora da interface e do JSON

- `GET /settings` e `GET /api/admin/settings` passam por `Settings\SettingsPageController`. Este controlador estende o `AdminController` e filtra o resultado no servidor:
  - `cloud_sync_token` nunca chega à view nem ao JSON; só aparece o estado `cloud_sync_token_configured`;
  - o serial da licença aparece apenas pelos últimos 4 caracteres.
- Nova permissão `manage_integrations`:
  - o admin tem-na por omissão;
  - está registada como "permissão introduzida", para que as personalizações de papéis existentes a herdem.
- `POST /settings/sync/credentials` (`Settings\SyncSettingsController`) é o único endpoint que grava `cloud_sync_url` e `cloud_sync_token`:
  - exige `manage_settings` e `manage_integrations`;
  - um campo vazio mantém o token actual; uma checkbox explícita remove-o;
  - a auditoria regista só o nome das chaves alteradas.
- O middleware `settings.integrations` retira essas chaves dos formulários gerais (`POST /settings` e `POST /admin/settings`).
- `Tenant::$hidden = ['settings']`: a coluna `settings` nunca é serializada em JSON.
- Separação de papéis:
  - **utilizar** (testar ligação, sincronizar, enviar backups) exige `manage_settings` e, para backups, `backup_system`;
  - **configurar credenciais** exige `manage_integrations`.

### 2.3 C9.3 — destinos de saída validados

`App\Support\Sync\SyncTargetPolicy` é aplicada a "testar ligação", ao envio de backups pela web, a `sync:push` e a `zbiz:backup-cloud-push`. Também valida o URL quando é gravado.

| Regra | Implementação |
|---|---|
| Destino só da configuração | Definição do tenant (gravada pelo endpoint dedicado) ou `CLOUD_SYNC_URL`; `cloud_url` e `sync_token` do pedido são ignorados |
| Protocolo | Só HTTPS; HTTP apenas para hosts em `SYNC_INSECURE_HTTP_HOSTS` (decisão do operador) |
| Hosts | Host de `CLOUD_SYNC_URL` e os de `SYNC_ALLOWED_HOSTS` |
| Endereços internos | Todos os IPs resolvidos têm de ser globais: recusa loopback, privados, link-local (incluindo metadata 169.254.169.254), CGNAT, reservados e IPv4 mapeado em IPv6. `SYNC_ALLOW_PRIVATE_TARGETS=true` só para servidores em rede local, por decisão do operador |
| DNS rebinding | O IP validado é fixado no pedido (`CURLOPT_RESOLVE`) |
| Redireccionamentos | Não são seguidos; uma resposta 3xx é tratada como falha |
| Credenciais | Recusa URLs com `user:pass@`; o token só vai no cabeçalho `X-Sync-Token` |
| Token do ambiente | No servidor cloud é o token mestre; só é enviado para o host de `CLOUD_SYNC_URL`. O token do tenant só vai para hosts autorizados |
| Limites | `connect_timeout` ≤ 5 s; `timeout` de 6 s no teste, 15 s no sync e 120 s no backup; resposta limitada a `SYNC_MAX_RESPONSE_BYTES` (1 MiB), quando há `Content-Length` |
| Logs | Nunca contêm tokens; as mensagens de erro são genéricas |

Os testes nunca resolvem DNS: a `TestCase` base liga o `FakeHostResolver`.

### 2.4 C9.4 — backups com propriedade

- **Auditoria prévia:**
  - **criação:** web (`/settings/backups/create`, `/admin/backup`) e CLI (`zbiz:backup-cloud-push --create`);
  - **download, eliminação e envio:** só pela web;
  - **cofre na nuvem:** `uploadBackup` grava em `cloud_backups/tenant_{id}`, por tenant, e não tem rota de download;
  - **restauro:** não existe na aplicação; é manual, a partir do ficheiro SQL.
- **Regra de propriedade** (`App\Services\Backups\BackupService`):
  - um dump contém todas as empresas;
  - num servidor com várias empresas, o dump é um backup de plataforma, visível e gerível só pelo super admin;
  - numa instalação com uma só empresa (offline), o dump é dessa empresa e o seu administrador gere-o.
- **Ficheiros existentes:** são "adoptados" na primeira listagem, com a mesma regra. Nenhum é apagado, movido ou alterado.
- **Operações:** todas por uuid (`BackupController`). Um uuid de outra empresa, um nome de ficheiro ou uma tentativa de traversal devolve 404.
  - As rotas exigem `manage_settings` e `backup_system`.
  - Dumps de plataforma nunca são enviados para o cofre de uma empresa, nem pela web nem pela CLI.
  - Criação, download, eliminação, envio e recusas ficam em `user_activities` e no log.
- **Dump (`DatabaseDumper`):**
  - a password vai num ficheiro de opções temporário com permissões 0600 e nunca na linha de comandos (corrige o R12);
  - usa `--single-transaction`;
  - os ficheiros de dump são criados com 0600.
- **Rotas e serviço:** o envio para a nuvem usa o `CloudBackupUploader` (política da C9.3).

### 2.5 C9.5 — registo público da API

- **Auditoria:** nenhum cliente chama `POST /api/v1/auth/register` (web, desktop, mobile e documentação verificados). O onboarding legítimo é:
  - o registo web de uma empresa nova (`RegisterController`);
  - o provisionamento pelo administrador da empresa (`UserController`, `manage_users`).

  Ambos ficam inalterados. Não existe mecanismo de convites.
- **Decisão:** desactivar a rota. Responde sempre 403 com a mesma mensagem, sem validar o pedido (não permite enumerar emails nem tenants), sem criar utilizadores e sem emitir tokens.
- **Registo das tentativas:** IP, user agent, se foi pedido um tenant e o sha256 do email. Nunca a password nem o email em claro.
- **Rate limiting por IP:** `register`, `forgot-password` e `reset-password` com 5 por minuto; `login` com 10 por minuto.

## 3. Migrações

| Migração | Tipo | Notas |
|---|---|---|
| `2026_12_19_130000_create_backup_records_table` | Aditiva (nova tabela) | `uuid` unique, `filename` unique (varchar 191), FK `tenant_id` e `created_by` com `ON DELETE SET NULL`, índice `(scope, tenant_id)`. `up` idempotente (`hasTable`); `down` remove só a tabela, nunca ficheiros |

Nenhuma migração histórica foi alterada e nenhum dado foi transformado. A data (`2026-12-19`) não repete o problema de data futura assinalado em 2.4.8.

**Resultados em MariaDB 10.11.14 descartável** (base `zbiz_c9_migrate_test`, criada e apagada no fim):
1. Aplicadas todas as migrações excepto a nova, simulando uma instalação existente, e inserido um tenant.
2. `migrate` aplicou só a nova, depois de uma migração com data posterior que já tinha corrido. A ordem não importa porque a tabela é independente.
3. `SHOW CREATE TABLE` confirmou colunas, unique, FK e índice.
4. Constraints: filename duplicado recusado (1062); `tenant_id` inexistente recusado (1452).
5. Rollback só da nova: tabela removida e dados existentes intactos. Reaplicação bem sucedida.

### Compatibilidade MySQL/Percona 5.7.44

**Não validada em execução:** não há Docker nem instância 5.7 disponíveis, e instalar uma não estava autorizado. Análise estática:
- `varchar(191)` em utf8mb4 ocupa 764 bytes, dentro do limite de índice de 767 bytes mesmo sem `innodb_large_prefix`;
- `char(36)`, `char(64)`, `bigint unsigned`, `timestamp NULL`: suportados;
- FK com `ON DELETE SET NULL` em InnoDB: suportado;
- sem JSON, sem colunas geradas, sem CTE.

Diferença conhecida em relação ao MariaDB: `UUID()` em SQL existe nos dois, mas a aplicação gera o uuid em PHP.

**Script preparado** para correr numa instância 5.7 descartável: `scripts/security/c9-migration-compat-check.sh`. Recusa bases cujo nome não termine em `_compat_test` ou que já existam, verifica a ligação efectiva e apaga a base no fim.

## 4. Testes

| Conjunto | Resultado |
|---|---|
| SQLite, suite completa, antes (e79af7f) | 397 passed, 2 skipped |
| SQLite, suite completa, depois | **467 passed, 3 skipped** (o skip novo é o dump real, que só corre em MariaDB) |
| Grupo `c9-security` | 70 passed, 1 skipped |
| Grupo `c8-characterization` | 12 passed; C8-01, 02, 03, 10 e 11 invertidos |
| MariaDB 10.11, suite completa, depois | **468 passed, 3 failed**. As 3 falhas são preexistentes e iguais às de antes: `SettingsUpdateTest`, `LocalCloudSyncTest` ×2. A 4.ª falha preexistente (`pharma catalog`) foi resolvida pela correcção da fixture em `1c44e22` |
| Código antigo (e79af7f, worktree descartável) | C8-01, 02, 03, 10 e 11 invertidos falham por assertion, ou seja, a vulnerabilidade existia. Os testes novos de C9.1, C9.2 e C9.5 falham por assertion. Os de C9.3 e C9.4 falham ao carregar (as classes ainda não existem); para esses, a prova são os C8-03 e C8-10 invertidos |

Ficheiros de teste novos:
- `MasterSyncTokenTest`: token ausente, inválido, correcto, legado, configuração incompleta, produção, tentativa entre tenants, clientes CLI.
- `SecretSettingsExposureTest`: admin, gerente com `manage_settings`, super admin, dois tenants, convidado, JSON, logs e auditoria.
- `SyncTargetPolicyTest`: URL externa permitida, localhost, IPs privados, link-local, CGNAT, IPv6/IPv4 mapeado, DNS com IP interno, redireccionamentos, URLs e protocolos inválidos, credenciais no URL, comandos.
- `BackupIsolationTest`: dois tenants, gerente, caixa, super admin, convidado, ficheiros antigos, uuids de outra empresa, traversal.
- `SingleTenantBackupTest`.
- `DatabaseDumperTest`.
- `ApiRegistrationTest`: anónimo, autenticado, admin num tenant arbitrário, convites inválidos, enumeração, registo, rate limit, provisionamento interno.

Testes existentes ajustados, sem remoção:
- `OfflineSetupAndSyncModeTest` passa a declarar o token que o seu cenário pressupunha.
- `LocalCloudSyncTest` usa o endpoint dedicado e declara o host autorizado.
- `CloudBackupTest` cria o tenant com o id que a fixture pretendia.
- `TenantModelArchitectureTest` regista `BackupRecord` como excepção justificada.

## 5. Impacto operacional (por autorizar, antes de qualquer deploy)

1. **Servidor cloud:** se alguma instalação usar o token mestre, `CLOUD_SYNC_TOKEN` tem de estar definido. Instalações autenticadas pelo serial da licença não são afectadas.
2. **Instalações que dependiam do antigo valor por omissão** deixam de sincronizar e precisam de activar a licença.
3. **Instalações com `cloud_sync_url` antigo em HTTP ou num host não autorizado** (por exemplo, o IP usado em versões antigas) deixam de sincronizar. Os dados ficam locais e não se perdem. O operador decide `SYNC_ALLOWED_HOSTS` e `SYNC_INSECURE_HTTP_HOSTS`.
4. **Backups existentes no servidor com várias empresas** passam a ser visíveis só para o super admin.
5. **Gerentes** só configuram credenciais de sync se lhes for atribuída `manage_integrations`.
6. **API:** o registo público fica desactivado e o login limitado a 10 tentativas por minuto por IP.
7. **Variáveis novas, opcionais:** `SYNC_ALLOWED_HOSTS`, `SYNC_INSECURE_HTTP_HOSTS`, `SYNC_ALLOW_PRIVATE_TARGETS`, `SYNC_MAX_RESPONSE_BYTES`. O `.env.example` é um ficheiro preservado e não foi alterado; estas variáveis devem ser lá documentadas quando ele for integrado.

## 6. Riscos residuais

| Risco | Estado |
|---|---|
| R6 `verify-license` público com PII e token | Por corrigir (Fase A, seguinte) |
| R7 serial = token de API, em claro (BD, `tenants.settings`, auditoria, SMS, PDF) | Por corrigir |
| R8 chave completa no log de activação falhada | Por corrigir |
| R9 ingest aceita licenças expiradas e `issued` | Por corrigir |
| R10 HMAC = `APP_KEY`, sem `kid` | Por corrigir (precede a Fase B) |
| R11 Sanctum sem expiração; mudança de senha não revoga tokens | Parcial: login com throttle. Resto por corrigir |
| R13 activação pode alterar o slug do tenant | Por corrigir |
| R14 `forgot-password`/`reset-password` da API simulam sucesso | Por corrigir (agora com throttle) |
| R15 resposta da nuvem não verificada | Por corrigir |
| Backup de instalação com uma só empresa inclui utilizadores sem tenant (por exemplo, um super admin do fornecedor) | Novo, baixo. Evitar contas de plataforma em instalações de clientes ou excluí-las do dump |
| Empresas num servidor partilhado não têm exportação própria dos seus dados | Funcionalidade por desenhar (exportação filtrada por tenant) |
| Limite de resposta só quando há `Content-Length` | Baixo; as respostas de sync são pequenas |
| `config('auth_permissions.admin_registration_password')` com valor por omissão (não usado) e rota `register/verify-admin` para um método inexistente | Novo, baixo. Remover |
| Métodos antigos do `AdminController` sem rota | Código morto; remover quando o ficheiro preservado for resolvido |

---

## Adenda C10 — auditoria independente pós-C9 (2026-12-19)

Esta adenda não altera os resultados registados acima; acrescenta conclusões posteriores. Detalhe e evidência: `docs/C10-POST-C9-INDEPENDENT-AUDIT.md`.

- **C9.2 parcialmente corrigido:**
  - **C10-F01:** em MySQL/MariaDB, as variantes de chave (`CLOUD_SYNC_TOKEN`, `"cloud_sync_token "`, `Cloud_Sync_Url`) em `POST /admin/settings` sobrescrevem as credenciais sem `manage_integrations`.
  - **C10-F02:** `manage_settings` permite conceder a si próprio `manage_integrations` via `role_permissions`.
  - **C10-F09:** `/profile` mostra a chave de licença completa a qualquer utilizador do tenant.
- **Novos achados:**
  - **C10-F03** (Crítico potencial): palavra-passe do super admin por omissão no seeder, reposta em cada `db:seed`.
  - **C10-F10** (Alto): `/admin/logs` expõe e apaga o log global.
  - **C10-F04** (Médio): sync rejeitado reportado como sucesso.
  - F05–F08 (Baixo/Médio).
- **Reclassificações:**
  - O risco "backup de instalação com uma só empresa inclui utilizadores sem tenant" passa de **Baixo** a **Médio** (offline) / **Alto** (servidor cloud com uma só empresa), em conjunto com C10-F08 (ficheiros antigos adoptados sem prova do conteúdo).
  - "Limite de resposta só com `Content-Length`" passa a C10-F05 (Baixo, confirmado com servidor local).
- **Confirmados como corrigidos:** C9.1, C9.3 (com residuais F05/F06), C9.4 em servidores com várias empresas e C9.5.
- **Percona/MySQL 5.7.44: NÃO VALIDADO EM EXECUÇÃO.** MariaDB 10.11.14 validada (suite e script de migração).
- **Prontidão: NÃO APTO.**
