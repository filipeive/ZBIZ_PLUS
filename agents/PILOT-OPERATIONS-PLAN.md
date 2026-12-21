# ZBIZ+ — Plano operacional para o piloto controlado

**Data:** 2026-12-20 · **Estado:** preparado, **não executado como rotina** (nenhum serviço externo configurado, nenhum cron instalado).

**Nota de 2026-12-21:** durante a publicação do commit `63013b2`, foram executados dois backups manuais (`PHP_BACKUP` do `release_guard`, não o cron deste plano) e uma reposição de ensaio pontual — ver §4. Isto confirma que o método descrito abaixo funciona, mas **não substitui** a rotina diária com cron, cópia externa e ensaio mensal, que continua por instalar.

**Alojamento:**
- HostGator, partilhado, Apache;
- DNS `ns94/ns95.hostgator.com.br`, IP `192.185.214.13`, sem CDN visível (pedido `HEAD` público de 2026-12-20);
- aplicação em `/home2/fil59537/zbiz_plus`, base `fil59537_zbiz_plus` (Percona 5.7.44-48).

**Objectivos do piloto:** RPO ≤ 24 h, RTO ≤ 4 h, falhas detectadas em ≤ 10 min.

**Cada passo marcado com 🔒 exige autorização separada do dono** (servidor, credenciais ou serviço externo).

## 0. Pré-requisitos

| # | Pré-requisito | Como confirmar | Estado |
|---|---|---|---|
| 0.1 | Acesso SSH ou terminal do cPanel à conta `fil59537` | cPanel → Terminal / SSH Access | por confirmar |
| 0.2 | Caminho do PHP 8.3 do cron | `ls /opt/cpanel/ea-php83/root/usr/bin/php` ou cPanel → MultiPHP | por confirmar |
| 0.3 | Política de backups da HostGator (frequência, retenção, reposição a pedido) | pedido escrito ao suporte | por confirmar |
| 0.4 | Espaço livre na quota (backups locais de 7 dias) | cPanel → Disk Usage | por confirmar |
| 0.5 | Uma máquina fora do alojamento para a cópia externa (o PC Linux do dono serve no piloto) | — | disponível |
| 0.6 | **`SYNC_MODE=manual` no `.env` do servidor** antes de ligar o cron. O único agendamento existente é `zbiz:sync-push --auto` de 5 em 5 min, e no servidor central não deve percorrer as empresas | `grep -c '^SYNC_MODE=manual' .env` (conta, sem mostrar valores) | 🔒 por confirmar |
| 0.7 | `TRUSTED_PROXIES` (P0-10): o servidor recebe o IP real do cliente? | ver §9 | parcialmente validado (2026-12-21); falta confirmação da HostGator sobre o achado Cloudflare |

## 1. Backup diário 🔒

**Credenciais fora da linha de comando:** ficheiro `~/.zbiz-backup.cnf`, `chmod 600`, com `[client] user=... password=... host=localhost`. É criado pelo dono e nunca é versionado nem copiado.

**Script `~/bin/zbiz-backup.sh`** (`chmod 700`):
```bash
#!/bin/bash
set -euo pipefail
umask 077
DB=fil59537_zbiz_plus
DIR="$HOME/backups/zbiz"; mkdir -p "$DIR"
TS=$(date +%Y%m%d-%H%M%S)
F="$DIR/zbiz-$TS.sql.gz"
CNF="$HOME/.zbiz-backup.cnf"

# 1) Dump consistente (InnoDB) sem bloquear a aplicação
mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --triggers --hex-blob \
  --default-character-set=utf8mb4 --no-tablespaces "$DB" | gzip -9 > "$F.part"

# 2) Verificação automática de integridade
gzip -t "$F.part"
[ "$(stat -c %s "$F.part")" -gt 100000 ]                       # não vazio
TABLES=$(zcat "$F.part" | grep -c '^CREATE TABLE')
[ "$TABLES" -ge 55 ]                                            # esquema completo: 60 tabelas depois do C12-B (59 antes); ajustar ao valor real
zcat "$F.part" | tail -c 200 | grep -q 'Dump completed'         # dump terminou

# 3) Contagens de referência para o ensaio de reposição
mysql --defaults-extra-file="$CNF" -N "$DB" -e "
  SELECT 'sales', tenant_id, COUNT(*), COALESCE(SUM(total_amount),0) FROM sales GROUP BY tenant_id;
  SELECT 'financial_transactions', tenant_id, COUNT(*), COALESCE(SUM(amount),0) FROM financial_transactions GROUP BY tenant_id;
  SELECT 'products', tenant_id, COUNT(*), 0 FROM products GROUP BY tenant_id;
  SELECT 'migrations', 0, COUNT(*), 0 FROM migrations;" > "$DIR/zbiz-$TS.counts.tsv"

mv "$F.part" "$F"
sha256sum "$F" "$DIR/zbiz-$TS.counts.tsv" > "$DIR/zbiz-$TS.sha256"

# 4) Retenção local: 7 dias
find "$DIR" -name 'zbiz-*' -mtime +7 -delete

# 5) Batimento (para o alerta do §6)
date -Is > "$DIR/LAST_OK"
```

