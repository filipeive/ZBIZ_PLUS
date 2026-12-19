# C10 — Configuração operacional e checklist de pré-deploy

**Data:** 2026-12-19 · **Base:** `8716943` + commits C10 (só testes e documentação)
**Estado de prontidão:** **NÃO APTO** (ver `docs/C10-POST-C9-INDEPENDENT-AUDIT.md` §13). Este documento prepara o deploy, mas **não o autoriza**.
Todos os valores de exemplo são fictícios. O `.env.example` não foi alterado por esta auditoria.

---

## 1. Variáveis de ambiente (sync e destinos de saída)

Definidas em `config/services.php` (bloco `sync`). Depois de alterar o `.env` num servidor com `php artisan config:cache`, é preciso voltar a gerar a cache, porque com a cache activa as alterações ao `.env` são ignoradas.

O mesmo código corre em dois papéis:
- **Servidor central (nuvem):** recebe `POST /api/sync/ingest` e `/api/sync/backup-upload`.
- **Instalação cliente (local/offline com sync):** corre `zbiz:sync-push` e envia para a nuvem.

### 1.1 `CLOUD_SYNC_TOKEN` (alias antigo: `SYNC_TOKEN`)

| Campo | Descrição |
|---|---|
| Finalidade | **Na nuvem:** token mestre da plataforma, que autentica o ingest de qualquer tenant. **No cliente:** credencial de saída de reserva, usada só quando o tenant não tem `cloud_sync_token` próprio, e enviada **apenas** para o host de `CLOUD_SYNC_URL`. |
| Obrigatório | Não. Sem ele, o token mestre fica desactivado (falha fechada) e só as credenciais por tenant funcionam. |
| Formato | Cadeia aleatória, pelo menos 32 caracteres, sem espaços. O antigo valor por omissão publicado no código é sempre recusado. |
| Exemplo fictício | `CLOUD_SYNC_TOKEN=exemplo-ficticio-0f3c9a7e2b6d4185a9e3c1d7f4b2a6e8` |
| Valor recomendado | Na nuvem: gerado com `openssl rand -hex 32`, guardado só no `.env` do servidor e num cofre. **Nas instalações cliente: deixar vazio** e usar o token do tenant (endpoint dedicado). Nunca distribuir o token mestre a clientes. |
| Se ausente | Nuvem: o ingest só aceita credenciais de tenant (licença). Cliente: um tenant sem token próprio não envia, e `zbiz:sync-push` termina com FAILURE e a mensagem "Token de sincronização não configurado". |
| Impacto operacional | Rodá-lo invalida de imediato todos os clientes que o usem. Coordenar com a Phase B (`SECURITY-CREDENTIAL-ROTATION.md` §5). |
| Procedimento | Editar o `.env` do servidor → `php artisan config:cache` → testar o ingest com o novo valor a partir de uma máquina autorizada → registar a rotação (sem o valor). |

### 1.2 `CLOUD_SYNC_URL`

| Campo | Descrição |
|---|---|
| Finalidade | URL de ingest por omissão, e **host de confiança do operador**: é sempre permitido e é o único que recebe o token do ambiente. |
| Obrigatório | Não (o código tem o valor por omissão `https://zbizplus.online/api/sync/ingest`). Recomenda-se defini-lo explicitamente. |
| Formato | URL absoluto `https://host[:porta]/caminho`, sem credenciais (`user:pass@` é recusado). `http://` só se o host estiver em `SYNC_INSECURE_HTTP_HOSTS`. |
| Exemplo fictício | `CLOUD_SYNC_URL=https://sync.exemplo-ficticio.test/api/sync/ingest` |
| Valor recomendado | O URL HTTPS de produção da nuvem. |
| Se ausente | Usa o valor por omissão do código. |
| Impacto operacional | Mudar o host muda o destino do token do ambiente. Os tenants com `cloud_sync_url` próprio continuam a usá-lo, desde que esteja na allowlist. |
| Procedimento | Editar o `.env` → `config:cache` → `php artisan zbiz:sync-push --dry-run --tenant=<id>` (não envia nada) → só depois um envio real. |

### 1.3 `SYNC_ALLOWED_HOSTS`

