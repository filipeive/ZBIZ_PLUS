#!/usr/bin/env python3
"""
C12 §5 — Deploy com integridade verificável (wrapper do deploy.py local, que não é versionado).

O deploy só é dado como bem-sucedido quando TODOS os passos passam; HTTP 200 não basta.

  1. Fonte limpa: exporta o commit (git archive) para um directório temporário; as alterações
     locais por commitar nunca são enviadas.
  2. Cobertura: todos os PHP de app/, routes/, config/, database/migrations/, bootstrap/ e as
     views Blade têm de estar na lista de deploy; caso contrário aborta antes de enviar.
     composer.lock diferente do servidor também aborta (exige deploy de vendor/ à parte).
  3. Manifesto remoto (sha256) antes do envio → diferenças.
  4. Backup prévio no servidor: dump da base de dados (verificado com gzip -t) e cópia de cada
     ficheiro que vai ser substituído; ficheiros novos ficam registados. Sem backup, não há envio.
  5. Envio só dos ficheiros diferentes.
  6. Manifesto pós-envio: cada ficheiro remoto tem de ter o sha256 local; aborta ao primeiro desvio.
  7. Migrações (só com --migrate) e verificação da aplicação no servidor: arranque, todas as
     classes de app/ carregáveis, controladores das rotas existentes, migrações pendentes = 0.
  8. Verificações HTTP funcionais (/up, /login com formulário e CSRF, API sem token → 401 JSON,
     área autenticada → redirecção para o login).

Rollback (ficheiros): --rollback <id> repõe as cópias guardadas no passo 4, apaga os ficheiros que
o deploy criou e volta a verificar o sha256 de cada ficheiro e a saúde da aplicação.
Rollback (base de dados): ver docs/C12-FINAL-REMEDIATION.md (restauro do dump; destrutivo).

Uso:
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --plan
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --deploy [--migrate]
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --rollback <id>
"""
from __future__ import annotations

import argparse
import hashlib
import importlib.util
import json
import os
import re
import secrets
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request

REPO = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
REFUSED_TARGET_MARKERS = ("lifechurch",)
COVERAGE_RULES = [
    (re.compile(r"^app/.+\.php$"), "app"),
    (re.compile(r"^routes/.+\.php$"), "routes"),
    (re.compile(r"^config/.+\.php$"), "config"),
    (re.compile(r"^database/migrations/.+\.php$"), "migrations"),
    (re.compile(r"^bootstrap/(app|providers)\.php$"), "bootstrap"),
    (re.compile(r"^resources/views/.+\.blade\.php$"), "views"),
]

# ----------------------------------------------------------------------------- PHP remoto

PHP_HEAD = r"""<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !hash_equals('__TOKEN__', (string)($_SERVER['HTTP_X_SETUP_TOKEN'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
register_shutdown_function(static function (): void { if (is_file(__FILE__)) { @unlink(__FILE__); } });
@set_time_limit(600); @ini_set('memory_limit', '512M');
$cfg = json_decode((string) base64_decode((string)($_POST['payload_b64'] ?? ''), true), true) ?: [];
$appBase = rtrim((string)$cfg['app_base'], '/');
$home = dirname($appBase);
$relRoot = $home . '/zbiz_releases';
function out(array $o): void { echo json_encode($o, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); }
function inside(string $p, array $roots): bool { foreach ($roots as $r) { if (strpos($p, rtrim($r, '/') . '/') === 0) return true; } return false; }
"""

PHP_MANIFEST = PHP_HEAD + r"""
try {
  $roots = [$appBase, rtrim((string)$cfg['pub_base'], '/')];
  $res = [];
  foreach ((array)$cfg['paths'] as $p) {
    if (!inside($p, $roots) || strpos($p, '..') !== false) { throw new RuntimeException('caminho fora da aplicação'); }
    $res[$p] = is_file($p) ? hash_file('sha256', $p) : null;
  }
  out(['ok' => true, 'sha' => $res]);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_BACKUP = PHP_HEAD + r"""
