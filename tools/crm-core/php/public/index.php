<?php

declare(strict_types=1);

use MantisBat\CrmCore\Crm;
use MantisBat\CrmCore\CrmError;
use MantisBat\CrmCore\Ghost;
use MantisBat\CrmCore\Input;
use MantisBat\CrmCore\Instance;
use MantisBat\CrmCore\Model;

require __DIR__ . '/_runtime.php';
if ($config === null) crmRedirect('install.php');

if (!crmAuthenticated($config)) {
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            crmVerifyCsrf();
            $password = crmPost('password');
            if (strlen($password) > 72 || !password_verify($password, $config['password_hash'])) {
                throw new CrmError(401, 'invalid_login', 'The admin password was not accepted.');
            }
            crmSignIn($config);
            crmRedirect('index.php');
        } catch (CrmError $failure) {
            http_response_code($failure->status);
            $error = $failure->getMessage();
        }
    }
    crmStart('Open CRM Core');
    if ($error) crmNotice($error, true);
    ?>
    <section class="card requirements narrow">
        <form method="post" action="index.php">
            <?php crmTokenField(); ?>
            <label>Admin password <input name="password" type="password" maxlength="72" autocomplete="current-password" required></label>
            <button type="submit">Sign in</button>
        </form>
    </section>
    <?php
    crmEnd();
    exit;
}

$views = ['records' => 'Records', 'data' => 'Import and export', 'setup' => 'Setup'];
$view = crmGet('view', 'records');
if (!isset($views[$view])) $view = 'records';
$error = $_SESSION['warning'] ?? null;
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['warning'], $_SESSION['notice']);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        crmVerifyCsrf();
        switch (crmPost('action')) {
            case 'logout':
                $_SESSION = [];
                session_destroy();
                crmRedirect('index.php');
            case 'provision':
                try {
                    $instance->provision(trim(crmPost('ghost_jwt')));
                } catch (RuntimeException $failure) {
                    if (get_class($failure) !== RuntimeException::class) throw $failure;
                    throw new CrmError(422, 'provision_failed', $failure->getMessage());
                }
                $_SESSION['notice'] = 'All four Ghost presets were verified.';
                crmRedirect('index.php?view=setup');
            case 'import':
                $upload = $_FILES['data'] ?? null;
                if (!is_array($upload) || $upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
                    Input::invalid('Select a JSON file within the server upload limit.');
                }
                $json = file_get_contents($upload['tmp_name'], false, null, 0, Instance::IMPORT_LIMIT + 1);
                if ($json === false || strlen($json) > Instance::IMPORT_LIMIT) Input::invalid('The JSON upload must be no larger than 4 MiB.');
                $result = $instance->crm()->import(Input::json($json));
                $_SESSION['notice'] = "Imported {$result['records']} records and {$result['links']} links.";
                crmRedirect('index.php?view=data');
            case 'update':
            case 'archive':
            case 'correction':
                crmEdit($instance);
                break;
            default:
                Input::invalid('Unknown administrative action.');
        }
    }
    if (crmGet('download') === 'data') {
        $export = crmPretty($instance->crm()->export());
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="crm-data-' . gmdate('Ymd-His') . '.json"');
        echo $export . "\n";
        exit;
    }
} catch (CrmError $failure) {
    http_response_code($failure->status);
    $error = $failure->getMessage();
} catch (Throwable) {
    http_response_code(500);
    $error = 'CRM could not complete the request. Check the private storage and PHP runtime.';
}

crmStart('CRM Core');
?>
<nav class="folder-tabs" aria-label="CRM views">
    <?php foreach ($views as $name => $label): ?>
        <a href="?view=<?= crmH($name) ?>"<?= $view === $name ? ' class="active" aria-current="page"' : '' ?>><?= crmH($label) ?></a>
    <?php endforeach; ?>
    <form method="post" action="index.php" class="logout-form">
        <?php crmTokenField(); ?>
        <button class="secondary" name="action" value="logout">Sign out</button>
    </form>
