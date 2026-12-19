#!/usr/bin/env bash
# =============================================================================
# C9 — Verificação de compatibilidade da migração backup_records
# (MySQL / Percona 5.7.44, MariaDB 10.x). PREPARADO, NÃO EXECUTADO em 5.7.
#
# Corre APENAS contra uma instância DESCARTÁVEL. O script:
#   1. cria a base COMPAT_DB (nome obrigatoriamente terminado em _compat_test);
#   2. aplica todas as migrações excepto a nova (estado de uma instalação existente);
#   3. aplica as pendentes (só a nova) e mostra SHOW CREATE TABLE;
#   4. verifica unique e FK; faz rollback só da nova e reaplica;
#   5. apaga a base COMPAT_DB.
# Nunca toca noutras bases. Recusa correr se COMPAT_DB já existir.
#
# Uso (exemplo):
#   COMPAT_HOST=127.0.0.1 COMPAT_PORT=3357 COMPAT_USER=root COMPAT_PASSWORD=... \
#   COMPAT_DB=zbiz_c9_compat_test scripts/security/c9-migration-compat-check.sh
# =============================================================================
set -euo pipefail

: "${COMPAT_HOST:?defina COMPAT_HOST}"
: "${COMPAT_PORT:?defina COMPAT_PORT}"
: "${COMPAT_USER:?defina COMPAT_USER}"
: "${COMPAT_DB:?defina COMPAT_DB}"
COMPAT_PASSWORD="${COMPAT_PASSWORD:-}"

case "$COMPAT_DB" in
  *_compat_test) ;;
  *) echo "Recusado: COMPAT_DB tem de terminar em _compat_test." >&2; exit 2 ;;
esac

OPTS=$(mktemp); chmod 600 "$OPTS"; trap 'rm -f "$OPTS"' EXIT
printf '[client]\nuser="%s"\npassword="%s"\nhost="%s"\nport=%s\n' "$COMPAT_USER" "$COMPAT_PASSWORD" "$COMPAT_HOST" "$COMPAT_PORT" > "$OPTS"
SQL() { mysql --defaults-extra-file="$OPTS" "$@"; }

echo "Servidor: $(SQL -N -e 'SELECT VERSION()')"
if [ -n "$(SQL -N -e "SHOW DATABASES LIKE '$COMPAT_DB'")" ]; then
  echo "Recusado: a base $COMPAT_DB já existe." >&2; exit 3
fi
SQL -e "CREATE DATABASE \`$COMPAT_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

export APP_ENV=testing DB_CONNECTION=mysql DB_HOST="$COMPAT_HOST" DB_PORT="$COMPAT_PORT" \
       DB_USERNAME="$COMPAT_USER" DB_PASSWORD="$COMPAT_PASSWORD" DB_DATABASE="$COMPAT_DB" \
       CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync

EFFECTIVE=$(php artisan tinker --execute 'echo DB::connection()->getDatabaseName();' | tail -1)
if [ "$EFFECTIVE" != "$COMPAT_DB" ]; then
  echo "Recusado: ligação efectiva ($EFFECTIVE) diferente de $COMPAT_DB." >&2; exit 4
fi

NEW=database/migrations/2026_12_19_130000_create_backup_records_table.php
ARGS=$(ls database/migrations/*.php | grep -v 2026_12_19_130000 | sed 's/^/--path=/' | tr '\n' ' ')

echo "== 1. Instalação existente (sem a nova migração)"
php artisan migrate --force $ARGS
SQL "$COMPAT_DB" -e "INSERT INTO tenants (name,slug,business_type,status,created_at,updated_at) VALUES ('T1','t1','retail','active',NOW(),NOW())"

echo "== 2. Aplicar pendentes"
php artisan migrate --force
SQL "$COMPAT_DB" -e "SHOW CREATE TABLE backup_records\G"

echo "== 3. Constraints (os dois INSERT seguintes TÊM de falhar)"
SQL "$COMPAT_DB" -e "INSERT INTO backup_records (uuid,scope,tenant_id,filename,size_bytes,source,created_at,updated_at) VALUES (UUID(),'tenant',1,'x.sql',1,'legacy',NOW(),NOW())"
SQL "$COMPAT_DB" -e "INSERT INTO backup_records (uuid,scope,tenant_id,filename,size_bytes,source,created_at,updated_at) VALUES (UUID(),'tenant',1,'x.sql',1,'legacy',NOW(),NOW())" && { echo "FALHA: unique não aplicado"; exit 5; } || echo "OK: unique(filename)"
SQL "$COMPAT_DB" -e "INSERT INTO backup_records (uuid,scope,tenant_id,filename,size_bytes,source,created_at,updated_at) VALUES (UUID(),'tenant',999,'y.sql',1,'legacy',NOW(),NOW())" && { echo "FALHA: FK não aplicada"; exit 6; } || echo "OK: FK tenant_id"

echo "== 4. Rollback só da nova e reaplicação"
php artisan migrate:rollback --force --path="$NEW"
SQL "$COMPAT_DB" -N -e "SELECT COUNT(*) FROM tenants" | grep -qx 1 && echo "OK: dados existentes intactos"
php artisan migrate --force
php artisan migrate:status | grep backup_records

echo "== 5. Limpeza"
SQL -e "DROP DATABASE \`$COMPAT_DB\`"
echo "Concluído."
