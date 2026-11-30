<?php

declare(strict_types=1);

// Local-only TLS fixture launched by http.php with its temporary certificate and test paths.
[$script, $sandbox, $jwt] = $argv;
$context = stream_context_create(['ssl' => [
    'local_cert' => "$sandbox/ghost-cert.pem",
    'local_pk' => "$sandbox/ghost-key.pem",
]]);
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $error, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $context);
if (!$server) throw new RuntimeException('Mock Ghost could not bind a local test socket.');
file_put_contents("$sandbox/ghost-address", stream_socket_get_name($server, false));

$settings = (object) [
    'ghost_uuid' => 'synthetic-ghost',
    'agentic_enabled' => true,
    'description' => 'Synthetic settings outside agent_tools',
    'agent_tools' => (object) [
        'enabled' => false,
        'enabled_tools' => ['board.read'],
        'curl_presets' => (object) ['existing' => (object) [
            'method' => 'GET', 'url' => 'https://other.example.invalid/check',
            'headers' => new stdClass(),
        ]],
    ],
];

while ($connection = stream_socket_accept($server, -1)) {
    stream_set_timeout($connection, 5);
    if (!stream_socket_enable_crypto($connection, true, STREAM_CRYPTO_METHOD_TLS_SERVER)) {
        fclose($connection);
        continue;
    }
    $line = fgets($connection);
    [$method, $path] = explode(' ', trim((string) $line), 3);
    $headers = [];
    while (($line = fgets($connection)) !== false && trim($line) !== '') {
        [$name, $value] = explode(':', $line, 2);
        $headers[strtolower($name)] = trim($value);
    }
    $status = '200 OK';
    $body = ['ok' => true, 'data' => $settings];
    if ($path !== '/api/ghost/v2/settings') {
        $status = '404 Not Found';
        $body = ['ok' => false];
    } elseif (($headers['authorization'] ?? '') !== "Bearer $jwt") {
        $status = '401 Unauthorized';
        $body = ['ok' => false];
    } elseif ($method === 'POST') {
        $length = (int) ($headers['content-length'] ?? 0);
        $payload = $length > 0 ? stream_get_contents($connection, $length) : '';
        $patch = json_decode((string) $payload);
        if (($headers['content-type'] ?? '') !== 'application/json' || !isset($patch->agent_tools)) {
            $status = '400 Bad Request';
            $body = ['ok' => false];
        } else {
            $settings->agent_tools = $patch->agent_tools;
        }
    }
    if ($method === 'POST' && is_file("$sandbox/drop-response")) {
        unlink("$sandbox/drop-response");
        file_put_contents("$sandbox/ghost-methods", "POST\n", FILE_APPEND);
        fclose($connection);
        continue;
    }
    if ($method === 'GET' && is_file("$sandbox/other-ghost")) {
        $body['data'] = clone $settings;
        $body['data']->ghost_uuid = 'different-ghost';
    }
    if ($status === '200 OK') file_put_contents("$sandbox/ghost-methods", "$method\n", FILE_APPEND);
    $json = json_encode($body, JSON_THROW_ON_ERROR);
    $length = strlen($json);
    fwrite($connection, "HTTP/1.1 $status\r\nContent-Type: application/json\r\nContent-Length: $length\r\nConnection: close\r\n\r\n$json");
    fclose($connection);
}
