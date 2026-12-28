<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;
use stdClass;

final class Crm
{
    private readonly Records $records;
    private readonly Links $links;

    public function __construct(private readonly PDO $db)
    {
        $this->records = new Records($db);
        $this->links = new Links($this->records);
    }

    public static function route(string $action): array
    {
        if (isset(Overview::ROUTES[$action])) return [$action, 'read'];
        if (in_array($action, ['crm_read', 'crm_write'], true)) return ['crm', substr($action, 4)];
        $parts = explode('_', $action, 2);
        [$group, $mode] = [$parts[0], $parts[1] ?? ''];
        if (!in_array($mode, ['read', 'write'], true) || ($group !== 'links' && !isset(Model::GROUPS[$group]))) {
            throw new CrmError(404, 'not_found', 'Unknown CRM route.');
        }
        return [$group, $mode];
    }

    public function overview(string $route, string $subject, bool $compact = false): array
    {
        return ['ok' => true] + Database::transaction($this->db,
            fn(): array => (new Overview($this->records, $this->links))->read($route, $subject, $compact), false);
    }

    public function read(string $group, stdClass $query): array
    {
        $input = get_object_vars($query);
        if ($group === 'crm') {
            if (($input['operation'] ?? null) === 'describe') {
                Input::keys($input, ['operation', 'entity']);
                $entity = self::checkEntity($input['entity'] ?? null);
                $contract = json_decode((string) file_get_contents(__DIR__ . '/crm.default.json'), true, 64, JSON_THROW_ON_ERROR);
                $relations = array_filter($contract['relations'], static fn(array $relation): bool =>
                    in_array($entity, $relation['from'], true) || in_array($entity, $relation['to'], true));
                return ['ok' => true, 'entity' => $entity, 'definition' => $contract['entities'][$entity], 'relations' => (object) $relations];
            }
            $entity = $input['entity'] ?? null;
            if ($entity === 'link') {
                unset($input['entity']);
                return $this->read('links', (object) $input);
            }
            return $this->read(self::group(self::checkEntity($entity)), $query);
        }
        return ['ok' => true] + Database::transaction($this->db, function () use ($group, $input): array {
            $operation = $input['operation'] ?? null;
            if ($group === 'links') {
                if ($operation !== 'list') Input::invalid('links_read supports operation=list.');
                Input::keys($input, ['operation', 'id', 'type', 'direction', 'limit', 'offset']);
                $id = Input::id($input['id'] ?? null);
                $this->records->entity($id);
                return $this->links->listing($id, $input);
            }
            $entity = self::checkEntity($input['entity'] ?? null, $group);
            if ($operation === 'get') {
                Input::keys($input, ['operation', 'entity', 'id']);
                return $this->detail($entity, Input::id($input['id'] ?? null, Model::ENTITIES[$entity][0]));
            }
            if ($operation !== 'list') Input::invalid('Read operations must be list or get.');
            $keys = ['operation', 'entity', 'search', 'filters', 'updated_since', 'include_archived', 'limit', 'offset'];
            if ($entity === 'diary_entry') {
                $keys = [...$keys, 'context_id', 'occurred_from', 'occurred_to', 'entry_type', 'importance'];
            }
            Input::keys($input, $keys);
            $result = $this->records->search($entity, $input);
            if ($entity === 'diary_entry') {
                foreach ($result['records'] as &$entry) $entry += $this->links->diaryReferences($entry['id']);
            }
            return $result;
        }, false);
    }

    public function recordById(string $id): array
    {
        return Database::transaction($this->db, function () use ($id): array {
            $id = Input::id($id);
            return $this->detail($this->records->entity($id), $id);
        }, false);
    }

    private function detail(string $entity, string $id): array
    {
        $record = $this->records->get($entity, $id);
        if ($entity === 'diary_entry') $record += $this->links->diaryReferences($id);
        return ['record' => $record, 'links' => $this->links->forRecord($id)];
    }

