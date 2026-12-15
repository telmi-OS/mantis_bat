<?php
declare(strict_types=1);
use MantisBat\Bridgly\Bridgly;
require __DIR__.'/_runtime.php';
if ($config===null) redirectTo('install.php');
$error=''; $notice=$_SESSION['notice']??''; unset($_SESSION['notice']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
 try {
    verifyCsrf(); $action=post('action');
    if ($action==='login') {if (!password_verify(post('password'),$config['password_hash'])) throw new RuntimeException('Incorrect password.'); session_regenerate_id(true); $_SESSION=['admin'=>hash('sha256',$config['password_hash'])]; redirectTo('index.php');}
    if (!loggedIn($config)) throw new RuntimeException('Sign in first.');
    if ($action==='logout') {$_SESSION=[]; session_destroy(); redirectTo('index.php');}
    if ($action!=='deploy') throw new RuntimeException('Unknown action.');
    $selected=$_POST['platforms']??[]; if (!is_array($selected) || array_filter($selected,fn($x)=>!is_string($x))) throw new RuntimeException('Invalid platform selection.');
    if (!$selected && post('remove_all') !== 'yes') throw new RuntimeException('Choose a platform or confirm removal of all managed presets.');
    if ($selected && post('remove_all') === 'yes') throw new RuntimeException('Clear the platform selection to remove all managed presets.');
    $expected = $selected ? Bridgly::presets(array_unique($selected), trim(post('bridgly_key'))) : [];
    $base=trim(post('ghost_base')); $request=Bridgly::client($base,trim(post('ghost_jwt')));
    $lock=fopen($storage.'/provision.lock','c'); if (!$lock || !flock($lock,LOCK_EX | LOCK_NB)) throw new RuntimeException('Setup is busy or unavailable. Retry shortly.');
    try {
        $config=readConfig($configPath); if (!loggedIn($config)) throw new RuntimeException('Session expired.');
        $config['ghost_base'] = $base;
        $save = static function(array $v) use ($configPath, &$config): void {
            writePrivate($configPath, $v);
            $config = $v;
        };
        $backup=static function(object $v) use($storage): void {writePrivate($storage.'/ghost-settings-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(5)).'.json',$v);};
        $config=Bridgly::provision($request,$expected,$config,$save,$backup);
    } finally {flock($lock,LOCK_UN); fclose($lock);}
    $_SESSION['notice'] = $expected ? 'Ghost presets verified.' : 'Removal of managed presets verified.';
    redirectTo('index.php');
 } catch (Throwable $e) {$error=$e instanceof RuntimeException?$e->getMessage():'Setup could not be completed. Check PHP and private storage, then retry.';}
}
startPage('Bridgly Connector');
if ($error!=='') echo '<p class="error">'.h($error).'</p>'; if ($notice!=='') echo '<p class="notice">'.h($notice).'</p>';
if (!loggedIn($config)): ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="login"><label>Admin password<input type="password" name="password" autocomplete="current-password" required></label><button>Sign in</button></form>
<?php else: ?>
<p>Choose public content searches for this Ghost. Calls use Bridgly credits when a suitable cached result is unavailable. Results up to one hour old are accepted.</p>
<p>The JWT is used only for this setup request. The Bridgly key is installed in the selected Ghost presets; private Ghost settings backups also contain credentials. Enter both again when deploying. Removal only needs the Ghost JWT.</p>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="deploy"><fieldset><legend>Choose your platforms</legend><p class="section-intro">Select the public searches your Ghost can use.</p><div class="platform-grid">
<?php
$pending = !empty($config['verification_pending']) || !empty($config['pending']);
$selection = $pending ? array_keys($config['pending']) : ($config['selected'] ?? []);
if ($pending): ?>
<p>Ghost has not confirmed the last update. Review the requested selection below and retry to verify it.</p>
<?php endif ?>
<?php foreach(Bridgly::PLATFORMS as $name=>$spec): $checked=in_array('bridgly_search_'.$name,$selection,true); ?><label class="platform"><input type="checkbox" name="platforms[]" value="<?=h($name)?>" <?=$checked?'checked':''?>><span class="platform-card"><span class="platform-top"><span class="platform-icon" aria-hidden="true"><?=h(strtoupper(substr($name,0,1)))?></span><span class="platform-tick" aria-hidden="true">✓</span></span><strong><?=h($name)?></strong><small><?=h($spec[3])?></small></span></label><?php endforeach ?>
</div><?php if (!empty($config['owned']) || !empty($config['pending'])): ?>
<label class="check"><input type="checkbox" name="remove_all" value="yes"> Remove all managed Bridgly presets (clear all platforms first)</label>
<?php endif ?>
</fieldset>
<label>Ghost API v2 base URL<input type="url" name="ghost_base" value="<?=h(post('ghost_base')?:($config['ghost_base']??'https://dev.telmi-ai.com/api/ghost/v2'))?>" required></label><label>Ghost JWT with settings access<input type="password" name="ghost_jwt" autocomplete="off" required></label><label>Bridgly API key<input type="password" name="bridgly_key" autocomplete="off"></label><p>Enable Autonomous Mode for the Ghost. Setup enables Action Mode. Deselecting a platform removes its installer-managed preset. Existing or externally changed presets with the same name must be renamed or removed before continuing.</p><button>Deploy and verify presets</button></form><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button>Sign out</button></form>
<?php endif; endPage();
