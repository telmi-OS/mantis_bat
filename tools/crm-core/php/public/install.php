<?php

declare(strict_types=1);

use MantisBat\CrmCore\CrmError;

require __DIR__ . '/_runtime.php';
if ($config !== null) crmRedirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        crmVerifyCsrf();
        if (crmPost('ghost_jwt') === '') throw new RuntimeException('Enter the Ghost API JWT to provision the presets.');
        $config = $instance->install(trim(crmPost('app_base')), trim(crmPost('ghost_base')), crmPost('password'));
        crmSignIn($config);
        try {
            $instance->provision(trim(crmPost('ghost_jwt')));
            $_SESSION['notice'] = 'CRM is installed and all four Ghost presets were verified.';
        } catch (RuntimeException $failure) {
            $_SESSION['warning'] = 'CRM is installed. Ghost provisioning needs a retry. ' . $failure->getMessage();
        } catch (Throwable) {
            $_SESSION['warning'] = 'CRM is installed. Ghost provisioning could not be verified. You can retry from Setup.';
        }
        crmRedirect('index.php?view=setup');
    } catch (CrmError $failure) {
        http_response_code($failure->status);
        $error = $failure->getMessage();
    } catch (Throwable $failure) {
        $error = get_class($failure) === RuntimeException::class
            ? $failure->getMessage()
            : 'Could not initialize private CRM storage. Check directory access and the PHP runtime.';
    }
}

crmStart('Install CRM Core');
if ($error !== '') crmNotice($error, true);
?>
<section class="card requirements narrow">
    <h2>Instance and Ghost setup</h2>
    <p class="copy">Use PHP 8.1+ with PDO SQLite, cURL and mbstring. Serve the app over HTTPS and keep its storage private.</p>
    <form method="post">
        <?php crmTokenField(); ?>
        <label>Public app base URL <input type="url" name="app_base" value="<?= crmH(crmPost('app_base')) ?>" placeholder="https://example.com/crm" required></label>
        <label>Admin password <input type="password" name="password" minlength="16" maxlength="72" autocomplete="new-password" required></label>
        <label>Ghost API v2 base URL <input type="url" name="ghost_base" value="<?= crmH(crmPost('ghost_base') ?: 'https://dev.telmi-ai.com/api/ghost/v2') ?>" required></label>
        <label>Ghost JWT with settings access <input type="password" name="ghost_jwt" maxlength="8192" autocomplete="off" required></label>
        <p class="field-help">Enable agentic mode for the Ghost in telmi OS. Setup uses the JWT to install and verify presets, then discards it.</p>
        <button type="submit">Install CRM and provision Ghost</button>
    </form>
</section>
<?php crmEnd();
