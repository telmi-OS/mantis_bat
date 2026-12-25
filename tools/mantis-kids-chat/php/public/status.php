<?php
declare(strict_types=1);
require __DIR__.'/_common.php';header('Content-Type: application/json');$core=require dirname(__DIR__).'/src/bootstrap.php';
try{mkTransport($core);}catch(RuntimeException){http_response_code(403);exit('HTTPS is required.');}
if(!$core->installed()||!hash_equals((string)($core->config['status_secret']??''),(string)($_GET['key']??''))){http_response_code(403);echo '{"ok":false,"error":"Forbidden"}';exit;}
$counts=[];foreach(['children','contacts','envelopes','events'] as $table)$counts[$table]=(int)$core->q('SELECT COUNT(*) FROM '.$table)->fetchColumn();
echo json_encode(['ok'=>true,'instance_id'=>$core->config['instance_id'],'counts'=>$counts,'dev_mode'=>!empty($core->config['dev_mode'])]);
