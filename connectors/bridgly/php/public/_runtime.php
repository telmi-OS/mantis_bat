<?php
declare(strict_types=1);
use MantisBat\Bridgly\Bridgly;
ini_set('display_errors','0'); umask(0077);
if (($_SERVER['PATH_INFO']??'')!=='') { http_response_code(404); exit('Not found'); }
require dirname(__DIR__).'/src/Bridgly.php';
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
session_name('mantis_bridgly_'.substr(hash('sha256',__DIR__),0,12));
session_start(['use_only_cookies'=>1,'use_strict_mode'=>1,'cookie_httponly'=>true,'cookie_secure'=>true,'cookie_samesite'=>'Strict','cookie_path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/']);
$storage=dirname(__DIR__).'/storage'; $configPath=$storage.'/config.json';
function h(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function post(string $s): string {return is_string($_POST[$s]??null)?$_POST[$s]:'';}
function csrf(): string {return $_SESSION['csrf']??=bin2hex(random_bytes(24));}
function verifyCsrf(): void {if (!hash_equals(csrf(),post('csrf'))) throw new RuntimeException('Form expired. Reload and retry.');}
function writePrivate(string $path, mixed $data): void {
    $tmp=tempnam(dirname($path),'.write-'); if ($tmp===false) throw new RuntimeException('Cannot write private storage.');
    try {if (file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),LOCK_EX)===false || !chmod($tmp,0600) || !rename($tmp,$path)) throw new RuntimeException('Cannot save private storage.');} finally {if (is_file($tmp)) unlink($tmp);}
}
function readConfig(string $path): ?array {
    if (!is_file($path)) return null;
    $value=json_decode((string)file_get_contents($path),true);
    if (!is_array($value) || !is_string($value['password_hash']??null)) throw new RuntimeException('Private configuration cannot be read.');
    return $value;
}
try {$config=readConfig($configPath);} catch (Throwable) {http_response_code(500); exit('Private configuration cannot be read.');}
function loggedIn(?array $config): bool {return $config!==null && isset($_SESSION['admin']) && hash_equals(hash('sha256',$config['password_hash']),$_SESSION['admin']);}
function redirectTo(string $url): never {header('Location: '.$url,true,303); exit;}
function startPage(string $title, bool $setup = false): void {
    $version = substr(hash_file('sha256', __DIR__.'/assets/theme.css'), 0, 12);
    ?>
    <!doctype html>
    <html lang="en"><head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?=h($title)?></title>
    <link rel="stylesheet" href="assets/theme.css?v=<?=$version?>">
    </head><body><main class="<?=$setup ? 'setup' : 'auth'?>">
    <header>
        <div class="brand"><img src="assets/mantis-mini.svg" width="38" height="38" alt="">Mantis Bat</div>
        <?php if ($setup): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?=h(csrf())?>">
            <button class="quiet" name="action" value="logout">Sign out</button>
        </form>
        <?php endif ?>
    </header>
    <h1><?=h($title)?></h1>
    <?php
}
function endPage(): void {echo '</main></body></html>';}
