<?php

declare(strict_types=1);

use MantisBat\CrmCore\CrmError;
use MantisBat\CrmCore\Instance;

ini_set('display_errors', '0');
umask(0077);
if (($_SERVER['PATH_INFO'] ?? '') !== '') {
    http_response_code(404);
    exit('Not found.');
}
require dirname(__DIR__) . '/src/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");

$cookiePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
session_name('mantis_crm_' . substr(hash('sha256', __DIR__), 0, 12));
session_start([
    'use_only_cookies' => 1,
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_secure' => true,
    'cookie_samesite' => 'Strict',
    'cookie_path' => $cookiePath,
]);

$instance = new Instance();
try {
    $config = $instance->config();
} catch (CrmError $error) {
    http_response_code($error->status);
    exit(crmH($error->getMessage()));
} catch (Throwable) {
    http_response_code(500);
    exit('Private CRM configuration could not be read.');
}

function crmH(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function crmRedirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function crmCsrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}

function crmVerifyCsrf(): void
{
    $csrf = $_POST['csrf'] ?? null;
    if (!is_string($csrf) || !hash_equals(crmCsrf(), $csrf)) {
        throw new CrmError(403, 'csrf_failed', 'The form expired. Reload the page and try again.');
    }
}

function crmTokenField(): void
{
    echo '<input type="hidden" name="csrf" value="' . crmH(crmCsrf()) . '">';
}

function crmAuthenticated(?array $config): bool
{
    return $config !== null && isset($_SESSION['admin']) && is_string($_SESSION['admin'])
        && hash_equals(hash('sha256', $config['password_hash']), $_SESSION['admin']);
}

function crmSignIn(array $config): void
{
    session_regenerate_id(true);
    $_SESSION = ['admin' => hash('sha256', $config['password_hash'])];
}

function crmPost(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function crmGet(string $name, string $fallback = ''): string
{
    $value = $_GET[$name] ?? $fallback;
    return is_string($value) ? $value : $fallback;
}

function crmPretty(mixed $value): string
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function crmStart(string $title): void
{
    ?>
    <!doctype html>
    <html lang="en"><head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= crmH($title) ?> | Mantis Bat</title>
      <link rel="stylesheet" href="assets/theme.css">
      <link rel="stylesheet" href="assets/crm.css">
    </head><body><main class="page-shell">
      <header class="hero"><div class="brand-row">
        <img src="assets/mantis-mini.svg" alt="">
        <div><p class="eyebrow">Mantis Bat</p><h1 class="gradient-text"><?= crmH($title) ?></h1></div>
      </div></header>
    <?php
}

function crmEnd(): void
{
    echo '</main></body></html>';
}

function crmNotice(string $message, bool $error = false): void
{
    echo '<p class="' . ($error ? 'notice-card alert-card' : 'notice-card') . '" role="'
        . ($error ? 'alert' : 'status') . '">' . crmH($message) . '</p>';
}
