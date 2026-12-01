<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;

final class Overview
{
    public const ROUTES = [
        'crm_project_overview' => ['initiative', 'Project Overview', 'Return the project, organizations, contacts, affiliations and roles, opportunities, related business records, and recent diary entries.'],
        'crm_project_diary' => ['initiative', 'Project Diary', 'Return the latest project diary entries in chronological order, including correction links.'],
        'crm_contact_overview' => ['contact', 'Contact Overview', 'Return the contact, affiliations and roles, organizations, directly connected business records, and contact diary entries.'],
    ];

    public function __construct(private readonly Records $records, private readonly Links $links) {}

    public function read(string $route, string $subject): array
    {
        [$entity] = self::ROUTES[$route];
        $field = $entity === 'initiative' ? 'title' : 'name';
        $prefix = Model::ENTITIES[$entity][0];
        $subject = Input::string(trim($subject), 'X-CRM-Subject', 512);
        if (preg_match('/^[A-Z]{3}-[0-9]+$/Di', $subject)) {
            $root = $this->records->get($entity, Input::id(strtoupper($subject), $prefix));
        } else {
            $where = "FROM \"$entity\" WHERE crm_contains($field, ?)";
            $total = (int) $this->records->query("SELECT count(*) $where", [$subject])->fetchColumn();
            if ($total === 0) return ['status' => 'not_found', 'candidates' => [], 'total' => 0];
            $rows = $this->records->query("SELECT * $where ORDER BY id LIMIT 20", [$subject])->fetchAll(PDO::FETCH_ASSOC);
            if ($total > 1) {
                $candidates = array_map(static fn(array $row): array => [
                    'id' => $row['id'], 'name' => $row[$field], 'archived_at' => $row['archived_at'],
                ], $rows);
                return ['status' => 'ambiguous', 'candidates' => $candidates, 'total' => $total];
            }
            $root = $this->records->record($entity, $rows[0]);
        }

        if ($route === 'crm_project_diary') {
            return ['status' => 'found', 'initiative' => $root, 'diary' => $this->diary($root['id'], 100, 'project')];
        }

        $records = [];
        $links = [];
        $truncated = false;
        $expand = function (string $id, array $types = []) use (&$records, &$links, &$truncated, $root): void {
            foreach ($this->links->forRecord($id) as $link) {
                if ($types && !in_array($link['type'], $types, true)) continue;
                $other = $link['from_id'] === $id ? $link['to_id'] : $link['from_id'];
                $entity = $this->records->entity($other);
                if ($entity === 'diary_entry') continue;
                if ($other !== $root['id'] && !isset($records[$other])) {
                    if (count($records) >= 100) {
                        $truncated = true;
                        continue;
                    }
                    $records[$other] = $this->records->get($entity, $other);
                }
                $links[$link['id']] = $link;
            }
        };
        $expand($root['id']);
        if ($entity === 'initiative') {
            foreach ($records as $record) {
                if ($record['entity'] === 'opportunity') $expand($record['id'], ['opportunity_party', 'transaction_context', 'interaction_context', 'disclosure_context']);
            }
            foreach ($records as $record) {
                if ($record['entity'] === 'relationship') $expand($record['id'], ['relationship_participant']);
            }
            foreach ($records as $record) {
                if ($record['entity'] === 'organization') $expand($record['id'], ['affiliation_organization']);
            }
        }
        foreach ($records as $record) {
            if ($record['entity'] === 'affiliation') $expand($record['id'], ['affiliation_contact', 'affiliation_organization']);
            if ($entity === 'contact' && $record['entity'] === 'relationship') $expand($record['id'], ['relationship_participant']);
        }
        $related = [];
        foreach ($records as $record) $related[$record['entity']][] = $record;
        $scope = $entity === 'initiative'
            ? 'Direct project links, opportunity context and parties, participants in included relationships, and affiliations at included organizations.'
            : 'Direct contact links, affiliation endpoints, and participants in directly linked relationships.';
        $result = ['status' => 'found', $entity => $root, 'related' => (object) $related,
            'links' => array_values($links), 'scope' => $scope . ' Includes archived records.',
            'related_limit' => 100, 'related_truncated' => $truncated];
        $result['diary'] = $entity === 'initiative'
            ? $this->diary($root['id'], 5, 'project')
            : $this->diary($root['id'], 100, 'contact');
        return $result;
    }

    private function diary(string $id, int $limit, string $context): array
    {
        $where = "FROM diary_entry AS entry WHERE EXISTS (
            SELECT 1 FROM links WHERE type = 'diary_context' AND from_id = entry.id AND to_id = ?
        )";
        $total = (int) $this->records->query("SELECT count(*) $where", [$id])->fetchColumn();
        $rows = $this->records->query("SELECT entry.* $where ORDER BY occurred_at DESC, id DESC LIMIT ?", [$id, $limit])
            ->fetchAll(PDO::FETCH_ASSOC);
        $entries = [];
        foreach (array_reverse($rows) as $row) {
            $entries[] = $this->records->record('diary_entry', $row)
                + $this->links->diaryReferences($row['id']) + ['links' => $this->links->forRecord($row['id'])];
        }
        return ['entries' => $entries, 'total' => $total, 'has_more' => $total > $limit,
            'scope' => "Entries explicitly linked to this $context by diary_context. Latest entries returned in chronological order."];
    }
}
