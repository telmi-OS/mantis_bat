<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use RuntimeException;
use stdClass;

final class Ghost
{
    /** Matches Private Mail's Ghost API v2 settings transport. */
    public static function client(string $base, string $jwt): callable
    {
        if (!preg_match('/^[A-Za-z0-9._-]{1,8192}$/D', $jwt)) {
            throw new RuntimeException('Enter a valid Ghost API JWT.');
        }
        return static function (string $method, ?stdClass $body = null) use ($base, $jwt): stdClass {
            $curl = curl_init($base . '/settings');
            $headers = ['Authorization: Bearer ' . $jwt, 'Accept: application/json'];
            if ($body !== null) $headers[] = 'Content-Type: application/json';
            $options = [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RETURNTRANSFER => true,
            ];
            if ($body !== null) $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
            curl_setopt_array($curl, $options);
            $raw = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);

            if ($raw === false) throw new RuntimeException('Could not connect to Ghost API settings over HTTPS.');
            $result = json_decode($raw);
            if ($status < 200 || $status >= 300 || !$result instanceof stdClass || ($result->ok ?? true) === false) {
                throw new RuntimeException("Ghost API $method /settings failed (HTTP $status).");
            }
            return $result;
        };
    }

    /** Preview is safe to show in HTML. Only the settings write adds CRM keys. */
    public static function definitions(string $appBase): array
    {
        return [
            'crm_read' => [
                'name' => 'CRM Read', 'method' => 'GET', 'url' => $appBase . '/api.php?action=crm_read',
                'description' => 'Read CRM records, diary and links. Set crm_query to compact JSON text. Entities: organization, contact, affiliation, relationship, opportunity, transaction, interaction, disclosure, initiative, diary_entry, note, evidence, tag, link. Use {"operation":"list","entity":"organization","search":"name"} or {"operation":"get","entity":"organization","id":"ORG-000001"}. Lists support filters, limit and offset. For diary use entity diary_entry with context_id. For links use entity link, operation list, id and optional direction in/out/both. Before unfamiliar writes use {"operation":"describe","entity":"opportunity"} to retrieve fields, enums and allowed relationships. Get records to see their links. Dates use UTC YYYY-MM-DDTHH:MM:SSZ.',
                'example' => ['operation' => 'list', 'entity' => 'initiative'],
            ],
            'crm_write' => [
                'name' => 'CRM Write', 'method' => 'POST', 'url' => $appBase . '/api.php?action=crm_write',
                'description' => 'Create, update or archive CRM records and manage links. Set crm_payload to the complete operation as JSON text. Use crm_read describe for entity fields and relations first. Create: {"operation":"create","entity":"organization","attributes":{"name":"Example","description":"Business context"}}. Required links must accompany creation as links [{"type":"...","target_id":"...","direction":"out"}]. Update: operation update, entity, id, version and changed attributes. Archive: operation archive, entity, id and version. Links: entity link, operation create with type, from_id, to_id; or operation remove with id. Optional request_id makes retries safe. Diary is append-only: corrections require entry_type correction, a diary_supersedes link and all original diary_context links. Money uses integer amount_minor and ISO currency. Never treat estimates as receipts.',
                'example' => ['operation' => 'create', 'entity' => 'organization', 'attributes' => ['name' => 'Example', 'description' => 'Business context']],
            ],
        ];
    }

    public static function presets(string $appBase, string $readKey, string $writeKey): array
    {
        $presets = [];
        foreach (self::definitions($appBase) as $key => $definition) {
            $preset = array_intersect_key($definition, array_flip(['method', 'url', 'description']));
            if ($preset['method'] === 'GET') {
                $preset['headers'] = (object) ['X-CRM-Key' => $readKey, 'X-CRM-Query' => '{{crm_query}}'];
            } else {
                $preset['headers'] = (object) ['X-CRM-Key' => $writeKey, 'Content-Type' => 'application/json'];
                $preset['json_template'] = (object) ['crm_payload' => '{{crm_payload}}'];
            }
            $presets[$key] = (object) $preset;
        }
        return $presets;
    }

    /** Reads settings again after a write and checks the full preset descriptions and templates. */
    public static function provision(callable $request, array $expected, callable $backup, ?string $pinnedGhost): string
    {
        $initial = $request('GET');
        $identity = self::identity($initial);
        if ($pinnedGhost !== null && $pinnedGhost !== $identity) {
            throw new RuntimeException('The JWT belongs to a different Ghost than the one configured for this CRM.');
        }
        if (($initial->data->agentic_enabled ?? false) !== true) {
            throw new RuntimeException('Enable agentic mode for this Ghost in telmi OS and retry.');
        }
        [$tools, $existing] = self::tools($initial);
        foreach ($expected as $key => $preset) {
            if (isset($existing->$key) && ($existing->$key->url ?? null) !== $preset->url) {
                throw new RuntimeException('A CRM preset for another installation already uses this Ghost.');
            }
        }
        if (self::matches($initial, $expected)) return $identity;

        $tools = clone $tools;
        $merged = clone $existing;
        foreach ($expected as $key => $preset) $merged->$key = $preset;
        $tools->enabled = true;
        $tools->enabled_tools = array_values(array_unique([...($tools->enabled_tools ?? []), 'http.curl_json']));
        $tools->curl_presets = $merged;
        $backup($initial);
        $request('POST', (object) ['agent_tools' => $tools]);

        $verified = $request('GET');
        if (self::identity($verified) !== $identity || ($verified->data->agentic_enabled ?? false) !== true
            || !self::matches($verified, $expected)) {
            throw new RuntimeException('Ghost readback did not match the requested presets. Check settings access and platform limits, then retry.');
        }
        return $identity;
    }

    private static function identity(stdClass $response): string
    {
        $identity = $response->data->ghost_uuid ?? null;
        if (!is_string($identity) || $identity === '') throw new RuntimeException('Ghost settings did not return a Ghost identity.');
        return $identity;
    }

    private static function tools(stdClass $response): array
    {
        $tools = $response->data->agent_tools ?? new stdClass();
        $presets = $tools->curl_presets ?? new stdClass();
        $enabled = $tools->enabled_tools ?? [];
        // Ghost may serialize an empty preset map as an empty list.
        if ($presets === []) $presets = new stdClass();
        if (!$tools instanceof stdClass || !$presets instanceof stdClass || !is_array($enabled)) {
            throw new RuntimeException('Ghost returned an unsupported agent tools settings format.');
        }
        return [$tools, $presets];
    }

    private static function matches(stdClass $response, array $expected): bool
    {
        [$tools, $presets] = self::tools($response);
        if (($tools->enabled ?? false) !== true || !in_array('http.curl_json', $tools->enabled_tools ?? [], true)) return false;
        foreach ($expected as $key => $preset) {
            foreach (get_object_vars($preset) as $field => $value) {
                $actual = $presets->$key->$field ?? null;
                if ($value instanceof stdClass) {
                    if (!$actual instanceof stdClass) return false;
                    $value = get_object_vars($value);
                    $actual = get_object_vars($actual);
                    if ($field === 'headers') {
                        $value = array_change_key_case($value);
                        $actual = array_change_key_case($actual);
                    }
                    ksort($value);
                    ksort($actual);
                }
                if ($actual !== $value) return false;
            }
        }
        return true;
    }
}