**Ficheiros (`storage/app`, logótipos, recibos): semanal.**
```bash
tar -C /home2/fil59537/zbiz_plus -czf "$HOME/backups/zbiz/files-$(date +%Y%m%d).tgz" storage/app && gzip -t "$HOME/backups/zbiz/files-$(date +%Y%m%d).tgz"
```

**Cron (cPanel → Cron Jobs):**
- `MAILTO` é o e-mail do dono; a saída só é enviada em falha.
- `-mtime +28` dá 4 cópias semanais de ficheiros.
```
15 2 * * *  $HOME/bin/zbiz-backup.sh > /dev/null 2> $HOME/backups/zbiz/last-error.log || cat $HOME/backups/zbiz/last-error.log
30 2 * * 0  tar -C /home2/fil59537/zbiz_plus -czf $HOME/backups/zbiz/files-$(date +\%Y\%m\%d).tgz storage/app && find $HOME/backups/zbiz -name 'files-*' -mtime +28 -delete
```

## 2. Cópia externa ao alojamento 🔒
**Piloto: o PC do dono puxa a cópia todos os dias.** Não precisa de serviço novo, só de SSH (0.1). Crontab local:
```bash
# 07:00, depois do backup das 02:15
0 7 * * * rsync -a --ignore-existing -e ssh fil59537@zbizplus.online:backups/zbiz/ "$HOME/zbiz-offsite/" \
  && cd "$HOME/zbiz-offsite" && for s in $(ls -t zbiz-*.sha256 | head -1); do sha256sum -c "$s"; done \
  && find "$HOME/zbiz-offsite" -name 'zbiz-*' -mtime +30 -delete
```
- Guardar a pasta num disco encriptado (LUKS) ou cifrar cada ficheiro com `gpg --symmetric`. **Os dumps contêm dados pessoais e financeiros de todos os clientes.**
- **Sem SSH:** descarregar pelo cPanel (File Manager) o ficheiro do dia e verificar `sha256sum -c` localmente.
- **Lançamento comercial:** destino de objectos (S3/B2) com chave só de escrita, via `rclone`. É instalação nova; exige autorização.

## 3. Verificação automática da integridade
- **No servidor, a cada backup (§1):** `gzip -t`, tamanho mínimo, número de tabelas, marca `Dump completed` e sha256. Se algum falhar, o script sai com erro e o cron envia o e-mail.
- **Fora do servidor, a cada cópia (§2):** `sha256sum -c` confirma que a cópia é igual à original.
- **Falta de backup:** detectada pelo batimento `LAST_OK` (§6).

## 4. Ensaio real de reposição em ambiente isolado
**Mensal, no PC do dono:**
- usa uma instância MariaDB descartável, sem tocar em nenhuma base existente;
- é o mesmo método usado nos testes C12-B/C13.
```bash
W=$(mktemp -d); mkdir -p $W/data $W/run
mariadb-install-db --no-defaults --datadir=$W/data --auth-root-authentication-method=socket > /dev/null
mariadbd --no-defaults --datadir=$W/data --socket=$W/run/s.sock --port=3398 --bind-address=127.0.0.1 \
  --pid-file=$W/run/m.pid --explicit-defaults-for-timestamp=0 --skip-networking=0 & sleep 5
START=$(date +%s)
mariadb --no-defaults -S $W/run/s.sock -u root -e "CREATE DATABASE zbiz_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
D=$(ls -t ~/zbiz-offsite/zbiz-*.sql.gz | head -1); C=${D%.sql.gz}.counts.tsv
zcat "$D" | mariadb --no-defaults -S $W/run/s.sock -u root zbiz_restore
mariadb --no-defaults -S $W/run/s.sock -u root -N zbiz_restore -e "
  SELECT 'sales', tenant_id, COUNT(*), COALESCE(SUM(total_amount),0) FROM sales GROUP BY tenant_id;
  SELECT 'financial_transactions', tenant_id, COUNT(*), COALESCE(SUM(amount),0) FROM financial_transactions GROUP BY tenant_id;
  SELECT 'products', tenant_id, COUNT(*), 0 FROM products GROUP BY tenant_id;
  SELECT 'migrations', 0, COUNT(*), 0 FROM migrations;" > $W/restored.tsv
diff <(sort "$C") <(sort $W/restored.tsv) && echo "REPOSIÇÃO OK em $(( $(date +%s) - START )) s" || echo "DIVERGÊNCIA"
kill $(cat $W/run/m.pid); rm -rf "$W"
```
- **Critério:** `diff` vazio. O tempo medido é o RTO da base.
- **Registo:** guardar data, ficheiro, resultado e tempo num relatório em `agents/`.
- **Trimestral:** ensaio completo (código com `release_guard` num ambiente de teste + base), com o RTO total.

