<?php
declare(strict_types=1);
namespace MantisKids;
use PDO;
use RuntimeException;
require_once __DIR__.'/ContactRequests.php';
require_once __DIR__.'/Push.php';

final class Core {
    use ContactRequests, Push;
    private const MESSAGE_TTL = 604800;
    private const MESSAGE_CLOCK_SKEW = 300;
    public PDO $db;
    public array $config;
    public string $root;
    public function __construct(string $root, ?array $config=null) {
        $this->root=$root;
        $this->config=$config ?? (is_file($root.'/storage/config.php') ? require $root.'/storage/config.php' : []);
        if (!is_dir($root.'/storage')) mkdir($root.'/storage',0700,true);
        $this->db=new PDO('sqlite:'.$root.'/storage/chat.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $this->db->exec('PRAGMA foreign_keys=ON; PRAGMA journal_mode=DELETE; PRAGMA secure_delete=ON; PRAGMA busy_timeout=5000;');
        $this->db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS push_settings(id INTEGER PRIMARY KEY,public_key TEXT NOT NULL,private_key TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS push_subscriptions(endpoint TEXT PRIMARY KEY,child_id TEXT NOT NULL,device_hash TEXT NOT NULL,data TEXT NOT NULL,lang TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS push_jobs(message_id TEXT PRIMARY KEY,recipient TEXT NOT NULL,sender TEXT NOT NULL,expires INTEGER NOT NULL,next_attempt INTEGER NOT NULL,attempts INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS parents(id INTEGER PRIMARY KEY,email TEXT UNIQUE NOT NULL);
CREATE TABLE IF NOT EXISTS tokens(hash TEXT PRIMARY KEY,kind TEXT,email TEXT,child_id TEXT,expires INTEGER,used INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS children(id TEXT PRIMARY KEY,parent_id INTEGER NOT NULL REFERENCES parents(id),display_name TEXT,box_public_key TEXT,sign_public_key TEXT,device_hash TEXT UNIQUE);
CREATE TABLE IF NOT EXISTS contacts(owner TEXT,peer TEXT,display_name TEXT,box_public_key TEXT,sign_public_key TEXT,status TEXT DEFAULT 'active',PRIMARY KEY(owner,peer));
CREATE TABLE IF NOT EXISTS invitations(id TEXT PRIMARY KEY,owner TEXT,email TEXT,token_hash TEXT,expires INTEGER,used INTEGER DEFAULT 0,accepted_peer TEXT);
CREATE TABLE IF NOT EXISTS contact_requests(id TEXT NOT NULL,direction TEXT NOT NULL,owner TEXT NOT NULL,peer TEXT NOT NULL,profile TEXT NOT NULL,status TEXT NOT NULL,expires INTEGER NOT NULL,PRIMARY KEY(id,direction));
CREATE TABLE IF NOT EXISTS envelopes(id TEXT PRIMARY KEY,sender TEXT,recipient TEXT,ciphertext TEXT,signature TEXT,kind TEXT,expires_at INTEGER,state TEXT,next_attempt INTEGER DEFAULT 0,attempts INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS receipts(id TEXT PRIMARY KEY,sender TEXT,recipient TEXT,status TEXT,expires_at INTEGER);
CREATE TABLE IF NOT EXISTS events(id TEXT PRIMARY KEY,peer_instance TEXT,payload TEXT,next_attempt INTEGER DEFAULT 0,attempts INTEGER DEFAULT 0,expires_at INTEGER);
CREATE TABLE IF NOT EXISTS nonces(nonce TEXT PRIMARY KEY,expires INTEGER);
CREATE TABLE IF NOT EXISTS limits(bucket TEXT PRIMARY KEY,n INTEGER,expires INTEGER);
CREATE TABLE IF NOT EXISTS setup_attempts(child_id TEXT NOT NULL, attempt TEXT NOT NULL, PRIMARY KEY(child_id,attempt));
CREATE TABLE IF NOT EXISTS peers(id TEXT PRIMARY KEY,data TEXT,expires INTEGER);
CREATE TABLE IF NOT EXISTS child_invite_requests(id TEXT PRIMARY KEY,child_id TEXT NOT NULL,email TEXT NOT NULL,status TEXT NOT NULL,expires INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS guided_pairings(invite_id TEXT PRIMARY KEY,owner TEXT NOT NULL,child_id TEXT NOT NULL,expires INTEGER NOT NULL,owner_box TEXT NOT NULL,owner_sign TEXT NOT NULL);
SQL);
        $columns=$this->q('PRAGMA table_info(invitations)')->fetchAll();
        if(!in_array('accepted_peer',array_column($columns,'name'),true))$this->db->exec('ALTER TABLE invitations ADD COLUMN accepted_peer TEXT');
        $tokenColumns=$this->q('PRAGMA table_info(tokens)')->fetchAll();
        if(!in_array('retry_hash',array_column($tokenColumns,'name'),true))$this->db->exec('ALTER TABLE tokens ADD COLUMN retry_hash TEXT');
        $childColumns=$this->q('PRAGMA table_info(children)')->fetchAll();
        if(!in_array('setup_code',array_column($childColumns,'name'),true))$this->db->exec('ALTER TABLE children ADD COLUMN setup_code TEXT');
        $contactColumns=$this->q('PRAGMA table_info(contacts)')->fetchAll();
        if(!in_array('approval_id',array_column($contactColumns,'name'),true))$this->db->exec('ALTER TABLE contacts ADD COLUMN approval_id TEXT');
        @chmod($root.'/storage/chat.sqlite',0600);
    }
    public function installed():bool { return !empty($this->config['installed']); }
    public function q(string $sql,array $args=[]):\PDOStatement { $s=$this->db->prepare($sql);$s->execute($args);return $s; }
    public function transaction(callable $fn):mixed {
        $this->db->exec('BEGIN IMMEDIATE');
        try {$v=$fn();$this->db->exec('COMMIT');return $v;}catch(\Throwable $e){$this->db->exec('ROLLBACK');throw $e;}
    }
    public static function random():string { return bin2hex(random_bytes(32)); }
    public static function email(string $email):string { $email=strtolower(trim($email));if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid email address.');return $email; }
    public static function id(string $id):string { if(!preg_match('/^[a-f0-9]{16}-[a-f0-9]{16}$/D',$id))throw new RuntimeException('Invalid user ID.');return $id; }
    public function limit(string $bucket,int $count,int $seconds):void {
        $this->transaction(function()use($bucket,$count,$seconds){$r=$this->q('SELECT * FROM limits WHERE bucket=?',[$bucket])->fetch();
            if(!$r||(int)$r['expires']<time())$this->q('INSERT OR REPLACE INTO limits VALUES(?,1,?)',[$bucket,time()+$seconds]);
            elseif((int)$r['n']>=$count)throw new RuntimeException('Too many requests. Please try later.');
            else $this->q('UPDATE limits SET n=n+1 WHERE bucket=?',[$bucket]);
        });
    }
    public static function url(string $url,bool $dev=false):string {
        $p=parse_url($url);$host=strtolower((string)($p['host']??''));$scheme=$p['scheme']??'';
        if(!$p||$host===''||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment']))throw new RuntimeException('Invalid base URL.');
        if($dev&&in_array($host,['127.0.0.1','localhost','[::1]'],true)&&in_array($scheme,['http','https'],true))return rtrim($url,'/');
        if($scheme!=='https'||str_contains($host,':')||!str_contains($host,'.')||preg_match('/\.(local|internal|localhost)$/D',$host))throw new RuntimeException('Use a public HTTPS base URL.');
        if(filter_var($host,FILTER_VALIDATE_IP)&&!filter_var($host,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new RuntimeException('Private endpoints are not allowed.');
        return rtrim($url,'/');
    }
    public function request(string $url,string $method,array $headers,?string $body=null):array {
        $urlBase=preg_replace('/\?.*$/','',$url);self::url((string)$urlBase,(bool)($this->config['dev_mode']??false));
        $host=(string)parse_url($url,PHP_URL_HOST);$port=(int)(parse_url($url,PHP_URL_PORT)?:443);$pin=[];
        $localDev=!empty($this->config['dev_mode'])&&in_array($host,['127.0.0.1','localhost','[::1]'],true);
        if(!$localDev){
            $addresses=filter_var($host,FILTER_VALIDATE_IP)?[$host]:array_merge(gethostbynamel($host)?:[],array_column(dns_get_record($host,DNS_AAAA)?:[],'ipv6'));
            if(!$addresses)throw new RuntimeException('Endpoint DNS resolution failed.');
            foreach($addresses as $address)if(!filter_var($address,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new RuntimeException('Endpoint resolves to a private or reserved address.');
            $selected=$addresses[0];$pin=[$host.':'.$port.':'.(str_contains($selected,':')?'['.$selected.']':$selected)];
        }
        $response='';$overflow=false;$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS|($localDev?CURLPROTO_HTTP:0),CURLOPT_PROXY=>'',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$response,&$overflow):int{if(strlen($response)+strlen($chunk)>2097152){$overflow=true;return 0;}$response.=$chunk;return strlen($chunk);}]);
        if($pin)curl_setopt($ch,CURLOPT_RESOLVE,$pin);
        if($body!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
        $success=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);$res=$response;
        if($success===false||$overflow||$status<200||$status>=300)throw new RuntimeException('Remote request failed (HTTP '.$status.').');
        $data=json_decode($res,true);if(!is_array($data)||empty($data['ok']))throw new RuntimeException('Remote service rejected the request.');return $data;
    }
    public function saveConfig():void {
        $path=$this->root.'/storage/config.php';$tmp=$path.'.'.bin2hex(random_bytes(6)).'.tmp';$text="<?php\nreturn ".var_export($this->config,true).";\n";
        if(file_put_contents($tmp,$text,LOCK_EX)!==strlen($text))throw new RuntimeException('Could not write configuration.');@chmod($tmp,0600);if(!rename($tmp,$path)){@unlink($tmp);throw new RuntimeException('Could not save configuration.');}
    }
    public function registerNetwork():void {
        if(($this->config['mode']??'')!=='network')throw new RuntimeException('Network mode is not enabled.');
        $cfg=$this->config;$time=(string)time();$nonce=bin2hex(random_bytes(16));$message=implode("\n",[$cfg['instance_id'],$cfg['label'],$cfg['base_url'],$cfg['sign_public_key'],$time,$nonce]);
        $payload=['id'=>$cfg['instance_id'],'label'=>$cfg['label'],'base_url'=>$cfg['base_url'],'sign_public_key'=>$cfg['sign_public_key'],'timestamp'=>$time,'nonce'=>$nonce,'signature'=>base64_encode(sodium_crypto_sign_detached($message,self::key($cfg['sign_secret_key'],64)))];
        $result=$this->request(rtrim($cfg['registry_url'],'/').'/api.php?action=auto_register','POST',['Content-Type: application/json'],json_encode($payload,JSON_THROW_ON_ERROR));
        $token=(string)($result['token']??'');if(!preg_match('/^[a-f0-9]{64}$/D',$token)||($result['instance']['id']??'')!==$cfg['instance_id']||($result['instance']['status']??'')!=='active')throw new RuntimeException('Registry registration was not confirmed.');
        $this->config['registry_token']=$token;$this->saveConfig();
    }
    public function templateMail(string $email,string $template,string $token,string $subject,string $text):void {
        if(($this->config['mode']??'')==='network'){
            if(empty($this->config['registry_token']))throw new RuntimeException('Network registration is not complete.');
            $this->request(rtrim($this->config['registry_url'],'/').'/api.php?action=mail','POST',['Authorization: Bearer '.$this->config['registry_token'],'X-Mantis-Key: '.$this->config['registry_token'],'Content-Type: application/json'],json_encode(['template'=>$template,'email'=>$email,'token'=>$token],JSON_THROW_ON_ERROR));return;
        }
        if(($this->config['mode']??'')==='standalone'&&!empty($this->config['smtp'])){$this->smtpMail($email,$subject,$text);return;}
        $this->mail($email,$subject,$text);
    }
    private function smtpMail(string $to,string $subject,string $text):void {
        $smtp=$this->config['smtp'];$host=(string)($smtp['host']??'');$port=(int)($smtp['port']??0);$from=self::email((string)($smtp['from']??''));$to=self::email($to);
        if(!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)||$port<1||$port>65535||!in_array($smtp['tls']??'', ['implicit','starttls'],true)||(((string)($smtp['username']??'')==='')!==((string)($smtp['password']??'')==='')))throw new RuntimeException('SMTP configuration is incomplete.');
        $scheme=$smtp['tls']==='implicit'?'smtps':'smtp';$encoded='=?UTF-8?B?'.base64_encode($subject).'?=';
        $raw="From: Mantis Kids Chat <{$from}>\r\nTo: <{$to}>\r\nSubject: {$encoded}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($text),76,"\r\n");
        $stream=fopen('php://temp','w+b');if(!$stream)throw new RuntimeException('Could not prepare email.');fwrite($stream,$raw);rewind($stream);$ch=curl_init($scheme.'://'.$host.':'.$port);
        try{curl_setopt_array($ch,[CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_MAIL_FROM=>'<'.$from.'>',CURLOPT_MAIL_RCPT=>['<'.$to.'>'],CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$stream,CURLOPT_INFILESIZE=>strlen($raw),CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_RETURNTRANSFER=>true,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_SMTP|CURLPROTO_SMTPS]);if(($smtp['username']??'')!==''){curl_setopt($ch,CURLOPT_USERNAME,$smtp['username']);curl_setopt($ch,CURLOPT_PASSWORD,$smtp['password']);}if(curl_exec($ch)===false)throw new RuntimeException('Email delivery could not be confirmed.');}finally{curl_close($ch);fclose($stream);}
    }
    public function peer(string $id):array {
        if(!preg_match('/^[a-f0-9]{16}$/D',$id))throw new RuntimeException('Invalid instance ID.');
        if($id===$this->config['instance_id'])return ['id'=>$id,'base_url'=>$this->config['base_url'],'sign_public_key'=>$this->config['sign_public_key'],'status'=>'active'];
        $cached=$this->q('SELECT data FROM peers WHERE id=? AND expires>?',[$id,time()])->fetchColumn();if($cached)return json_decode($cached,true,512,JSON_THROW_ON_ERROR);
        if(empty($this->config['registry_url'])||empty($this->config['registry_token']))throw new RuntimeException('Federation directory is not configured.');
        $data=$this->request(rtrim($this->config['registry_url'],'/').'/api.php?action=instance&id='.rawurlencode($id),'GET',['Authorization: Bearer '.$this->config['registry_token'],'X-Mantis-Key: '.$this->config['registry_token']]);
        $p=$data['instance']??[];if(($p['id']??'')!==$id||($p['status']??'')!=='active')throw new RuntimeException('Instance is not active.');
        self::url((string)$p['base_url'],!empty($this->config['dev_mode']));self::key((string)$p['sign_public_key'],32);
        $this->q('INSERT OR REPLACE INTO peers VALUES(?,?,?)',[$id,json_encode($p),time()+300]);return $p;
    }
    public function federate(string $id,array $payload):array {
        if(($this->config['mode']??'')==='standalone')throw new RuntimeException('Federation is unavailable in standalone mode.');
        $peer=$this->peer($id);$body=json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);$time=(string)time();$nonce=bin2hex(random_bytes(16));
        $signature=base64_encode(sodium_crypto_sign_detached($time."\n".$nonce."\n".$body,self::key($this->config['sign_secret_key'],64)));
        return $this->request(rtrim($peer['base_url'],'/').'/api.php?action=federation','POST',['Content-Type: application/json','X-Mantis-Instance: '.$this->config['instance_id'],'X-Mantis-Time: '.$time,'X-Mantis-Nonce: '.$nonce,'X-Mantis-Signature: '.$signature],$body);
    }
    public static function key(string $key,int $length):string { $v=base64_decode($key,true);if($v===false||strlen($v)!==$length)throw new RuntimeException('Invalid key or signature.');return $v; }
    public function verifyFederation(array $headers,string $raw):string {
        if(($this->config['mode']??'')==='standalone')throw new RuntimeException('Federation is unavailable in standalone mode.');
        $id=(string)($headers['instance']??'');$time=(string)($headers['time']??'');$nonce=(string)($headers['nonce']??'');
        if(!ctype_digit($time)||abs(time()-(int)$time)>300||!preg_match('/^[a-f0-9]{32}$/D',$nonce))throw new RuntimeException('Invalid federation timestamp or nonce.');
        $peer=$this->peer($id);
        if(!sodium_crypto_sign_verify_detached(self::key((string)($headers['signature']??''),64),$time."\n".$nonce."\n".$raw,self::key($peer['sign_public_key'],32)))throw new RuntimeException('Invalid federation signature.');
        try {$this->q('INSERT INTO nonces VALUES(?,?)',[$id.':'.$nonce,time()+600]);}catch(\PDOException){throw new RuntimeException('Federation replay rejected.');}return $id;
    }
    public function issueToken(string $kind,string $email='',string $child='',int $seconds=900):string {
        $token=self::random();$this->q('INSERT INTO tokens(hash,kind,email,child_id,expires) VALUES(?,?,?,?,?)',[hash('sha256',$token),$kind,$email,$child,time()+$seconds]);return $token;
    }
    public function setupCode(int $parent,string $id):string { return $this->codeForChild($parent,$id,false); }
    public function regenerateSetupCode(int $parent,string $id):string { return $this->codeForChild($parent,$id,true); }
    public function issueEnrollmentCode(int $parent,string $id):string { return $this->setupCode($parent,$id); }
    private function codeForChild(int $parent,string $id,bool $rotate):string {
        return $this->transaction(function()use($parent,$id,$rotate){
            $child=$this->owned($parent,$id);$code=(string)($child['setup_code']??'');
            if($code===''||$rotate){$code=strtoupper(bin2hex(random_bytes(8)));$this->q('UPDATE children SET setup_code=? WHERE id=?',[$code,$id]);$this->q('UPDATE tokens SET used=1 WHERE kind=? AND child_id=?',['enroll',$id]);}
            return implode('-',str_split($code,4));
        });
    }
    public function consumeToken(string $token,string $kind):array {
        return $this->transaction(function()use($token,$kind){$r=$this->q('SELECT * FROM tokens WHERE hash=? AND kind=? AND used=0 AND expires>?',[hash('sha256',$token),$kind,time()])->fetch();if(!$r)throw new RuntimeException('Link expired or already used.');$this->q('UPDATE tokens SET used=1 WHERE hash=?',[$r['hash']]);return $r;});
    }
    public function mail(string $email,string $subject,string $text):void {
        if(!empty($this->config['dev_mode'])&&empty($this->config['brevo_key'])){
            file_put_contents($this->root.'/storage/dev-mail.jsonl',json_encode(['to'=>$email,'subject'=>$subject,'text'=>$text],JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);@chmod($this->root.'/storage/dev-mail.jsonl',0600);return;
        }
        if(empty($this->config['brevo_key'])||empty($this->config['mail_from']))throw new RuntimeException('Email is not configured.');
        // Brevo returns messageId rather than the application API's ok flag.
        $ch=curl_init('https://api.brevo.com/v3/smtp/email');curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_HTTPHEADER=>['api-key: '.$this->config['brevo_key'],'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['sender'=>['email'=>$this->config['mail_from'],'name'=>'Mantis Kids Chat'],'to'=>[['email'=>$email]],'subject'=>$subject,'textContent'=>$text,'headers'=>['X-Mailin-Tag'=>'mantis-kids-chat']],JSON_THROW_ON_ERROR)]);$body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);if(!is_string($body)||$code<200||$code>=300)throw new RuntimeException('Email delivery request failed.');
    }
    public function loginMail(string $email,string $ip):void {
        $email=self::email($email);$this->limit('login-ip:'.$ip,10,3600);$this->limit('login-email:'.hash('sha256',$email),5,3600);
        $token=$this->issueToken('parent',$email);$url=$this->config['base_url'].'/parent.php?login='.rawurlencode($token);
        $this->templateMail($email,'parent_login',$token,'Mantis Kids Chat — Elternzugang / Parent access',"Elternzugang / Parent access:\n".$url."\n\n15 Minuten gültig / Valid for 15 minutes.\nOpen and confirm to sign in. Ignore this email if you did not request it.\n\nteleport AI Solutions Ltd · Powered by telmi OS\nhttps://teleport-ai.com");
    }
    public function parentLogin(string $token):array { $t=$this->consumeToken($token,'parent');$this->q('INSERT OR IGNORE INTO parents(email) VALUES(?)',[$t['email']]);return $this->q('SELECT * FROM parents WHERE email=?',[$t['email']])->fetch(); }
    public function createChild(int $parent,string $name):string {
        $name=trim($name);if($name===''||mb_strlen($name)>40)throw new RuntimeException('Name must contain 1–40 characters.');$id=$this->config['instance_id'].'-'.bin2hex(random_bytes(8));$this->q('INSERT INTO children(id,parent_id,display_name) VALUES(?,?,?)',[$id,$parent,$name]);return $id;
    }
    public function owned(int $parent,string $id):array { $r=$this->q('SELECT * FROM children WHERE id=? AND parent_id=?',[$id,$parent])->fetch();if(!$r)throw new RuntimeException('Child profile not found.');return $r; }
    public function deleteChild(int $parent,string $id):void {
        $this->transaction(function()use($parent,$id){
            $this->owned($parent,$id);
            $peers=$this->q('SELECT peer FROM contacts WHERE owner=? UNION SELECT owner AS peer FROM contacts WHERE peer=? UNION SELECT peer FROM contact_requests WHERE owner=? UNION SELECT owner AS peer FROM contact_requests WHERE peer=?',[$id,$id,$id,$id])->fetchAll(PDO::FETCH_COLUMN);
            foreach($this->q('SELECT id,payload FROM events')->fetchAll() as $event){$payload=json_decode($event['payload'],true);$contains=function($v)use(&$contains,$id):bool{if(is_array($v)){foreach($v as $item)if($contains($item))return true;return false;}return is_string($v)&&$v===$id;};if($contains($payload))$this->q('DELETE FROM events WHERE id=?',[$event['id']]);}
            foreach(array_unique($peers) as $peer){$this->revokeLocal($id,$peer);if(explode('-',$peer)[0]===$this->config['instance_id'])$this->revokeLocal($peer,$id);else $this->queueEvent(explode('-',$peer)[0],['type'=>'revoke','owner'=>$peer,'peer'=>$id]);}
            $this->q('DELETE FROM envelopes WHERE sender=? OR recipient=?',[$id,$id]);
            $this->q('DELETE FROM receipts WHERE sender=? OR recipient=?',[$id,$id]);
            $this->q('DELETE FROM contacts WHERE owner=?',[$id]);
            $this->q('DELETE FROM contact_requests WHERE owner=? OR peer=?',[$id,$id]);
            $this->q('DELETE FROM invitations WHERE owner=? OR accepted_peer=?',[$id,$id]);
            $this->q('DELETE FROM tokens WHERE child_id=?',[$id]);
            $this->q('DELETE FROM setup_attempts WHERE child_id=?',[$id]);
            $this->q('DELETE FROM child_invite_requests WHERE child_id=?',[$id]);
            $this->q('DELETE FROM guided_pairings WHERE child_id=? OR owner=?',[$id,$id]);
            $this->q('DELETE FROM push_subscriptions WHERE child_id=?',[$id]);$this->q('DELETE FROM push_jobs WHERE sender=? OR recipient=?',[$id,$id]);
            $this->q('DELETE FROM children WHERE id=? AND parent_id=?',[$id,$parent]);
        });
    }
    public function enroll(array $p):array {
        self::key((string)($p['box_public_key']??''),32);self::key((string)($p['sign_public_key']??''),32);
        $supplied=(string)($p['token']??'');$normalized=strtoupper(str_replace(['-',' '],'',trim($supplied)));if(preg_match('/\A[0-9A-F]{16}\z/D',$normalized)){
            $secret=(string)($p['retry_secret']??'');if(!preg_match('/\A[a-f0-9]{64}\z/D',$secret))throw new RuntimeException('Invalid setup request.');
            return $this->transaction(function()use($p,$normalized,$secret){
                $child=$this->q('SELECT * FROM children WHERE setup_code=?',[$normalized])->fetch();
                if($child){
                    $attempt=hash('sha256',$secret);$token=hash_hmac('sha256',"mantis-enrollment-v1\n".hash('sha256',$normalized)."\n".$child['id']."\n".$p['box_public_key']."\n".$p['sign_public_key'],hex2bin($secret));
                    $seen=$this->q('SELECT 1 FROM setup_attempts WHERE child_id=? AND attempt=?',[$child['id'],$attempt])->fetch();
                    if($seen){if(!hash_equals((string)$child['device_hash'],hash('sha256',$token)))throw new RuntimeException('This setup request is no longer valid.');}
                    else {
                        if(!empty($child['device_hash'])){
                            $this->q('DELETE FROM push_subscriptions WHERE child_id=?',[$child['id']]);
                            $peers=$this->q('SELECT peer FROM contacts WHERE owner=? UNION SELECT owner AS peer FROM contacts WHERE peer=? UNION SELECT peer FROM contact_requests WHERE owner=? UNION SELECT owner AS peer FROM contact_requests WHERE peer=?',[$child['id'],$child['id'],$child['id'],$child['id']])->fetchAll(PDO::FETCH_COLUMN);
                            foreach($this->q('SELECT id,payload FROM events')->fetchAll() as $event){$payload=json_decode($event['payload'],true);$contains=function($v)use(&$contains,$child):bool{if(is_array($v)){foreach($v as $item)if($contains($item))return true;return false;}return is_string($v)&&$v===$child['id'];};if($contains($payload))$this->q('DELETE FROM events WHERE id=?',[$event['id']]);}
                            foreach(array_unique($peers) as $peer){$this->revokeLocal($child['id'],$peer);if(explode('-',$peer)[0]===$this->config['instance_id'])$this->revokeLocal($peer,$child['id']);else $this->queueEvent(explode('-',$peer)[0],['type'=>'revoke','owner'=>$peer,'peer'=>$child['id']]);}
                            $this->q('DELETE FROM invitations WHERE owner=? OR accepted_peer=?',[$child['id'],$child['id']]);
                            $this->q('UPDATE contact_requests SET status=? WHERE owner=? OR peer=?',['cancelled',$child['id'],$child['id']]);
                        }
                        $this->q('INSERT INTO setup_attempts(child_id,attempt) VALUES(?,?)',[$child['id'],$attempt]);
                        $this->q('UPDATE children SET box_public_key=?,sign_public_key=?,device_hash=? WHERE id=?',[$p['box_public_key'],$p['sign_public_key'],hash('sha256',$token),$child['id']]);
                        $this->completeGuidedPairings($child['id']);
                    }
                    return ['device_token'=>$token,'user'=>['id'=>$child['id'],'display_name'=>$child['display_name']],'instance_id'=>$this->config['instance_id']];
                }
                $t=$this->q('SELECT * FROM tokens WHERE hash=? AND kind=? AND expires>?',[hash('sha256',$normalized),'enroll',time()])->fetch();
                if(!$t)throw new RuntimeException('Setup code expired or already used.');
                $child=$this->q('SELECT * FROM children WHERE id=?',[$t['child_id']])->fetch();if(!$child)throw new RuntimeException('Setup code expired or already used.');
                $token=hash_hmac('sha256',"mantis-enrollment-v1\n".$t['hash']."\n".$child['id']."\n".$p['box_public_key']."\n".$p['sign_public_key'],hex2bin($secret));
                if((int)$t['used']){
                    if(empty($t['retry_hash'])||!hash_equals($t['retry_hash'],hash('sha256',$secret))||!hash_equals((string)$child['device_hash'],hash('sha256',$token))||$child['box_public_key']!==$p['box_public_key']||$child['sign_public_key']!==$p['sign_public_key'])throw new RuntimeException('Setup code expired or already used.');
                }else{
                    if(!empty($child['device_hash']))throw new RuntimeException('A device is already enrolled.');
                    $this->q('UPDATE children SET box_public_key=?,sign_public_key=?,device_hash=? WHERE id=?',[$p['box_public_key'],$p['sign_public_key'],hash('sha256',$token),$child['id']]);
                    $this->q('UPDATE tokens SET used=1,retry_hash=? WHERE hash=?',[hash('sha256',$secret),$t['hash']]);
                }
                return ['device_token'=>$token,'user'=>['id'=>$child['id'],'display_name'=>$child['display_name']],'instance_id'=>$this->config['instance_id']];
            });
        }
        $guided=$this->q('SELECT * FROM tokens WHERE hash=? AND kind=? AND expires>?',[hash('sha256',$supplied),'guided_enroll',time()])->fetch();
        if($guided){
            $secret=(string)($p['retry_secret']??'');if(!preg_match('/\A[a-f0-9]{64}\z/D',$secret))throw new RuntimeException('Invalid setup request.');
            return $this->transaction(function()use($p,$guided,$secret){
                $t=$this->q('SELECT * FROM tokens WHERE hash=? AND kind=? AND expires>?',[$guided['hash'],'guided_enroll',time()])->fetch();if(!$t)throw new RuntimeException('Setup link expired or already used.');
                $child=$this->q('SELECT * FROM children WHERE id=?',[$t['child_id']])->fetch();if(!$child)throw new RuntimeException('Child unavailable.');
                $token=hash_hmac('sha256',"mantis-guided-enrollment-v1\n".$t['hash']."\n".$child['id']."\n".$p['box_public_key']."\n".$p['sign_public_key'],hex2bin($secret));
                if((int)$t['used']){if(empty($t['retry_hash'])||!hash_equals($t['retry_hash'],hash('sha256',$secret))||!hash_equals((string)$child['device_hash'],hash('sha256',$token))||$child['box_public_key']!==$p['box_public_key']||$child['sign_public_key']!==$p['sign_public_key'])throw new RuntimeException('Setup link expired or already used.');}
                else {
                    if(!empty($child['device_hash']))throw new RuntimeException('A device is already enrolled.');
                    $this->q('UPDATE children SET box_public_key=?,sign_public_key=?,device_hash=? WHERE id=?',[$p['box_public_key'],$p['sign_public_key'],hash('sha256',$token),$child['id']]);
                    $this->completeGuidedPairings($child['id']);
                    $this->q('UPDATE tokens SET used=1,retry_hash=? WHERE hash=?',[hash('sha256',$secret),$t['hash']]);
                }
                return ['device_token'=>$token,'user'=>['id'=>$child['id'],'display_name'=>$child['display_name']],'instance_id'=>$this->config['instance_id']];
            });
        }
        return $this->transaction(function()use($p){$t=$this->q('SELECT * FROM tokens WHERE hash=? AND kind=? AND used=0 AND expires>?',[hash('sha256',(string)($p['token']??'')),'enroll',time()])->fetch();if(!$t)throw new RuntimeException('Enrollment link expired or already used.');$child=$this->q('SELECT * FROM children WHERE id=?',[$t['child_id']])->fetch();if(!$child||!empty($child['device_hash']))throw new RuntimeException('A device is already enrolled. Replacing devices is not supported in v1.');$token=self::random();$this->q('UPDATE children SET box_public_key=?,sign_public_key=?,device_hash=? WHERE id=?',[$p['box_public_key'],$p['sign_public_key'],hash('sha256',$token),$child['id']]);$this->q('UPDATE tokens SET used=1 WHERE hash=?',[$t['hash']]);return ['device_token'=>$token,'user'=>['id'=>$child['id'],'display_name'=>$child['display_name']],'instance_id'=>$this->config['instance_id']];});
    }
    public function device(string $token):array { $r=$this->q('SELECT * FROM children WHERE device_hash=?',[hash('sha256',$token)])->fetch();if(!$r||$token==='')throw new RuntimeException('Device authorization required.');return $r; }
    public function me(array $user):array { return ['user'=>['id'=>$user['id'],'display_name'=>$user['display_name']],'instance_id'=>$this->config['instance_id'],'contacts'=>$this->q('SELECT peer AS id,display_name,box_public_key,sign_public_key,status,approval_id FROM contacts WHERE owner=?',[$user['id']])->fetchAll()]; }
    public function contact(string $owner,string $peer):array { $r=$this->q('SELECT * FROM contacts WHERE owner=? AND peer=? AND status=?',[$owner,$peer,'active'])->fetch();if(!$r)throw new RuntimeException('Contact is not paired or was revoked.');return $r; }
    private function profile(array $child):array { return ['id'=>$child['id'],'display_name'=>$child['display_name'],'box_public_key'=>$child['box_public_key'],'sign_public_key'=>$child['sign_public_key']]; }
    public function pair(string $owner,array $peer):void { self::id((string)$peer['id']);self::key((string)$peer['box_public_key'],32);self::key((string)$peer['sign_public_key'],32);
        $name=$peer['display_name']??'';if(!is_string($name)||trim($name)===''||mb_strlen($name)>40)throw new RuntimeException('Invalid contact display name.');
        if(explode('-', $peer['id'])[0]!==$this->config['instance_id'])foreach($this->q('SELECT payload FROM events WHERE peer_instance=?',[explode('-', $peer['id'])[0]])->fetchAll(PDO::FETCH_COLUMN) as $raw){$event=json_decode($raw,true);if(($event['type']??'')==='revoke'&&($event['owner']??'')===$peer['id']&&($event['peer']??'')===$owner)throw new RuntimeException('Previous device revocation is still being delivered. Please try again later.');}
        $old=$this->q('SELECT * FROM contacts WHERE owner=? AND peer=?',[$owner,$peer['id']])->fetch();if($old&&($old['box_public_key']!==$peer['box_public_key']||$old['sign_public_key']!==$peer['sign_public_key'])){if($old['status']!=='revoked')throw new RuntimeException('Contact identity changed; refusing silent key replacement.');$this->q('UPDATE contacts SET box_public_key=?,sign_public_key=?,approval_id=? WHERE owner=? AND peer=?',[$peer['box_public_key'],$peer['sign_public_key'],self::random(),$owner,$peer['id']]);}
        $this->q('INSERT INTO contacts(owner,peer,display_name,box_public_key,sign_public_key,status) VALUES(?,?,?,?,?,?) ON CONFLICT(owner,peer) DO UPDATE SET status=excluded.status,display_name=excluded.display_name',[$owner,$peer['id'],$peer['display_name'],$peer['box_public_key'],$peer['sign_public_key'],'active']);
    }
    public function pairChildren(int $parent,string $owner,string $peer):void {
        if($owner===$peer)throw new RuntimeException('Choose another child.');
        $a=$this->owned($parent,$owner);$b=$this->owned($parent,$peer);
        if(empty($a['device_hash'])||empty($b['device_hash']))throw new RuntimeException('Set up both children’s devices first.');
        $this->transaction(function()use($a,$b){$this->pair($a['id'],$this->profile($b));$this->pair($b['id'],$this->profile($a));});
    }
    private function completeGuidedPairings(string $childId):void {
        $child=$this->q('SELECT * FROM children WHERE id=?',[$childId])->fetch();
        foreach($this->q('SELECT * FROM guided_pairings WHERE child_id=? AND expires>?',[$childId,time()])->fetchAll() as $pair){
            $owner=$this->q('SELECT * FROM children WHERE id=?',[$pair['owner']])->fetch();
            if($owner&&!empty($owner['device_hash'])&&hash_equals($pair['owner_box'],$owner['box_public_key'])&&hash_equals($pair['owner_sign'],$owner['sign_public_key'])){$this->pair($childId,$this->profile($owner));$this->pair($owner['id'],$this->profile($child));}
            $this->q('DELETE FROM guided_pairings WHERE invite_id=?',[$pair['invite_id']]);
        }
    }
    public function requestChildInvite(array $child,string $email,string $ip):void {
        $email=self::email($email);$this->limit('child-invite:'.$child['id'],10,3600);
        $parent=$this->q('SELECT email FROM parents WHERE id=?',[$child['parent_id']])->fetch();
        if(!$parent)throw new RuntimeException('Parent account unavailable.');
        $id=bin2hex(random_bytes(16));$this->q('INSERT INTO child_invite_requests VALUES(?,?,?,?,?)',[$id,$child['id'],$email,'pending',time()+604800]);
        try{$this->loginMail($parent['email'],$ip);}catch(\Throwable $e){$this->q('DELETE FROM child_invite_requests WHERE id=?',[$id]);throw $e;}
    }
    public function approveChildInvite(int $parent,string $id):void {
        $r=$this->transaction(function()use($id,$parent){$r=$this->q('SELECT r.* FROM child_invite_requests r JOIN children c ON c.id=r.child_id WHERE r.id=? AND c.parent_id=? AND r.status=? AND r.expires>?',[$id,$parent,'pending',time()])->fetch();if(!$r)throw new RuntimeException('Request expired or unavailable.');$this->q('UPDATE child_invite_requests SET status=? WHERE id=?',['sending',$id]);return $r;});
        try{$this->invite($parent,$r['child_id'],$r['email']);$this->q('UPDATE child_invite_requests SET status=? WHERE id=?',['approved',$id]);}catch(\Throwable $e){$this->q('UPDATE child_invite_requests SET status=? WHERE id=?',['pending',$id]);throw $e;}
    }
    private function validGuidedInvitation(array $cap):array {
        if(($cap['instance']??'')!==$this->config['instance_id'])throw new RuntimeException('Invitation belongs to another instance.');
        $id=(string)($cap['invite']??'');$token=(string)($cap['token']??'');$email=self::email((string)($cap['email']??''));
        $r=$this->q('SELECT i.*,c.display_name AS inviter_name,c.device_hash FROM invitations i JOIN children c ON c.id=i.owner WHERE i.id=? AND i.email=? AND i.used=0 AND i.expires>?',[$id,$email,time()])->fetch();
        if(!$r||empty($r['device_hash'])||!hash_equals($r['token_hash'],hash('sha256',$token)))throw new RuntimeException('Invitation expired or unavailable.');
        return $r;
    }
    public function guidedInvitation(array $cap):array {
        $r=$this->validGuidedInvitation($cap);$children=$this->q('SELECT c.id,c.display_name,c.device_hash FROM children c JOIN parents p ON p.id=c.parent_id WHERE p.email=? ORDER BY c.display_name',[$r['email']])->fetchAll();
        return ['email'=>$r['email'],'inviter_name'=>$r['inviter_name'],'children'=>$children];
    }
    public function approveGuidedInvitation(array $cap,string $childId,string $newName):array {
        return $this->transaction(function()use($cap,$childId,$newName){
            $r=$this->validGuidedInvitation($cap);
            $this->q('INSERT OR IGNORE INTO parents(email) VALUES(?)',[$r['email']]);$parent=(int)$this->q('SELECT id FROM parents WHERE email=?',[$r['email']])->fetchColumn();
            if($childId===''){$childId=$this->createChild($parent,$newName);}else{$this->owned($parent,$childId);}
            if($childId===$r['owner'])throw new RuntimeException('Choose another child.');
            $child=$this->owned($parent,$childId);$owner=$this->q('SELECT * FROM children WHERE id=?',[$r['owner']])->fetch();
            if(!empty($child['device_hash'])){$this->pair($childId,$this->profile($owner));$this->pair($r['owner'],$this->profile($child));$token=null;}
            else{$token=$this->issueToken('guided_enroll',$r['email'],$childId,604800);$this->q('INSERT INTO guided_pairings VALUES(?,?,?,?,?,?)',[$r['id'],$r['owner'],$childId,time()+604800,$owner['box_public_key'],$owner['sign_public_key']]);}
            $this->q('UPDATE invitations SET used=1,accepted_peer=? WHERE id=?',[$childId,$r['id']]);
            return ['child_id'=>$childId,'setup_token'=>$token];
        });
    }
    public function invite(int $parent,string $child,string $email):string {
        $c=$this->owned($parent,$child);if(empty($c['device_hash']))throw new RuntimeException('Enroll this child’s device first.');$email=self::email($email);$this->limit('invites:'.$parent,15,86400);$id=bin2hex(random_bytes(16));$token=self::random();$expires=time()+604800;
        $this->q('INSERT INTO invitations(id,owner,email,token_hash,expires,used) VALUES(?,?,?,?,?,0)',[$id,$child,$email,hash('sha256',$token),$expires]);
        $cap=['instance'=>$this->config['instance_id'],'invite'=>$id,'token'=>$token,'email'=>$email,'expires'=>$expires];$encoded=rtrim(strtr(base64_encode(json_encode($cap,JSON_THROW_ON_ERROR)),'+/','-_'),'=');
        $url=$this->config['base_url'].'/parent.php?invitation='.$encoded;
        $this->templateMail($email,'invitation',$encoded,'Mantis Kids Chat — Kontaktanfrage / Contact invitation',"Eine Kontaktanfrage wartet / A contact invitation is waiting.\n\n".$url."\n\n7 Tage gültig / Valid for 7 days.\nVerify your parent email and choose the child to connect. No chat is enabled until approval.\n\nteleport AI Solutions Ltd · Powered by telmi OS\nhttps://teleport-ai.com");return $encoded;
    }
    public function accept(int $parent,string $child,array $cap):void {
        $c=$this->owned($parent,$child);if(empty($c['device_hash']))throw new RuntimeException('Enroll your child’s device first.');$p=$this->q('SELECT * FROM parents WHERE id=?',[$parent])->fetch();
        if(($cap['email']??'')!==$p['email']||(int)($cap['expires']??0)<time())throw new RuntimeException('Sign in with the invited parent email.');
        $request=['type'=>'pair_accept','invite'=>$cap['invite']??'','token'=>$cap['token']??'','email'=>$p['email'],'child'=>$this->profile($c)];
        if(($cap['instance']??'')===$this->config['instance_id'])$res=$this->receive($this->config['instance_id'],$request);else $res=$this->federate((string)($cap['instance']??''),$request);
        if(($res['contact']['id']??'')===$child)throw new RuntimeException('A child cannot pair with themselves.');
        $this->pair($child,$res['contact']);
    }
    public function revoke(int $parent,string $child,string $peer):void {
        $this->owned($parent,$child);$this->contact($child,$peer);$this->transaction(function()use($child,$peer){$this->revokeLocal($child,$peer);$inst=explode('-',$peer)[0];if($inst===$this->config['instance_id'])$this->revokeLocal($peer,$child);else $this->queueEvent($inst,['type'=>'revoke','owner'=>$peer,'peer'=>$child]);});
    }
    private function revokeLocal(string $owner,string $peer):void { $this->q('UPDATE contacts SET status=? WHERE owner=? AND peer=?',['revoked',$owner,$peer]);$this->q('UPDATE contact_requests SET status=? WHERE owner=? AND peer=? AND status IN (?,?)',['cancelled',$owner,$peer,'pending','approved']);$rows=$this->q('SELECT * FROM envelopes WHERE (sender=? AND recipient=?) OR (sender=? AND recipient=?)',[$owner,$peer,$peer,$owner])->fetchAll();foreach($rows as $m)$this->receipt($m,'revoked');$this->q('DELETE FROM envelopes WHERE (sender=? AND recipient=?) OR (sender=? AND recipient=?)',[$owner,$peer,$peer,$owner]); }
    private function queueEvent(string $instance,array $data):void { $this->q('INSERT INTO events VALUES(?,?,?,0,0,?)',[bin2hex(random_bytes(16)),$instance,json_encode($data,JSON_THROW_ON_ERROR),time()+604800]); }
    private function receipt(array $m,string $status):void { $sender=$m['sender']??$m['from'];$recipient=$m['recipient']??$m['to'];$this->q('INSERT INTO receipts VALUES(?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET status=excluded.status',[$m['id'],$sender,$recipient,$status,time()+604800]); }
    public function send(array $user,array $p):array { $to=self::id((string)($p['to']??''));$this->contact($user['id'],$to);$this->limit('send:'.$user['id'],120,60);$m=$this->message($p,$user['id'],$user['sign_public_key'],true);
        $known=$this->q('SELECT sender,recipient,status FROM receipts WHERE id=?',[$m['id']])->fetch();if($known){if($known['sender']!==$user['id']||$known['recipient']!==$to)throw new RuntimeException('Message ID conflict.');return ['status'=>$known['status']];}
        $local=explode('-',$to)[0]===$this->config['instance_id'];
        $this->transaction(function()use($m,$local){$this->store($m,$local?'inbox':'outbound');$this->receipt($m,'queued');if($local)$this->queuePush($m);});
        // Fast path uses the same durable queue and custody confirmation as cron.
        if(!$local){$job=$this->q('SELECT * FROM envelopes WHERE id=?',[$m['id']])->fetch();if($job)$this->relay($job);}
        return ['status'=>'queued'];
    }
    private function message(array $p,string $sender,string $key,bool $fromDevice=false):array {
        $id=(string)($p['id']??'');if(!preg_match('/^[a-zA-Z0-9-]{16,80}$/D',$id))throw new RuntimeException('Invalid message ID.');$kind=(string)($p['kind']??'');if(!in_array($kind,['text','voice','profile'],true))throw new RuntimeException('Invalid message kind.');
        $cipher=(string)($p['ciphertext']??'');if(strlen($cipher)>2097152)throw new RuntimeException('Message is too large.');$bytes=base64_decode($cipher,true);if($bytes===false||strlen($bytes)<48||strlen($bytes)>1572864)throw new RuntimeException('Invalid encrypted message.');
        if(!sodium_crypto_sign_verify_detached(self::key((string)($p['signature']??''),64),$bytes,self::key($key,32)))throw new RuntimeException('Invalid message signature.');
        // The browser's wall clock must not decide whether an authenticated send is accepted.
        // Set the transport lifetime here; federated peers get a small clock-skew allowance.
        $expiry=$fromDevice?time()+self::MESSAGE_TTL:($p['expires_at']??0);
        if(!$fromDevice&&(!is_int($expiry)||$expiry<=time()||$expiry>time()+self::MESSAGE_TTL+self::MESSAGE_CLOCK_SKEW))throw new RuntimeException('Invalid message expiry.');
        return ['id'=>$id,'from'=>$sender,'to'=>self::id((string)($p['to']??'')),'ciphertext'=>$cipher,'signature'=>$p['signature'],'kind'=>$kind,'expires_at'=>$expiry];
    }
    private function store(array $m,string $state):void {
        $size=strlen($m['ciphertext']);$recipientBytes=(int)$this->q('SELECT COALESCE(SUM(length(ciphertext)),0) FROM envelopes WHERE recipient=?',[$m['to']])->fetchColumn();$totalBytes=(int)$this->q('SELECT COALESCE(SUM(length(ciphertext)),0) FROM envelopes')->fetchColumn();
        if($recipientBytes+$size>(int)($this->config['recipient_quota_bytes']??52428800)||$totalBytes+$size>(int)($this->config['instance_quota_bytes']??268435456))throw new RuntimeException('Transport queue is full. Retry later.');
        $this->q('INSERT INTO envelopes(id,sender,recipient,ciphertext,signature,kind,expires_at,state) VALUES(?,?,?,?,?,?,?,?)',[$m['id'],$m['from'],$m['to'],$m['ciphertext'],$m['signature'],$m['kind'],$m['expires_at'],$state]);
    }
    public function poll(array $user):array {
        $this->cleanup();$this->limit('poll:'.$user['id'],30,60);
        return ['messages'=>$this->q('SELECT id,sender AS "from",recipient AS "to",ciphertext,signature,kind,expires_at FROM envelopes WHERE recipient=? AND state=? AND expires_at>? ORDER BY rowid LIMIT 20',[$user['id'],'inbox',time()])->fetchAll(),'receipts'=>$this->q('SELECT id,status FROM receipts WHERE sender=? ORDER BY rowid DESC LIMIT 200',[$user['id']])->fetchAll()];
    }
    public function ack(array $user,array $ids):void {
        if(count($ids)>100)throw new RuntimeException('Too many acknowledgements.');
        $this->transaction(function()use($user,$ids){foreach($ids as $id){if(!is_string($id))continue;$m=$this->q('SELECT * FROM envelopes WHERE id=? AND recipient=? AND state=?',[$id,$user['id'],'inbox'])->fetch();if(!$m)continue;$this->receipt($m,'delivered');$this->q('DELETE FROM envelopes WHERE id=?',[$id]);$inst=explode('-',$m['sender'])[0];if($inst!==$this->config['instance_id'])$this->queueEvent($inst,['type'=>'receipt','id'=>$id,'sender'=>$m['sender'],'recipient'=>$m['recipient'],'status'=>'delivered']);}});
    }
    public function receive(string $instance,array $p):array {
        $type=$p['type']??'';
        if(in_array($type,['contact_request','contact_approved','contact_declined'],true))return $this->receiveContactRequest($instance,$p);
        if($type==='pair_accept'){
            $c=$p['child']??[];if(explode('-',(string)($c['id']??''))[0]!==$instance)throw new RuntimeException('Child does not belong to authenticated instance.');
            return $this->transaction(function()use($p,$c){$i=$this->q('SELECT * FROM invitations WHERE id=? AND expires>?',[$p['invite']??'',time()])->fetch();if(!$i||!hash_equals($i['token_hash'],hash('sha256',(string)($p['token']??'')))||$i['email']!==($p['email']??''))throw new RuntimeException('Invalid invitation.');
                // Safe to retry the same acceptance after an uncertain network response.
                if($i['owner']===($c['id']??''))throw new RuntimeException('A child cannot pair with themselves.');
                if((int)$i['used']){if($i['accepted_peer']!==($c['id']??''))throw new RuntimeException('Invitation was already used.');$old=$this->q('SELECT * FROM contacts WHERE owner=? AND peer=?',[$i['owner'],$c['id']??''])->fetch();if(!$old||$old['status']!=='active')throw new RuntimeException('Invitation was already used.');}
                $own=$this->q('SELECT * FROM children WHERE id=?',[$i['owner']])->fetch();if(!$own||empty($own['device_hash']))throw new RuntimeException('Inviting device is unavailable.');$this->pair($i['owner'],$c);$this->q('UPDATE invitations SET used=1,accepted_peer=? WHERE id=?',[$c['id'],$i['id']]);return ['ok'=>true,'contact'=>$this->profile($own)];});
        }
        if($type==='deliver'){
            $m=$p['message']??[];$from=self::id((string)($m['from']??''));$to=self::id((string)($m['to']??''));if(explode('-',$from)[0]!==$instance||explode('-',$to)[0]!==$this->config['instance_id'])throw new RuntimeException('Invalid message route.');$contact=$this->contact($to,$from);$message=$this->message($m,$from,$contact['sign_public_key']);
            return $this->transaction(function()use($message,$from,$to){$known=$this->q('SELECT * FROM receipts WHERE id=?',[$message['id']])->fetch();if($known){if($known['sender']!==$from||$known['recipient']!==$to)throw new RuntimeException('Message ID conflict.');return ['ok'=>true,'custody'=>true];}$this->store($message,'inbox');$this->receipt($message,'queued');$this->queuePush($message);return ['ok'=>true,'custody'=>true];});
        }
        if($type==='receipt'){
            $sender=self::id((string)($p['sender']??''));$recipient=self::id((string)($p['recipient']??''));if(explode('-',$recipient)[0]!==$instance||explode('-',$sender)[0]!==$this->config['instance_id']||!in_array($p['status']??'',['delivered','expired','revoked'],true))throw new RuntimeException('Invalid delivery receipt.');
            $old=$this->q('SELECT * FROM receipts WHERE id=? AND sender=? AND recipient=?',[$p['id']??'',$sender,$recipient])->fetch();if(!$old)throw new RuntimeException('Unknown delivery receipt.');if($old['status']!=='delivered')$this->q('UPDATE receipts SET status=? WHERE id=?',[$p['status'],$p['id']]);$this->q('DELETE FROM envelopes WHERE id=? AND sender=? AND recipient=? AND state=?',[$p['id'],$sender,$recipient,'outbound']);return ['ok'=>true];
        }
        if($type==='revoke'){
            $owner=self::id((string)($p['owner']??''));$peer=self::id((string)($p['peer']??''));if(explode('-',$peer)[0]!==$instance||explode('-',$owner)[0]!==$this->config['instance_id'])throw new RuntimeException('Invalid revocation.');$this->transaction(fn()=>$this->revokeLocal($owner,$peer));return ['ok'=>true];
        }
        throw new RuntimeException('Unknown federation operation.');
    }
    private function relay(array $j):bool {
        try{$m=['id'=>$j['id'],'from'=>$j['sender'],'to'=>$j['recipient'],'ciphertext'=>$j['ciphertext'],'signature'=>$j['signature'],'kind'=>$j['kind'],'expires_at'=>(int)$j['expires_at']];$r=$this->federate(explode('-',$j['recipient'])[0],['type'=>'deliver','message'=>$m]);if(empty($r['custody']))throw new RuntimeException('Custody not confirmed.');$this->q('DELETE FROM envelopes WHERE id=?',[$j['id']]);return true;}catch(\Throwable){$this->q('UPDATE envelopes SET attempts=attempts+1,next_attempt=? WHERE id=?',[time()+min(3600,30*(2**min(7,(int)$j['attempts']))),$j['id']]);return false;}
    }
    public function tick():array {
        $this->cleanup();$sent=0;$failed=0;
        // One network operation per tick; includes a possible directory lookup.
        $e=$this->q('SELECT * FROM events WHERE next_attempt<=? ORDER BY next_attempt LIMIT 1',[time()])->fetch();
        if($e){try{$this->federate($e['peer_instance'],json_decode($e['payload'],true,512,JSON_THROW_ON_ERROR));$this->q('DELETE FROM events WHERE id=?',[$e['id']]);$sent++;}catch(\Throwable){$this->q('UPDATE events SET attempts=attempts+1,next_attempt=? WHERE id=?',[time()+min(3600,30*(2**min(7,(int)$e['attempts']))),$e['id']]);$failed++;}}
        else {$j=$this->q('SELECT * FROM envelopes WHERE state=? AND next_attempt<=? AND expires_at>? ORDER BY next_attempt LIMIT 1',['outbound',time(),time()])->fetch();if($j){if($this->relay($j))$sent++;else $failed++;}}
        try{$this->dispatchPush();}catch(\Throwable){}
        return ['sent'=>$sent,'failed'=>$failed];
    }
    public function cleanup():void {
        $this->transaction(function(){$expired=$this->q('SELECT * FROM envelopes WHERE expires_at<=?',[time()])->fetchAll();foreach($expired as $m){$this->receipt($m,'expired');$inst=explode('-',$m['sender'])[0];if($inst!==$this->config['instance_id'])$this->queueEvent($inst,['type'=>'receipt','id'=>$m['id'],'sender'=>$m['sender'],'recipient'=>$m['recipient'],'status'=>'expired']);}$this->q('DELETE FROM envelopes WHERE expires_at<=?',[time()]);foreach(['receipts'=>'expires_at','events'=>'expires_at','tokens'=>'expires','invitations'=>'expires','contact_requests'=>'expires','child_invite_requests'=>'expires','guided_pairings'=>'expires','push_jobs'=>'expires','nonces'=>'expires','limits'=>'expires','peers'=>'expires'] as $table=>$field)$this->q("DELETE FROM $table WHERE $field<=?",[time()]);});
    }
}
