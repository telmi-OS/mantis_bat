<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/Bridgly.php';
use MantisBat\Bridgly\Bridgly;
function check(bool $ok,string $message): void {if (!$ok) throw new RuntimeException($message);}
$key='bgly_test'; $presets=Bridgly::presets(array_keys(Bridgly::PLATFORMS),$key);
check(count($presets)===7,'platform count');
foreach($presets as $preset) {check(!str_contains($preset->url,'?'),'fixed URL'); check($preset->json_template->cacheMaxAgeHours===1,'cache');}
check($presets['bridgly_search_LinkedIn']->json_template->count===10,'LinkedIn limit');
check($presets['bridgly_search_Facebook']->json_template->count===8,'Facebook limit');
check($presets['bridgly_search_X']->json_template->sortOrder==='{{sortOrder}}','X sort');
$settings=(object)['data'=>(object)['ghost_uuid'=>'ghost-1','agentic_enabled'=>false,'autonomy_enabled'=>true,'agent_tools'=>(object)['enabled'=>false,'enabled_tools'=>[],'curl_presets'=>(object)['unrelated'=>(object)['url'=>'https://example.com']]]]];
$request=static function(string $method, ?object $body=null) use (&$settings): object {if ($method==='POST') $settings->data->agent_tools=$body->agent_tools; return unserialize(serialize($settings));};
$config=['owned'=>[],'pending'=>[]]; $saved=null; $backups=0;
$save=static function(array $c) use (&$saved): void {$saved=$c;}; $backup=static function(object $s) use (&$backups): void {$backups++;};
$x=Bridgly::presets(['X','Reddit'],$key);
$settings->data->autonomy_enabled=false;
try { Bridgly::provision($request,$x,$config,$save,$backup); throw new Exception('Disabled autonomy accepted'); }
catch (RuntimeException $e) { check(str_contains($e->getMessage(), 'Autonomous Mode'), 'Autonomy required'); }
$settings->data->autonomy_enabled=true;
$config=Bridgly::provision($request,$x,$config,$save,$backup);
check(isset($settings->data->agent_tools->curl_presets->unrelated),'preserve unrelated');
check($backups===1 && $config['ghost_uuid']==='ghost-1','backup and pin');
$config=Bridgly::provision($request,Bridgly::presets(['X'],'bgly_new'),$config,$save,$backup);
check(!isset($settings->data->agent_tools->curl_presets->bridgly_search_Reddit),'remove deselected');
check($settings->data->agent_tools->curl_presets->bridgly_search_X->headers->Authorization==='Bearer bgly_new','rotate key');
$settings->data->agent_tools->curl_presets->bridgly_search_X->description='changed';
try {Bridgly::provision($request,$x,$config,$save,$backup); throw new Exception('collision accepted');} catch (RuntimeException $e) {check(str_contains($e->getMessage(),'changed outside'),'collision');}
$settings->data->agent_tools->curl_presets->bridgly_search_X=(object)['url'=>'manual'];
try {Bridgly::provision($request,$x,['owned'=>[]],$save,$backup); throw new Exception('manual collision accepted');} catch (RuntimeException $e) {check(str_contains($e->getMessage(),'already exists'),'manual collision');}
$settings->data->agent_tools->curl_presets=new stdClass();
$interrupt=static function(string $method, ?object $body=null) use ($request): object {if ($method==='POST') {$request($method,$body); throw new RuntimeException('interrupted');} return $request($method,$body);};
try {Bridgly::provision($interrupt,$x,['owned'=>[]],$save,$backup);} catch (RuntimeException $e) {check($e->getMessage()==='interrupted','interrupted write');}
$config=Bridgly::provision($request,$x,$saved,$save,$backup); check(count($config['owned'])===2,'retry');
check($backups===3, 'Committed retry needs no new backup or POST');

$unexpected = static function (): never { throw new Exception('Unexpected side effect'); };
try {
    Bridgly::provision($unexpected, [], [], $unexpected, $unexpected);
    throw new Exception('Empty install accepted');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'platform'), 'Reject empty setup before contacting Ghost');
}

$lowercase = static function (string $method, ?object $body=null) use ($request): object {
    if ($body) {
        foreach ($body->agent_tools->curl_presets as $preset) {
            $preset->headers = (object) array_change_key_case((array) $preset->headers);
        }
    }
    return $request($method, $body);
};
$rotated = Bridgly::presets(['X','Instagram'], 'bgly_rotated');
$config = Bridgly::provision($lowercase, $rotated, $config, $save, $backup);
check(isset($settings->data->agent_tools->curl_presets->bridgly_search_X->headers->authorization), 'Normalized headers accepted');
$config = Bridgly::provision($request, $rotated, $config, $save, $unexpected);
$settings->data->agent_tools->curl_presets->bridgly_search_X->headers->authorization = 'Bearer bgly_OTHER';
try {
    Bridgly::provision($request, [], $config, $save, $unexpected);
    throw new Exception('Changed credential was ignored');
} catch (RuntimeException $e) {
    check(str_contains($e->getMessage(), 'changed outside'), 'Header values remain case sensitive');
}
$settings->data->agent_tools->curl_presets->bridgly_search_X->headers->authorization = 'Bearer bgly_rotated';

$beforeCommit = static function (string $method) use ($request): object {
    if ($method === 'POST') throw new RuntimeException('before commit');
    return $request($method);
};
foreach ([[$interrupt, $x, 'interrupted'], [$beforeCommit, [], 'before commit']] as [$transport, $target, $message]) {
    try {
        Bridgly::provision($transport, $target, $saved, $save, $backup);
        throw new Exception('Expected interruption');
    } catch (RuntimeException $e) {
        check($e->getMessage() === $message, 'Unexpected failure during repeated interruptions');
    }
}
$config = Bridgly::provision($request, $x, $saved, $save, $unexpected);
check(count($config['owned']) === 2 && !$config['pending'], 'Recover committed selection after failed removal');
$tools = $settings->data->agent_tools;
$tools->enabled = false;
$tools->enabled_tools = ['other'];
$tools->curl_presets->manual = (object) ['url'=>'https://example.org'];
$config = Bridgly::provision($request, [], $config, $save, $backup);
$tools = $settings->data->agent_tools;
check(!$tools->enabled && $tools->enabled_tools === ['other'], 'Removal preserves tool enablement');
check(array_keys((array) $tools->curl_presets) === ['manual'] && !$config['owned'], 'Only managed presets removed');
echo "Bridgly provisioning checks passed.\n";
