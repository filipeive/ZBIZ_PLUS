# Rotação de credenciais e invalidação de sessões — ZBIZ+ (C8)

**Estado:** auditoria e preparação. **Nada foi rodado, revogado ou invalidado.**
**Actualização C9 (Fase A, 2026-12-19):** R1–R5 e R12 corrigidos no código, ver [SECURITY-HARDENING-PHASE-A.md](SECURITY-HARDENING-PHASE-A.md). A rotação (Fases B e C) continua por autorizar.
**Data:** 2026-12-19 · **Ramo:** `feature/security-data-integrity`
**Testes de caracterização:** `tests/Feature/Security/CredentialExposureCharacterizationTest.php` (grupo `c8-characterization`)
**Inventário só de leitura:** `docs/sql/credential-exposure-inventory.sql` (só contagens, nunca valores)

Este documento não contém valores reais de chaves, tokens ou senhas. Os testes usam apenas valores fictícios (`c8-fake-…`) e nenhuma chamada HTTP real (`Http::preventStrayRequests`, `Http::fake`).

---

## 1. Inventário de credenciais

| # | Credencial | Onde é definida | Âmbito | Guardada em |
|---|---|---|---|---|
| K1 | `APP_KEY` | `.env` | Por instalação (servidor cloud e cada instalação offline; `zbiz:offline-setup` gera uma nova aleatória) | `.env` |
| K2 | Chave de assinatura de licenças | `config/license.php` → `LICENSE_SIGNING_KEY`, **por omissão `APP_KEY`** | Por instalação; na prática a do servidor cloud que emite | `.env` (ou herdada de K1) |
| K3 | Token assinado de licença (`base64url(payload).HMAC`) | `LicenseService::issue` | Por licença | `license_keys.payload/signature`; só o `sha256` do token em `key_hash` |
| K4 | Serial `ZBIZ-XXXX-XXXX-XXXX-XXXX` (`key_code`) | `LicenseService::generateKeyCode` | Por licença (um tenant pode ter várias) | **Em claro** em `license_keys.key_code`, `license_audit_logs.key_code`, `settings.cloud_sync_token`, SMS, certificado PDF, mensagens flash |
| K5 | Token de sync **mestre** | `config/services.php` → `CLOUD_SYNC_TOKEN` → `SYNC_TOKEN` → **literal por omissão no código** | Global (plataforma) | `.env`; o literal está também em `AdminController` e na view de definições |
| K6 | `cloud_sync_token` do tenant | Definições (`settings`), `activateForTenant`, formulário de definições | Por tenant; **é o próprio K4** quando vem da activação | `settings.value` em claro |
| K7 | Sessão web (cookie `laravel_session`, cifrado com K1) | `config/session.php` | Por browser/dispositivo | Driver `file` neste ambiente (`.env.example` tem `database` e `file`; produção por confirmar) |
| K8 | `remember_token` ("lembrar-me") | `users.remember_token` | Por utilizador (um para todos os dispositivos) | BD em claro (padrão Laravel) |
| K9 | Tokens Sanctum (API v1) | `Api\V1\AuthController::login/register` | Por login (`api-token`) | `personal_access_tokens` (sha256); `sanctum.expiration = null` → **não expiram** |
| K10 | Tokens de redefinição de senha | `password_reset_tokens` (web `NewPasswordController`) | Por pedido | BD (hash); expira em 60 min |
| K11 | Senhas temporárias | `UserController::resetPassword`, `TemporaryPassword` | Por utilizador, 24 h | Hash em `temporary_passwords` e em `users.password` |
| K12 | Token de health | `services.health.token` | Global | `.env` |
| K13 | Password da BD (backups) | `.env` `DB_PASSWORD` | Por instalação | Passada a `mysqldump --password=` na linha de comandos |

## 2. Respostas da auditoria

### 2.1 Chave de licença (C8.1)

