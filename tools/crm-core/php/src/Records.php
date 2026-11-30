<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;

final class Records
{
    public function __construct(private readonly PDO $db) {}

    public function query(string $sql, array $parameters = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        foreach (array_values($parameters) as $index => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($index + 1, $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    public function allocate(string $prefix, ?string $reserved = null): string
    {
        $number = $reserved === null
            ? (int) ($this->query('SELECT next_id FROM counters WHERE prefix = ?', [$prefix])->fetchColumn() ?: 1)
            : (int) substr($reserved, 4);
        if ($number > 999999999999) throw new CrmError(409, 'id_exhausted', 'This CRM ID range is exhausted.');
        $this->query('INSERT INTO counters VALUES (?, ?) ON CONFLICT(prefix) DO UPDATE SET next_id = max(next_id, excluded.next_id)', [$prefix, $number + 1]);
        return $reserved ?? sprintf('%s-%06d', $prefix, $number);
    }

    public function entity(string $id): string
    {
        $entity = $this->query('SELECT entity FROM identity WHERE id = ?', [$id])->fetchColumn();
        if ($entity === false) throw new CrmError(404, 'not_found', "Record $id was not found.");
        return $entity;
    }

    public function get(string $entity, string $id): array
    {
        $row = $this->query('SELECT * FROM "' . $entity . '" WHERE id = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new CrmError(404, 'not_found', "Record $id was not found.");
        return $this->record($entity, $row);
    }

    public function record(string $entity, array $row): array
    {
        $attributes = [];
        foreach (Model::ENTITIES[$entity][1] as $field => [$type]) {
            $attributes[$field] = match ($type) {
                'money' => $row[$field . '_amount_minor'] === null ? null : [
                    'amount_minor' => (int) $row[$field . '_amount_minor'],
                    'currency' => $row[$field . '_currency'],
                ],
                'string_set' => $row[$field] === null ? null : json_decode($row[$field], true, 32, JSON_THROW_ON_ERROR),
                default => $row[$field],
            };
        }
        return [
            'id' => $row['id'], 'entity' => $entity, 'version' => (int) $row['version'],
            'attributes' => $attributes, 'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'], 'archived_at' => $row['archived_at'],
        ];
    }

    private function columns(string $entity, array $attributes): array
    {
        $values = [];
        foreach ($attributes as $field => $value) {
            $type = Model::ENTITIES[$entity][1][$field][0];
            if ($type === 'money') {
                $values[$field . '_amount_minor'] = $value['amount_minor'] ?? null;
                $values[$field . '_currency'] = $value['currency'] ?? null;
            } else {
                $values[$field] = $type === 'string_set' && $value !== null
                    ? json_encode($value, JSON_THROW_ON_ERROR) : $value;
            }
        }
        return $values;
    }

    public function insert(string $entity, string $id, array $attributes, array $metadata): void
    {
        if ($this->query('SELECT 1 FROM identity WHERE id = ?', [$id])->fetchColumn()) {
            throw new CrmError(409, 'duplicate_id', "Record $id already exists.");
        }
        $this->query('INSERT INTO identity VALUES (?, ?)', [$id, $entity]);
        $values = ['id' => $id] + $metadata + $this->columns($entity, $attributes);
        $columns = array_map(static fn(string $column): string => '"' . $column . '"', array_keys($values));
        $parameters = implode(', ', array_fill(0, count($columns), '?'));
        $this->query('INSERT INTO "' . $entity . '" (' . implode(', ', $columns) . ") VALUES ($parameters)", $values);
    }

    public function revise(array $record, array $attributes, bool $archive, string $now): array
    {
        $values = ['version' => $record['version'] + 1, 'updated_at' => max($now, $record['updated_at'])];
        if ($archive) $values['archived_at'] = $values['updated_at'];
        $values += $this->columns($record['entity'], $attributes);
        $columns = array_map(static fn(string $column): string => '"' . $column . '" = ?', array_keys($values));
        $this->query('UPDATE "' . $record['entity'] . '" SET ' . implode(', ', $columns) . ' WHERE id = ?', [...array_values($values), $record['id']]);
        return $this->get($record['entity'], $record['id']);
    }

    public function search(string $entity, array $input): array
    {
        $fields = Model::ENTITIES[$entity][1];
        $where = [];
        $arguments = [];
        $include = array_key_exists('include_archived', $input) ? $input['include_archived'] : false;
        if (!is_bool($include)) Input::invalid('include_archived must be a boolean.');
        if (!$include) $where[] = 'archived_at IS NULL';

        if (array_key_exists('search', $input)) {
            $search = Input::string($input['search'], 'search', 512);
            $options = ['crm_contains(id, ?)'];
            $arguments[] = $search;
            foreach ($fields as $field => [$type, , $searchable]) {
                if (!$searchable) continue;
                $options[] = $type === 'string_set'
                    ? "EXISTS (SELECT 1 FROM json_each(\"$field\") AS member WHERE crm_contains(member.value, ?))"
                    : "crm_contains(\"$field\", ?)";
                $arguments[] = $search;
            }
            $where[] = '(' . implode(' OR ', $options) . ')';
        }

        $filters = array_key_exists('filters', $input) ? Input::object($input['filters'], 'filters') : [];
        if ($entity === 'diary_entry') {
            foreach (['entry_type', 'importance'] as $field) {
                if (!array_key_exists($field, $input)) continue;
                if (array_key_exists($field, $filters) && $filters[$field] !== $input[$field]) {
                    Input::invalid("Conflicting $field filters.");
                }
                $filters[$field] = $input[$field];
            }
            if (array_key_exists('context_id', $input)) {
                $context = Input::id($input['context_id']);
                $this->entity($context);
                $where[] = "EXISTS (SELECT 1 FROM links WHERE from_id = record.id AND type = 'diary_context' AND to_id = ?)";
                $arguments[] = $context;
            }
            foreach (['occurred_from' => '>=', 'occurred_to' => '<='] as $field => $operator) {
                if (!array_key_exists($field, $input)) continue;
                $where[] = "occurred_at $operator ?";
                $arguments[] = Input::date($input[$field], $field, true);
            }
            if (isset($input['occurred_from'], $input['occurred_to']) && $input['occurred_from'] > $input['occurred_to']) {
                Input::invalid('occurred_from must precede or equal occurred_to.');
            }
        }
        foreach ($filters as $field => $value) {
            if (!isset($fields[$field]) || $fields[$field][0] === 'money') Input::invalid('Unknown or unsupported filter field.');
            $set = $fields[$field][0] === 'string_set';
            $value = Input::field($field, $fields[$field], $value, $set);
            $where[] = $set ? "EXISTS (SELECT 1 FROM json_each(\"$field\") WHERE value = ?)" : "\"$field\" IS ?";
            $arguments[] = $value;
        }
        if (array_key_exists('updated_since', $input)) {
            $where[] = 'updated_at >= ?';
            $arguments[] = Input::date($input['updated_since'], 'updated_since', true);
        }
        [$limit, $offset] = self::pagination($input);
        $table = ' FROM "' . $entity . '" AS record' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $sort = $entity === 'diary_entry' ? 'occurred_at, id' : 'id';
        $total = (int) $this->query('SELECT count(*)' . $table, $arguments)->fetchColumn();
        $rows = $this->query("SELECT *$table ORDER BY $sort LIMIT ? OFFSET ?", [...$arguments, $limit, $offset]);
        $records = array_map(fn(array $row): array => $this->record($entity, $row), $rows->fetchAll(PDO::FETCH_ASSOC));
        return compact('records', 'total', 'limit', 'offset');
    }

    public static function pagination(array $input): array
    {
        return [
            Input::number(array_key_exists('limit', $input) ? $input['limit'] : 50, 'limit', 1, 100),
            Input::number(array_key_exists('offset', $input) ? $input['offset'] : 0, 'offset', 0, PHP_INT_MAX),
        ];
    }
}