**Ensaio realizado em 2026-12-20/21 (ligado à publicação, não à rotina mensal):** reposição do backup `20261220-190131-63013b` (executado pelo `PHP_BACKUP` do `release_guard`, antes do envio de ficheiros) numa instância MariaDB local descartável. Resultado: 59/59 tabelas, 180/180 linhas idênticas às de produção, sem divergências, em cerca de 0,75 s. **Isto comprova que o método de reposição funciona e que o backup é restaurável**, mas é uma prova pontual associada à publicação — não cria a rotina mensal nem substitui o cron do §1, que continuam por instalar.

## 5. Monitorização de disponibilidade 🔒
**Serviço externo gratuito** (UptimeRobot ou Better Stack, por escolha do dono):

| Monitor | Alvo | Intervalo | Condição |
|---|---|---|---|
| Disponibilidade | `https://zbizplus.online/up` | 5 min | HTTP 200 |
| Login | `https://zbizplus.online/login` | 5 min | 200 e a palavra-chave `_token` |
| API | `https://zbizplus.online/api/health` | 5 min | 200 |
| Certificado TLS | `zbizplus.online` | diário | alerta a 14 dias do fim |
| Domínio | `zbizplus.online` | diário | alerta a 30 dias do fim |

**Alertas:** e-mail e SMS ou Telegram ao dono e a um suplente. Dois falhanços seguidos geram alerta (cerca de 10 min).

## 6. Alertas de falhas 🔒

| Falha | Mecanismo | Alerta |
|---|---|---|
| Backup falhou | cron do §1 com `MAILTO` | e-mail imediato |
| Backup em falta | batimento: o script faz `curl -fsS -m 10 https://hc-ping.com/<uuid>` no fim (Healthchecks.io gratuito), com período de 24 h e tolerância de 2 h | e-mail/SMS se não houver sinal em 26 h |
| Cron parado | o mesmo, com um segundo batimento de 15 em 15 min no cron | 30 min sem sinal |
| Erros da aplicação | cron diário às 08:00: `grep -c '\.ERROR\|\.CRITICAL' storage/logs/laravel-$(date -d yesterday +\%F).log`, que envia e-mail se o resultado for maior que 0 | e-mail diário |
| Sincronização offline | o mesmo `grep` filtrado por `sync`/`ingest` | e-mail diário |
| Disco | cron semanal: `du -sh ~/backups ~/zbiz_plus/storage` | e-mail semanal |

**Rastreio de erros em tempo real** (Sentry ou semelhante) exige um pacote novo, por isso fica para P1 (instalação de dependências autorizada).

## 7. Rotação de logs 🔒
No `.env` do servidor (alterar só estas três chaves, sem mostrar os outros valores):
```
LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning
```
Depois:
```bash
cd /home2/fil59537/zbiz_plus && php artisan config:clear
gzip -c storage/logs/laravel.log > ~/backups/zbiz/laravel-single-$(date +%F).log.gz && : > storage/logs/laravel.log
```
- **Verificação:** no dia seguinte deve existir `storage/logs/laravel-YYYY-MM-DD.log`.
- O canal `daily` já existe em `config/logging.php:68-74`.

## 8. Plano de rollback

| Componente | Como | Testado |
|---|---|---|
| Código | `python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --rollback <id>`: repõe as cópias, apaga os ficheiros novos, volta a verificar o sha256 e a saúde | sim, no servidor (C12, release `20261220-045200-951442`) |
| `vendor/` e `public/build/` | `--rollback-assets <id>` | só localmente (C12-B); não será usado nesta publicação |
| Base: migração `2026_12_23_100000_create_stock_reviews_table` (única pendente desde `c28ad5b`) | aditiva: tabela `stock_reviews` + coluna `sales.stock_review_status` (nullable) + índice. O código anterior ignora-as; **o rollback do código não exige rollback da base** | suite em MariaDB 10.11 |
| Base: corrupção ou erro de dados | restauro do dump feito pelo `release_guard` imediatamente antes do deploy (verificado com `gzip -t`). **Destrutivo:** perde as escritas posteriores. Exige autorização | ensaio local (§4) |

