<?php

declare(strict_types=1);

use MantisBat\CrmCore\Crm;
use MantisBat\CrmCore\Ghost;
use MantisBat\CrmCore\Instance;

require dirname(__DIR__) . '/src/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function expectFailure(callable $work, string $message): void
{
    try {
        $work();
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), $message), $error->getMessage());
        return;
    }
    throw new RuntimeException('Expected provisioning to fail.');
}

$app = 'https://crm.example.invalid/workspace';
$preview = Ghost::definitions($app);
$presets = Ghost::presets($app, 'read-sample-secret', 'write-sample-secret');
$contract = json_decode((string) file_get_contents(dirname(__DIR__) . '/src/crm.default.json'), true, 64, JSON_THROW_ON_ERROR);
check(count($presets) === 14, '14 fixed presets');
foreach ($contract['api']['presets'] as $entry) {
    $id = $entry['key'];
    $preset = $presets[$id];
    [$group, $mode] = Crm::route(substr($entry['url'], strlen('api.php?action=')));
    check($preview[$id]['example'] === $entry['example'], 'Preserved sample payload');
    check($preset->url === "$app/{$entry['url']}" && !str_contains($preset->url, '{{'), 'Fixed URL');
    check($preset->description === $preview[$id]['description'] && str_starts_with($preset->description, $entry['description']), 'Preserved complete description');
    check($preset->method === $entry['method'], 'HTTP method');
    if ($mode === 'read') {
        check($preset->headers->{'X-CRM-Key'} === 'read-sample-secret', 'Read-only key');
        check($preset->headers->{'X-CRM-Query'} === '{{crm_query}}' && !isset($preset->json_template), 'GET header template');
    } else {
        check($preset->headers->{'X-CRM-Key'} === 'write-sample-secret', 'Write-only key');
        check($preset->json_template->crm_payload === '{{crm_payload}}', 'POST body template');
    }
}
check(!str_contains(json_encode($preview), 'sample-secret'), 'Preview keeps all keys private');

$originalTools = (object) [
    'enabled' => false, 'enabled_tools' => ['native.tool'], 'other_settings' => (object) ['option' => true],
    'curl_presets' => (object) ['other_module' => (object) ['description' => 'Keep original', 'headers' => new stdClass()]],
];
$remote = (object) ['data' => (object) [
    'ghost_uuid' => 'synthetic-ghost', 'agentic_enabled' => true,
    'agent_tools' => $originalTools, 'unrelated' => 'keep',
]];
$methods = [];
$backup = [];
$phase = 'fail-before-write';

$request = function (string $method, ?stdClass $body = null) use (&$remote, &$methods, &$phase): stdClass {
    $methods[] = $method;
    if ($method === 'POST') {
        if ($phase === 'fail-before-write') throw new RuntimeException('Mock write refused');
        check(array_keys(get_object_vars($body)) === ['agent_tools'], 'Only agent_tools is sent');
        $remote->data->agent_tools = $body->agent_tools;
        if ($phase === 'truncate') {
            $remote->data->agent_tools->curl_presets->crm_people_read = clone $remote->data->agent_tools->curl_presets->crm_people_read;
            $remote->data->agent_tools->curl_presets->crm_people_read->description = 'Truncated by mock';
        }
        if ($phase === 'fail-after-write') throw new RuntimeException('Mock connection dropped');
    }
    return unserialize(serialize($remote));
};
$save = function (stdClass $settings) use (&$backup): void {
    $backup[] = json_encode($settings);
};
$provision = fn(?string $identity = null): string => Ghost::provision($request, $presets, $save, $identity);

$remote->data->agentic_enabled = false;
expectFailure(fn() => $provision(), 'Enable agentic mode');
check($methods === ['GET'], 'Agentic mode is an explicit Ghost setting');
$remote->data->agentic_enabled = true;
$before = json_encode($remote);
expectFailure(fn() => $provision(), 'Mock write refused');
check($before === json_encode($remote) && $backup[0] === $before, 'Failed write preserved existing settings and made a backup');
$phase = 'truncate';
expectFailure(fn() => $provision(), 'readback did not match');
$phase = 'success';
check($provision() === 'synthetic-ghost', 'Successful retry verifies Ghost identity');
check(array_slice($methods, -3) === ['GET', 'POST', 'GET'], 'Verified remote readback');
$tools = $remote->data->agent_tools;
check(count(get_object_vars($tools->curl_presets)) === 15 && $tools->enabled, 'Merged presets enabled');
check($tools->enabled_tools === ['native.tool', 'http.curl_json'], 'Unrelated enabled tools preserved');
check($tools->other_settings == $originalTools->other_settings, 'Unrelated agent settings preserved');
check($tools->curl_presets->other_module == $originalTools->curl_presets->other_module, 'Unrelated preset preserved');
check($remote->data->unrelated === 'keep', 'Unrelated settings preserved');

$modified = clone $tools->curl_presets->crm_diary_read;
$modified->description = 'Old prose';
$tools->curl_presets->crm_diary_read = $modified;
$phase = 'fail-after-write';
expectFailure(fn() => $provision('synthetic-ghost'), 'Mock connection dropped');
$phase = 'success';
$methods = [];
check($provision('synthetic-ghost') === 'synthetic-ghost' && $methods === ['GET'], 'Retry after uncertain write detects committed presets');
expectFailure(fn() => $provision('different-ghost'), 'different Ghost');
$collision = clone $tools->curl_presets->crm_diary_read;
$collision->url = 'https://other.example.invalid/api.php?action=diary_read';
$remote->data->agent_tools->curl_presets->crm_diary_read = $collision;
expectFailure(fn() => $provision(), 'another installation');

echo "Mock Ghost settings merge, verification, preset transport and retry tests passed.\n";
