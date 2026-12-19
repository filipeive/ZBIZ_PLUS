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

// C11.7: resultados por registo no formato real do ingest.
$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
$saleIds = array_column($body['sales'] ?? [], 'offline_id');
$movIds = array_column($body['stock_movements'] ?? [], 'offline_id');
$results = function (array $ids, callable $statusFor) {
    $out = [];
    foreach (array_values($ids) as $i => $id) {
        $st = $statusFor($i);
        $out[] = ['offline_id' => $id, 'status' => $st] + ($st === 'error' ? ['error' => 'produto inexistente'] : []);
    }
    return $out;
};
$batch = function (callable $statusFor, array $extra = []) use ($results, $saleIds, $movIds) {
    return json_encode(['success' => true, 'message' => 'ok',
        'sales_results' => $results($saleIds, $statusFor),
        'movements_results' => $results($movIds, $statusFor)] + $extra);
};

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
        echo $batch(fn () => 'created', ['license_meta' => [
            'remote_license_status'     => 'active',
            'remote_license_expires_at' => '2099-12-31 00:00:00',
        ]]);
        break;
    case 'partial':
        echo $batch(fn ($i) => $i === 0 ? 'created' : 'error');
        break;
    case 'allerror':
        echo $batch(fn () => 'error');
        break;
    case 'exists':
        echo $batch(fn () => 'already_exists');
        break;
    case 'incomplete':
        echo json_encode(['success' => true, 'sales_results' => [], 'movements_results' => []]);
        break;
    case 'noresults':
        echo '{"success":true,"message":"ok"}';
        break;
    case 'nojson':
        header('Content-Type: text/html');
        echo '<html>Bem-vindo</html>';
        break;
    case 'successfalse':
        echo '{"success":false,"message":"lote recusado"}';
        break;
    case 'unauth401':
        http_response_code(401);
        echo '{"success":false,"message":"token"}';
        break;
    case 'forbid403':
        http_response_code(403);
        echo '{"success":false,"code":"license_not_usable","message":"licenca"}';
        break;
    default:
        echo $batch(fn () => 'created');
}
