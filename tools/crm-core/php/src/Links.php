<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;

final class Links
{
    private const PROTECTED = ['diary_context', 'diary_supersedes'];
    private const FIELDS = 'id, type, from_id, to_id';

    public function __construct(private readonly Records $records) {}

    public function listing(string $id, array $input): array
    {
        [$where, $parameters] = $this->conditions($id, $input);
        [$limit, $offset] = Records::pagination($input);
        $total = (int) $this->records->query("SELECT count(*) FROM links WHERE $where", $parameters)->fetchColumn();
        $links = $this->records->query(
            'SELECT ' . self::FIELDS . " FROM links WHERE $where ORDER BY id LIMIT ? OFFSET ?",
            [...$parameters, $limit, $offset],
        )->fetchAll(PDO::FETCH_ASSOC);
        return compact('links', 'total', 'limit', 'offset');
    }

    private function conditions(string $id, array $input): array
    {
        $direction = array_key_exists('direction', $input) ? $input['direction'] : 'both';
        [$where, $parameters] = match ($direction) {
            'out' => ['from_id = ?', [$id]],
            'in' => ['to_id = ?', [$id]],
            'both' => ['(from_id = ? OR to_id = ?)', [$id, $id]],
            default => Input::invalid('direction must be in, out or both.'),
        };
        if (array_key_exists('type', $input)) {
            $where .= ' AND type = ?';
            $parameters[] = self::type($input['type']);
        }
        return [$where, $parameters];
    }

    public function forRecord(string $id): array
    {
        return $this->records->query(
            'SELECT ' . self::FIELDS . ' FROM links WHERE from_id = ? OR to_id = ? ORDER BY id', [$id, $id],
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function all(): array
    {
        return $this->records->query('SELECT ' . self::FIELDS . ' FROM links ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function type(mixed $type): string
    {
        if (!is_string($type) || !isset(Model::RELATIONS[$type])) Input::invalid('Unknown link type.');
        return $type;
    }

    public function add(
        string $type,
        string $from,
        string $to,
        string $now,
        ?string $reservedId = null,
        ?string $newRecord = null,
        array $imported = [],
    ): array {
        [$source, $targets] = Model::RELATIONS[$type];
        $fromEntity = $this->records->entity($from);
        $toEntity = $this->records->entity($to);
        if ($from === $to || $fromEntity !== $source || !in_array($toEntity, $targets, true)) {
            Input::invalid("Invalid endpoints for $type.");
        }
        if (in_array($type, self::PROTECTED, true) && $from !== $newRecord && !isset($imported[$from])) {
            Input::invalid('Diary context and supersession links can only be set when creating the diary entry.');
        }

        // Importing both endpoints restores a historical link from a snapshot.
        if (!isset($imported[$from], $imported[$to])
            && ($this->records->get($fromEntity, $from)['archived_at'] !== null
                || $this->records->get($toEntity, $to)['archived_at'] !== null)) {
            Input::invalid('New links require two active records.');
        }
        if ($this->records->query('SELECT 1 FROM links WHERE type = ? AND from_id = ? AND to_id = ?', [$type, $from, $to])->fetchColumn()) {
            throw new CrmError(409, 'duplicate_link', 'This typed link already exists.');
        }

        $id = $this->records->allocate('LNK', $reservedId);
        if ($this->records->query('SELECT id FROM links WHERE id = ? UNION ALL SELECT id FROM retired_links WHERE id = ?', [$id, $id])->fetchColumn()) {
            throw new CrmError(409, 'duplicate_id', "Link ID $id is already reserved.");
        }
        $this->records->query('INSERT INTO links VALUES (?, ?, ?, ?, ?)', [$id, $type, $from, $to, $now]);
        return ['id' => $id, 'type' => $type, 'from_id' => $from, 'to_id' => $to];
    }

    public function remove(string $id): array
    {
        $link = $this->records->query('SELECT ' . self::FIELDS . ' FROM links WHERE id = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$link) throw new CrmError(404, 'not_found', "Link $id was not found.");
        if (in_array($link['type'], self::PROTECTED, true)) {
            Input::invalid('Diary context and supersession links are permanent in normal CRM operations.');
        }
        $this->records->query('DELETE FROM links WHERE id = ?', [$id]);
        $this->records->query('INSERT INTO retired_links VALUES (?)', [$id]);
        $this->validateSource($link['from_id'], Model::RELATIONS[$link['type']][0]);
        return $link;
    }

    public function validateSource(string $id, string $entity): void
    {
        $counts = $this->records->query('SELECT type, count(*) FROM links WHERE from_id = ? GROUP BY type', [$id])
            ->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (Model::RELATIONS as $type => [$source, , $min, $max]) {
            if ($source !== $entity) continue;
            $count = (int) ($counts[$type] ?? 0);
            if ($count < $min || ($max !== null && $count > $max)) {
                Input::invalid("$id requires $min to " . ($max ?? 'unlimited') . " $type links.");
            }
        }
        if ($entity === 'diary_entry') $this->validateDiary($id);
    }

    private function validateDiary(string $id): void
    {
        $entry = $this->records->get('diary_entry', $id);
        $context = $this->diaryReferences($id);
        $previous = $context['supersedes_id'];
        if ($entry['attributes']['entry_type'] !== 'correction') {
            if ($previous !== null) Input::invalid('Only correction entries can supersede an entry.');
            return;
        }
        if ($previous === null) Input::invalid('A correction requires a diary_supersedes link.');
        $original = $this->diaryReferences($previous);
        if (array_diff($original['context_ids'], $context['context_ids'])) {
            Input::invalid('A correction must retain every context of the entry it supersedes.');
        }
        $cycle = $this->records->query(
            "WITH RECURSIVE ancestors(id) AS (
                SELECT ?
                UNION SELECT links.to_id FROM links JOIN ancestors ON links.from_id = ancestors.id
                WHERE links.type = 'diary_supersedes'
            ) SELECT 1 FROM ancestors WHERE id = ?",
            [$previous, $id],
        )->fetchColumn();
        if ($cycle) Input::invalid('Diary supersession cannot form a cycle.');
    }

    public function diaryReferences(string $id): array
    {
        $contexts = $this->records->query(
            "SELECT to_id FROM links WHERE from_id = ? AND type = 'diary_context' ORDER BY to_id", [$id],
        )->fetchAll(PDO::FETCH_COLUMN);
        $previous = $this->records->query(
            "SELECT to_id FROM links WHERE from_id = ? AND type = 'diary_supersedes'", [$id],
        )->fetchColumn();
        $following = $this->records->query(
            "SELECT from_id FROM links WHERE to_id = ? AND type = 'diary_supersedes' ORDER BY from_id", [$id],
        )->fetchAll(PDO::FETCH_COLUMN);
        return ['context_ids' => $contexts, 'supersedes_id' => $previous === false ? null : $previous, 'superseded_by_ids' => $following];
    }
}
