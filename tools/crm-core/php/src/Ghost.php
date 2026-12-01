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
                'description' => <<<'DESCRIPTION'
                Read CRM records, relationships and business diary entries. This preset is
                read-only. Use it for CRM searches, record details, links, diary entries and
                entity definitions.

                TRANSPORT — REQUIRED FOR EVERY CALL

                This is an http.curl_json GET preset. The CRM operation must be sent as compact
                JSON text in vars.crm_query. The preset substitutes that string into the
                X-CRM-Query header.

                Construct the Amygdala task payload in this shape:

                {
                  "intent": "http.curl_json",
                  "preset": "crm_read",
                  "vars": {
                    "crm_query": "{\"operation\":\"list\",\"entity\":\"organization\",\"search\":\"Example\"}"
                  }
                }

                The value of vars.crm_query is a STRING containing one valid JSON object.
                Use double quotes inside that JSON string. Build the string from the intended
                operation; do not send an empty value.

                Do not put crm_query at the top level of the task payload. Do not put the
                operation in json_body: the CRM reads it from X-CRM-Query, not the GET body.
                Keep the configured URL and headers unchanged. One call performs one operation.

                CRM OPERATIONS

                Each operation below is the JSON object to serialize into vars.crm_query.
                The IDs and search terms are examples only; use actual values from the user's
                request and prior CRM responses.

                - Search/list:
                  {"operation":"list","entity":"initiative","search":"Example"}
                - Get one record and its links:
                  {"operation":"get","entity":"initiative","id":"INI-000001"}
                - List links in both directions for a known record:
                  {"operation":"list","entity":"link","id":"INI-000001","direction":"both"}
                - Read the diary for a known context:
                  {"operation":"list","entity":"diary_entry","context_id":"INI-000001"}
                - Inspect an entity's fields, enums and allowed relations:
                  {"operation":"describe","entity":"initiative"}

                A list requires an entity. Supported record entities are organization, contact,
                affiliation, relationship, opportunity, transaction, interaction, disclosure,
                initiative, diary_entry, note, evidence and tag. Use entity link for link
                operations. Search is a case-insensitive substring search. Lists support
                filters, limit and offset; check total and paginate when needed.

                HOW TO FOLLOW BUSINESS CONTEXT

                For a project briefing, search initiatives first, select the matching record
                from evidence, then get it and inspect its links. Follow returned IDs to read
                the linked organizations, opportunities and other relevant records. A contact
                can be connected to an organization through an affiliation: inspect the
                organization's links, get the affiliation and follow its contact link.

                Read diary_entry records using the actual project ID as context_id. Use the
                diary's occurred_at and description to report events; distinguish an event
                from an estimate, intention or unknown. A matching name alone does not prove a
                relationship: use returned links. Include relevant record IDs, report missing
                facts as unknown, and distinguish estimated amounts from agreed or received
                amounts.

                If a call returns invalid_json, check that vars.crm_query contains the complete
                JSON object as a string before retrying. Do not claim records are absent when a
                request failed.
                DESCRIPTION,
                'example' => ['operation' => 'list', 'entity' => 'initiative'],
            ],
            'crm_write' => [
                'name' => 'CRM Write', 'method' => 'POST', 'url' => $appBase . '/api.php?action=crm_write',
                'description' => <<<'DESCRIPTION'
                Create, update or archive CRM records and manage CRM links when the user's
                request authorizes a write. Use crm_read for searches, existing records, links
                and entity definitions. Do not use this preset for a read-only request.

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

                Before an unfamiliar write, use crm_read operation describe with the relevant
                entity to inspect required fields, enums and relation types. Search before
                creating when identity is uncertain. Use actual IDs and current versions from
                read responses; do not invent them.

                For record creation, include required initial links in the same operation as
                a links array of {"type":"...","target_id":"...","direction":"out"} objects,
                using the direction and cardinality appropriate to the relation.

                Diary entries are append-only. A correction is a new entry with entry_type
                correction, a diary_supersedes link to the earlier entry and all of its original
                diary_context links. Do not rewrite the original entry.

                Money uses integer amount_minor and an ISO currency. Keep estimated, agreed
                and received amounts distinct. Optional request_id supports idempotent retries:
                reuse the same request_id only for the same operation and payload.

                Check the returned result and report the committed record and IDs. An error is
                not a successful write. Resolve version conflicts from the current CRM record;
                do not silently overwrite newer data.
                DESCRIPTION,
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