try {
  $roots = [$appBase, rtrim((string)$cfg['pub_base'], '/')];
  $id = (string)$cfg['release_id'];
  if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{6}$/', $id)) { throw new RuntimeException('id inválido'); }
  $dir = $relRoot . '/' . $id;
  if (is_dir($dir) || !mkdir($dir . '/prev', 0700, true)) { throw new RuntimeException('directório de release'); }
  @chmod($relRoot, 0700);
  $entries = [];
  foreach ((array)$cfg['paths'] as $p) {
    if (!inside($p, $roots) || strpos($p, '..') !== false) { throw new RuntimeException('caminho fora da aplicação'); }
    $e = ['path' => $p, 'existed' => is_file($p), 'sha' => is_file($p) ? hash_file('sha256', $p) : null];
    if ($e['existed']) {
      $dst = $dir . '/prev/' . sha1($p);
      if (!copy($p, $dst) || hash_file('sha256', $dst) !== $e['sha']) { throw new RuntimeException('cópia falhou: ' . basename($p)); }
      $e['copy'] = basename($dst);
    }
    $entries[] = $e;
  }
  // Dump da base de dados (credenciais num ficheiro temporário 0600, nunca na linha de comandos).
  require $appBase . '/vendor/autoload.php';
  $app = require $appBase . '/bootstrap/app.php';
  $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  $c = config('database.connections.' . config('database.default'));
  $cnf = $dir . '/.my.cnf';
  file_put_contents($cnf, "[client]\nuser=\"{$c['username']}\"\npassword=\"" . addcslashes((string)$c['password'], "\"\\") . "\"\nhost=\"{$c['host']}\"\nport={$c['port']}\n");
  chmod($cnf, 0600);
  $dump = $dir . '/db.sql.gz';
  $cmd = 'mysqldump --defaults-extra-file=' . escapeshellarg($cnf) . ' --single-transaction --quick --routines --triggers --no-tablespaces --hex-blob --default-character-set=utf8mb4 --set-gtid-purged=OFF ' . escapeshellarg($c['database']) . ' 2>' . escapeshellarg($dir . '/dump.err') . ' | gzip -9 > ' . escapeshellarg($dump) . '; echo ${PIPESTATUS[0]}';
  $r = []; exec('bash -c ' . escapeshellarg($cmd), $r);
  @unlink($cnf);
  $rc = $r[0] ?? '?';
  $t = []; exec('gzip -t ' . escapeshellarg($dump) . ' && echo OK', $t);
  $tail = []; exec('zcat ' . escapeshellarg($dump) . ' | tail -1', $tail);
  $ok = $rc === '0' && ($t[0] ?? '') === 'OK' && str_contains((string)($tail[0] ?? ''), 'Dump completed');
  $manifest = ['release_id' => $id, 'created_at' => gmdate('c'), 'commit' => (string)$cfg['commit'], 'entries' => $entries,
               'db_dump' => basename($dump), 'db_dump_sha256' => is_file($dump) ? hash_file('sha256', $dump) : null, 'db_dump_ok' => $ok];
  file_put_contents($dir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
  foreach (glob($dir . '/*') as $f) { @chmod($f, is_dir($f) ? 0700 : 0600); }
  if (!$ok) { throw new RuntimeException('dump da base de dados inválido (rc=' . $rc . ')'); }
  out(['ok' => true, 'dir' => $dir, 'copied' => count(array_filter($entries, fn($e) => $e['existed'])), 'new' => count(array_filter($entries, fn($e) => !$e['existed'])), 'db_dump_sha256' => $manifest['db_dump_sha256']]);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_ROLLBACK = PHP_HEAD + r"""
try {
  $roots = [$appBase, rtrim((string)$cfg['pub_base'], '/')];
  $id = (string)$cfg['release_id'];
  if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{6}$/', $id)) { throw new RuntimeException('id inválido'); }
  $dir = $relRoot . '/' . $id;
  $m = json_decode((string) @file_get_contents($dir . '/manifest.json'), true);
  if (!is_array($m) || ($m['release_id'] ?? '') !== $id) { throw new RuntimeException('manifesto de release em falta'); }
  $res = ['restored' => 0, 'removed' => 0, 'mismatch' => []];
  foreach ($m['entries'] as $e) {
    $p = $e['path'];
    if (!inside($p, $roots) || strpos($p, '..') !== false) { throw new RuntimeException('caminho fora da aplicação'); }
    if ($e['existed']) {
      if (!copy($dir . '/prev/' . $e['copy'], $p)) { throw new RuntimeException('reposição falhou: ' . basename($p)); }
      $res['restored']++;
      if (hash_file('sha256', $p) !== $e['sha']) { $res['mismatch'][] = $p; }
    } elseif (is_file($p)) {
      unlink($p); $res['removed']++;
    }
  }
  if (function_exists('opcache_reset')) { @opcache_reset(); }
  $res['ok'] = $res['mismatch'] === [];
  out($res);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_HEALTH = PHP_HEAD + r"""
try {
  if (function_exists('opcache_reset')) { @opcache_reset(); }
  require $appBase . '/vendor/autoload.php';
  $app = require $appBase . '/bootstrap/app.php';
  $app->usePublicPath(rtrim((string)$cfg['pub_base'], '/'));
  $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
  $kernel->bootstrap();
  $o = ['ok' => true];
  if (!empty($cfg['clear_caches'])) {
    foreach (['config:clear', 'route:clear', 'view:clear', 'cache:clear'] as $c) { \Illuminate\Support\Facades\Artisan::call($c); }
  }
  // Todas as classes de app/ carregam (falta de ficheiro ou erro de sintaxe → falha).
  $bad = [];
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appBase . '/app', FilesystemIterator::SKIP_DOTS));
  $n = 0;
  foreach ($it as $f) {
    if ($f->getExtension() !== 'php') continue;
    $rel = substr($f->getPathname(), strlen($appBase . '/app/'), -4);
    $fqcn = 'App\\' . str_replace('/', '\\', $rel);
    $src = (string) file_get_contents($f->getPathname());
    if (!preg_match('/^\s*(final\s+|abstract\s+|readonly\s+)*(class|interface|trait|enum)\s+\w+/m', $src)) continue;
    $n++;
    try { if (!class_exists($fqcn) && !interface_exists($fqcn) && !trait_exists($fqcn) && !enum_exists($fqcn)) $bad[] = $fqcn; }
    catch (Throwable $e) { $bad[] = $fqcn . ': ' . substr($e->getMessage(), 0, 120); }
  }
  $o['classes_checked'] = $n; $o['classes_failed'] = array_slice($bad, 0, 20);
  // Cada rota aponta para um controlador e método existentes.
  $routeBad = []; $routes = app('router')->getRoutes();
  foreach ($routes as $r) {
    $a = $r->getAction('uses');
    if (!is_string($a) || !str_contains($a, '@')) continue;
    [$cls, $m] = explode('@', $a, 2);
    if (!class_exists($cls) || !method_exists($cls, $m)) $routeBad[] = $r->uri() . ' → ' . $a;
  }
  $o['routes'] = count($routes); $o['routes_failed'] = array_slice($routeBad, 0, 20);
  // Migrações pendentes.
  $migrator = app('migrator');
  $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
  $ran = $migrator->getRepository()->getRan();
  $o['migrations_pending'] = array_values(array_diff($files, $ran));
  $o['db'] = \Illuminate\Support\Facades\DB::selectOne('select version() v')->v;
  $o['healthy'] = $bad === [] && $routeBad === [] && $o['migrations_pending'] === [];
  out($o);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'healthy' => false, 'error' => get_class($e) . ': ' . substr($e->getMessage(), 0, 300)]); }