**Decisão de rollback:**
- até 30 min depois do deploy, qualquer falha das verificações HTTP ou um erro 500 novo leva a rollback do código;
- depois disso, corrigir para a frente com um teste, salvo uma fuga de dados (S1), que leva a rollback imediato.

## 9. PHP, motor de base de dados e IP do cliente
```bash
# no servidor (só leitura)
php -v | head -1                                  # esperado 8.3.x (composer.json: ^8.2)
cd /home2/fil59537/zbiz_plus && php artisan about --only=environment
mysql --defaults-extra-file=$HOME/.zbiz-backup.cnf -N -e "SELECT VERSION()"   # esperado 5.7.44-48
# localmente, sem tocar no servidor
python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --plan
```
- **Motor:** Percona 5.7 está fora de suporte. O piloto pode decorrer nele, porque a suite passa e o esquema é compatível. A migração para MariaDB 10.11 é a P1-3 (plano em `docs/C12B-DB-ENGINE-MIGRATION-PLAN.md`).
  - **Confirmado só de leitura em 2026-12-21** (durante a publicação): PHP 8.3.38 no servidor; motor de base de dados Percona 5.7.44-48. Nenhuma alteração foi feita; apenas leitura.
- **IP do cliente (P0-10):** o pedido público mostra `Server: Apache`, sem cabeçalhos de CDN ou proxy, e o DNS aponta directamente para a HostGator.
  - **Hipótese provável:** `REMOTE_ADDR` é o IP real e `TRUSTED_PROXIES` vazio está correcto.
  - **Confirmação só de leitura:** em cPanel → Raw Access ou Visitors, os pedidos recentes devem mostrar IPs públicos variados, não `127.0.0.1` nem um IP fixo da HostGator.
  - **Se aparecer um IP fixo:** é um proxy interno. Nesse caso, `TRUSTED_PROXIES` deve ter **só** esse IP, nunca `*`.
  - **Investigação feita em 2026-12-21 (leitura, sem alterações):**
    1. Uma chamada HTTPS de leitura ao servidor (mecanismo de uso único do `release_guard`) devolveu `REMOTE_ADDR` igual ao IP público real da ligação de teste (confirmado de forma independente via `api.ipify.org`), e nenhum dos cabeçalhos `X-Forwarded-For`, `X-Real-IP`, `CF-Connecting-IP` ou `Forwarded` esteve presente.
    2. Leitura do log de acesso bruto do Apache (até 1000 linhas mais recentes, mesmo mecanismo) mostrou origens públicas variadas, sem nenhum IP interno/privado e sem um único IP de infraestrutura a concentrar o tráfego — à excepção do próprio IP de teste usado nas chamadas desta sessão.
    3. **Achado a esclarecer:** o endereço IPv6 `2a06:98c0:3600::103` (14 ocorrências no log HTTPS) pertence ao bloco `2a06:98c0::/29`, publicado pela Cloudflare; é tecnicamente associável a tráfego de saída de Cloudflare Workers, o que **não prova** que o domínio esteja atrás de um proxy Cloudflare, mas também não permite excluir essa hipótese só com os meios locais.
  - **Estado em 2026-12-21: PARCIALMENTE VALIDADO, não fechado.** Ligação directa Apache/PHP e diversidade de IPs confirmadas; ausência de qualquer proxy em **todos** os pedidos não está demonstrada por causa do achado Cloudflare acima. `TRUSTED_PROXIES` **mantém-se vazio** — não há evidência que justifique alterá-lo. **Próximo passo:** pergunta directa ao suporte da HostGator (sem partilhar credenciais), confirmando se existe alguma camada de proxy/CDN/Cloudflare entre o cliente e o Apache, e se `2a06:98c0:3600::103` pode gerar pedidos legítimos ao servidor. Só depois dessa resposta se pode marcar P0-10 como VERIFIED.
- **CGNAT das operadoras móveis:** muitos clientes podem partilhar o mesmo IP público. Os limites por IP (30/min na API pública e 5/min nos pedidos de recuperação) podem afectar utilizadores legítimos atrás do mesmo IP. Os limites por número de telefone (3 envios em 15 min) e por OTP continuam a ser o controlo principal. Vigiar respostas 429 no piloto.