</nav>
<?php
if ($notice) crmNotice($notice);
if ($error) crmNotice($error, true);

try {
    switch ($view) {
        case 'data':
            crmDataView();
            break;
        case 'setup':
            crmSetupView($instance, $config);
            break;
        case 'records':
            crmRecordsView($instance->crm());
            break;
    }
} catch (CrmError $failure) {
    crmNotice($failure->getMessage(), true);
} catch (Throwable) {
    crmNotice('This view could not be loaded. Check the private storage and PHP runtime.', true);
}
crmEnd();

function crmEdit(Instance $instance): never
{
    $crm = $instance->crm();
    $id = crmPost('id');
    $record = $crm->recordById($id)['record'];
    $entity = $record['entity'];
    $action = crmPost('action');
    if ($action === 'correction') {
        if ($entity !== 'diary_entry') Input::invalid('Select a diary entry to correct.');
        $attributes = Input::json(crmPost('attributes'));
        $attributes->entry_type = 'correction';
        $links = [(object) ['type' => 'diary_supersedes', 'direction' => 'out', 'target_id' => $id]];
        foreach ($record['context_ids'] as $context) {
            $links[] = (object) ['type' => 'diary_context', 'direction' => 'out', 'target_id' => $context];
        }
        $request = ['operation' => 'create', 'entity' => $entity, 'attributes' => $attributes, 'links' => $links];
    } else {
        $version = filter_var(crmPost('version'), FILTER_VALIDATE_INT);
        $request = ['operation' => $action, 'entity' => $entity, 'id' => $id, 'version' => $version];
        if ($action === 'update') $request['attributes'] = Input::json(crmPost('attributes'));
    }
    $result = $crm->write(Crm::group($entity), (object) $request, 'admin');
    $_SESSION['notice'] = 'Saved ' . $result['record']['id'] . '.';
    crmRedirect('index.php?' . http_build_query(['entity' => $entity, 'id' => $result['record']['id']]));
}

function crmDataView(): void
{
    ?>
    <section class="card narrow">
        <h2>Import JSON data</h2>
        <p class="copy">Upload a <code>crm-data-v1</code> file up to 4 MiB, subject to your host’s limits. A conflicting ID or invalid record rejects the entire file.</p>
        <form method="post" enctype="multipart/form-data">
            <?php crmTokenField(); ?>
            <label>CRM data file <input type="file" name="data" accept=".json,application/json" required></label>
            <button name="action" value="import">Import records and links</button>
        </form>
    </section>
    <section class="card requirements narrow">
        <h2>Export JSON data</h2>
        <p class="copy">Download all records, including archives, and their links. Keep the export private.</p>
        <a class="button secondary" href="?view=data&amp;download=data" download>Download CRM data</a>
    </section>
    <?php
}

function crmSetupView(Instance $instance, array $config): void
{
    $storage = dirname(__DIR__) . '/storage';
    $databaseReady = is_file($storage . '/crm.sqlite');
    if ($databaseReady) $instance->crm();
    ?>
    <div class="workspace">
      <section class="card">
        <h2>Installation health</h2>
        <dl class="message-fields">
          <dt>PHP</dt><dd><?= crmH(PHP_VERSION) ?></dd>
          <dt>Extensions</dt><dd><?= crmH(implode(', ', array_filter(['pdo_sqlite', 'curl', 'mbstring'], 'extension_loaded'))) ?></dd>
          <dt>Storage</dt><dd><?= is_writable($storage) ? 'Writable' : 'Check permissions' ?></dd>
          <dt>Database</dt><dd><?= $databaseReady ? 'Opened successfully' : 'Database file missing' ?></dd>
          <dt>Ghost API</dt><dd><?= crmH($config['ghost_base']) ?></dd>
          <dt>Last verification</dt><dd><?= crmH($config['verified_at'] ?? 'Pending') ?></dd>
        </dl>
        <form method="post">
            <?php crmTokenField(); ?>
            <label>Ghost JWT with settings access <input name="ghost_jwt" type="password" maxlength="8192" autocomplete="off" required></label>
            <button name="action" value="provision">Verify or retry provisioning</button>
        </form>
      </section>
      <section class="card">
        <h2>Ghost preset preview</h2>
        <?php foreach (Ghost::definitions($config['app_base']) as $preset): ?>
            <details class="record-disclosure">
                <summary><?= crmH($preset['name']) ?></summary>
                <p><code><?= crmH($preset['method'] . ' ' . $preset['url']) ?></code></p>
                <pre><?= crmH($preset['description']) ?></pre>
                <pre><?= crmH(crmPretty($preset['example'])) ?></pre>
            </details>
        <?php endforeach; ?>
      </section>
    </div>
    <?php
}