- **Global ou por instalação?** A chave de assinatura (K2) é por instalação e, sem `LICENSE_SIGNING_KEY`, é o `APP_KEY`. O serial (K4) é por licença.
- **Assina licenças existentes?** Sim, mas por HMAC-SHA256 simétrico e sem identificador de chave (`kid`). Quem verifica tem de conhecer a mesma chave e por isso também pode emitir. As instalações offline geram um `APP_KEY` próprio e por isso **não conseguem verificar** tokens assinados na nuvem, a não ser que lhes seja entregue a chave de assinatura. Na prática, a activação offline funciona pelo serial `ZBIZ-` consultado na nuvem.
- **Substituir a chave invalida licenças activadas?** **Não.** A assinatura só é verificada na activação (`activateForTenant`, `zbiz:offline-setup`). Depois disso o acesso depende de `tenants.license_status` e de `tenants.license_expires_at` (`CheckSubscriptionStatus`). A substituição invalida:
  1. tokens assinados emitidos e ainda não activados;
  2. reinstalações ou reactivações a partir do ficheiro `.lic`.

  Rodar o `APP_KEY` tem os mesmos efeitos e, além disso, invalida todas as sessões e cookies cifrados (§4).
- **Existe migração ou validação dupla?** Não. Não há `kid`, lista de chaves anteriores nem versão de algoritmo além de `version: 1` no payload. `APP_PREVIOUS_KEYS` do Laravel só cobre cifra de cookies e sessões, não o HMAC das licenças.
- **Aparece em logs, backups, respostas ou configuração?**
  - O `key_code` aparece em: `license_audit_logs`, incluindo tentativas falhadas com a chave completa (C8-07); `settings.cloud_sync_token`; a resposta pública de `verify-license`; o SMS de envio; o certificado PDF; as mensagens flash da consola; os dumps de backup.
  - A chave de assinatura não aparece em logs nem em respostas. Está em backups apenas se o `.env` for copiado.
- **Resposta da nuvem sem verificação.** Na activação por serial numa instalação offline, a resposta de `verify-license` é aceite sem verificar a assinatura. A confiança assenta só em TLS e em `CLOUD_SYNC_URL`. Uma instalação com essa variável apontada para outro servidor licencia-se a si própria; se faltar a data de expiração, ficam 12 meses por omissão.

### 2.2 `cloud_sync_token` (C8.2)

| Fase | Onde |
|---|---|
| Geração | `LicenseService::generateKeyCode` (o serial **é** o token); ou escrito manualmente nas definições; ou `--license-key` em `zbiz:offline-setup` (grava `CLOUD_SYNC_TOKEN` no `.env` local) |
| Armazenamento | `settings` (`cloud_sync_token`, em claro), `.env` (`CLOUD_SYNC_TOKEN`), `license_keys.key_code` |
| Envio | `sync:push` e `backup:cloud-push` (cabeçalho `X-Sync-Token`); `AdminController::pushBackupToCloud`, `createAndPushBackup`, `testSyncConnection` |
| Validação | `SyncIngestController::ingest` e `uploadBackup`: `hash_equals` com o token mestre (qualquer tenant), senão `license_keys.key_code` com estado `active` ou `issued`, **sem verificar a expiração** (C8-05) |
| Renovação | Não existe. Só se obtém um novo ao emitir uma nova licença |
| Revogação | Indirecta: revogar a licença (`status=revoked`). Um tenant com várias licenças `issued` ou `active` tem vários tokens válidos |

- **Partilhado entre tenants?** O token mestre (K5) sim: dá acesso a qualquer tenant indicado no payload. O token por licença está limitado ao tenant da licença, e um `tenant_id` diferente devolve 403.
- **Por instalação?** Não. É por licença e tenant; várias instalações do mesmo tenant partilham-no.
- **Tokens antigos continuam válidos?** Sim, enquanto a licença não estiver revogada, mesmo depois de expirada.
- **A rotação pode interromper backups ou sync?** Sim. `sync:push` e `backup:cloud-push` lêem o token das definições do tenant e, em falta, do `.env`. Trocar o token na nuvem sem actualizar as instalações faz falhar o envio com 401. Os dados ficam na instalação local e voltam a ser enviados na próxima execução com sucesso. Não foi encontrado agendamento automático (`routes/console.php`, `bootstrap/app.php`): o envio é manual ou feito por cron externo, por confirmar no servidor.
- **Autenticação alternativa:** nenhuma. Não há OAuth, mTLS nem assinatura de pedidos.

