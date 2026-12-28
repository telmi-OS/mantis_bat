<?php

declare(strict_types=1);

use MantisBat\CrmCore\Ghost;
use MantisBat\CrmCore\Instance;

require dirname(__DIR__) . '/src/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function tempCopy(string $from, string $to): void
{
    mkdir($to, 0700, true);
    foreach (new FilesystemIterator($from) as $item) {
        $path = $to . '/' . $item->getFilename();
        if ($item->isDir()) tempCopy($item->getPathname(), $path);
        else copy($item->getPathname(), $path);
    }
}

function cleanup(string $path): void
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $item) {
        if ($item->isDir()) rmdir($item->getPathname());
        else unlink($item->getPathname());
    }
    rmdir($path);
}

function testCertificate(string $path): void
{
    // One ephemeral certificate acts as a trust anchor for this loopback test only.
    $config = "$path/openssl.cnf";
    file_put_contents($config, <<<'CONF'
[req]
distinguished_name = dn
[dn]
[v3_ca]
basicConstraints = critical,CA:TRUE
keyUsage = critical,keyCertSign,digitalSignature,keyEncipherment
subjectAltName = IP:127.0.0.1
CONF);
    $options = ['config' => $config, 'private_key_bits' => 2048, 'digest_alg' => 'sha256'];
    $privateKey = openssl_pkey_new($options);
    check($privateKey !== false, 'Could not generate test certificate key');
    $csr = openssl_csr_new(['commonName' => '127.0.0.1'], $privateKey, $options);
    check($csr !== false, 'Could not generate test certificate request');
    $cert = openssl_csr_sign($csr, null, $privateKey, 1, $options + ['x509_extensions' => 'v3_ca']);
    check($cert !== false && openssl_x509_export_to_file($cert, "$path/ghost-cert.pem")
        && openssl_pkey_export_to_file($privateKey, "$path/ghost-key.pem", null, $options), 'Could not write test certificate');
}

function http(string $path, string|array|null $data = null, array $headers = [], bool $browser = true): array
{
    global $address, $sandbox;
    $curl = curl_init("http://$address/$path");
    $received = [];
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$received): int {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $received[strtolower($name)] = trim($value);
            }
            return strlen($line);
        },
    ]);
    if ($browser) {
        curl_setopt($curl, CURLOPT_COOKIEFILE, "$sandbox/cookies");
        curl_setopt($curl, CURLOPT_COOKIEJAR, "$sandbox/cookies");
    }
    if ($data !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    unset($curl);
    check(is_string($body), "HTTP request failed for $path");
    return [$status, $body, $received];
}

function csrf(string $html): string
{
    check((bool) preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match), 'Expected to find a CSRF token');
    return $match[1];
}

$sandbox = sys_get_temp_dir() . '/mantis-crm-test-' . bin2hex(random_bytes(8));
mkdir($sandbox, 0700);
$app = "https://crm.example.invalid";
$password = 'synthetic admin passphrase';
$jwt = 'test-jwt.fixture.secret';
$fixture = __DIR__ . '/fixtures/crm.example-data.json';
$listener = stream_socket_server('tcp://127.0.0.1:0');
check(is_resource($listener), 'Could not reserve local test port');
$address = stream_socket_get_name($listener, false);
fclose($listener);
$server = null;
$ghostServer = null;

