<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use RuntimeException;

final class Instance
{
    public const IMPORT_LIMIT = 4 * 1024 * 1024;
    public const BODY_LIMIT = 256 * 1024;
    public const QUERY_LIMIT = 6144;

    private readonly string $storage;

    public function __construct()
    {
        $this->storage = dirname(__DIR__) . '/storage';
    }

    public function config(): ?array
    {
        $path = $this->storage . '/config.json';
        if (!is_file($path)) {
            if (file_exists($this->storage . '/crm.sqlite')) {
                throw new CrmError(503, 'recovery_required', 'CRM recovery is required. Restore the matching private configuration before opening the instance.');
            }
            return null;
        }
        $config = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($config) || !isset($config['password_hash'], $config['read_key'], $config['write_key'])) {
            throw new RuntimeException('Invalid private CRM configuration.');
        }
        return $config;
    }

    public function crm(): Crm
    {
        $path = $this->storage . '/crm.sqlite';
        if (!is_file($path)) throw new RuntimeException('The CRM database is missing.');
        return new Crm(Database::open($path));
    }

    public static function url(string $value): string
    {
        $url = parse_url($value);
        if (!$url || !filter_var($value, FILTER_VALIDATE_URL) || ($url['scheme'] ?? null) !== 'https'
            || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($url))) {
            throw new RuntimeException('Enter an HTTPS base URL without credentials, query parameters, or a fragment.');
        }
        return rtrim($value, '/');
    }

    public function install(string $appBase, string $ghostBase, string $password): array
    {
        $appBase = self::url($appBase);
        $ghostBase = self::url($ghostBase);
        if (strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new RuntimeException('Choose an admin password of 16 to 72 bytes.');
        }
        return $this->locked(function () use ($appBase, $ghostBase, $password): array {
            if ($this->config() !== null) throw new RuntimeException('CRM is already installed. Sign in to manage it.');
            Database::open($this->storage . '/crm.sqlite');
            $config = [
                'app_base' => $appBase, 'ghost_base' => $ghostBase,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'read_key' => bin2hex(random_bytes(32)), 'write_key' => bin2hex(random_bytes(32)),
                'ghost_uuid' => null, 'verified_at' => null,
            ];
            $this->save($config);
            return $config;
        });
    }

    public function provision(string $jwt): void
    {
        $this->locked(function () use ($jwt): void {
            $config = $this->config();
            if ($config === null) throw new RuntimeException('Install CRM first.');
            // Older versions backed up the identified Ghost before POST but only pinned it after readback.
            if ($config['ghost_uuid'] === null) {
                foreach (glob($this->storage . '/ghost-settings-*.json') as $path) {
                    $snapshot = json_decode((string) file_get_contents($path), false, 512, JSON_THROW_ON_ERROR);
                    $identity = $snapshot->data->ghost_uuid ?? null;
                    if (!is_string($identity) || $identity === '' || ($config['ghost_uuid'] !== null && $config['ghost_uuid'] !== $identity)) {
                        throw new RuntimeException('The saved Ghost settings have ambiguous ownership. Review the private backups before provisioning.');
                    }
                    $config['ghost_uuid'] = $identity;
                }
            }
            $request = Ghost::client($config['ghost_base'], $jwt);
            $expected = Ghost::presets($config['app_base'], $config['read_key'], $config['write_key']);
            $config['ghost_uuid'] = Ghost::provision($request, $expected, function (object $settings) use (&$config): void {
                $name = 'ghost-settings-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.json';
                $this->writePrivate($name, $settings);
                $config['ghost_uuid'] = $settings->data->ghost_uuid;
                $this->save($config); // Commit ownership before Ghost::provision sends either credential.
            }, $config['ghost_uuid']);
            $config['verified_at'] = gmdate('Y-m-d\TH:i:s\Z');
            $this->save($config);
        });
    }

    private function save(array $config): void
    {
        $this->writePrivate('config.json', $config);
    }

    private function writePrivate(string $name, array|object $data): void
    {
        $path = tempnam($this->storage, '.crm-');
        if ($path === false) throw new RuntimeException('Could not create a private settings file.');
        try {
            if (dirname($path) !== realpath($this->storage) || !chmod($path, 0600)
                || file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false
                || !rename($path, $this->storage . '/' . $name)) {
                throw new RuntimeException('Could not save private settings.');
            }
        } finally {
            if (is_file($path)) unlink($path);
        }
    }

    private function locked(callable $operation): mixed
    {
        if (!is_dir($this->storage) || !is_writable($this->storage)) {
            throw new RuntimeException('The module needs a writable private storage directory.');
        }
        $lock = fopen($this->storage . '/instance.lock', 'c');
        if ($lock === false) throw new RuntimeException('Could not open the private instance lock.');
        try {
            if (!flock($lock, LOCK_EX)) throw new RuntimeException('Could not lock the CRM instance.');
            return $operation();
        } finally {
            fclose($lock);
        }
    }
}