**Serviços e processos dependentes:** `POST /api/sync/ingest`, `/api/sync/verify-license`, `/api/sync/backup-upload` (sem autenticação de utilizador, `throttle:30,1`); comandos `sync:push`, `backup:cloud-push`, `zbiz:offline-setup`; botões "Enviar backup", "Criar e enviar" e "Testar ligação" nas definições; crons externos que chamem estes comandos; instalações offline e `local_online`.

## 3. Riscos de exposição encontrados

Teste = ID do teste de caracterização. Até à C9 todos passavam porque o defeito existia. Os C8-01, 02, 03, 10 e 11 foram invertidos com as correcções e passam agora porque o defeito deixou de existir.

| ID | Risco | Gravidade | Teste |
|---|---|---|---|
| R1 | **Corrigido em C9.1.** Token mestre com valor literal por omissão no código: sem `CLOUD_SYNC_TOKEN`, qualquer pessoa com acesso ao código escreve vendas e stock em qualquer tenant e envia backups | Crítico | C8-01 |
| R2 | **Corrigido em C9.2.** A página de definições mostra o token mestre (campo de texto visível) a qualquer administrador de tenant com `manage_settings` que não tenha token próprio | Crítico | C8-02 |
| R3 | **Corrigido em C9.3.** "Testar ligação" e "Enviar backup" aceitam `cloud_url`/`sync_token` do pedido e enviam o token, por omissão o mestre, para um URL arbitrário (SSRF + exfiltração) | Crítico | C8-03 |
| R4 | **Corrigido em C9.4.** Backups: dump **completo da base de dados de todos os tenants** (hashes de senha, seriais, tokens), listado e descarregável/eliminável por qualquer tenant (`backup_*` sem verificação de posse) | Crítico | C8-10 |
| R5 | **Corrigido em C9.5.** Registo público da API v1 (`/api/v1/auth/register`) sem throttle aceita qualquer `tenant_id` e devolve um token Sanctum | Crítico | C8-11 |
| R6 | `verify-license` público devolve e-mail, telefone e NUIT do tenant, o payload e o token de sync a quem tiver o serial | Alto | C8-04 |
| R7 | O serial é ao mesmo tempo chave de activação e credencial de API, guardado e registado em claro (BD, log de auditoria, SMS, PDF, flash) | Alto | C8-06 |
| R8 | Tentativa de activação falhada grava a chave completa tentada no log | Médio | C8-07 |
| R9 | O ingest aceita licenças expiradas e licenças `issued` nunca activadas | Alto | C8-05 |
| R10 | HMAC simétrico com chave igual ao `APP_KEY` e sem `kid`: rodar um obriga a rodar o outro; quem verifica pode emitir | Médio | C8-08, C8-09 |
| R11 | Tokens Sanctum sem expiração; mudar a senha (web e API) não revoga tokens nem outras sessões; o login da API não tem throttle | Alto | C8-12 |
| R12 | **Corrigido em C9.4.** Password da BD visível na lista de processos durante o `mysqldump` | Médio | — (inspecção) |
| R13 | `activateForTenant` pode alterar o `slug` do tenant local para o da licença | Baixo | — (inspecção) |
| R14 | `forgotPassword`/`resetPassword` da API devolvem sucesso sem fazer nada (falsa sensação de reposição) | Baixo | — (inspecção) |
| R15 | Resposta de `verify-license` aceite sem verificar a assinatura | Médio | — (inspecção) |

## 4. Estado da autenticação

