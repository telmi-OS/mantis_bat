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
        $definitions = [];
        foreach (Overview::ROUTES as $key => [$entity, $name, $purpose]) {
            $subject = $entity === 'initiative' ? 'INI-000001' : 'CON-000001';
            $task = json_encode(['intent' => 'http.curl_json', 'preset' => $key, 'vars' => ['crm_subject' => $subject]], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            $definitions[$key] = [
                'name' => $name, 'method' => 'GET', 'url' => $appBase . '/api.php?action=' . $key,
                'description' => $purpose . "\n\n"
                    . "GET via plain vars.crm_subject (X-CRM-Subject), no body. Amygdala example\n\n"
                    . $task . "\n\n"
                    . ($key === 'crm_project_diary'
                        ? 'Follow diary.next only for needed history. '
                        : 'Previews are intentional. Counts cover the stated scope. For needed detail set crm_subject to rootID/recordID or copy the returned detail or next call. ')
                    . 'Stop reading once sufficient. Check relevant pages before claiming absence. Clarify unresolved matches. Report limitations only if they prevent completion.',
                'example' => ['crm_subject' => $subject],
            ];
        }
        return $definitions + [
            'crm_write' => [
                'name' => 'CRM Write', 'method' => 'POST', 'url' => $appBase . '/api.php?action=crm_write',
                'description' => <<<'DESCRIPTION'
                **One `crm_write` call performs one operation on one record or one standalone link.** If ten records need writes, plan ten separate tasks. Creating a record can include its initial links in the same call.

                Write only authorized changes. Infer records and links from the requested outcome. Resolve missing IDs, versions and possible duplicates via crm_project_overview or crm_contact_overview. Clarify uncertain matches before writing.
                POST one compact JSON operation as a STRING in json_body.crm_payload. Keep URL and headers fixed. Amygdala example

                {
                  "intent": "http.curl_json",
                  "preset": "crm_write",
                  "vars": {},
                  "json_body": {
                    "crm_payload": "{\"operation\":\"create\",\"entity\":\"organization\",\"attributes\":{\"name\":\"Example\",\"description\":\"Business context\"}}"
                  }
                }

                Use real values. Each operation requires operation and entity.
                create requires attributes plus any required links as [{"type":"...","target_id":"...","direction":"out"}].
                update requires id, current version and only changed attributes. Use null to clear optional fields explicitly. Read full text before replacing it.
                archive requires id and current version. Links and IDs persist.
                For entity link, create requires type, from_id, to_id. remove requires link id.

                Link related records when supported by the facts. Use the diary for dated events and record fields for current state. Distinguish plans, estimates, agreements and receipts.
                Diary entries are append-only. Set diary_context at creation. For entry_type correction include every original context and a diary_supersedes link to the original.
                Use a distinct request_id per operation if supplied. Reuse it for identical retries only. Re-read on version conflict.
                Verify each success from the returned record ID, version and changed fields or the returned link. Report failed or outstanding writes. Avoid routine follow-up reads.
                DESCRIPTION
                . self::writeModel(),
                'example' => ['operation' => 'create', 'entity' => 'organization', 'attributes' => ['name' => 'Example', 'description' => 'Business context']],
            ],
        ];
    }

    private static function writeModel(): string
    {
        $lines = [
            "\n\nFIXED WRITE MODEL",
            'Every record requires description (text) on create. * = also required on create. Default type string. Date YYYY-MM-DD, datetime UTC YYYY-MM-DDTHH:MM:SSZ.',
            'Money (integer minor units, ISO 4217) {"amount_minor":100000,"currency":"EUR"}.',
            'Country uses an uppercase two-letter code such as "DE". Use an absolute uri like "https://example.com".',
            'string_set takes unique nonblank strings like ["supplier","partner"]. Max 100 items, 512 bytes each.',
            'Nonblank string/uri max 4096 bytes, text 65536 bytes.',
            'Initial direction out = new source, in = new target. Link active records only.',
        ];
        foreach (Model::ENTITIES as $entity => [$prefix, $fields]) {
            $attributes = [];
            foreach ($fields as $field => $definition) {
                [$type, $required] = $definition;
                if ($field === 'description') continue;
                $format = $type === 'enum' ? implode('|', $definition[3]) : $type;
                $attributes[] = $field . ($required ? '*' : '') . ($type === 'string' ? '' : '=' . $format);
            }
            $lines[] = "$entity ($prefix): " . implode(', ', $attributes);
        }
        $lines[] = 'Link types (source -> allowed targets, min..max per source):';
        foreach (Model::RELATIONS as $type => [$source, $targets, $min, $max]) {
            $lines[] = "$type: $source -> " . implode('|', $targets) . " ($min.." . ($max ?? 'many') . ')';
        }
        return implode("\n", $lines);
    }

    public static function presets(string $appBase, string $readKey, string $writeKey): array
    {
        $presets = [];
        foreach (self::definitions($appBase) as $key => $definition) {
            $preset = array_intersect_key($definition, array_flip(['method', 'url', 'description']));
            if ($preset['method'] === 'GET') {
                $preset['headers'] = (object) ['X-CRM-Key' => $readKey, 'X-CRM-Subject' => '{{crm_subject}}', 'X-CRM-View' => 'compact'];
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
        $overview = $expected['crm_project_overview'] ?? null;
        $oldUrl = $overview === null ? null : str_replace('action=crm_project_overview', 'action=crm_read', $overview->url);
        $old = $existing->crm_read ?? null;
        $oldHeaders = array_change_key_case((array) ($old->headers ?? []));
        $replaceOld = $oldUrl !== null && ($old->url ?? null) === $oldUrl
            && ($oldHeaders['x-crm-key'] ?? null) === $overview->headers->{'X-CRM-Key'};
        if (!$replaceOld && self::matches($initial, $expected)) return $identity;

        $tools = clone $tools;
        $merged = clone $existing;
        if ($replaceOld) unset($merged->crm_read);
        foreach ($expected as $key => $preset) $merged->$key = $preset;
        $tools->enabled = true;
        $tools->enabled_tools = array_values(array_unique([...($tools->enabled_tools ?? []), 'http.curl_json']));
        $tools->curl_presets = $merged;
        $backup($initial);
        $request('POST', (object) ['agent_tools' => $tools]);

        $verified = $request('GET');
        if (self::identity($verified) !== $identity || ($verified->data->agentic_enabled ?? false) !== true
            || !self::matches($verified, $expected)
            || ($replaceOld && isset($verified->data->agent_tools->curl_presets->crm_read))) {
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
