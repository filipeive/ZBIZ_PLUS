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

vendor/ e public/build/ (C12-B; não versionados, nunca enviados pelo --deploy):
  --deploy-assets --assets vendor [--assets build] gera os artefactos a partir do commit (composer.lock
  --no-dev; package-lock.json + vite build), empacota-os com manifesto sha256 por ficheiro, verifica-os no
  servidor em vendor.new-<id> / build.new-<id>, arranca a aplicação contra o vendor em staging (sonda),
  troca o vendor por rename (o anterior fica em vendor.prev-<id>), acrescenta os assets com hash e troca
  build/manifest.json em último lugar; saúde + HTTP (incluindo cada asset do manifest). Qualquer falha
  repõe automaticamente o estado anterior. Sem --allow-network nada é descarregado (Composer sem rede
  sobre uma cópia do vendor/ local; npm ci --offline). Ver docs/C12B-VENDOR-BUILD-DEPLOY.md.

Uso:
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --plan
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --deploy [--migrate]
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --rollback <id>
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --plan --assets vendor --assets build
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --deploy-assets --assets vendor [--assets build]
  python3 scripts/deploy/release_guard.py --target zbizplus --expect-site https://zbizplus.online --rollback-assets <id>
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
function rrm(string $p): void { if (is_link($p) || is_file($p)) { @unlink($p); return; } if (!is_dir($p)) return; foreach (scandir($p) as $e) { if ($e !== '.' && $e !== '..') rrm($p . '/' . $e); } @rmdir($p); }
function release_id(array $cfg): string { $id = (string)($cfg['release_id'] ?? ''); if (!preg_match('/^[0-9]{8}-[0-9]{6}-[a-f0-9]{6}$/', $id)) { throw new RuntimeException('id inválido'); } return $id; }
function seal(string $dir): void { foreach (glob($dir . '/*') ?: [] as $f) { @chmod($f, is_dir($f) ? 0700 : 0600); } }
function put_atomic(string $src, string $dst): void { $tmp = $dst . '.zbiz-tmp'; if (!copy($src, $tmp) || !rename($tmp, $dst) || hash_file('sha256', $dst) !== hash_file('sha256', $src)) { @unlink($tmp); throw new RuntimeException('cópia falhou: ' . basename($dst)); } }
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
  // --set-gtid-purged só existe no mysqldump do MySQL/Percona; o do MariaDB recusa-o (rc 7).
  $h = []; exec('mysqldump --help 2>/dev/null | grep -c -- --set-gtid-purged', $h);
  $gtid = ((int)($h[0] ?? 0)) > 0 ? ' --set-gtid-purged=OFF' : '';
  $cmd = 'mysqldump --defaults-extra-file=' . escapeshellarg($cnf) . ' --single-transaction --quick --routines --triggers --no-tablespaces --hex-blob --default-character-set=utf8mb4' . $gtid . ' ' . escapeshellarg($c['database']) . ' 2>' . escapeshellarg($dir . '/dump.err') . ' | gzip -9 > ' . escapeshellarg($dump) . '; echo ${PIPESTATUS[0]}';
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

# Verificações partilhadas pela saúde da aplicação e pela sonda do vendor em staging.
PHP_APP_CHECKS = r"""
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
""" + PHP_APP_CHECKS + r"""
  // Migrações pendentes.
  $migrator = app('migrator');
  $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
  $ran = $migrator->getRepository()->getRan();
  $o['migrations_pending'] = array_values(array_diff($files, $ran));
  $o['db'] = \Illuminate\Support\Facades\DB::selectOne('select version() v')->v;
  $o['public_hot'] = is_file(rtrim((string)$cfg['pub_base'], '/') . '/hot');
  $o['healthy'] = $bad === [] && $routeBad === [] && $o['migrations_pending'] === [];
  out($o);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'healthy' => false, 'error' => get_class($e) . ': ' . substr($e->getMessage(), 0, 300)]); }
"""

# ------------------------------------------------------------------ vendor/ e public/build/
#
# Os artefactos são gerados localmente a partir do commit exportado (vendor: composer.lock, --no-dev;
# build: package-lock.json, npm ci + vite build), empacotados com um manifesto sha256 por ficheiro,
# enviados, verificados no servidor e só então activados:
#   vendor → vendor.new-<id>; arranque da aplicação contra o vendor em staging (sonda); troca por
#            rename (o anterior fica em vendor.prev-<id>); saúde; troca de volta automática se falhar.
#   build  → build.new-<id>; os ficheiros com hash são acrescentados a build/ (os antigos ficam, para
#            páginas já abertas); manifest.json é substituído em último lugar, por rename atómico.

