<?php

declare(strict_types=1);

use MantisBat\CrmCore\Crm;
use MantisBat\CrmCore\CrmError;
use MantisBat\CrmCore\Input;
use MantisBat\CrmCore\Instance;
use MantisBat\CrmCore\Overview;

ini_set('display_errors', '0');
umask(0077);
require dirname(__DIR__) . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    $instance = new Instance();
    $config = $instance->config();
    $key = $_SERVER['HTTP_X_CRM_KEY'] ?? '';
    $read = $config !== null && hash_equals($config['read_key'], $key);
    $write = $config !== null && hash_equals($config['write_key'], $key);
    if (!$read && !$write) throw new CrmError(401, 'unauthorized', 'Provide a valid X-CRM-Key header.');

    if (($_SERVER['PATH_INFO'] ?? '') !== '' || !preg_match('/^action=[a-z_]+$/D', $_SERVER['QUERY_STRING'] ?? '')) {
        throw new CrmError(400, 'invalid_route', 'The URL must contain just the fixed action parameter.');
    }
    [$group, $mode] = Crm::route($_GET['action']);
    $isRead = $mode === 'read';
    if ($isRead ? !$read : !$write) throw new CrmError(403, 'forbidden', 'This CRM key does not grant access to this route.');
    $method = $isRead ? 'GET' : 'POST';
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header("Allow: $method");
        throw new CrmError(405, 'method_not_allowed', "Use $method for this route.");
    }

    if (isset(Overview::ROUTES[$group])) {
        $result = $instance->crm()->overview(
            $group, $_SERVER['HTTP_X_CRM_SUBJECT'] ?? '', ($_SERVER['HTTP_X_CRM_VIEW'] ?? '') === 'compact',
        );
    } elseif ($isRead) {
        $json = $_SERVER['HTTP_X_CRM_QUERY'] ?? '';
        if (strlen($json) > Instance::QUERY_LIMIT) {
            throw new CrmError(400, 'query_too_large', 'X-CRM-Query exceeds 6144 bytes.');
        }
        $result = $instance->crm()->read($group, Input::json($json));
    } else {
        $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
        if ($contentType !== 'application/json') {
            throw new CrmError(415, 'unsupported_media_type', 'Use Content-Type: application/json.');
        }
        $json = file_get_contents('php://input', false, null, 0, Instance::BODY_LIMIT + 1);
        if ($json === false || strlen($json) > Instance::BODY_LIMIT) {
            throw new CrmError(413, 'body_too_large', 'JSON body exceeds 256 KiB.');
        }
        $input = Input::json($json);
        if (property_exists($input, 'crm_payload')) {
            Input::keys(get_object_vars($input), ['crm_payload']);
            if (!is_string($input->crm_payload)) Input::invalid('crm_payload must be JSON text.');
            $input = Input::json($input->crm_payload);
        }
        $result = $instance->crm()->write($group, $input, 'ghost-write');
    }
} catch (CrmError $error) {
    http_response_code($error->status);
    $result = ['ok' => false, 'error' => [
        'code' => $error->kind, 'message' => $error->getMessage(), 'details' => $error->details,
    ]];
} catch (Throwable) {
    http_response_code(500);
    $result = ['ok' => false, 'error' => ['code' => 'internal_error', 'message' => 'CRM could not complete the request.', 'details' => []]];
}

echo json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
