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
                    . "Send one real CRM ID or name as a plain string in vars.crm_subject. The preset inserts it into X-CRM-Subject. Keep the URL and headers fixed. Send no json_body or serialized query object. Use this Amygdala task payload and replace the example ID:\n\n"
                    . $task . "\n\n"
                    . 'Answer from the returned records and links. Cite relevant IDs and distinguish estimates from commitments. If status is ambiguous, ask which candidate the user means. Respect response scope and truncation flags.',
                'example' => ['crm_subject' => $subject],
            ];
        }
        return $definitions + [
            'crm_write' => [
                'name' => 'CRM Write', 'method' => 'POST', 'url' => $appBase . '/api.php?action=crm_write',
                'description' => <<<'DESCRIPTION'
                **One `crm_write` call performs one operation on one record or one standalone link.** If ten records need writes, plan ten separate tasks. Creating a record can include its initial links in the same call.

                Create, update or archive CRM records and manage CRM links when the user's
                request authorizes a write. Use the project or contact overview to find
                existing IDs and versions when needed. See the fixed write model below. Do not use this preset for a read-only request.

                TRANSPORT — REQUIRED FOR EVERY CALL

                This is an http.curl_json POST preset. The HTTP JSON body must be an object
                with a crm_payload field. That field must be a STRING containing the complete
                CRM operation as valid compact JSON text.

                Construct the Amygdala task payload in this shape:

                {
                  "intent": "http.curl_json",
                  "preset": "crm_write",
                  "vars": {},
                  "json_body": {
                    "crm_payload": "{\"operation\":\"create\",\"entity\":\"organization\",\"attributes\":{\"name\":\"Example\",\"description\":\"Business context\"}}"
                  }
                }

                The outer json_body is an object. Its crm_payload value is a string containing
                one complete JSON operation object. Do not put crm_payload at the task payload
                top level, and do not send the inner operation directly as json_body. Keep the
                configured URL and headers unchanged. One call performs one operation.

                CRM OPERATIONS

                The examples below show the inner CRM operation before it is serialized into
                json_body.crm_payload. Example names and IDs are placeholders; use real values
                from the request and CRM results.

                - Create:
                  {"operation":"create","entity":"organization",
                   "attributes":{"name":"Example","description":"Business context"}}

                - Update: provide operation update, entity, existing id, current version and
                  an attributes object containing only the fields to change. Use null only
                  when explicitly clearing an optional field.

                - Archive: provide operation archive, entity, existing id and current version.
                  Archive does not delete the record's links or reuse its ID.

                - Create a link: use entity link, operation create, type, from_id and to_id.
                - Remove a link: use entity link, operation remove and the link id.

                Check the fixed write model below. Search before creating when identity is
                uncertain. Use actual IDs and current versions from
                read responses; do not invent them.

                For record creation, include required initial links in the same operation as
                a links array of {"type":"...","target_id":"...","direction":"out"} objects,
                using the direction and cardinality appropriate to the relation.

                Diary entries are append-only. A correction is a new entry with entry_type
                correction, a diary_supersedes link to the earlier entry and all of its original
                diary_context links. Do not rewrite the original entry.

                Keep estimated, agreed and received amounts distinct. Optional request_id
                supports idempotent retries. Reuse it only for the same operation and payload.

                Check the returned result and report the committed record and IDs. An error is
                not a successful write. Resolve version conflicts from the current CRM record;
                do not silently overwrite newer data.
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
            'Fields marked * are required on create. Dates use YYYY-MM-DD. Datetimes use UTC YYYY-MM-DDTHH:MM:SSZ.',
            'Money uses an integer amount_minor and an ISO 4217 currency code, for example {"amount_minor":100000,"currency":"EUR"}.',
            'Country uses an uppercase two-letter code such as "DE". A uri must be absolute, for example "https://example.com".',
            'A string_set is a JSON array of unique nonblank strings, for example ["supplier","partner"]. Use up to 100 items of 512 bytes each.',
            'Use nonblank strings up to 4096 bytes for string and uri fields, and up to 65536 bytes for text fields.',
            'For initial links, direction is out when the new record is the source and in when it is the target. New links require active records.',
        ];
        foreach (Model::ENTITIES as $entity => [$prefix, $fields]) {
            $attributes = [];
            foreach ($fields as $field => $definition) {
                [$type, $required] = $definition;
                $attributes[] = $field . ($required ? '*' : '') . '=' . ($type === 'enum' ? implode('|', $definition[3]) : $type);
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
                $preset['headers'] = (object) ['X-CRM-Key' => $readKey, 'X-CRM-Subject' => '{{crm_subject}}'];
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