"""


# ----------------------------------------------------------------------------- utilitários

class Abort(Exception):
    pass


def step(msg: str) -> None:
    print(f"\n== {msg}", flush=True)


def sha256_file(path: str) -> str:
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(1 << 20), b""):
            h.update(chunk)
    return h.hexdigest()


def load_deploy_module(target: str):
    path = os.path.join(REPO, "deploy.py")
    if not os.path.isfile(path):
        raise Abort("deploy.py local não encontrado (não é versionado).")
    saved = sys.argv
    sys.argv = ["deploy.py", "--target", target, "--status"]
    try:
        spec = importlib.util.spec_from_file_location("zbiz_deploy", path)
        mod = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(mod)
    finally:
        sys.argv = saved
    return mod


def check_identity(d, target: str, expect_site: str) -> None:
    ident = f"{target} {d.SITE_URL} {d.REMOTE_APP_BASE} {d.REMOTE_PUBLIC_BASE}".lower()
    if any(m in ident for m in REFUSED_TARGET_MARKERS):
        raise Abort(f"Alvo recusado: {target}")
    if d.SITE_URL.rstrip("/") != expect_site.rstrip("/"):
        raise Abort(f"Alvo inesperado: {d.SITE_URL} (esperado {expect_site})")


def export_commit(commit: str, dest: str) -> str:
    sha = subprocess.check_output(["git", "-C", REPO, "rev-parse", commit], text=True).strip()
    archive = subprocess.Popen(["git", "-C", REPO, "archive", sha], stdout=subprocess.PIPE)
    subprocess.check_call(["tar", "-x", "-C", dest], stdin=archive.stdout)
    if archive.wait() != 0:
        raise Abort("git archive falhou")
    return sha


def coverage_gaps(tracked: list[str], deploy_files: set[str]) -> list[str]:
    """Ficheiros versionados que têm de ir no deploy e não estão na lista (função pura, testável)."""
    gaps = []
    for rel in tracked:
        if any(rx.match(rel) for rx, _ in COVERAGE_RULES) and rel not in deploy_files:
            gaps.append(rel)
    return sorted(gaps)


def remote(d, php: str, payload: dict, timeout_note: str = "") -> dict:
    token = secrets.token_hex(24)
    payload = {**payload, "app_base": d.REMOTE_APP_BASE, "pub_base": d.REMOTE_PUBLIC_BASE}
    resp = d._run_remote_php_action("__zbiz_rg_", php.replace("__TOKEN__", token), token, payload)
    if not isinstance(resp, dict) or not resp.get("ok", False):
        raise Abort(f"Acção remota falhou{timeout_note}: {json.dumps(resp, ensure_ascii=False)[:400]}")
    return resp


def remote_manifest(d, files: list[str]) -> dict[str, str | None]:
    out: dict[str, str | None] = {}
    paths = [d.map_remote_path(f) for f in files]
    for i in range(0, len(paths), 400):
        out.update(remote(d, PHP_MANIFEST, {"paths": paths[i:i + 400]})["sha"])
    return {f: out.get(d.map_remote_path(f)) for f in files}


def http_checks(site: str) -> list[str]:
    """Verificações funcionais; devolve a lista de falhas (vazia = tudo bem)."""
    failures = []

    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *a, **k):
            return None

    opener = urllib.request.build_opener(NoRedirect)

    def get(path: str, headers: dict | None = None, method: str = "GET", data: bytes | None = None):
        req = urllib.request.Request(site.rstrip("/") + path, headers={"User-Agent": "zbiz-release-guard", **(headers or {})}, method=method, data=data)
        try:
            r = opener.open(req, timeout=30)
            return r.status, dict(r.headers), r.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.code, dict(e.headers), e.read().decode("utf-8", "replace")

    s, _, body = get("/up")
    if s != 200:
        failures.append(f"/up → {s}")
    s, _, body = get("/login")
    if s != 200 or 'name="_token"' not in body or 'name="password"' not in body:
        failures.append(f"/login → {s} (formulário/CSRF em falta)")
    s, h, _ = get("/dashboard")
    if s not in (301, 302) or "/login" not in (h.get("Location") or h.get("location") or ""):
        failures.append(f"/dashboard sem sessão → {s} (esperado redirecção para /login)")
    s, h, body = get("/api/v1/sales", headers={"Accept": "application/json"})
    if s != 401 or "json" not in (h.get("Content-Type") or h.get("content-type") or ""):
        failures.append(f"/api/v1/sales sem token → {s} (esperado 401 JSON)")
    for bad in ("Stack trace", "SQLSTATE", "/home", "vendor/laravel"):
        if bad in body:
            failures.append(f"resposta da API expõe '{bad}'")
    return failures


# ----------------------------------------------------------------------------- fluxos

def build_plan(d, commit: str, workdir: str, overlays: list[str] | None = None) -> tuple[str, list[str], dict[str, str]]:
    sha = export_commit(commit, workdir)
    # --overlay: versão da árvore de trabalho de um ficheiro versionado, declarada e registada
    # (ex.: alterações locais do dono já publicadas no servidor que não devem ser revertidas).
    for rel in overlays or []:
        src = os.path.join(REPO, rel)
        if not os.path.isfile(src) or not os.path.isfile(os.path.join(workdir, rel)):
            raise Abort(f"--overlay só aceita ficheiros versionados existentes: {rel}")
        with open(src, "rb") as fi, open(os.path.join(workdir, rel), "wb") as fo:
            fo.write(fi.read())
        print(f"  OVERLAY (árvore de trabalho): {rel} · sha256 {sha256_file(src)[:12]}")
    d.LOCAL_BASE = workdir  # o deploy.py passa a ler apenas a exportação limpa
    files = d.get_all_deployable_files()  # inclui a verificação de cobertura de app/ do deploy.py
    tracked = subprocess.check_output(["git", "-C", REPO, "ls-tree", "-r", "--name-only", sha], text=True).split()
    gaps = coverage_gaps(tracked, set(files))
    if gaps:
        raise Abort("Ficheiros versionados fora do deploy (abortado antes de enviar): " + ", ".join(gaps[:15]))
    local = {f: sha256_file(os.path.join(workdir, f)) for f in files}
    return sha, files, local


def do_plan_or_deploy(d, args) -> int:
    with tempfile.TemporaryDirectory(prefix="zbiz-release-") as workdir:
        step(f"1–2. Fonte limpa ({args.commit}) e cobertura")
        sha, files, local = build_plan(d, args.commit, workdir, args.overlay)
        print(f"  commit {sha[:12]} · {len(files)} ficheiros na lista de deploy · cobertura OK")

        step("3. Manifesto remoto (antes)")
        before = remote_manifest(d, files)
        keep = set(args.keep or [])
        unknown = keep - set(files)
        if unknown:
            raise Abort("--keep com ficheiros fora da lista de deploy: " + ", ".join(sorted(unknown)))
        for f in sorted(keep):
            print(f"  MANTIDO no servidor (não enviado): {f} · remoto {str(before.get(f))[:12]} · commit {local[f][:12]}")
        diff = [f for f in files if before.get(f) != local[f] and f not in keep]
        print(f"  diferentes/novos: {len(diff)}")
        for f in diff[:40]:
            print(f"    {'NOVO ' if before.get(f) is None else 'ALT  '}{f}")
        if "composer.lock" in diff:
            raise Abort("composer.lock difere do servidor: é necessário um deploy de vendor/ (bundle) controlado.")
        if args.plan:
            health = remote(d, PHP_HEALTH, {})
            print(f"  saúde actual: healthy={health.get('healthy')} classes={health.get('classes_checked')} rotas={health.get('routes')} migrações pendentes={len(health.get('migrations_pending', []))}")
            return 0
        if not diff and not args.migrate:
            print("  nada a enviar")
        release_id = time.strftime("%Y%m%d-%H%M%S", time.gmtime()) + "-" + sha[:6]

        if diff:
            step("4. Backup prévio (base de dados + ficheiros a substituir)")
            bk = remote(d, PHP_BACKUP, {"release_id": release_id, "commit": sha, "paths": [d.map_remote_path(f) for f in diff]})
            print(f"  release {release_id}: {bk['copied']} cópias, {bk['new']} novos, dump sha256 {bk['db_dump_sha256'][:16]}…")

            step("5. Envio")
            d.deploy(diff, force=True, dry_run=False, auto_yes=True)

            step("6. Manifesto remoto (depois)")
            after = remote_manifest(d, files)
            bad = [f for f in files if (after.get(f) != before.get(f) if f in keep else after.get(f) != local[f])]
            if bad:
                raise Abort(f"{len(bad)} ficheiro(s) com sha256 diferente após o envio (ex.: {bad[:5]}). "
                            f"Rollback: --rollback {release_id}")
            print(f"  {len(files)} ficheiros verificados (sha256 = commit {sha[:12]}; {len(keep)} mantidos inalterados)")

        if args.migrate:
            step("7a. Migrações")
            d.run_remote_migrate(dry_run=False)

        step("7b. Saúde da aplicação no servidor")
        health = remote(d, PHP_HEALTH, {"clear_caches": True})
        print(f"  classes {health.get('classes_checked')} (falhas {len(health.get('classes_failed', []))}) · rotas {health.get('routes')} (falhas {len(health.get('routes_failed', []))}) · migrações pendentes {health.get('migrations_pending')}")
        if not health.get("healthy"):
            raise Abort("Aplicação não saudável após o deploy: " + json.dumps(health, ensure_ascii=False)[:600]
                        + (f"\nRollback: --rollback {release_id}" if diff else ""))

        step("8. Verificações HTTP funcionais")
        failures = http_checks(d.SITE_URL)
        if failures:
            raise Abort("Verificações HTTP falharam: " + "; ".join(failures) + (f"\nRollback: --rollback {release_id}" if diff else ""))
        print("  OK")
        print(f"\nDEPLOY VERIFICADO · commit {sha[:12]}" + (f" · release {release_id}" if diff else ""))
    return 0


def do_rollback(d, args) -> int:
    step(f"Rollback de ficheiros da release {args.rollback}")
    res = remote(d, PHP_ROLLBACK, {"release_id": args.rollback})
    print(f"  repostos {res['restored']} · removidos {res['removed']} · sha256 divergentes {len(res['mismatch'])}")
    health = remote(d, PHP_HEALTH, {"clear_caches": True})
    print(f"  saúde: healthy={health.get('healthy')} pendentes={health.get('migrations_pending')}")
    failures = http_checks(d.SITE_URL)
    if not res.get("ok") or failures or not health.get("healthy", False):
        print("  ATENÇÃO: " + "; ".join(failures))
        return 2
    print("ROLLBACK VERIFICADO")
    return 0


def self_test() -> int:
    """Testes offline das regras que decidem abortar (não contacta o servidor)."""
    tracked = ["app/Models/A.php", "app/Support/B.php", "routes/web.php", "config/app.php",
               "database/migrations/x.php", "resources/views/a.blade.php", "README.md", "bootstrap/app.php"]
    full = set(tracked) - {"README.md"}
    assert coverage_gaps(tracked, full) == [], "lista completa não deve ter lacunas"
    assert coverage_gaps(tracked, full - {"app/Support/B.php"}) == ["app/Support/B.php"], "app/Support em falta deve abortar"
    assert coverage_gaps(tracked, full - {"resources/views/a.blade.php"}) == ["resources/views/a.blade.php"]
    assert coverage_gaps(tracked, full - {"database/migrations/x.php"}) == ["database/migrations/x.php"]
    print("self-test OK")
    return 0


def main() -> int:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--target")
    ap.add_argument("--expect-site")
    ap.add_argument("--commit", default="HEAD")
    g = ap.add_mutually_exclusive_group(required=True)
    g.add_argument("--plan", action="store_true")
    g.add_argument("--deploy", action="store_true")
    g.add_argument("--rollback")
    g.add_argument("--self-test", action="store_true")
    ap.add_argument("--migrate", action="store_true")
    ap.add_argument("--keep", action="append", help="ficheiro a manter como está no servidor (repetível)")
    ap.add_argument("--overlay", action="append", help="enviar a versão da árvore de trabalho deste ficheiro (repetível)")
    args = ap.parse_args()
    if args.self_test:
        return self_test()
    if not args.target or not args.expect_site:
        ap.error("--target e --expect-site são obrigatórios")
    try:
        d = load_deploy_module(args.target)
        check_identity(d, args.target, args.expect_site)
        return do_rollback(d, args) if args.rollback else do_plan_or_deploy(d, args)
    except Abort as e:
        print(f"\nABORTADO: {e}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