PHP_ASSET_INFO = PHP_HEAD + r"""
try {
  $pub = rtrim((string)$cfg['pub_base'], '/');
  $f = static fn (string $p) => is_file($p) ? hash_file('sha256', $p) : null;
  $exts = get_loaded_extensions(); sort($exts);
  out(['ok' => true, 'php' => PHP_VERSION, 'extensions' => $exts, 'disk_free' => @disk_free_space($appBase),
       'exec' => function_exists('exec'), 'phar' => class_exists('PharData'),
       'vendor' => ['autoload' => is_file($appBase . '/vendor/autoload.php'), 'installed_sha' => $f($appBase . '/vendor/composer/installed.json'),
                    'lock_sha' => $f($appBase . '/composer.lock'), 'prev' => array_map('basename', glob($appBase . '/vendor.prev-*', GLOB_ONLYDIR) ?: []),
                    'staged' => array_map('basename', glob($appBase . '/vendor.new-*', GLOB_ONLYDIR) ?: [])],
       'build' => ['manifest_sha' => $f($pub . '/build/manifest.json'), 'hot' => is_file($pub . '/hot'),
                   'staged' => array_map('basename', glob($pub . '/build.new-*', GLOB_ONLYDIR) ?: [])]]);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_ASSET_STAGE = PHP_HEAD + r"""
$dest = null;
try {
  $pub = rtrim((string)$cfg['pub_base'], '/');
  $stage = rtrim((string)$cfg['stage_base'], '/');
  $id = release_id($cfg);
  $kind = (string)$cfg['kind'];
  if (!in_array($kind, ['vendor', 'build'], true)) { throw new RuntimeException('tipo inválido'); }
  $archive = (string)$cfg['archive'];
  if (strpos($archive, '..') !== false || !inside($archive, [$appBase, $pub, $stage]) || !is_file($archive)) { throw new RuntimeException('pacote em falta'); }
  if (hash_file('sha256', $archive) !== (string)$cfg['archive_sha256']) { @unlink($archive); throw new RuntimeException('sha256 do pacote diferente do enviado'); }
  $free = @disk_free_space($appBase);
  if ($free !== false && $free < (int)$cfg['needed_bytes']) { @unlink($archive); throw new RuntimeException('espaço em disco insuficiente'); }
  $dir = $relRoot . '/' . $id;
  if (!is_dir($dir) && !mkdir($dir, 0700, true)) { throw new RuntimeException('directório de release'); }
  @chmod($relRoot, 0700);
  $target = $kind === 'vendor' ? $appBase . '/vendor.new-' . $id : $pub . '/build.new-' . $id;
  if (file_exists($target)) { throw new RuntimeException('staging já existe: ' . basename($target)); }
  if (!mkdir($target, 0755)) { throw new RuntimeException('mkdir staging'); }
  $dest = $target;
  $rc = 1;
  if (function_exists('exec')) { $o = []; exec('tar -xzf ' . escapeshellarg($archive) . ' -C ' . escapeshellarg($dest) . ' 2>&1', $o, $rc); }
  if ($rc !== 0) { (new PharData($archive))->extractTo($dest, null, true); }
  @unlink($archive);
  $mf = $dest . '/.zbiz-manifest.json';
  if (!is_file($mf) || hash_file('sha256', $mf) !== (string)$cfg['manifest_sha256']) { throw new RuntimeException('manifesto do pacote inválido'); }
  $m = json_decode((string) file_get_contents($mf), true);
  if (!is_array($m) || !is_array($m['files'] ?? null)) { throw new RuntimeException('manifesto do pacote ilegível'); }
  rename($mf, $dir . '/' . $kind . '-manifest.json');
  $bad = [];
  foreach ($m['files'] as $rel => $sha) {
    $rel = (string)$rel;
    if ($rel === '' || $rel[0] === '/' || strpos($rel, '..') !== false) { throw new RuntimeException('caminho inválido no pacote'); }
    $p = $dest . '/' . $rel;
    if (strncmp((string)$sha, 'link:', 5) === 0) {
      $t = substr((string)$sha, 5);
      if ($t === '' || $t[0] === '/' || !is_link($p) || readlink($p) !== $t) { $bad[] = $rel; }
    } elseif (is_link($p) || !is_file($p) || hash_file('sha256', $p) !== $sha) { $bad[] = $rel; }
    if (count($bad) >= 20) break;
  }
  $count = 0;
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dest, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) { $count++; }
  if ($bad !== [] || $count !== count($m['files'])) {
    throw new RuntimeException('verificação sha256 falhou (' . count($bad) . ' divergentes, ' . $count . '/' . count($m['files']) . ' ficheiros): ' . implode(', ', array_slice($bad, 0, 5)));
  }
  if ($kind === 'vendor') {
    foreach (['composer.json', 'composer.lock'] as $c) {
      if (!is_file($dest . '/__composer/' . $c)) { throw new RuntimeException('pacote sem ' . $c); }
      rename($dest . '/__composer/' . $c, $dir . '/new-' . $c);
    }
    @rmdir($dest . '/__composer');
    if (!is_file($dest . '/autoload.php')) { throw new RuntimeException('vendor sem autoload.php'); }
  } elseif (!is_file($dest . '/manifest.json')) { throw new RuntimeException('build sem manifest.json'); }
  file_put_contents($dir . '/' . $kind . '-stage.json', json_encode(['kind' => $kind, 'files' => $count, 'commit' => (string)$cfg['commit'], 'staged_at' => gmdate('c')], JSON_PRETTY_PRINT));
  seal($dir);
  out(['ok' => true, 'staged' => basename($dest), 'files' => $count]);
} catch (Throwable $e) {
  if ($dest !== null) { rrm($dest); }
  http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]);
}
"""

# A sonda arranca a aplicação actual contra vendor.new-<id>, com caches de pacotes/serviços próprios
# (nada do vendor nem das caches em uso é tocado). Um erro de plataforma do Composer (versão de PHP ou
# extensão em falta) interrompe a resposta, que deixa de ser JSON: a troca é abortada.
PHP_VENDOR_PROBE = PHP_HEAD + r"""
try {
  $id = release_id($cfg);
  $vdir = $appBase . '/vendor.new-' . $id;
  $dir = $relRoot . '/' . $id;
  if (!is_file($vdir . '/autoload.php') || !is_file($dir . '/vendor-stage.json')) { throw new RuntimeException('vendor em staging em falta'); }
  @unlink($dir . '/vendor-probe.json');
  foreach (['COMPOSER_VENDOR_DIR' => $vdir, 'APP_PACKAGES_CACHE' => $dir . '/probe-packages.php', 'APP_SERVICES_CACHE' => $dir . '/probe-services.php'] as $k => $v) {
    putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v;
  }
  @unlink($dir . '/probe-packages.php'); @unlink($dir . '/probe-services.php');
  require $vdir . '/autoload.php';
  $app = require $appBase . '/bootstrap/app.php';
  $app->usePublicPath(rtrim((string)$cfg['pub_base'], '/'));
  $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  $o = ['ok' => true];
""" + PHP_APP_CHECKS + r"""
  $fw = (string) (new ReflectionClass(\Illuminate\Foundation\Application::class))->getFileName();
  $o['framework_from_staging'] = strpos($fw, $vdir . '/') === 0;
  $o['laravel'] = \Illuminate\Foundation\Application::VERSION;
  $o['healthy'] = $bad === [] && $routeBad === [] && $o['framework_from_staging'] && is_file($dir . '/probe-packages.php');
  file_put_contents($dir . '/vendor-probe.json', json_encode($o, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
  seal($dir);
  out($o);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'healthy' => false, 'error' => get_class($e) . ': ' . substr($e->getMessage(), 0, 300)]); }