try {
    tempCopy(dirname(__DIR__) . '/src', "$sandbox/src");
    tempCopy(dirname(__DIR__) . '/public', "$sandbox/public");
    mkdir("$sandbox/storage", 0700);
    testCertificate($sandbox);
    $ghostServer = proc_open([PHP_BINARY, __DIR__ . '/mock-ghost.php', $sandbox, $jwt], [
        0 => ['file', '/dev/null', 'r'], 1 => ['file', "$sandbox/ghost.log", 'a'], 2 => ['file', "$sandbox/ghost.log", 'a'],
    ], $pipes);
    check(is_resource($ghostServer), 'Mock Ghost could not start');
    for ($i = 0; $i < 60 && !is_file("$sandbox/ghost-address"); $i++) usleep(50000);
    $ghostAddress = file_get_contents("$sandbox/ghost-address");
    check(is_string($ghostAddress) && str_starts_with($ghostAddress, '127.0.0.1:'), 'Mock Ghost has a local HTTPS address');

    $server = proc_open([PHP_BINARY, '-d', "curl.cainfo=$sandbox/ghost-cert.pem", '-d', "openssl.cafile=$sandbox/ghost-cert.pem", '-S', $address, '-t', "$sandbox/public"], [
        0 => ['file', '/dev/null', 'r'], 1 => ['file', "$sandbox/server.log", 'a'], 2 => ['file', "$sandbox/server.log", 'a'],
    ], $pipes);
    check(is_resource($server), 'PHP HTTP server could not start');
    $port = (int) substr(strrchr($address, ':'), 1);
    for ($i = 0; $i < 60; $i++) {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
        if ($socket) {
            fclose($socket);
            break;
        }
        usleep(50000);
    }

    [$status, $body, $headers] = http('install.php');
    check($status === 200 && str_contains($body, 'Install CRM Core'), 'Fresh installer');
    check(str_contains(strtolower($headers['set-cookie']), 'secure')
        && str_contains(strtolower($headers['set-cookie']), 'httponly'), 'Secure session cookies');
    [$status] = http('install.php', [
        'csrf' => csrf($body), 'app_base' => $app, 'ghost_base' => "https://$ghostAddress/api/ghost/v2",
        'password' => $password, 'ghost_jwt' => 'invalid-test-token',
    ]);
    check($status === 303, 'Local install commits even when the Ghost connection fails');
    [$status, $body] = http('index.php?view=setup');
    check($status === 200 && str_contains($body, 'HTTP 401') && str_contains($body, 'provisioning needs a retry') && str_contains($body, 'Pending'), 'Visible provisioning failure and pending state');
    check(str_contains($body, 'Ghost preset preview') && str_contains($body, 'crm_subject'), 'Preset descriptions are previewed');
    touch("$sandbox/drop-response");
    [$status] = http('index.php?view=setup', ['csrf' => csrf($body), 'action' => 'provision', 'ghost_jwt' => $jwt]);
    check($status === 422, 'Uncertain settings write requires a retry');
    $pending = json_decode(file_get_contents("$sandbox/storage/config.json"), true, 32, JSON_THROW_ON_ERROR);
    check($pending['ghost_uuid'] === 'synthetic-ghost' && $pending['verified_at'] === null, 'Ownership survives uncertain write');
    touch("$sandbox/other-ghost");
    [$status] = http('index.php?view=setup', ['csrf' => csrf($body), 'action' => 'provision', 'ghost_jwt' => $jwt]);
    check($status === 422 && file("$sandbox/ghost-methods", FILE_IGNORE_NEW_LINES) === ['GET', 'POST', 'GET'], 'Another Ghost receives no settings write');
    unlink("$sandbox/other-ghost");
    [$status] = http('index.php?view=setup', ['csrf' => csrf($body), 'action' => 'provision', 'ghost_jwt' => $jwt]);
    check($status === 303, 'Protected retry successfully provisions the local TLS mock');
    [$status, $body] = http('index.php?view=setup');
    check($status === 200 && str_contains($body, 'All four Ghost presets were verified.'), 'Remote readback status shown');
    check(file("$sandbox/ghost-methods", FILE_IGNORE_NEW_LINES) === ['GET', 'POST', 'GET', 'GET'], 'Actual HTTPS settings sequence');
    [$status] = http('index.php?view=setup', ['csrf' => csrf($body), 'action' => 'provision', 'ghost_jwt' => $jwt]);
    check($status === 303 && file("$sandbox/ghost-methods", FILE_IGNORE_NEW_LINES) === ['GET', 'POST', 'GET', 'GET', 'GET'], 'Verified retry makes no duplicate write');
    $backups = glob("$sandbox/storage/ghost-settings-*.json");
    check(count($backups) === 1 && (fileperms($backups[0]) & 0777) === 0600, 'Settings backup is private and created before the write');
    check(str_contains((string) file_get_contents($backups[0]), 'other.example.invalid'), 'Backup contains original settings');
    $config = json_decode((string) file_get_contents("$sandbox/storage/config.json"), true, 32, JSON_THROW_ON_ERROR);
    check(!array_key_exists('jwt', $config) && !str_contains(json_encode($config), $jwt), 'JWT is never retained');
    check((fileperms("$sandbox/storage/config.json") & 0777) === 0600
        && (fileperms("$sandbox/storage/crm.sqlite") & 0777) === 0600, 'Private files have restrictive permissions');

    foreach (['storage/config.json', 'storage/crm.sqlite', 'src/crm.default.json'] as $private) {
        [$status] = http($private, browser: false);
        check($status === 404, "Private path $private returned HTTP $status");
    }
    [$status, $locked] = http('index.php?view=data&download=data', browser: false);
    check($status === 200 && str_contains($locked, 'Sign in') && !str_contains($locked, 'crm-data-v1'), 'Export requires an admin session');
    [$status] = http('index.php?view=data', ['action' => 'import', 'data' => new CURLFile($fixture)], browser: false);
    check($status === 403, 'Upload requires authentication');
    [$status, $dataPage] = http('index.php?view=data');
    check($status === 200 && str_contains($dataPage, 'Import JSON data'), 'Protected data view');
    [$status] = http('index.php?view=data', ['action' => 'import', 'data' => new CURLFile($fixture)]);
    check($status === 403, 'Upload requires CSRF');
    [$status] = http('index.php?view=data', ['csrf' => csrf($dataPage), 'action' => 'import', 'data' => new CURLFile($fixture)]);
    check($status === 303, 'Protected upload accepted');
    [$status, $dataPage] = http('index.php?view=data');
    check($status === 200 && str_contains($dataPage, 'Imported 6 records and 7 links'), 'Upload reports committed counts');
    [$status] = http('index.php?view=data', ['csrf' => csrf($dataPage), 'action' => 'import', 'data' => new CURLFile($fixture)]);
    check($status === 409, 'Duplicate upload rejected');

    $presets = Ghost::presets($app, $config['read_key'], $config['write_key']);
    $read = $presets['crm_project_overview'];
    $path = substr($read->url, strlen($app) + 1);
    $headers = ['X-CRM-Key: ' . $read->headers->{'X-CRM-Key'}, 'X-CRM-Subject: Example supplier project'];
    [$status, $body] = http($path, headers: $headers, browser: false);
    $overview = json_decode($body);
    check($status === 200 && $overview->initiative->id === 'INI-000001', 'Resolve project by name');
    check($overview->related->contact[0]->id === 'CON-000001'
        && $overview->related->affiliation[0]->attributes->role === 'Commercial lead'
        && $overview->related->opportunity[0]->attributes->estimated_value->amount_minor === 100000,
        'Project response includes linked contact, role and opportunity');
    [$status, $body] = http('api.php?action=crm_project_diary', headers: [$headers[0], 'X-CRM-Subject: INI-000001']);
    check($status === 200 && json_decode($body)->diary->entries[0]->id === 'DIA-000001', 'Diary returns project-linked entries');
    [$status, $body] = http('api.php?action=crm_contact_overview', headers: [$headers[0], 'X-CRM-Subject: CON-000001']);
    check($status === 200 && json_decode($body)->related->organization[0]->id === 'ORG-000001', 'Contact response follows affiliation');
    $compactHeaders = [$headers[0], 'X-CRM-View: ' . $read->headers->{'X-CRM-View'}];
    [$status, $body] = http($path, headers: [...$compactHeaders, $headers[1]], browser: false);
    $brief = json_decode($body);
    check($status === 200 && $brief->related->contact[0]->attributes->email === 'contact@example.invalid'
        && $brief->related->affiliation[0]->attributes->role === 'Commercial lead'
        && $brief->related->opportunity[0]->version === 1 && count($brief->links) === 5,
        'Compact briefing resolves who to link for supplier outreach');
    $detail = $brief->sections->people->detail;
    $subject = str_replace('{{crm_subject}}', $detail->vars->crm_subject, $read->headers->{'X-CRM-Subject'});
    [$status, $body] = http($path, headers: [...$compactHeaders, 'X-CRM-Subject: ' . $subject], browser: false);
    check($status === 200 && json_decode($body)->related->contact[0]->attributes->description === 'Fictional professional contact.',
        'Follow section navigation with the provisioned header template');
    [$status] = http($path, headers: [$headers[1]]);
    check($status === 401, 'Browser session cannot authorize API calls');
    [$status] = http($path, headers: ['X-CRM-Key: ' . $config['write_key'], $headers[1]]);
    check($status === 403, 'Write key cannot read');
    [$status] = http($path . '&context_id=INI-000001', headers: $headers);
    check($status === 400, 'Dynamic query values rejected');
    [$status] = http($path, '{}', $headers);
    check($status === 405, 'Wrong method rejected');

    $write = $presets['crm_write'];
    $path = substr($write->url, strlen($app) + 1);
    $payload = '{"operation":"create","entity":"organization","attributes":{"name":"Fixture <script>marker</script>","description":"Test prose </textarea>.","country":"DE","categories":["supplier","partner"],"website":"https://example.com"}}';
    $body = json_encode(['crm_payload' => str_replace('{{crm_payload}}', $payload, $write->json_template->crm_payload)], JSON_THROW_ON_ERROR);
    $headers = ['Content-Type: application/json', 'X-CRM-Key: ' . $write->headers->{'X-CRM-Key'}];
    [$status, $response] = http($path, $body, $headers, browser: false);
    $created = json_decode($response)->record;
    check($status === 200 && $created->id === 'ORG-000002' && $created->attributes->country === 'DE'
        && $created->attributes->categories === ['supplier', 'partner'] && $created->attributes->website === 'https://example.com',
        'POST accepts documented field formats with provisioned JSON body template');
    [$status] = http($path, $payload, [$headers[0], 'X-CRM-Key: ' . $config['read_key']]);
    check($status === 403, 'Read key cannot mutate');
    [$status] = http($path, 'bad-json', $headers);
    check($status === 400, 'Malformed JSON rejected');
    [$status, $body] = http('index.php?id=ORG-000002');
    check($status === 200 && str_contains($body, '&lt;script&gt;marker&lt;/script&gt;') && !str_contains($body, '<script>marker'), 'Prose is escaped in details and list');
    [$status] = http('index.php?id=ORG-000002', [
        'csrf' => csrf($body), 'action' => 'update', 'id' => 'ORG-000002', 'version' => '1',
        'attributes' => '{"description":"Corrected in admin."}',
    ]);
    check($status === 303, 'Admin correction updates record');

    [$status, $export, $headers] = http('index.php?view=data&download=data');
    check($status === 200 && str_contains($headers['content-disposition'], 'attachment'), 'Authenticated JSON download');
    $snapshot = json_decode($export, true, 64, JSON_THROW_ON_ERROR);
    check($snapshot['format'] === 'crm-data-v1' && count($snapshot['records']) === 7 && count($snapshot['links']) === 7, 'Export contains committed records and links');
    check($snapshot['records'][1]['attributes']['description'] === 'Corrected in admin.', 'Export contains committed correction');

    [$status, $preview] = http('index.php?view=setup');
    $log = (string) file_get_contents("$sandbox/server.log");
    foreach ([$password, $jwt, $config['read_key'], $config['write_key']] as $secret) {
        check(!str_contains($preview, $secret) && !str_contains($export, $secret) && !str_contains($log, $secret), 'No credentials in preview, export or request log');
    }
    [$status] = http('index.php', ['csrf' => csrf($preview), 'action' => 'logout']);
    check($status === 303, 'Logout redirects');
    [$status, $login] = http('index.php?view=setup');
    check(str_contains($login, 'Sign in') && !str_contains($login, 'Ghost preset preview'), 'Logged-out session cannot view setup');
    [$status] = http('index.php', ['csrf' => csrf($login), 'password' => $password]);
    check($status === 303, 'Admin can sign in again');

    $databaseHash = hash_file('sha256', "$sandbox/storage/crm.sqlite");
    rename("$sandbox/storage/config.json", "$sandbox/saved-config.json");
    foreach ([null, ['password' => $password, 'csrf' => csrf($login)]] as $form) {
        [$status, $recovery] = http('install.php', $form);
        check($status === 503 && str_contains($recovery, 'Restore the matching private configuration'), 'Orphan database requires recovery');
    }
    check(!file_exists("$sandbox/storage/config.json") && hash_file('sha256', "$sandbox/storage/crm.sqlite") === $databaseHash, 'Installer leaves orphan database intact');
    rename("$sandbox/saved-config.json", "$sandbox/storage/config.json");
    [$status, $restored] = http('index.php?view=data&download=data');
    check($status === 200 && json_decode($restored)->format === 'crm-data-v1', 'Restoring matching config reopens existing data');

    echo "HTTP installer, authentication, browser admin, JSON upload/export, and API wire checks passed.\n";
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_resource($ghostServer)) {
        proc_terminate($ghostServer);
        proc_close($ghostServer);
    }
    cleanup($sandbox);
}
