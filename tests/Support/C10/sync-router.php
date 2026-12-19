<?php
/*
 * C10 — servidor HTTP local controlado (php -S 127.0.0.1:<porta>) para testes SSRF/sync.
 * Nunca contacta serviços externos. Regista cada pedido (sem o valor do token, só o sha256)
 * no ficheiro indicado em C10_SYNC_LOG e responde conforme o prefixo do caminho.
 */
$log = getenv('C10_SYNC_LOG');
$uri = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$token = $_SERVER['HTTP_X_SYNC_TOKEN'] ?? null;
if ($log) {
    file_put_contents($log, json_encode([
        'port'        => (int) $_SERVER['SERVER_PORT'],
        'host'        => $_SERVER['HTTP_HOST'] ?? null,
        'method'      => $_SERVER['REQUEST_METHOD'],
        'path'        => $uri,
        'absolute'    => str_starts_with($_SERVER['REQUEST_URI'], 'http'),
        'token_sha'   => $token !== null ? hash('sha256', $token) : null,
    ]) . "\n", FILE_APPEND | LOCK_EX);
}

header('Content-Type: application/json');
$segment = explode('/', ltrim($uri, '/'))[0];

switch ($segment) {
    case 'redirect':
        header('Location: ' . getenv('C10_REDIRECT_TO'), true, 302);
        echo '{}';
        break;
    case 'fail500':
        http_response_code(500);
        echo '{"success":false}';
        break;
    case 'reject422':
        http_response_code(422);
        echo '{"success":false,"message":"rejeitado"}';
        break;
    case 'bigcl':
        $n = 2 * 1024 * 1024;
        header('Content-Length: ' . $n);
        echo str_repeat('a', $n);
        break;
    case 'bigchunked':
        // Sem Content-Length: corpo enviado em partes (flush) — testa o limite real de resposta.
        for ($i = 0; $i < 32; $i++) {
            echo str_repeat('b', 65536);
            flush();
        }
        break;
    case 'slow':
        sleep(6);
        echo '{"success":true}';
        break;
    case 'license':
        echo json_encode(['success' => true, 'license_meta' => [
            'remote_license_status'     => 'active',
            'remote_license_expires_at' => '2099-12-31 00:00:00',
        ]]);
        break;
    default:
        echo '{"success":true,"message":"ok"}';
}
