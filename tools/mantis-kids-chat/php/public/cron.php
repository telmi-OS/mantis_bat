<?php
declare(strict_types=1);
require __DIR__.'/_common.php';header('Content-Type: application/json');
$core=require dirname(__DIR__).'/src/bootstrap.php';
try{mkTransport($core);}catch(RuntimeException){http_response_code(403);exit('HTTPS is required.');}
if(!$core->installed()||(PHP_SAPI!=='cli'&&!hash_equals((string)($core->config['cron_secret']??''),(string)($_GET['key']??'')))){http_response_code(403);echo '{"ok":false,"error":"Forbidden"}';exit;}
$lock=fopen(dirname(__DIR__).'/storage/cron.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){http_response_code(409);echo '{"ok":false,"error":"Worker busy"}';exit;}
try{echo json_encode(['ok'=>true]+$core->tick(),JSON_THROW_ON_ERROR);}catch(Throwable){http_response_code(500);echo '{"ok":false,"error":"Worker failed"}';}finally{flock($lock,LOCK_UN);fclose($lock);}