    public function write(string $group, stdClass $request, string $actor): array
    {
        $input = get_object_vars($request);
        if ($group === 'crm') {
            $entity = $input['entity'] ?? null;
            if ($entity === 'link') {
                unset($input['entity']);
                return $this->write('links', (object) $input, $actor);
            }
            return $this->write(self::group(self::checkEntity($entity)), $request, $actor);
        }
        $requestId = array_key_exists('request_id', $input) ? Input::string($input['request_id'], 'request_id', 128) : null;
        return Database::transaction($this->db, function () use ($request, $input, $group, $actor, $requestId): array {
            if ($requestId !== null) {
                $hash = hash('sha256', json_encode([$actor, $group, self::canonical($request)], JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
                $previous = $this->records->query('SELECT * FROM requests WHERE request_id = ?', [$requestId])->fetch(PDO::FETCH_ASSOC);
                if ($previous) {
                    if ($hash !== $previous['payload_hash']) {
                        throw new CrmError(409, 'request_conflict', 'request_id has already been used with a different request.');
                    }
                    return json_decode($previous['response'], true, 64, JSON_THROW_ON_ERROR);
                }
            }

            $now = gmdate('Y-m-d\TH:i:s\Z');
            $result = ['ok' => true] + ($group === 'links'
                ? $this->writeLink($input, $now)
                : $this->writeRecord($group, $input, $now));
            $id = $result['record']['id'] ?? $result['link']['id'];
            $this->audit($actor, $input['operation'], $id, $now, $result);
            if ($requestId !== null) {
                $this->records->query('INSERT INTO requests VALUES (?, ?, ?)', [$requestId, $hash, json_encode($result, JSON_THROW_ON_ERROR)]);
            }
            return $result;
        });
    }

    private static function canonical(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $fields = get_object_vars($value);
            ksort($fields, SORT_STRING);
            return (object) array_map(self::canonical(...), $fields);
        }
        return is_array($value) ? array_map(self::canonical(...), $value) : $value;
    }

    private function writeLink(array $input, string $now): array
    {
        switch (Input::string($input['operation'] ?? null, 'operation', 16)) {
            case 'create':
                Input::keys($input, ['operation', 'type', 'from_id', 'to_id', 'request_id']);
                $type = Links::type($input['type'] ?? null);
                $from = Input::id($input['from_id'] ?? null);
                $link = $this->links->add($type, $from, Input::id($input['to_id'] ?? null), $now);
                $this->links->validateSource($from, Model::RELATIONS[$type][0]);
                break;
            case 'remove':
                Input::keys($input, ['operation', 'id', 'request_id']);
                $link = $this->links->remove(Input::id($input['id'] ?? null, 'LNK'));
                break;
            default:
                Input::invalid('links_write supports create and remove.');
        }
        return ['link' => $link];
    }

    private function writeRecord(string $group, array $input, string $now): array
    {
        $entity = self::checkEntity($input['entity'] ?? null, $group);
        [$prefix] = Model::ENTITIES[$entity];
        $operation = $input['operation'] ?? null;
        $common = ['operation', 'entity', 'request_id'];
        if ($operation === 'create') {
            Input::keys($input, [...$common, 'attributes', 'links']);
            $attributes = Input::attributes($entity, $input['attributes'] ?? null, false);
            $id = $this->records->allocate($prefix);
            $this->records->insert($entity, $id, $attributes, self::metadata([], $now));
            $affected = [$id => $entity];
            $initialLinks = array_key_exists('links', $input) ? Input::list($input['links'], 'links') : [];
            foreach ($initialLinks as $item) {
                $link = Input::object($item, 'initial link');
                Input::keys($link, ['type', 'direction', 'target_id']);
                $type = Links::type($link['type'] ?? null);
                $other = Input::id($link['target_id'] ?? null);
                [$from, $to] = match ($link['direction'] ?? null) {
                    'out' => [$id, $other],
                    'in' => [$other, $id],
                    default => Input::invalid('Initial link direction must be in or out.'),
                };
                $this->links->add($type, $from, $to, $now, newRecord: $id);
                $affected[$from] = Model::RELATIONS[$type][0];
            }
            foreach ($affected as $source => $sourceEntity) $this->links->validateSource($source, $sourceEntity);
            return $this->detail($entity, $id);
        }

        if (!in_array($operation, ['update', 'archive'], true)) Input::invalid('Write operations must be create, update or archive.');
        if ($entity === 'diary_entry') Input::invalid('Diary entries are append-only. Create a correction instead.');
        $archive = $operation === 'archive';
        Input::keys($input, $archive ? [...$common, 'id', 'version'] : [...$common, 'id', 'version', 'attributes']);
        $id = Input::id($input['id'] ?? null, $prefix);
        $version = Input::number($input['version'] ?? null, 'version', 1, PHP_INT_MAX);
        $record = $this->records->get($entity, $id);
        if ($record['version'] !== $version) {
            throw new CrmError(409, 'version_conflict', 'The record changed. Read the current version and try again.', [
                'current_version' => $record['version'],
            ]);
        }
        if ($archive && $record['archived_at'] !== null) throw new CrmError(409, 'archived_record', 'The record is already archived.');
        if ($version === PHP_INT_MAX) throw new CrmError(409, 'version_exhausted', 'The record version cannot be increased.');
        $attributes = $archive ? [] : Input::attributes($entity, $input['attributes'] ?? null, true);
        if (!$archive && !$attributes) Input::invalid('Provide at least one field to update.');
        $this->records->revise($record, $attributes, $archive, $now);
        return $this->detail($entity, $id);
    }

    private static function checkEntity(mixed $entity, ?string $group = null): string
    {
        if (!is_string($entity) || !isset(Model::ENTITIES[$entity])
            || ($group !== null && !in_array($entity, Model::GROUPS[$group] ?? [], true))) {
            Input::invalid('The entity is unknown or does not belong to this route.');
        }
        return $entity;
    }

    public static function group(string $entity): string
    {
        foreach (Model::GROUPS as $group => $entities) {
            if (in_array($entity, $entities, true)) return $group;
        }
        Input::invalid('Unknown CRM entity.');
    }

    private static function metadata(array $input, string $now): array
    {
        $updated = array_key_exists('updated_at', $input) ? Input::date($input['updated_at'], 'updated_at', true) : null;
        $archived = isset($input['archived_at']) ? Input::date($input['archived_at'], 'archived_at', true) : null;
        $created = array_key_exists('created_at', $input)
            ? Input::date($input['created_at'], 'created_at', true)
            : ($archived ?? $updated ?? $now);
        $updated ??= max($now, $created, $archived ?? $created);
        if ($updated < $created || ($archived !== null && ($archived < $created || $archived > $updated))) {
            Input::invalid('Record timestamps are inconsistent.');
        }
        $version = array_key_exists('version', $input) ? Input::number($input['version'], 'version', 1, PHP_INT_MAX) : 1;
        return ['created_at' => $created, 'updated_at' => $updated, 'archived_at' => $archived, 'version' => $version];
    }

    public function import(stdClass $document): array
    {
        $input = get_object_vars($document);
        Input::keys($input, ['format', 'records', 'links']);
        if (($input['format'] ?? null) !== 'crm-data-v1') Input::invalid('Expected the crm-data-v1 import format.');
        $rows = Input::list($input['records'] ?? null, 'records');
        $links = Input::list($input['links'] ?? null, 'links');

        return Database::transaction($this->db, function () use ($rows, $links): array {
            $now = gmdate('Y-m-d\TH:i:s\Z');
            $imported = [];
            foreach ($rows as $index => $row) {
                $this->importItem('records', $index, function () use ($row, $now, &$imported): void {
                    $record = Input::object($row, 'record');
                    Input::keys($record, ['id', 'entity', 'attributes', 'created_at', 'updated_at', 'archived_at', 'version']);
                    $entity = self::checkEntity($record['entity'] ?? null);
                    $prefix = Model::ENTITIES[$entity][0];
                    $id = Input::id($record['id'] ?? null, $prefix);
                    $attributes = Input::attributes($entity, $record['attributes'] ?? null, false);
                    $metadata = self::metadata($record, $now);
                    if ($entity === 'diary_entry' && $metadata['archived_at'] !== null) Input::invalid('Diary entries cannot be archived.');
                    $this->records->insert($entity, $this->records->allocate($prefix, $id), $attributes, $metadata);
                    $imported[$id] = $entity;
                });
            }

            $affected = $imported;
            $linkIds = [];
            foreach ($links as $index => $row) {
                $this->importItem('links', $index, function () use ($row, $now, $imported, &$affected, &$linkIds): void {
                    $link = Input::object($row, 'link');
                    Input::keys($link, ['id', 'type', 'from_id', 'to_id']);
                    $id = Input::id($link['id'] ?? null, 'LNK');
                    $from = Input::id($link['from_id'] ?? null);
                    $type = Links::type($link['type'] ?? null);
                    $this->links->add($type, $from, Input::id($link['to_id'] ?? null), $now, $id, imported: $imported);
                    $affected[$from] = Model::RELATIONS[$type][0];
                    $linkIds[] = $id;
                });
            }
            foreach ($affected as $id => $entity) $this->links->validateSource($id, $entity);
            $this->audit('admin', 'import', 'crm-data-v1', $now, ['record_ids' => array_keys($imported), 'link_ids' => $linkIds]);
            return ['ok' => true, 'records' => count($rows), 'links' => count($links)];
        });
    }

    private function importItem(string $list, int $index, callable $operation): void
    {
        try {
            $operation();
        } catch (CrmError $error) {
            throw new CrmError($error->status, $error->kind, "{$list}[$index]: " . $error->getMessage(), $error->details);
        }
    }

    public function export(): array
    {
        return Database::transaction($this->db, function (): array {
            $records = [];
            foreach (array_keys(Model::ENTITIES) as $entity) {
                $rows = $this->records->query('SELECT * FROM "' . $entity . '" ORDER BY id');
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) $records[] = $this->records->record($entity, $row);
            }
            return ['format' => 'crm-data-v1', 'records' => $records, 'links' => $this->links->all()];
        }, false);
    }

    private function audit(string $actor, string $action, string $id, string $now, array $changes): void
    {
        $this->records->query(
            'INSERT INTO audit (actor, action, subject_id, occurred_at, changes) VALUES (?, ?, ?, ?, ?)',
            [$actor, $action, $id, $now, json_encode($changes, JSON_THROW_ON_ERROR)],
        );
    }
}