| Campo | Descrição |
|---|---|
| Finalidade | Hosts adicionais (além do de `CLOUD_SYNC_URL`) que um tenant pode configurar como destino. |
| Obrigatório | Não. |
| Formato | Lista separada por vírgulas de nomes exactos (minúsculas; sem esquema, porta nem caminho; sem wildcards). `a.exemplo.test` **não** autoriza `b.exemplo.test`. A porta não é restringida. |
| Exemplo fictício | `SYNC_ALLOWED_HOSTS=sync-dr.exemplo-ficticio.test,backup.exemplo-ficticio.test` |
| Valor recomendado | **Vazio**, a menos que exista um segundo endpoint operado pela plataforma. Cada host aqui pode receber o token de um tenant: enquanto C10-F01/F02 não estiverem corrigidos, um gerente pode apontar o sync para qualquer host desta lista. |
| Se ausente | Só o host de `CLOUD_SYNC_URL` é permitido. |
| Procedimento | Editar → `config:cache` → configurar o URL do tenant no endpoint dedicado → `--dry-run`. |

### 1.4 `SYNC_INSECURE_HTTP_HOSTS`

| Campo | Descrição |
|---|---|
| Finalidade | Hosts para os quais se aceita `http://` (sem TLS). |
| Obrigatório | Não. |
| Formato | Lista separada por vírgulas de nomes exactos. O host tem de estar também na allowlist. |
| Exemplo fictício | `SYNC_INSECURE_HTTP_HOSTS=sync.lan-ficticia.test` |
| Valor recomendado | **Vazio em produção.** Sem TLS, o token e os dados viajam em claro e uma resposta forjada pode prolongar a licença local (C10-E1, `license_meta` não assinado). |
| Se ausente | Só HTTPS. |

### 1.5 `SYNC_ALLOW_PRIVATE_TARGETS`

| Campo | Descrição |
|---|---|
| Finalidade | Desliga o bloqueio de IPs internos (loopback, privados, link-local, CGNAT, reservados). |
| Obrigatório | Não. |
| Formato | `true`/`false`. |
| Valor recomendado | **`false` (ou ausente) em produção.** Usar `true` só numa rede privada controlada, com servidor de sync interno. |
| Se ausente | `false`. |
| Impacto | Com `true`, um destino da allowlist que resolva para a rede interna deixa de ser recusado. |

### 1.6 `SYNC_MAX_RESPONSE_BYTES`

| Campo | Descrição |
|---|---|
| Finalidade | Tamanho máximo aceite numa resposta do servidor de sync. |
| Obrigatório | Não. |
| Formato | Inteiro, em bytes. |
| Exemplo | `SYNC_MAX_RESPONSE_BYTES=1048576` |
| Valor recomendado | `1048576` (1 MiB). |
| Se ausente | 1 MiB. |
| Limitação conhecida | Só é aplicado quando a resposta declara `Content-Length` (C10-F05). |

### 1.7 Outras variáveis com impacto de segurança

| Variável | Nota |
|---|---|
| `SYNC_MODE` | `auto` (padrão) ou `manual`. Com `manual`, o envio agendado (`--auto`) é ignorado. |
| `HTTP_PROXY` / `HTTPS_PROXY` / `ALL_PROXY` (ambiente do processo PHP) | **Não definir** nos processos que correm o sync, ou então usar um proxy controlado pela plataforma. Com proxy, a fixação de IP deixa de se aplicar e o proxy recebe o token (C10-F06). |
| `SUPERADMIN_PASSWORD` (`SUPERADMIN_EMAIL`, `SUPERADMIN_NAME`) | **Obrigatório na prática** antes de qualquer `db:seed`. Sem ele o seeder usa uma palavra-passe publicada, e cada `db:seed` repõe a palavra-passe do super admin (C10-F03). Valor: único, longo, guardado num cofre. |
| `ADMIN_REGISTRATION_PASSWORD` | Não é usado por nenhum código (Informativo). |

---

## 2. Checklist de pré-deploy (não executado)

Marcar cada item **com evidência** (comando, saída resumida, data e responsável). Nenhum item foi executado nesta auditoria.

### 2.1 Bloqueantes de segurança (correcções por autorizar)
- [ ] R1 / C10-F03: seeder do super admin corrigido. **E** confirmado pelo operador que o super admin de produção não usa a palavra-passe por omissão. **E** palavra-passe removida do README.
- [ ] R2 / C10-F01: variantes de chave em `POST /admin/settings` recusadas; testes `C10SettingsBypassAuditTest` invertidos e a passar **em MariaDB e em MySQL 5.7**.
- [ ] R3 / C10-F02: `role_permissions` sem auto-concessão.
- [ ] R4 / C10-F09: licença mascarada em `/profile`; licenças expiradas recusadas no ingest (C8-05 invertido).
- [ ] R5 / C10-F10: `/admin/logs` exclusivo do super admin.
- [ ] R7: revogação de tokens Sanctum disponível (pré-requisito da Phase B).

