<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;

final class Overview
{
    public const ROUTES = [
        'crm_project_overview' => ['initiative', 'Project Overview', 'Project context by name or ID. Use links to match people and opportunities. For older events follow diary.next to crm_project_diary.'],
        'crm_project_diary' => ['initiative', 'Project Diary', 'Project history and corrections by name or ID. Newest page first, chronological within pages. Check supersession links.'],
        'crm_contact_overview' => ['contact', 'Contact Overview', 'Contact by name, ID or email, including roles, employers, relationships and diary.'],
    ];

    private const SECTIONS = [
        'people' => ['organization', 'contact', 'affiliation', 'relationship'],
        'opportunities' => ['opportunity', 'transaction'],
        'interactions' => ['interaction', 'disclosure'],
        'evidence' => ['evidence', 'note', 'tag'],
        'projects' => ['initiative'],
    ];
    private const PREVIEW = ['people' => 75, 'opportunities' => 30, 'interactions' => 5, 'evidence' => 5, 'projects' => 10];
    private const PAGE = 25;

    public function __construct(private readonly Records $records, private readonly Links $links) {}

    public function read(string $route, string $subject, bool $compact = false): array
    {
        [$entity] = self::ROUTES[$route];
        $field = $entity === 'initiative' ? 'title' : 'name';
        $prefix = Model::ENTITIES[$entity][0];
        $subject = Input::string(trim($subject), 'X-CRM-Subject', 512);
        $section = $cursor = null;
        if ($compact && preg_match('~^(?:INI|CON)-[0-9]+/~D', $subject)) {
            [$subject, $section, $cursor] = array_pad(explode('/', $subject, 3), 3, null);
            if ($cursor !== null) Input::id($cursor);
            if ($section === 'diary' && $route === 'crm_project_overview') Input::invalid('Use crm_project_diary for project history.');
            if ($route === 'crm_project_diary' && $section !== 'diary') Input::invalid('Expected a diary cursor.');
        }
        if (preg_match('/^[A-Z]{3}-[0-9]+$/Di', $subject)) {
            $root = $this->records->get($entity, Input::id(strtoupper($subject), $prefix));
        } else {
            $where = "FROM \"$entity\" WHERE crm_contains($field, ?)";
            $parameters = [$subject];
            if ($compact && $entity === 'contact' && str_contains($subject, '@')) {
                $where .= ' OR email = ? COLLATE NOCASE';
                $parameters[] = $subject;
            }
            $total = (int) $this->records->query("SELECT count(*) $where", $parameters)->fetchColumn();
            if ($total === 0) return ['status' => 'not_found', 'candidates' => [], 'total' => 0];
            $rows = $this->records->query("SELECT * $where ORDER BY id LIMIT 20", $parameters)->fetchAll(PDO::FETCH_ASSOC);
            if ($total > 1) {
                $candidates = array_map(static fn(array $row): array => [
                    'id' => $row['id'], 'name' => $row[$field], 'archived_at' => $row['archived_at'],
                ] + ($compact && $entity === 'contact' ? ['email' => $row['email']] : []), $rows);
                return ['status' => 'ambiguous', 'candidates' => $candidates, 'total' => $total];
            }
            $root = $this->records->record($entity, $rows[0]);
        }

        $project = $entity === 'initiative';
        $context = $project ? 'project' : 'contact';
        $identity = array_intersect_key($root, array_flip(['id', 'version', 'archived_at']));
        $identity['attributes'] = [$field => $root['attributes'][$field]];
        if ($route === 'crm_project_diary' || $section === 'diary') {
            return ['status' => 'found', $entity => $compact ? $identity : $root,
                'diary' => $this->diary($root['id'], $compact ? self::PAGE : 100, $context, $compact, $cursor)];
        }

        // Discover membership before selecting a page. Fetch full records only for the selected IDs.
        $members = [];
        $links = [];
        $truncated = false;
        $prefixes = [];
        foreach (Model::ENTITIES as $name => [$prefix]) $prefixes[$prefix] = $name;
        $expand = function (string $id, array $types = []) use (&$members, &$links, &$truncated, $root, $prefixes, $compact): void {
            foreach ($this->links->forRecord($id) as $link) {
                if ($types && !in_array($link['type'], $types, true)) continue;
                $other = $link['from_id'] === $id ? $link['to_id'] : $link['from_id'];
                $kind = $prefixes[substr($other, 0, 3)];
                if ($kind === 'diary_entry') continue;
                if ($other !== $root['id'] && !isset($members[$other])) {
                    if (!$compact && count($members) >= 100) {
                        $truncated = true;
                        continue;
                    }
                    $members[$other] = $kind;
                }
                $links[$link['id']] = $link;
            }
        };
        $expand($root['id']);
        $steps = [];
        if ($project) {
            $steps['opportunity'] = ['opportunity_party', 'transaction_context', 'interaction_context', 'disclosure_context'];
            if ($compact) {
                $steps['interaction'] = ['interaction_participant'];
                $steps['disclosure'] = ['disclosure_recipient'];
            }
        }
        $steps['relationship'] = ['relationship_participant'];
        if ($project) $steps['organization'] = ['affiliation_organization'];
        $steps['affiliation'] = ['affiliation_contact', 'affiliation_organization'];
        foreach ($steps as $kind => $types) {
            foreach ($members as $id => $member) {
                if ($member === $kind) $expand($id, $types);
            }
        }
        $scope = $project
            ? 'Project links, opportunity context and parties, relationship participants and affiliations at included organizations.'
            : 'Direct contact links, affiliation endpoints and relationship participants.';
        if ($compact && $project) $scope .= ' Includes interaction participants and disclosure recipients.';
        $result = ['status' => 'found', $entity => $section === null ? $root : $identity,
            'scope' => $scope . ' Includes archived records.'];
        if (!$compact) {
            return $result + ['related' => $this->related($members, false), 'links' => array_values($links),
                'related_limit' => 100, 'related_truncated' => $truncated,
                'diary' => $this->diary($root['id'], $project ? 5 : 100, $context, false)];
        }
        if ($section !== null) {
            if (isset(self::SECTIONS[$section])) {
                $ids = $this->sectionIds($members, $section);
                $page = $this->page($ids, $cursor, self::PAGE);
                $result['section'] = $section;
                $result['total'] = count($ids);
                $result['next'] = $page['more'] ? self::call($route, $root['id'] . '/' . $section . '/' . $page['last']) : null;
                $selected = $page['ids'];
            } else {
                if ($cursor !== null || !isset($members[$section])) Input::invalid('Unknown section or unrelated record.');
                $selected = [$section];
            }
        } else {
            $result[$entity] = self::populated($root);
            $result['counts'] = (object) array_count_values($members);
            $result['sections'] = [];
            $result['overview_complete'] = true;
            $selected = [];
            foreach (self::PREVIEW as $name => $limit) {
                $ids = $this->sectionIds($members, $name);
                if (!$ids) continue;
                $shown = $this->previewIds($ids, $members, $limit);
                array_push($selected, ...$shown);
                $result['sections'][$name] = ['total' => count($ids), 'shown' => count($shown),
                    'detail' => self::call($route, $root['id'] . '/' . $name)];
            }
            $result['sections'] = (object) $result['sections'];
            $result['diary'] = $this->diary($root['id'], 5, $context, true);
            $result['more_details_available'] = count($selected) < count($members) || isset($result['diary']['next']);
        }
        $visible = [];
        foreach ($selected as $id) $visible[$id] = $members[$id];
        $result['related'] = $this->related($visible, $section === null);
        $result['links'] = [];
        foreach ($links as $link) {
            $from = $link['from_id'];
            $to = $link['to_id'];
            // A visible contact can have thousands of older interactions. Return those links on activity pages.
            if (($section === null || isset(self::SECTIONS[$section])) && in_array($members[$from] ?? null, self::SECTIONS['interactions'], true)
                && !isset($visible[$from])) continue;
            if (isset($visible[$from]) || isset($visible[$to])) $result['links'][] = $link;
        }
        return $result;
    }

