<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use MantisBat\CrmCore\Database;
use MantisBat\CrmCore\Model;

$db = Database::open(':memory:');
$contract = json_decode((string) file_get_contents(dirname(__DIR__) . '/src/crm.default.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($contract['entities'] as $name => $entity) {
    $columns = $db->query('PRAGMA table_info("' . $name . '")')->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ($entity['fields'] as $field => $definition) {
        $rule = [$definition['type'], $definition['required'], $definition['searchable']];
        if (isset($definition['values'])) $rule[] = array_column($definition['values'], 'value');
        if ((Model::ENTITIES[$name][1][$field] ?? null) !== $rule) {
            throw new RuntimeException("Field definition drift for $name.$field");
        }
        $expected = $definition['type'] === 'money' ? [$field . '_amount_minor', $field . '_currency'] : [$field];
        foreach ($expected as $column) {
            if (!in_array($column, $columns, true)) throw new RuntimeException("Missing $name.$column");
        }
    }
}
foreach ($contract['relations'] as $name => $definition) {
    $expected = [$definition['from'][0], $definition['to'], $definition['targets_per_source']['min'], $definition['targets_per_source']['max']];
    if ((Model::RELATIONS[$name] ?? null) !== $expected) throw new RuntimeException("Relation definition drift for $name");
}
if ((int) $db->query('PRAGMA foreign_keys')->fetchColumn() !== 1) throw new RuntimeException('Foreign keys are disabled.');
try {
    $db->exec("INSERT INTO links VALUES ('LNK-000001','test','ORG-000001','CON-000001','2026-01-01T00:00:00Z')");
    throw new RuntimeException('Link foreign keys were not enforced.');
} catch (PDOException $expected) {
    // Both endpoints must exist.
}
echo "Fixed schema checks passed.\n";