| Canal | Mecanismo | Observações |
|---|---|---|
| Web | Sessão Laravel (driver `file` aqui), cookie `HttpOnly`, `SameSite=lax`, `secure` por variável, `SESSION_ENCRYPT=false`, 120 min | Login com throttle (5 tentativas, `LoginRequest`); "lembrar-me" usa `remember_token`; logout invalida e regenera |
| API v1 | Sanctum Bearer (`auth:sanctum`) | Sem expiração, sem throttle no login, registo público (R5); logout apaga só o token actual |
| Sync / backup | `X-Sync-Token` (mestre ou serial) | Ver §2.2 |
| Desktop (Electron) | Carrega `https://zbizplus.online` (ou `ZBIZ_URL`); usa a sessão web por cookie | Não guarda licença nem token próprio |
| Mobile (Android WebView) | `CookieManager` + DOM storage; usa a sessão web | Não guarda licença nem token próprio |
| Fila offline do POS | `localStorage` do browser com vendas pendentes | Não contém credenciais; reenvio com a sessão web |

**Acoplamento importante:** `APP_KEY` cifra cookies e sessões **e** (por omissão) assina licenças. Rodá-lo termina todas as sessões e invalida tokens de licença não activados. Usar `APP_PREVIOUS_KEYS` evita o primeiro efeito, mas não o segundo.

## 5. Plano de rotação (C8.4)

Ordem recomendada: primeiro corrigir o código (fase A, sem tocar em credenciais); depois rodar (fase B); por fim revogar o antigo (fase C).

| Credencial | Localização | Dependências | Impacto | Estratégia | Compatibilidade | Rollback | Validação |
|---|---|---|---|---|---|---|---|
| **K5 token mestre** | `.env` cloud; literal no código; view de definições | Instalações que usam o mestre (sem token próprio), crons `sync:push`/`backup:cloud-push` | Envio falha com 401 nas instalações sem token próprio | A: remover o literal (sem env → mestre desactivado), nunca mostrar na UI, `testSyncConnection` só para o URL configurado. B: gerar novo valor (≥ 32 bytes aleatórios) só no `.env` cloud; aceitar `CLOUD_SYNC_TOKEN` e `CLOUD_SYNC_TOKEN_PREVIOUS` durante a janela. C: retirar o anterior | Janela com dois tokens aceites (`hash_equals` com os dois) | Repor o valor anterior no `.env` e `config:clear` | Inventário §3 do SQL (quantos tenants usam o mestre); teste C8-01 invertido; `sync:push --dry-run` numa instalação de ensaio |
| **K6 `cloud_sync_token` por tenant** | `settings`, `.env` das instalações, `license_keys.key_code` | `sync:push`, `backup:cloud-push`, instalações offline do tenant | Instalações com o token antigo deixam de sincronizar até actualizarem | A: separar do serial — nova tabela `sync_credentials` (tenant, instalação, `token_hash` sha256, prefixo visível, `expires_at`, `revoked_at`, `last_used_at`). O ingest aceita: credencial nova → serial (legado, só `active` e não expirado) → mestre. B: emitir a nova credencial por instalação; mostrá-la uma vez. C: depois de N dias sem uso do serial como token, desligar o modo legado por tenant | Modo legado mantém as instalações antigas a funcionar | Reactivar o modo legado por tenant (flag) | `last_used_at` da credencial nova > 0 em todas as instalações antes de C; testes C8-05/C8-04 invertidos |
| **K4 serial `ZBIZ-`** | `license_keys`, auditoria, SMS, PDF | Activação de novas instalações; sync legado | Nenhum para licenças activadas se não se revogar | A: guardar só `sha256` e os últimos 4 caracteres para pesquisa; registar na auditoria só o sufixo; não incluir no flash nem nas mensagens de erro. B: para um serial exposto, emitir nova licença ao mesmo tenant com as mesmas datas e revogar a antiga depois de activada a nova | Licença activada mantém-se (o acesso usa `tenants.license_*`) | Reactivar a licença antiga (`reactivate`) | Contagem §1 e §4 do SQL; activação de ensaio com a nova licença |
| **K2 chave de assinatura** | `LICENSE_SIGNING_KEY` / `APP_KEY` | Activação por token assinado e `.lic`; reinstalações | Tokens não activados deixam de verificar | A: adicionar `kid` ao token (`v2.kid.payload.sig`), `config('license.keys')` com chave activa e anteriores; v1 sem `kid` verificado com a lista de chaves anteriores. Preferível: Ed25519 (`sodium_crypto_sign`), com instalações a guardar só a chave pública. B: definir `LICENSE_SIGNING_KEY` próprio (separar de `APP_KEY`) e mover a chave actual para "anteriores". C: retirar a anterior quando não houver tokens v1 por activar | Validação dupla durante a janela | Repor a chave como activa | Teste C8-08 invertido (token antigo continua válido com a chave anterior); C8-09 mantém-se |
| **K1 `APP_KEY`** | `.env` | Sessões, cookies, dados cifrados (`encrypted` casts, se existirem), K2 por omissão | Todos os utilizadores web saem; licenças por activar falham se K2 = K1 | Só depois de K2 separado. Gerar novo, passar o antigo para `APP_PREVIOUS_KEYS` | `APP_PREVIOUS_KEYS` decifra valores antigos | Repor o valor antigo | Login de ensaio; decifrar um valor cifrado conhecido |
| **K9 Sanctum** | `personal_access_tokens` | App/clientes da API v1 | Clientes voltam a pedir login | A: `sanctum.expiration` (por ex. 30 dias) e `expires_at` em `createToken`; revogar tokens na mudança de senha; throttle no login; fechar o registo público. B: revogação selectiva (§6) | Tokens existentes sem `expires_at` passam a expirar pela regra global | Nenhum necessário (o cliente faz novo login) | Teste C8-12 invertido; contagem §5 do SQL |
| **K8 remember** | `users.remember_token` | "Lembrar-me" no browser | O utilizador volta a introduzir a senha | Regenerar por utilizador (§6) | — | — | Cookie antigo deixa de autenticar |
| **K13 password BD** | `.env` | Backups, aplicação | Fora do âmbito de rotação aqui | A: passar a senha por ficheiro de opções temporário (`--defaults-extra-file`, `0600`) | — | — | `ps` sem a senha durante o backup |

