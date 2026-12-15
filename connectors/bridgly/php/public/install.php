<?php
declare(strict_types=1);
require __DIR__.'/_runtime.php';
if ($config!==null) redirectTo('index.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        verifyCsrf(); $password=post('password');
        if (strlen($password)<16 || strlen($password)>72) throw new RuntimeException('Choose an admin password of 16 to 72 bytes.');
        if (!is_dir($storage) && !mkdir($storage,0700,true) && !is_dir($storage)) throw new RuntimeException('Cannot create private storage.');
        $lock=fopen($storage.'/install.lock','c'); if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Cannot lock setup.');
        try {if (is_file($configPath)) throw new RuntimeException('This instance is already installed.'); $config=['password_hash'=>password_hash($password,PASSWORD_DEFAULT),'owned'=>[],'pending'=>[],'selected'=>[]]; writePrivate($configPath,$config);} finally {flock($lock,LOCK_UN); fclose($lock);}
        session_regenerate_id(true); $_SESSION=['admin'=>hash('sha256',$config['password_hash'])]; redirectTo('index.php');
    } catch (Throwable $e) {$error=$e instanceof RuntimeException?$e->getMessage():'Installation failed. Check private storage.';}
}
startPage('Install Bridgly');
if ($error!=='') echo '<p class="error">'.h($error).'</p>';
?><p>Set up a protected installer for one Ghost. PHP 8.1+, cURL, HTTPS and writable private storage are required.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><label>Admin password (at least 16 characters)<input type="password" name="password" minlength="16" maxlength="72" autocomplete="new-password" required></label><button>Continue to setup</button></form><?php endPage();
