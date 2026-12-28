<?php
declare(strict_types=1);
// Emulate the trusted Hades runtime dispatcher; forwarded headers alone must not count.
function runtime_hades_public_url(string $path): string { return 'https://example.test' . $path; }
require dirname(__DIR__).'/public/_common.php';
function check(bool $value,string $message):void { if (!$value) throw new RuntimeException($message); }
unset($_SERVER['HTTPS']);
$_SERVER['SCRIPT_NAME']='/install.php';
$_SERVER['HTTP_X_FORWARDED_PROTO']='https';
check(!mkSecureRequest(),'Untrusted forwarded header accepted.');
$_SERVER['SCRIPT_NAME']='/hades/'.str_repeat('a',32).'/install.php';
check(mkSecureRequest(),'Hades TLS terminator not recognised.');
$_SERVER['SCRIPT_NAME']='/install.php';
$_SERVER['HTTPS']='on';
check(mkSecureRequest(),'Direct HTTPS rejected.');
$_SERVER['HTTPS']='off';
check(!mkSecureRequest(),'Plain HTTP accepted.');
echo "Transport detection checks passed.\n";