## 6. Plano de invalidação controlada (sessões e tokens)

Invalidar uma sessão **não** apaga a conta nem altera a senha. Cada operação abaixo é independente e pode ser limitada a um utilizador, a um tenant ou a toda a plataforma.

| Categoria | Como invalidar | Âmbito possível | Efeito |
|---|---|---|---|
| Sessões web (driver `database`) | `DELETE FROM sessions WHERE user_id IN (…)` | Utilizador, tenant (via `users.tenant_id`), todos | Novo login no próximo pedido |
| Sessões web (driver `file`) | Só global: apagar `storage/framework/sessions/*`. Por utilizador não é possível sem ler cada ficheiro → **recomenda-se mudar para `database` antes** | Todos | Idem |
| "Lembrar-me" | `UPDATE users SET remember_token = <novo aleatório>` por utilizador (como `NewPasswordController`) | Utilizador, tenant | O cookie persistente deixa de valer; combinar com a linha anterior |
| API (Sanctum) | `$user->tokens()->delete()` ou `DELETE FROM personal_access_tokens WHERE tokenable_id IN (…)` | Utilizador, tenant, todos | Clientes API recebem 401 e fazem login |
| Dispositivos (desktop, mobile) | Iguais às sessões web (não têm credencial própria) | Idem | Novo login na app |
| Integração (sync) | Revogar a credencial de sync da instalação (após a fase A de K6); hoje só revogando a licença | Instalação (futuro), licença (hoje) | `sync:push` recebe 401; dados ficam locais |
| Subscrição/licença | `LicenseService::revoke` | Licença | **Bloqueia a empresa**: não usar como "invalidação de sessão" |
| Tudo de uma vez | Rodar `APP_KEY` **sem** `APP_PREVIOUS_KEYS` | Todos | Último recurso; afecta licenças se K2 = K1 |