    private function previewIds(array $ids, array $members, int $limit): array
    {
        if (count($ids) <= $limit) return $ids;
        if (in_array($members[$ids[0]], self::SECTIONS['interactions'], true)) {
            return array_slice($ids, 0, $limit);
        }
        // Give each entity a turn so a large set of affiliations cannot crowd out contacts.
        $groups = [];
        foreach ($ids as $id) $groups[$members[$id]][] = $id;
        $shown = [];
        for ($index = 0; count($shown) < $limit; $index++) {
            foreach ($groups as $group) {
                if (isset($group[$index])) $shown[] = $group[$index];
                if (count($shown) === $limit) break;
            }
        }
        return $shown;
    }

    private static function call(string $route, string $subject): array
    {
        return ['preset' => $route, 'vars' => ['crm_subject' => $subject]];
    }

    private static function populated(array $record): array
    {
        $record['attributes'] = array_filter($record['attributes'], static fn($value): bool => $value !== null);
        return $record;
    }

    private function related(array $members, bool $preview): object
    {
        $related = [];
        foreach ($members as $id => $entity) {
            $record = $this->records->get($entity, $id);
            if ($preview) {
                $record = self::populated($record);
                unset($record['created_at'], $record['updated_at'], $record['entity']);
                if ($record['archived_at'] === null) unset($record['archived_at']);
                $description = $record['attributes']['description'];
                $record['attributes'] = array_intersect_key($record['attributes'], array_flip([
                    'name', 'title', 'kind', 'role', 'status', 'email', 'country', 'categories', 'channel', 'direction',
                    'occurred_at', 'estimated_value', 'agreed_amount', 'received_amount', 'expected_close', 'verification_status',
                ]));
                if (in_array($entity, ['opportunity', 'interaction', 'disclosure'], true)) {
                    $record['attributes']['description'] = mb_strimwidth($description, 0, 200, '…');
                    if ($record['attributes']['description'] !== $description) $record['description_is_excerpt'] = true;
                }
            }
            $related[$entity][] = $record;
        }
        return (object) $related;
    }

