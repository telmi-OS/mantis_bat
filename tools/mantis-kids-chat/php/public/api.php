<?php
declare(strict_types=1);
require __DIR__.'/_common.php';
header('Content-Type: application/json; charset=utf-8');
try {
    /** @var \MantisKids\Core $core */$core=require dirname(__DIR__).'/src/bootstrap.php';
    mkTransport($core);
    if(!$core->installed()){http_response_code(503);throw new RuntimeException('Instance is not installed.');}
    $action=(string)($_GET['action']??'');$method=$_SERVER['REQUEST_METHOD']??'GET';$post=in_array($action,['enroll','send','ack','federation','invite_request','push_subscribe','push_unsubscribe'],true);
    if(($post&&$method!=='POST')||(!$post&&$method!=='GET')){http_response_code(405);throw new RuntimeException('Method not allowed.');}
    $raw=file_get_contents('php://input',false,null,0,2097153);if($raw===false||strlen($raw)>2097152){http_response_code(413);throw new RuntimeException('Request too large.');}
    $p=$post?json_decode($raw,true,32,JSON_THROW_ON_ERROR):[];if(!is_array($p))throw new RuntimeException('JSON object required.');
    if($action==='registry_proof'){$core->limit('registry-proof-ip:'.($_SERVER['REMOTE_ADDR']??''),60,60);$nonce=(string)($_GET['nonce']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$nonce))throw new RuntimeException('Invalid nonce.');$id=$core->config['instance_id'];$result=['id'=>$id,'sign_public_key'=>$core->config['sign_public_key'],'signature'=>base64_encode(sodium_crypto_sign_detached("mantis-registry-proof\n".$id."\n".$nonce,\MantisKids\Core::key($core->config['sign_secret_key'],64)))];}
    elseif($action==='federation'){$core->limit('federation-ip:'.($_SERVER['REMOTE_ADDR']??''),240,60);$peer=$core->verifyFederation(['instance'=>$_SERVER['HTTP_X_MANTIS_INSTANCE']??'','time'=>$_SERVER['HTTP_X_MANTIS_TIME']??'','nonce'=>$_SERVER['HTTP_X_MANTIS_NONCE']??'','signature'=>$_SERVER['HTTP_X_MANTIS_SIGNATURE']??''],$raw);$result=$core->receive($peer,$p);}
    elseif($action==='enroll'){$core->limit('enroll-ip:'.($_SERVER['REMOTE_ADDR']??''),20,3600);$result=$core->enroll($p);}
    else {$auth=(string)($_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'');$key=(string)($_SERVER['HTTP_X_MANTIS_KEY']??'');$user=$core->device(preg_match('/\A[a-f0-9]{64}\z/',$key)?$key:(str_starts_with($auth,'Bearer ')?substr($auth,7):''));$result=match($action){'me'=>$core->me($user),'push_key'=>$core->pushKey(),'push_subscribe'=>$core->pushSubscribe($user,is_array($p['subscription']??null)?$p['subscription']:[],(string)($p['lang']??'en')),'push_unsubscribe'=>$core->pushUnsubscribe($user,(string)($p['endpoint']??'')),'send'=>$core->send($user,$p),'poll'=>$core->poll($user),'invite_request'=>(function()use($core,$user,$p){$core->requestChildInvite($user,(string)($p['email']??''),(string)($_SERVER['REMOTE_ADDR']??''));return [];} )(),'ack'=>(function()use($core,$user,$p){$core->ack($user,is_array($p['ids']??null)?$p['ids']:[]);return [];} )(),default=>throw new RuntimeException('Unknown API action.')};}
    echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
} catch(\JsonException){http_response_code(400);echo json_encode(['ok'=>false,'error'=>'Invalid JSON.']);}
catch(\RuntimeException $e){if(http_response_code()<400)http_response_code(str_contains($e->getMessage(),'authorization')?401:400);echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);}
catch(\Throwable){http_response_code(500);echo json_encode(['ok'=>false,'error'=>'Service unavailable.']);}