`Auth::logoutOtherDevices` não é adequado: exige a senha do próprio utilizador.

**Proposta de implementação (separada, por aprovar):** comando `security:invalidate-sessions {--user=*} {--tenant=} {--all} {--web} {--remember} {--api} {--dry-run}`. Por omissão corre em `--dry-run` e mostra só as contagens, recusa correr sem âmbito explícito, regista no log quem executou e o âmbito (sem valores), e não toca em senhas, contas nem licenças. Acompanhado de testes que provam que a conta e a senha ficam intactas e que outro tenant não é afectado.

## 7. Rollback

| Passo | Rollback |
|---|---|
| Correcções de código (fase A) | `git revert` do commit; as migrações previstas são aditivas (nova tabela `sync_credentials`, colunas `kid`) e não apagam dados |
| Novo token mestre | Repor o valor anterior no `.env` → `php artisan config:clear` |
| Nova credencial de sync por instalação | Flag de modo legado por tenant volta a aceitar o serial |
| Nova chave de assinatura | Voltar a marcar a anterior como activa (continua na lista) |
| Novo `APP_KEY` | Repor o anterior; com `APP_PREVIOUS_KEYS` não há perda de sessões |
| Revogação de licença antiga | `LicenseService::reactivate` |
| Invalidação de sessões/tokens | Não reversível (por desenho); impacto limitado a novo login |

Antes de qualquer passo da fase B: backup da BD e do `.env` do servidor guardados fora do directório web, com acesso restrito.

## 8. Testes

**Executados (C8):** 12 testes de caracterização, grupo `c8-characterization`, com 12/12 a passar em SQLite e em MariaDB 10.11 descartável. A suite completa em SQLite dá 397 passed e 2 skipped. O script de inventário foi validado em MariaDB descartável numa sessão `READ ONLY`.

**Necessários antes da fase B (a escrever com cada correcção):**
1. Sem `CLOUD_SYNC_TOKEN` o ingest recusa todos os pedidos com token mestre (inverte C8-01).
2. A página de definições nunca contém o token mestre nem o token completo do tenant (inverte C8-02).
3. `testSyncConnection` ignora `cloud_url`/`sync_token` do pedido (inverte C8-03).
4. Backups: cada tenant só lista, descarrega e apaga os seus; o dump contém só as linhas do tenant (inverte C8-10).
5. Registo público da API desligado ou sem `tenant_id` livre (inverte C8-11).
6. `verify-license` sem PII; devolve token de sync só a uma instalação autenticada (inverte C8-04).
7. Ingest recusa licenças expiradas e `issued` (inverte C8-05).
8. Auditoria e SMS guardam/enviam só o sufixo do serial onde aplicável (inverte C8-06/C8-07).
9. Token assinado com a chave anterior continua válido durante a janela; com uma chave desconhecida falha (inverte C8-08).
10. Mudança de senha revoga os outros tokens Sanctum e regenera `remember_token` (inverte C8-12).
11. Janela com dois tokens mestre: o antigo e o novo são aceites e, depois de retirado o antigo, só o novo.
12. Comando de invalidação: `--dry-run` não altera nada, o âmbito por tenant não toca noutro tenant, e conta e senha ficam intactas.

## 9. Operações que exigem autorização posterior

1. Qualquer alteração de código da fase A (cada risco R1–R15 é uma alteração separada).
2. Executar `docs/sql/credential-exposure-inventory.sql` numa cópia da produção.
3. Gerar ou definir um novo `CLOUD_SYNC_TOKEN`, `LICENSE_SIGNING_KEY` ou `APP_KEY` em produção.
4. Alterar o `.env` de produção ou o `SESSION_DRIVER`.
5. Revogar licenças, seriais ou tokens reais; emitir licenças de substituição.
6. Invalidar sessões, remember tokens ou tokens Sanctum reais.
7. Apagar ou mover os backups existentes em `storage/app/backups` (contêm dados de todos os tenants).
8. Contactar tenants ou instalações offline para actualizar credenciais.
9. Qualquer deploy.
