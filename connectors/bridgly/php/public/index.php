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
    $choices = $_POST['platforms'] ?? null;
    if (!is_array($choices) || array_diff_key(Bridgly::PLATFORMS, $choices) || array_diff_key($choices, Bridgly::PLATFORMS)
        || array_filter($choices, static fn($value) => !in_array($value, ['yes', 'no'], true))) {
        throw new RuntimeException('Please reload the page and choose Yes or No for every platform.');
    }
    $selected = array_keys($choices, 'yes', true);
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
startPage('Bridgly Connector', loggedIn($config));
if ($error !== '') echo '<p class="error" role="alert">'.h($error).'</p>';
if ($notice !== '') echo '<p class="notice" role="status">'.h($notice).'</p>';
if (!loggedIn($config)): ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?=h(csrf())?>">
    <label>Admin password<input type="password" name="password" autocomplete="current-password" required></label>
    <button name="action" value="login">Sign in</button>
</form>
<?php else:
$pending = !empty($config['verification_pending']) || !empty($config['pending']);
$selection = $pending ? array_keys($config['pending']) : ($config['selected'] ?? []);
$captions = [
    'X'=>'Latest or top posts',
    'LinkedIn'=>'Professional posts',
    'Reddit'=>'Community discussions',
    'Instagram'=>'Posts and hashtags',
    'TikTok'=>'Short videos',
    'YouTube'=>'Video search',
    'Facebook'=>'Public posts',
];
?>
<p class="intro">Choose where your Ghost can search public posts and videos.</p>
<?php if ($pending): ?>
<p class="error">Ghost hasn’t confirmed the last update. Review the selection and retry to verify it.</p>
<?php endif ?>
<form method="post" class="workspace">
    <input type="hidden" name="csrf" value="<?=h(csrf())?>">
    <input type="hidden" name="action" value="deploy">
    <h2 id="platforms" class="workspace-heading">Search platforms</h2>
    <section aria-labelledby="platforms">
        <div class="grid">
        <?php foreach (Bridgly::PLATFORMS as $name => $spec):
            $on = isset($selected) ? in_array($name, $selected, true) : in_array('bridgly_search_'.$name, $selection, true);
        ?>
            <article class="glass platform <?=h($name)?>">
                <div class="identity">
                    <span class="icon" aria-hidden="true"><?php include __DIR__.'/_icon.php'; ?></span>
                    <div><h3><?=h($name)?></h3><p><?=h($captions[$name])?></p></div>
                </div>
                <label>Enable search
                    <select name="platforms[<?=h($name)?>]" aria-label="Enable <?=h($name)?> search">
                        <option value="no" <?=$on ? '' : 'selected'?>>No</option>
                        <option value="yes" <?=$on ? 'selected' : ''?>>Yes</option>
                    </select>
                </label>
            </article>
        <?php endforeach ?>
        <aside class="credits">
            <h3>Search credits</h3>
            <p>Bridgly reuses results up to an hour old. Fresh searches use credits.</p>
        </aside>
        </div>
        <?php if (!empty($config['owned']) || !empty($config['pending'])): ?>
        <p>Choosing No removes that preset when you deploy.</p>
        <details><summary>Remove all managed presets</summary>
            <p>Set every platform to No. Only the Ghost JWT is needed for removal.</p>
            <label>Confirm removal <select name="remove_all"><option value="no">No</option><option value="yes">Yes</option></select></label>
        </details>
        <?php endif ?>
    </section>
    <section class="glass connection">
        <h2>Ghost connection</h2>
        <p>Turn on <b>Autonomous Mode</b> for your Ghost. Setup enables <b>Action Mode</b>.</p>
        <label>Ghost API v2 base URL
            <input type="url" name="ghost_base" value="<?=h(post('ghost_base') ?: ($config['ghost_base'] ?? 'https://dev.telmi-ai.com/api/ghost/v2'))?>" required>
        </label>
        <label>Ghost JWT
            <input type="password" name="ghost_jwt" placeholder="JWT with settings access" autocomplete="off" required>
        </label>
        <label>Bridgly API key
            <input type="password" name="bridgly_key" placeholder="bgly_…" autocomplete="off">
        </label>
        <button>Deploy and verify presets <span aria-hidden="true">→</span></button>
        <p class="help">Setup discards the JWT after use. The Bridgly key stays in Ghost presets and may appear in private settings backups.</p>
    </section>
</form>
<?php endif; endPage();