### 2.2 Base de dados
- [ ] Validação em **Percona/MySQL 5.7.44** descartável (§3) com a versão exacta registada (`SELECT VERSION()`).
- [ ] Backup completo e verificado da produção **antes** de migrar (feito pelo operador e fora do repositório).
- [ ] `php artisan migrate --pretend` revisto. O ramo acrescenta **quatro** migrações relativamente a `main`; confirmar no servidor quais estão pendentes:
  - `2026_12_19_100000_create_sale_adjustment_audits_table`
  - `2026_12_19_110000_create_offline_sync_attempts_table`
  - `2026_12_19_130000_create_backup_records_table` (C9.4, protegida por `hasTable`)
  - `2026_12_20_100000_add_idempotency_key_to_debt_payments_table`

  Só a do C9.4 tem validação dedicada de instalação existente, rollback e reaplicação (script C9, em MariaDB). As outras três correm na suite (base nova) e precisam da mesma validação em 5.7.44.
- [ ] Plano de rollback: `php artisan migrate:rollback --step=N`, com N = número de migrações aplicadas no deploy, revisto com `--pretend`. O rollback do C9.4 remove só `backup_records`; os ficheiros de backup não são afectados e voltam a ser adoptados como registos `legacy`. Antes de reverter `add_idempotency_key_to_debt_payments_table`, confirmar o efeito sobre pagamentos já gravados.

### 2.3 Configuração
- [ ] `.env` da nuvem: `CLOUD_SYNC_TOKEN` novo (ou vazio, por decisão), `CLOUD_SYNC_URL` explícito, `SYNC_INSECURE_HTTP_HOSTS` vazio, `SYNC_ALLOW_PRIVATE_TARGETS` ausente ou `false`, `SUPERADMIN_PASSWORD` definido.
- [ ] Clientes: sem o token mestre; o token do tenant é configurado por um admin com `manage_integrations`.
- [ ] Nenhuma variável de proxy no ambiente dos workers de sync.
- [ ] `php artisan config:cache` e `route:cache` executados após o deploy; `php -m` inclui `curl`.

### 2.4 Verificações pós-deploy (sem dados reais de clientes)
- [ ] `GET /up` responde 200.
- [ ] `POST /api/v1/auth/register` devolve 403.
- [ ] `POST /api/sync/ingest` sem token devolve 401.
- [ ] `/settings` (separador sync) não mostra o token; mostra só "Configurado".
- [ ] Um admin de tenant não vê backups de plataforma; um uuid alheio devolve 404.
- [ ] `zbiz:sync-push --dry-run` num tenant de teste não envia nada e indica o destino validado.
- [ ] Logs sem tokens: `grep -c` pelo valor novo no `laravel.log` deve dar 0 (fazer localmente no servidor, sem copiar o log).

---

## 3. Procedimento reprodutível — validação Percona/MySQL 5.7.44

Requer um host com Docker ou Podman e autorização para usar a imagem. **Nunca apontar à produção nem a `zbizplus_db`.**

```bash
# 1. Instância descartável (porta local livre, senha fictícia gerada na hora)
PW=$(openssl rand -hex 16)
docker run -d --name zbiz57-compat -e MYSQL_ROOT_PASSWORD="$PW" -p 127.0.0.1:3357:3306 \
  percona:5.7.44 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci
mysql -h127.0.0.1 -P3357 -uroot -p"$PW" -N -e 'SELECT VERSION()'   # registar a versão exacta

# 2. Migração de instalação existente, constraints, rollback e reaplicação do C9
COMPAT_HOST=127.0.0.1 COMPAT_PORT=3357 COMPAT_USER=root COMPAT_PASSWORD="$PW" \
COMPAT_DB=zbiz_c10_compat_test DB_SOCKET= scripts/security/c9-migration-compat-check.sh

# 3. Suite completa: copiar o phpunit.xml para um ficheiro fora do repositório, com
#    DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3357, DB_DATABASE=zbiz_c10_57_test
#    (criar antes) e force="true". Confirmar a ligação com um teste-sonda antes de correr.
php vendor/bin/pest -c /caminho/fora/do/repo/phpunit.mysql57.xml
php vendor/bin/pest -c /caminho/fora/do/repo/phpunit.mysql57.xml --group=c10-audit   # F01 deve reproduzir-se

# 4. Limpeza
docker rm -f zbiz57-compat
```

Resultado esperado para declarar compatibilidade: a suite com as mesmas 3 falhas pré-existentes conhecidas em MariaDB (ou menos) e o script a terminar com "Concluído.". Qualquer falha nova tem de ser investigada antes do deploy.