    private function sectionIds(array $members, string $section): array
    {
        $ids = array_keys(array_intersect($members, self::SECTIONS[$section]));
        sort($ids, SORT_STRING);
        if ($section !== 'interactions' || !$ids) return $ids;
        $dates = [];
        foreach (array_chunk($ids, 400) as $chunk) {
            $slots = implode(',', array_fill(0, count($chunk), '?'));
            $dates += $this->records->query(
                "SELECT id, coalesce(occurred_at, created_at) FROM interaction WHERE id IN ($slots)
                 UNION ALL SELECT id, coalesce(shared_at, created_at) FROM disclosure WHERE id IN ($slots)",
                [...$chunk, ...$chunk]
            )->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        usort($ids, static fn($a, $b) => [$dates[$b], $b] <=> [$dates[$a], $a]);
        return $ids;
    }

    private function page(array $ids, ?string $cursor, int $limit): array
    {
        $start = 0;
        if ($cursor !== null) {
            $index = array_search($cursor, $ids, true);
            if ($index === false) Input::invalid('Cursor is outside this section. Restart from its first page.');
            $start = $index + 1;
        }
        $page = array_slice($ids, $start, $limit);
        return ['ids' => $page, 'last' => end($page), 'more' => $start + count($page) < count($ids)];
    }

    private function diary(string $id, int $limit, string $context, bool $compact, ?string $cursor = null): array
    {
        $where = "FROM diary_entry AS entry WHERE EXISTS (
            SELECT 1 FROM links WHERE type = 'diary_context' AND from_id = entry.id AND to_id = ?
        )";
        $ids = $this->records->query("SELECT entry.id $where ORDER BY occurred_at DESC, id DESC", [$id])->fetchAll(PDO::FETCH_COLUMN);
        $page = $this->page($ids, $cursor, $limit);
        $entries = [];
        foreach (array_reverse($page['ids']) as $entryId) {
            $entry = $this->records->get('diary_entry', $entryId);
            $entries[] = ($compact ? self::populated($entry) : $entry)
                + $this->links->diaryReferences($entryId) + ['links' => $this->links->forRecord($entryId)];
        }
        $diary = ['entries' => $entries, 'total' => count($ids),
            'scope' => "Direct $context diary links. Chronological within each page."];
        if (!$compact) {
            $diary['has_more'] = $page['more'];
        } elseif ($page['more']) {
            $route = $context === 'project' ? 'crm_project_diary' : 'crm_contact_overview';
            $diary['next'] = self::call($route, $id . '/diary/' . $page['last']);
        }
        return $diary;
    }
}