function crmRecordsView(Crm $crm): void
{
    $detail = crmGet('id') !== '' ? $crm->recordById(crmGet('id')) : null;
    $entity = $detail['record']['entity'] ?? crmGet('entity', 'organization');
    $group = Crm::group($entity);
    $offset = filter_var(crmGet('offset', '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
    $search = trim(crmGet('search'));
    $context = crmGet('context');
    $includeArchived = crmGet('archived') === '1';
    $params = ['operation' => 'list', 'entity' => $entity, 'limit' => 25, 'offset' => $offset, 'include_archived' => $includeArchived];
    if ($search !== '') $params['search'] = $search;
    if ($entity === 'diary_entry' && $context !== '') $params['context_id'] = $context;
    $results = $crm->read($group, (object) $params);
    $base = ['entity' => $entity, 'search' => $search, 'archived' => $includeArchived ? '1' : '0', 'context' => $context];
    ?>
    <div class="workspace">
      <section class="card">
        <div class="section-heading"><h2>Records</h2><span class="count-pill"><?= $results['total'] ?></span></div>
        <form method="get">
          <label>Record type <select name="entity">
            <?php foreach (array_keys(Model::ENTITIES) as $name): ?>
              <option value="<?= crmH($name) ?>"<?= $name === $entity ? ' selected' : '' ?>><?= crmH(ucfirst(str_replace('_', ' ', $name))) ?></option>
            <?php endforeach; ?>
          </select></label>
          <label>Search <input name="search" value="<?= crmH($search) ?>" maxlength="512"></label>
          <?php if ($entity === 'diary_entry'): ?>
              <label>Context ID <input name="context" value="<?= crmH($context) ?>" placeholder="INI-000001"></label>
          <?php endif; ?>
          <label class="check-row"><input type="checkbox" name="archived" value="1" <?= $includeArchived ? 'checked' : '' ?>> Include archived</label>
          <button type="submit">Search</button>
        </form>
        <div class="message-list">
        <?php foreach ($results['records'] as $row): ?>
          <a class="message-row<?= ($detail['record']['id'] ?? '') === $row['id'] ? ' selected' : '' ?>"
             href="?<?= crmH(http_build_query($base + ['offset' => $offset, 'id' => $row['id']])) ?>">
            <span class="message-row-top"><strong><?= crmH($row['id']) ?></strong>
            <time><?= crmH($row['attributes']['occurred_at'] ?? $row['updated_at']) ?></time></span>
            <span class="message-subject"><?= crmH($row['attributes']['name'] ?? $row['attributes']['title']) ?></span>
            <?php if ($row['archived_at'] !== null): ?><span class="tag">Archived</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
        </div>
        <?php if (!$results['records']): ?><p class="empty-state">No matching records.</p><?php endif; ?>
        <div class="paging">
          <?php if ($offset > 0): ?><a href="?<?= crmH(http_build_query($base + ['offset' => max(0, $offset - 25)])) ?>">Previous</a><?php endif; ?>
          <?php if ($offset < $results['total'] - 25): ?><a href="?<?= crmH(http_build_query($base + ['offset' => $offset + 25])) ?>">Next</a><?php endif; ?>
        </div>
      </section>
      <section class="card">
        <?php if ($detail): crmRecordDetail($detail, $crm); else: ?>
          <h2>Record details</h2><p class="copy">Select a record to see its fields, links and diary.</p>
        <?php endif; ?>
      </section>
    </div>
    <?php
}

function crmRecordDetail(array $detail, Crm $crm): void
{
    $record = $detail['record'];
    $id = $record['id'];
    $attributes = $record['attributes'];
    $diary = $record['entity'] === 'diary_entry';
    ?>
    <h2><?= crmH($attributes['name'] ?? $attributes['title']) ?></h2>
    <p class="copy"><code><?= crmH($id) ?></code> · Version <?= $record['version'] ?><?= $record['archived_at'] !== null ? ' · Archived' : '' ?></p>
    <div class="body-box"><pre><?= crmH($attributes['description']) ?></pre></div>
    <dl class="message-fields">
        <?php foreach ($attributes as $field => $value): ?>
            <?php if ($value !== null && !in_array($field, ['name', 'title', 'description'], true)): ?>
                <dt><?= crmH(str_replace('_', ' ', $field)) ?></dt>
                <dd><?= crmH(is_array($value) ? crmPretty($value) : $value) ?></dd>
            <?php endif; ?>
        <?php endforeach; ?>
    </dl>
    <h3>Links</h3>
    <?php if (!$detail['links']): ?><p class="empty-state">No links.</p><?php endif; ?>
    <ul class="crm-links">
        <?php foreach ($detail['links'] as $link):
            $out = $link['from_id'] === $id;
            $other = $out ? $link['to_id'] : $link['from_id']; ?>
            <li><a href="?id=<?= crmH($other) ?>"><?= crmH($other) ?></a>
                <span class="copy"><?= crmH($link['type']) ?> · <?= $out ? 'outgoing' : 'incoming' ?></span></li>
        <?php endforeach; ?>
    </ul>
    <?php if (in_array($record['entity'], Model::RELATIONS['diary_context'][1], true)):
        $history = $crm->read('diary', (object) ['operation' => 'list', 'entity' => 'diary_entry', 'context_id' => $id, 'limit' => 5]); ?>
        <h3>Diary</h3>
        <?php foreach ($history['records'] as $entry): ?>
            <p><time><?= crmH($entry['attributes']['occurred_at']) ?></time> ·
                <a href="?id=<?= crmH($entry['id']) ?>"><?= crmH($entry['attributes']['title']) ?></a></p>
        <?php endforeach; ?>
        <?php if (!$history['records']): ?><p class="empty-state">No diary entries.</p><?php endif; ?>
        <?php if ($history['total'] > 0): ?><a href="?entity=diary_entry&amp;context=<?= crmH($id) ?>">Open diary (<?= $history['total'] ?>)</a><?php endif; ?>
    <?php endif; ?>
    <details class="record-disclosure">
        <summary><?= $diary ? 'Append a correction' : ($record['archived_at'] === null ? 'Correct or archive this record' : 'Correct this archived record') ?></summary>
        <form method="post">
            <?php crmTokenField(); ?>
            <input type="hidden" name="id" value="<?= crmH($id) ?>">
            <input type="hidden" name="version" value="<?= $record['version'] ?>">
            <?php if ($diary): ?>
                <p class="field-help">The new entry inherits the original contexts and links back to this entry.</p>
                <label>Correction fields (JSON) <textarea name="attributes" rows="8"><?= crmH(crmPretty([
                    'title' => 'Correction: ' . $attributes['title'], 'description' => '',
                    'occurred_at' => gmdate('Y-m-d\TH:i:s\Z'),
                ])) ?></textarea></label>
                <button name="action" value="correction">Save correction</button>
            <?php else: ?>
                <p class="field-help">Supply only changed fields. Use <code>null</code> to clear an optional field.</p>
                <label>Changed fields (JSON) <textarea name="attributes" rows="5">{}</textarea></label>
                <button name="action" value="update">Save changes</button>
                <?php if ($record['archived_at'] === null): ?><button class="danger" name="action" value="archive">Archive record</button><?php endif; ?>
            <?php endif; ?>
        </form>
    </details>
    <?php
}
