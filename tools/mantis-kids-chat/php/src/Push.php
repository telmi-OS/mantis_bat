<?php
declare(strict_types=1);
namespace MantisKids;
use RuntimeException;

trait Push {
    private function pushLibrary():void {
        if(PHP_VERSION_ID<80200 || !extension_loaded('openssl') || !extension_loaded('curl')) throw new RuntimeException('Push requires PHP 8.2, OpenSSL and cURL.');
        require_once __DIR__.'/vendor/autoload.php';
    }
    public function pushKey():array {
        $this->pushLibrary();
        $keys=$this->q('SELECT public_key,private_key FROM push_settings WHERE id=1')->fetch();
        if(!$keys){$new=\Minishlink\WebPush\VAPID::createVapidKeys();$this->q('INSERT OR IGNORE INTO push_settings VALUES(1,?,?)',[$new['publicKey'],$new['privateKey']]);$keys=$this->q('SELECT public_key,private_key FROM push_settings WHERE id=1')->fetch();}
        return ['public_key'=>$keys['public_key']];
    }
    private static function pushEndpoint(string $endpoint):array {
        if(strlen($endpoint)>2048)throw new RuntimeException('Invalid push endpoint.');
        $parts=parse_url($endpoint);$host=strtolower((string)($parts['host']??''));
        if(($parts['scheme']??'')!=='https'||$host===''||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment'])||isset($parts['port'])&&$parts['port']!==443||filter_var($host,FILTER_VALIDATE_IP)||!str_contains($host,'.'))throw new RuntimeException('Invalid push endpoint.');
        return [$host,443];
    }
    public function pushSubscribe(array $user,array $subscription,string $lang):array {
        $this->pushLibrary();$endpoint=(string)($subscription['endpoint']??'');self::pushEndpoint($endpoint);
        $keys=$subscription['keys']??[];if(!is_array($keys))throw new RuntimeException('Invalid push subscription.');
        foreach(['p256dh'=>65,'auth'=>16] as $name=>$length){$s=$keys[$name]??null;if(!is_string($s)||!preg_match('/\A[A-Za-z0-9_-]+\z/D',$s)||strlen(base64_decode(strtr($s,'-_','+/'),true)?:'')!==$length)throw new RuntimeException('Invalid push subscription.');}
        $this->limit('push-subscribe:'.$user['id'],20,3600);
        $data=['endpoint'=>$endpoint,'keys'=>['p256dh'=>$keys['p256dh'],'auth'=>$keys['auth']],'contentEncoding'=>'aes128gcm'];
        $this->q('INSERT INTO push_subscriptions(endpoint,child_id,device_hash,data,lang) VALUES(?,?,?,?,?) ON CONFLICT(endpoint) DO UPDATE SET child_id=excluded.child_id,device_hash=excluded.device_hash,data=excluded.data,lang=excluded.lang',[$endpoint,$user['id'],$user['device_hash'],json_encode($data,JSON_THROW_ON_ERROR),$lang==='de'?'de':'en']);return [];
    }
    public function pushUnsubscribe(array $user,string $endpoint):array {$this->q('DELETE FROM push_subscriptions WHERE endpoint=? AND child_id=? AND device_hash=?',[$endpoint,$user['id'],$user['device_hash']]);return [];}
    private function queuePush(array $m):void {
        if(!in_array($m['kind'],['text','voice'],true))return;
        // Coalesce bursts from one sender into one notification per recipient.
        $this->q('DELETE FROM push_jobs WHERE recipient=? AND sender=?',[$m['to'],$m['from']]);
        $this->q('INSERT OR IGNORE INTO push_jobs(message_id,recipient,sender,expires,next_attempt,attempts) SELECT ?,?,?,?,0,0 WHERE EXISTS(SELECT 1 FROM push_subscriptions WHERE child_id=?)',[$m['id'],$m['to'],$m['from'],min($m['expires_at'],time()+86400),$m['to']]);
    }
    private function dispatchPush():void {
        $job=$this->q('SELECT * FROM push_jobs WHERE next_attempt<=? AND expires>? ORDER BY next_attempt LIMIT 1',[time(),time()])->fetch();if(!$job)return;
        $name=$this->q('SELECT display_name FROM contacts WHERE owner=? AND peer=? AND status=?',[$job['recipient'],$job['sender'],'active'])->fetchColumn();
        if(!$name||!$this->q("SELECT 1 FROM envelopes WHERE sender=? AND recipient=? AND state='inbox' AND kind IN ('text','voice') AND expires_at>? LIMIT 1",[$job['sender'],$job['recipient'],time()])->fetchColumn()){$this->q('DELETE FROM push_jobs WHERE message_id=?',[$job['message_id']]);return;}
        $this->pushKey();$keys=$this->q('SELECT * FROM push_settings WHERE id=1')->fetch();$retry=false;
        foreach($this->q('SELECT s.* FROM push_subscriptions s JOIN children c ON c.id=s.child_id AND c.device_hash=s.device_hash WHERE s.child_id=?',[$job['recipient']])->fetchAll() as $sub){
            try{[$host,$port]=self::pushEndpoint($sub['endpoint']);$addresses=array_merge(gethostbynamel($host)?:[],array_column(dns_get_record($host,DNS_AAAA)?:[],'ipv6'));if(!$addresses)throw new RuntimeException('Push DNS unavailable.');foreach($addresses as $address)if(!filter_var($address,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new RuntimeException('Invalid push address.');$address=$addresses[0];$pin=$host.':'.$port.':'.(str_contains($address,':')?'['.$address.']':$address);
                $client=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'https://teleport-ai.com','publicKey'=>$keys['public_key'],'privateKey'=>$keys['private_key']]],['TTL'=>300],8,['proxy'=>'','allow_redirects'=>false,'connect_timeout'=>3,'curl'=>[CURLOPT_RESOLVE=>[$pin]]]);
                $report=$client->sendOneNotification(\Minishlink\WebPush\Subscription::create(json_decode($sub['data'],true,16,JSON_THROW_ON_ERROR)),json_encode(['sender'=>$name,'lang'=>$sub['lang']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
                if(!$report->isSuccess()){if($report->isSubscriptionExpired())$this->q('DELETE FROM push_subscriptions WHERE endpoint=?',[$sub['endpoint']]);else $retry=true;}
            }catch(\Throwable){$retry=true;}
        }
        if($retry)$this->q('UPDATE push_jobs SET attempts=attempts+1,next_attempt=? WHERE message_id=?',[time()+min(3600,30*(2**min(7,(int)$job['attempts']))),$job['message_id']]);else $this->q('DELETE FROM push_jobs WHERE message_id=?',[$job['message_id']]);
    }
}
