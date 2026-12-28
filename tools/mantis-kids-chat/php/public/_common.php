<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('Cache-Control: no-store');header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; script-src 'self'; style-src 'self' 'unsafe-inline'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
function mkh(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
// The Hades runtime terminates HTTPS at its front proxy. Its dispatcher defines
// this function before loading the app; do not trust client-supplied proxy headers.
function mkSecureRequest():bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    return function_exists('runtime_hades_public_url')
        && preg_match('~\A/hades/[a-f0-9]{24,64}/~', (string)($_SERVER['SCRIPT_NAME'] ?? '')) === 1;
}
// Parent email links arrive through cross-site top-level navigation. Lax keeps
// the session across the clean-URL redirect; state changes still require CSRF.
function mkSession():void{if(session_status()!==PHP_SESSION_ACTIVE){ini_set('session.use_strict_mode','1');session_name('mantis_parent_'.substr(hash('sha256',dirname(__DIR__)),0,12));session_set_cookie_params(['httponly'=>true,'secure'=>mkSecureRequest(),'samesite'=>'Lax','path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']??'/'),'/').'/']);session_start();}if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));}
function mkCsrf():void{if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['csrf']??'')))throw new RuntimeException('Session expired. Reload and retry.');}
function mkForm():string{return '<input type="hidden" name="csrf" value="'.mkh($_SESSION['csrf']).'">';}
function mkFooter():string{return '<footer><strong>Mantis Kids Chat</strong><p>teleport AI Solutions Ltd · Powered by telmi OS</p><a href="https://teleport-ai.com" rel="noreferrer">Legal / Rechtliches</a></footer>';}
function mkHead(string $title):void{echo '<!doctype html><html lang="'.mkh($_SESSION['lang']??'en').'" data-theme="mantis"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.mkh($title).' · Mantis Kids Chat</title><link rel="stylesheet" href="assets/css/tokens.css"><link rel="stylesheet" href="assets/themes/mantis.css"><link rel="stylesheet" href="assets/css/admin.css?v=2"></head><body><main><header><img src="assets/icons/icon-192.png" width="64" height="64" alt=""><h1>'.mkh($title).'</h1><nav><a href="chat.php">Chat</a> · <a href="parent.php?lang=de">Deutsch</a> · <a href="parent.php?lang=en">English</a></nav></header>';}

function mkTransport(\MantisKids\Core $core):void {
    if(PHP_SAPI==='cli')return;
    $secure=mkSecureRequest();
    $local=!empty($core->config['dev_mode'])&&in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true);
    if($core->installed()&&!$secure&&!$local){http_response_code(403);throw new RuntimeException('HTTPS is required.');}
}