"""

PHP_VENDOR_SWAP = PHP_HEAD + r"""
try {
  $id = release_id($cfg);
  $dir = $relRoot . '/' . $id;
  $new = $appBase . '/vendor.new-' . $id; $cur = $appBase . '/vendor'; $prev = $appBase . '/vendor.prev-' . $id;
  $probe = json_decode((string) @file_get_contents($dir . '/vendor-probe.json'), true);
  if (!is_dir($new) || !is_array($probe) || empty($probe['healthy'])) { throw new RuntimeException('vendor em staging não verificado pela sonda'); }
  if (file_exists($prev) || !is_dir($cur)) { throw new RuntimeException('estado de vendor inesperado'); }
  $rec = ['kind' => 'vendor', 'swapped_at' => gmdate('c'), 'prev' => basename($prev), 'files' => [], 'rolled_back' => false];
  foreach (['bootstrap/cache/packages.php', 'bootstrap/cache/services.php', 'composer.json', 'composer.lock'] as $rel) {
    $p = $appBase . '/' . $rel; $e = ['path' => $rel, 'existed' => is_file($p)];
    if ($e['existed']) {
      $dst = $dir . '/prev-' . str_replace('/', '__', $rel);
      if (!copy($p, $dst)) { throw new RuntimeException('cópia de segurança falhou: ' . $rel); }
      $e['sha'] = hash_file('sha256', $p); $e['copy'] = basename($dst);
    }
    $rec['files'][] = $e;
  }
  file_put_contents($dir . '/vendor-swap.json', json_encode($rec, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
  if (!rename($cur, $prev)) { throw new RuntimeException('rename vendor → vendor.prev falhou'); }
  if (!rename($new, $cur)) { rename($prev, $cur); throw new RuntimeException('rename vendor.new → vendor falhou (vendor anterior reposto)'); }
  $bc = $appBase . '/bootstrap/cache';
  put_atomic($dir . '/probe-packages.php', $bc . '/packages.php');
  if (is_file($dir . '/probe-services.php')) { put_atomic($dir . '/probe-services.php', $bc . '/services.php'); } else { @unlink($bc . '/services.php'); }
  foreach (['composer.json', 'composer.lock'] as $c) { put_atomic($dir . '/new-' . $c, $appBase . '/' . $c); }
  if (function_exists('opcache_reset')) { @opcache_reset(); }
  seal($dir);
  out(['ok' => true, 'prev' => basename($prev)]);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_BUILD_PUBLISH = PHP_HEAD + r"""
try {
  $id = release_id($cfg);
  $pub = rtrim((string)$cfg['pub_base'], '/');
  $dir = $relRoot . '/' . $id;
  $new = $pub . '/build.new-' . $id; $cur = $pub . '/build';
  if (is_file($pub . '/hot')) { throw new RuntimeException('public/hot existe no servidor (modo de desenvolvimento do Vite)'); }
  if (!is_file($dir . '/build-stage.json') || !is_array(json_decode((string) @file_get_contents($new . '/manifest.json'), true))) { throw new RuntimeException('build em staging não verificado'); }
  if (!is_dir($cur) && !mkdir($cur, 0755)) { throw new RuntimeException('mkdir build'); }
  // Conflitos primeiro (nada é movido se um nome com hash tiver conteúdo diferente).
  $plan = [];
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($new, FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($new) + 1);
    if ($rel === 'manifest.json') continue;
    $dst = $cur . '/' . $rel;
    if (is_file($dst)) {
      if (hash_file('sha256', $dst) !== hash_file('sha256', $f->getPathname())) { throw new RuntimeException('conflito em build/' . $rel . ' (mesmo nome, conteúdo diferente)'); }
      continue;
    }
    $plan[$rel] = $f->getPathname();
  }
  $rec = ['kind' => 'build', 'published_at' => gmdate('c'), 'added' => array_keys($plan), 'prev_manifest' => is_file($cur . '/manifest.json'), 'rolled_back' => false];
  if ($rec['prev_manifest'] && !copy($cur . '/manifest.json', $dir . '/prev-build-manifest.json')) { throw new RuntimeException('cópia do manifest.json anterior falhou'); }
  $rec['new_manifest_sha'] = hash_file('sha256', $new . '/manifest.json');
  file_put_contents($dir . '/build-publish.json', json_encode($rec, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
  foreach ($plan as $rel => $src) {
    $dst = $cur . '/' . $rel;
    if (!is_dir(dirname($dst)) && !mkdir(dirname($dst), 0755, true)) { throw new RuntimeException('mkdir ' . dirname($rel)); }
    if (!rename($src, $dst)) { throw new RuntimeException('mover build/' . $rel); }
  }
  put_atomic($new . '/manifest.json', $cur . '/manifest.json');   // em último lugar
  rrm($new);
  seal($dir);
  out(['ok' => true, 'added' => count($plan), 'manifest_sha' => $rec['new_manifest_sha']]);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
"""

PHP_ASSET_ROLLBACK = PHP_HEAD + r"""
try {
  $id = release_id($cfg);
  $pub = rtrim((string)$cfg['pub_base'], '/');
  $dir = $relRoot . '/' . $id;
  $res = ['vendor' => null, 'build' => null];
  $vs = json_decode((string) @file_get_contents($dir . '/vendor-swap.json'), true);
  if (is_array($vs) && empty($vs['rolled_back'])) {
    $prev = $appBase . '/' . $vs['prev']; $cur = $appBase . '/vendor'; $failed = $appBase . '/vendor.failed-' . $id;
    if (!preg_match('/^vendor\.prev-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}$/', (string)$vs['prev']) || !is_dir($prev)) { throw new RuntimeException('vendor anterior em falta'); }
    if (file_exists($failed)) { rrm($failed); }
    if (!rename($cur, $failed)) { throw new RuntimeException('rename vendor → vendor.failed falhou'); }
    if (!rename($prev, $cur)) { rename($failed, $cur); throw new RuntimeException('rename vendor.prev → vendor falhou (nada alterado)'); }
    $mismatch = [];
    foreach ($vs['files'] as $e) {
      $p = $appBase . '/' . $e['path'];
      if ($e['existed']) { put_atomic($dir . '/' . $e['copy'], $p); if (hash_file('sha256', $p) !== $e['sha']) $mismatch[] = $e['path']; }
      else { @unlink($p); }
    }
    $vs['rolled_back'] = gmdate('c');
    file_put_contents($dir . '/vendor-swap.json', json_encode($vs, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    $res['vendor'] = ['restored' => $vs['prev'], 'kept_failed' => basename($failed), 'mismatch' => $mismatch];
  }
  $bp = json_decode((string) @file_get_contents($dir . '/build-publish.json'), true);
  if (is_array($bp) && empty($bp['rolled_back'])) {
    $m = $pub . '/build/manifest.json';
    if ($bp['prev_manifest']) { put_atomic($dir . '/prev-build-manifest.json', $m); } else { @unlink($m); }
    $bp['rolled_back'] = gmdate('c');
    file_put_contents($dir . '/build-publish.json', json_encode($bp, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    $res['build'] = ['manifest_restored' => (bool)$bp['prev_manifest'], 'assets_kept' => count($bp['added'])];
  }
  foreach (['vendor.new-' . $id => $appBase, 'build.new-' . $id => $pub] as $name => $base) { if (is_dir($base . '/' . $name)) { rrm($base . '/' . $name); $res['discarded'][] = $name; } }
  if (function_exists('opcache_reset')) { @opcache_reset(); }
  seal($dir);
  $res['ok'] = ($res['vendor']['mismatch'] ?? []) === [];
  out($res);
} catch (Throwable $e) { http_response_code(500); out(['ok' => false, 'error' => substr($e->getMessage(), 0, 300)]); }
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


def remote(d, php: str, payload: dict, timeout_note: str = "", timeout: int = 120) -> dict:
    """Executa um PHP de uso único no servidor (token aleatório; o script apaga-se a si próprio)."""
    d.assert_safe_remote_targets()
    token = secrets.token_hex(24)
    payload = {**payload, "app_base": d.REMOTE_APP_BASE, "pub_base": d.REMOTE_PUBLIC_BASE}
    name = f"__zbiz_rg_{secrets.token_hex(8)}.php"
    remote_php = f"{d._remote_stage_base()}/{name}"
    client = d._get_transfer_client()
    try:
        with tempfile.TemporaryDirectory(prefix="zbiz-rg-") as tmp:
            local_php = os.path.join(tmp, name)
            with open(local_php, "w", encoding="utf-8") as f:
                f.write(php.replace("__TOKEN__", token))
            client.connect()
            client.upload_files([(local_php, remote_php)])
        resp = d._post_remote_json(d._remote_script_url(name), token, payload, timeout_s=timeout)
    except RuntimeError as e:  # erro remoto, resposta não JSON (ex.: erro de plataforma do Composer) ou rede
        raise Abort(f"Acção remota falhou{timeout_note}: {str(e)[:600]}") from None
    finally:
        try:
            client.remove_files([remote_php])
        except Exception:
            pass
        client.quit()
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
            raise Abort("composer.lock difere do servidor: primeiro --deploy-assets --assets vendor (vendor/ verificado e composer.lock).")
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


# ----------------------------------------------------------------------------- vendor/ e public/build/

ASSET_KINDS = ("vendor", "build")
# Paridade com o bundle do deploy.py: pastas estáticas do AdminLTE que os layouts não usam.
VENDOR_PRUNE = ("almasaeed2010/adminlte/docs", "almasaeed2010/adminlte/pages",
                "almasaeed2010/adminlte/plugins", "almasaeed2010/adminlte/build")


def tree_manifest(root: str) -> tuple[dict[str, str], int]:
    """{caminho relativo: sha256 | 'link:<alvo>'} de uma árvore e o total de bytes (função pura)."""
    files: dict[str, str] = {}
    total = 0
    for cur, dirs, names in os.walk(root):
        for name in list(dirs):
            full = os.path.join(cur, name)
            if os.path.islink(full):
                dirs.remove(name)
                names.append(name)
        for name in names:
            full = os.path.join(cur, name)
            rel = os.path.relpath(full, root).replace(os.sep, "/")
            if os.path.islink(full):
                target = os.readlink(full)
                inside_root = os.path.normpath(os.path.join(os.path.dirname(rel), target))
                if os.path.isabs(target) or inside_root.startswith(".."):
                    raise Abort(f"ligação simbólica para fora da árvore: {rel} → {target}")
                files[rel] = "link:" + target
            elif os.path.isfile(full):
                files[rel] = sha256_file(full)
                total += os.path.getsize(full)
    return files, total


def pack_tree(root: str, out_tgz: str, extras: dict[str, str] | None = None) -> dict:
    """Empacota root (+ extras {arcname: caminho}) com .zbiz-manifest.json; devolve os sha256."""
    import tarfile
    files, total = tree_manifest(root)
    for arc, path in (extras or {}).items():
        files[arc] = sha256_file(path)
        total += os.path.getsize(path)
    manifest = json.dumps({"files": files}, sort_keys=True).encode("utf-8")
    mpath = out_tgz + ".manifest.json"
    with open(mpath, "wb") as f:
        f.write(manifest)
    with tarfile.open(out_tgz, "w:gz", format=tarfile.GNU_FORMAT) as tf:
        for entry in sorted(os.listdir(root)):
            tf.add(os.path.join(root, entry), arcname=entry)
        for arc, path in (extras or {}).items():
            tf.add(path, arcname=arc)
        tf.add(mpath, arcname=".zbiz-manifest.json")
    os.unlink(mpath)
    return {"archive_sha256": sha256_file(out_tgz), "manifest_sha256": hashlib.sha256(manifest).hexdigest(),
            "files": len(files), "bytes": total, "archive_bytes": os.path.getsize(out_tgz)}


def verify_tree(root: str, files: dict[str, str]) -> list[str]:
    """Espelho local da verificação feita no servidor: divergências (vazio = idêntico)."""
    bad = [rel for rel, sha in files.items()
           if (sha.startswith("link:") and (not os.path.islink(os.path.join(root, rel)) or os.readlink(os.path.join(root, rel)) != sha[5:]))
           or (not sha.startswith("link:") and (os.path.islink(os.path.join(root, rel)) or not os.path.isfile(os.path.join(root, rel))
                                               or sha256_file(os.path.join(root, rel)) != sha))]
    present, _ = tree_manifest(root)
    bad += sorted(set(present) - set(files))
    return bad


def build_vendor(d, workdir: str, allow_network: bool) -> str:
    """vendor/ --no-dev a partir do composer.lock do commit exportado. Sem --allow-network o Composer
    corre sem rede, sobre uma cópia do vendor/ local (nada é descarregado nem instalado no projecto)."""
    src = os.path.join(REPO, "vendor")
    dst = os.path.join(workdir, "vendor")
    env = os.environ.copy()
    if not allow_network:
        if not os.path.isdir(src):
            raise Abort("vendor/ local em falta e --allow-network não indicado.")
        import shutil
        shutil.copytree(src, dst, symlinks=True)
        env["COMPOSER_DISABLE_NETWORK"] = "1"
    cmd = [*d._find_composer_cmd(), "install", "--no-dev", "--optimize-autoloader", "--no-interaction",
           "--no-scripts", "--prefer-dist", "--no-progress"]
    res = subprocess.run(cmd, cwd=workdir, env=env, text=True, capture_output=True)
    if res.returncode != 0 or not os.path.isfile(os.path.join(dst, "autoload.php")):
        hint = "" if allow_network else " (sem rede: o vendor/ local não cobre o composer.lock do commit; --allow-network descarrega pacotes e exige autorização)"
        raise Abort(f"composer install --no-dev falhou{hint}: {(res.stderr or res.stdout)[-600:]}")
    with open(os.path.join(workdir, "composer.lock"), encoding="utf-8") as f:
        lock = json.load(f)
    with open(os.path.join(dst, "composer", "installed.json"), encoding="utf-8") as f:
        installed = json.load(f)
    got = {p["name"]: p["version"] for p in installed.get("packages", installed)}
    want = {p["name"]: p["version"] for p in lock["packages"]}
    if got != want or installed.get("dev", True) is not False:
        raise Abort(f"vendor/ não corresponde ao composer.lock --no-dev (diferenças: {sorted(set(got.items()) ^ set(want.items()))[:6]})")
    import shutil
    for rel in VENDOR_PRUNE:
        shutil.rmtree(os.path.join(dst, rel), ignore_errors=True)
    return dst


def build_frontend(workdir: str, allow_network: bool) -> str:
    """public/build a partir do package-lock.json do commit: npm ci (offline por omissão) + vite build."""
    ci = ["npm", "ci", "--no-audit", "--no-fund"] + ([] if allow_network else ["--offline"])
    for cmd in (ci, ["npm", "run", "build"]):
        res = subprocess.run(cmd, cwd=workdir, text=True, capture_output=True)
        if res.returncode != 0:
            hint = "" if allow_network else " (offline: a cache do npm não tem todos os pacotes; --allow-network exige autorização)"
            raise Abort(f"{' '.join(cmd)} falhou{hint}: {(res.stderr or res.stdout)[-600:]}")
    out = os.path.join(workdir, "public", "build")
    check_build_dir(out)
    if os.path.exists(os.path.join(workdir, "public", "hot")):
        raise Abort("public/hot gerado no build (servidor de desenvolvimento do Vite)")
    return out


def check_build_dir(out: str) -> dict:
    mpath = os.path.join(out, "manifest.json")
    if not os.path.isfile(mpath):
        raise Abort("build sem manifest.json")
    with open(mpath, encoding="utf-8") as f:
        manifest = json.load(f)
    missing = [e["file"] for e in manifest.values() if not os.path.isfile(os.path.join(out, e["file"]))]
    missing += [c for e in manifest.values() for c in e.get("css", []) if not os.path.isfile(os.path.join(out, c))]
    if missing:
        raise Abort(f"manifest.json refere ficheiros em falta: {missing[:5]}")
    return manifest


def upload_path(d, release_id: str, kind: str) -> str:
    # SFTP: fora da raiz web. FTPS com chroot: só a raiz de staging é acessível (nome aleatório, apagado já a seguir).
    if getattr(d, "DEPLOY_PROTOCOL", "sftp") == "ftps":
        return f"{d._remote_stage_base()}/.zbiz_assets_{secrets.token_hex(12)}.tar.gz"
    return f"{d.REMOTE_APP_BASE}/storage/app/zbiz_assets_{release_id}_{kind}.tar.gz"


def build_http_checks(site: str, manifest: dict, build_dir: str) -> list[str]:
    failures = []
    names = sorted({e["file"] for e in manifest.values()} | {c for e in manifest.values() for c in e.get("css", [])})
    for name in names:
        url = site.rstrip("/") + "/build/" + name
        try:
            with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "zbiz-release-guard"}), timeout=30) as r:
                body = r.read()
                if r.status != 200 or hashlib.sha256(body).hexdigest() != sha256_file(os.path.join(build_dir, name)):
                    failures.append(f"/build/{name} → {r.status} (conteúdo diferente)")
        except urllib.error.HTTPError as e:
            failures.append(f"/build/{name} → {e.code}")
    return failures


def asset_rollback(d, release_id: str) -> dict:
    res = remote(d, PHP_ASSET_ROLLBACK, {"release_id": release_id}, timeout=300)
    print(f"  rollback de assets: vendor={res.get('vendor')} build={res.get('build')} descartados={res.get('discarded', [])}")
    return res


def do_assets(d, args) -> int:
    kinds = [k for k in ASSET_KINDS if k in (args.assets or [])]
    if not kinds:
        raise Abort("--assets vendor e/ou --assets build")
    with tempfile.TemporaryDirectory(prefix="zbiz-assets-") as workdir:
        step(f"1. Fonte limpa ({args.commit})")
        sha = export_commit(args.commit, workdir)
        lock_sha = sha256_file(os.path.join(workdir, "composer.lock"))
        print(f"  commit {sha[:12]} · composer.lock {lock_sha[:12]}")

        step("2. Estado remoto")
        info = remote(d, PHP_ASSET_INFO, {})
        v, b = info["vendor"], info["build"]
        print(f"  PHP {info['php']} · disco livre {int(info.get('disk_free') or 0) // (1 << 20)} MiB · exec={info['exec']} phar={info['phar']}")
        print(f"  vendor: autoload={v['autoload']} lock {'IGUAL' if v['lock_sha'] == lock_sha else 'DIFERENTE'} do commit · anteriores {v['prev']} · em staging {v['staged']}")
        local_build = os.path.join(REPO, "public", "build", "manifest.json")
        print(f"  build: manifest remoto {str(b['manifest_sha'])[:12]} · build local (informativo) {sha256_file(local_build)[:12] if os.path.isfile(local_build) else '—'} · hot={b['hot']} · em staging {b['staged']}")
        if b["hot"]:
            raise Abort("public/hot existe no servidor")
        if v["staged"] or b["staged"]:
            raise Abort("há staging anterior por concluir no servidor; usar --rollback-assets <id> para o descartar")
        if args.plan:
            print("\n  (plano: nada foi gerado nem enviado; --deploy-assets gera os artefactos a partir do commit)")
            return 0

        release_id = time.strftime("%Y%m%d-%H%M%S", time.gmtime()) + "-" + sha[:6]
        built: dict[str, str] = {}
        if "vendor" in kinds:
            step(f"3a. vendor/ --no-dev a partir do composer.lock ({'com rede' if args.allow_network else 'sem rede'})")
            built["vendor"] = build_vendor(d, workdir, args.allow_network)
        if "build" in kinds:
            step(f"3b. public/build a partir do package-lock.json ({'com rede' if args.allow_network else 'offline'})")
            built["build"] = build_frontend(workdir, args.allow_network)
        manifest = check_build_dir(built["build"]) if "build" in built else None

        swapped = False
        try:
            for kind in kinds:
                step(f"4. {kind}: pacote, envio e verificação sha256 no servidor")
                tgz = os.path.join(workdir, f"zbiz-{kind}.tar.gz")
                extras = {"__composer/composer.json": os.path.join(workdir, "composer.json"),
                          "__composer/composer.lock": os.path.join(workdir, "composer.lock")} if kind == "vendor" else None
                meta = pack_tree(built[kind], tgz, extras)
                print(f"  {meta['files']} ficheiros · {meta['bytes'] // (1 << 20)} MiB · pacote {meta['archive_bytes'] // (1 << 20)} MiB · sha256 {meta['archive_sha256'][:16]}…")
                dest = upload_path(d, release_id, kind)
                client = d._get_transfer_client()
                try:
                    client.connect()
                    client.upload_files([(tgz, dest)])
                finally:
                    client.quit()
                st = remote(d, PHP_ASSET_STAGE, {"release_id": release_id, "kind": kind, "archive": dest, "commit": sha,
                                                 "stage_base": d._remote_stage_base(), "archive_sha256": meta["archive_sha256"],
                                                 "manifest_sha256": meta["manifest_sha256"],
                                                 "needed_bytes": 2 * meta["bytes"] + meta["archive_bytes"]}, timeout=600)
                print(f"  staging {st['staged']}: {st['files']} ficheiros verificados")

            if "vendor" in kinds:
                step("5a. Sonda: a aplicação arranca com o vendor em staging")
                pr = remote(d, PHP_VENDOR_PROBE, {"release_id": release_id}, " (sonda do vendor)", timeout=300)
                print(f"  Laravel {pr.get('laravel')} · classes {pr.get('classes_checked')} (falhas {len(pr.get('classes_failed', []))}) · rotas {pr.get('routes')} (falhas {len(pr.get('routes_failed', []))})")
                if not pr.get("healthy"):
                    raise Abort("sonda do vendor falhou: " + json.dumps(pr, ensure_ascii=False)[:600])
                step("5b. Troca de vendor/ (o anterior fica em vendor.prev-" + release_id + ")")
                remote(d, PHP_VENDOR_SWAP, {"release_id": release_id})
                swapped = True
            if "build" in kinds:
                step("5c. Publicação do build (assets acrescentados; manifest.json em último lugar)")
                bp = remote(d, PHP_BUILD_PUBLISH, {"release_id": release_id}, timeout=300)
                swapped = True
                print(f"  {bp['added']} ficheiros novos · manifest {bp['manifest_sha'][:12]}")

            step("6. Saúde da aplicação e verificações HTTP")
            health = remote(d, PHP_HEALTH, {"clear_caches": True})
            failures = [] if health.get("healthy") else ["saúde: " + json.dumps(health, ensure_ascii=False)[:400]]
            failures += http_checks(d.SITE_URL)
            if manifest is not None:
                failures += build_http_checks(d.SITE_URL, manifest, built["build"])
            if failures:
                raise Abort("; ".join(failures))
            print(f"  OK · classes {health.get('classes_checked')} · rotas {health.get('routes')} · pendentes {health.get('migrations_pending')}")
        except Abort as e:
            print(f"\nFALHA: {e}\n== Reposição automática (release {release_id})", file=sys.stderr)
            try:
                asset_rollback(d, release_id)
                if swapped:
                    h = remote(d, PHP_HEALTH, {"clear_caches": True})
                    print(f"  saúde após reposição: healthy={h.get('healthy')} · HTTP: {http_checks(d.SITE_URL) or 'OK'}", file=sys.stderr)
            except Abort as e2:
                print(f"  REPOSIÇÃO FALHOU: {e2} — repor manualmente (ver docs/C12B-VENDOR-BUILD-DEPLOY.md)", file=sys.stderr)
            raise
        print(f"\nASSETS VERIFICADOS · commit {sha[:12]} · release {release_id} · {', '.join(kinds)}"
              f"\n  rollback: --rollback-assets {release_id}")
    return 0


def do_rollback_assets(d, args) -> int:
    step(f"Rollback de assets da release {args.rollback_assets}")
    res = asset_rollback(d, args.rollback_assets)
    health = remote(d, PHP_HEALTH, {"clear_caches": True})
    failures = http_checks(d.SITE_URL)
    print(f"  saúde: healthy={health.get('healthy')} · HTTP: {failures or 'OK'}")
    if failures or not health.get("healthy") or not res.get("ok"):
        return 2
    print("ROLLBACK DE ASSETS VERIFICADO")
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

    # Pacote de assets: manifesto sha256 por ficheiro, ligações simbólicas, adulteração e ficheiros a mais.
    import tarfile
    with tempfile.TemporaryDirectory(prefix="zbiz-rg-selftest-") as tmp:
        src = os.path.join(tmp, "src"); os.makedirs(os.path.join(src, "pkg", "bin")); os.makedirs(os.path.join(src, "bin"))
        with open(os.path.join(src, "autoload.php"), "w") as f: f.write("<?php return 1;")
        with open(os.path.join(src, "pkg", "bin", "tool"), "w") as f: f.write("#!/bin/sh\n")
        os.symlink("../pkg/bin/tool", os.path.join(src, "bin", "tool"))
        extra = os.path.join(tmp, "composer.lock"); open(extra, "w").write("{}")
        meta = pack_tree(src, os.path.join(tmp, "a.tgz"), {"__composer/composer.lock": extra})
        assert meta["files"] == 4, meta
        out = os.path.join(tmp, "out"); os.makedirs(out)
        with tarfile.open(os.path.join(tmp, "a.tgz")) as tf:
            tf.extractall(out, filter="tar")
        with open(os.path.join(out, ".zbiz-manifest.json"), "rb") as f:
            raw = f.read()
        assert hashlib.sha256(raw).hexdigest() == meta["manifest_sha256"], "sha256 do manifesto"
        files = json.loads(raw)["files"]
        os.unlink(os.path.join(out, ".zbiz-manifest.json"))
        assert files["bin/tool"] == "link:../pkg/bin/tool"
        assert verify_tree(out, files) == [], "pacote íntegro"
        with open(os.path.join(out, "autoload.php"), "a") as f: f.write("//x")
        assert verify_tree(out, files) == ["autoload.php"], "adulteração detectada"
        open(os.path.join(out, "extra.php"), "w").write("")
        assert "extra.php" in verify_tree(out, files), "ficheiro a mais detectado"
        os.symlink("/etc/passwd", os.path.join(src, "evil"))
        try:
            tree_manifest(src)
            raise AssertionError("ligação absoluta devia abortar")
        except Abort:
            pass
        # build: manifest.json que refere um ficheiro em falta aborta
        bd = os.path.join(tmp, "build"); os.makedirs(os.path.join(bd, "assets"))
        open(os.path.join(bd, "assets", "app-1.css"), "w").write("a{}")
        json.dump({"r/app.css": {"file": "assets/app-1.css"}, "r/app.js": {"file": "assets/app-2.js"}}, open(os.path.join(bd, "manifest.json"), "w"))
        try:
            check_build_dir(bd)
            raise AssertionError("ficheiro de build em falta devia abortar")
        except Abort:
            pass
    for php in (PHP_ASSET_INFO, PHP_ASSET_STAGE, PHP_VENDOR_PROBE, PHP_VENDOR_SWAP, PHP_BUILD_PUBLISH, PHP_ASSET_ROLLBACK, PHP_HEALTH):
        assert php.count("__TOKEN__") == 1 and "hash_equals" in php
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
    g.add_argument("--deploy-assets", action="store_true", help="gerar e activar vendor/ e/ou public/build a partir do commit")
    g.add_argument("--rollback-assets", metavar="ID", help="repor vendor/ e/ou o manifest do build de uma release de assets")
    ap.add_argument("--assets", action="append", choices=ASSET_KINDS, help="vendor e/ou build (com --plan ou --deploy-assets)")
    ap.add_argument("--allow-network", action="store_true", help="permitir downloads do Composer/npm (exige autorização)")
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
        if args.rollback_assets:
            return do_rollback_assets(d, args)
        if args.deploy_assets or (args.plan and args.assets):
            return do_assets(d, args)
        return do_rollback(d, args) if args.rollback else do_plan_or_deploy(d, args)
    except Abort as e:
        print(f"\nABORTADO: {e}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
