<?php
declare(strict_types=1);
require __DIR__.'/_common.php';header('Content-Type: application/json');$core=require dirname(__DIR__).'/src/bootstrap.php';
try{mkTransport($core);}catch(RuntimeException){http_response_code(403);exit('HTTPS is required.');}
if(!$core->installed()||!hash_equals((string)($core->config['status_secret']??''),(string)($_GET['key']??''))){http_response_code(403);echo '{"ok":false,"error":"Forbidden"}';exit;}
$checks=['php'=>version_compare(PHP_VERSION,'8.1','>='),'curl'=>extension_loaded('curl'),'sqlite'=>extension_loaded('pdo_sqlite'),'sodium'=>extension_loaded('sodium'),'storage'=>is_writable(dirname(__DIR__).'/storage')];echo json_encode(['ok'=>!in_array(false,$checks,true),'checks'=>$checks]);
