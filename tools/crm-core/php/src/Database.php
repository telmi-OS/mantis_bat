<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use PDO;
use RuntimeException;
use Throwable;

final class Database
{
    private const MIGRATIONS = [1 => '001_fixed_schema.sql', 2 => '002_retired_links.sql'];

    public static function open(string $path): PDO
    {
        $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
        $db->sqliteCreateFunction('crm_contains', static function (?string $value, string $search): int {
            return $value !== null && mb_stripos($value, $search, 0, 'UTF-8') !== false ? 1 : 0;
        }, 2, PDO::SQLITE_DETERMINISTIC);

        $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
        if ($version > count(self::MIGRATIONS)) throw new RuntimeException('The CRM database is newer than this module.');
        if ($version < count(self::MIGRATIONS)) {
            self::transaction($db, static function () use ($db): void {
                $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
                foreach (self::MIGRATIONS as $number => $file) {
                    if ($version >= $number) continue;
                    $sql = file_get_contents(__DIR__ . '/migrations/' . $file);
                    if ($sql === false) throw new RuntimeException('A CRM schema migration is missing.');
                    $db->exec($sql);
                    $db->exec('PRAGMA user_version = ' . $number);
                }
            });
        }
        return $db;
    }

    public static function transaction(PDO $db, callable $work, bool $write = true): mixed
    {
        $db->exec($write ? 'BEGIN IMMEDIATE' : 'BEGIN');
        try {
            $result = $work();
            $db->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }
}
