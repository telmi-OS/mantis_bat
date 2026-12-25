<?php
declare(strict_types=1);
require __DIR__.'/_common.php';mkSession();
$core=require dirname(__DIR__).'/src/bootstrap.php';
try{mkTransport($core);}catch(RuntimeException){http_response_code(403);exit('HTTPS is required.');}
// Hades may continue to launch the configured installer after setup.
// Keep the administrator page available explicitly through ?admin=1.
if($core->installed()&&($_SERVER['REQUEST_METHOD']??'GET')==='GET'&&!isset($_GET['admin'])){header('Location: chat.php',true,302);exit;}
$error='';$output=[];$missing=[];
foreach(['curl','pdo_sqlite','sodium','mbstring'] as $ext)if(!extension_loaded($ext))$missing[]=$ext;
if(version_compare(PHP_VERSION,'8.1.0','<'))$missing[]='PHP 8.1+';
if(!$core->installed()&&$_SERVER['REQUEST_METHOD']==='POST'){
    try{mkCsrf();if($missing)throw new RuntimeException('Missing runtime requirements.');
        $dev=isset($_POST['dev_mode']);if($dev&&!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true))throw new RuntimeException('Development mode can only be enabled from loopback.');
        if(!$dev&&!mkSecureRequest())throw new RuntimeException('Open setup over HTTPS before entering production credentials.');
        $base=\MantisKids\Core::url(trim((string)($_POST['base_url']??'')),$dev);$registry=trim((string)($_POST['registry_url']??''));if($registry!=='')$registry=\MantisKids\Core::url($registry,$dev);
        $mode=(string)($_POST['mode']??'network');if(!in_array($mode,['network','standalone'],true))throw new RuntimeException('Invalid installation mode.');
        if($mode==='network'&&$registry==='')throw new RuntimeException('Enter the Mantis Network registry URL.');
        $smtp=['host'=>trim((string)($_POST['smtp_host']??'')),'port'=>(int)($_POST['smtp_port']??587),'tls'=>(string)($_POST['smtp_tls']??'starttls'),'username'=>trim((string)($_POST['smtp_user']??'')),'password'=>(string)($_POST['smtp_password']??''),'from'=>trim((string)($_POST['smtp_from']??''))];
        if($mode==='standalone'&&(!$dev||$smtp['host']!=='')){if(!preg_match('/^[a-zA-Z0-9.-]+$/D',$smtp['host'])||$smtp['port']<1||$smtp['port']>65535||!in_array($smtp['tls'],['implicit','starttls'],true)||(($smtp['username']==='')!==($smtp['password']==='')))throw new RuntimeException('Complete the SMTP server settings.');$smtp['from']=\MantisKids\Core::email($smtp['from']);}
        if($mode!=='standalone'||($dev&&$smtp['host']===''))$smtp=[];
        $pass=(string)($_POST['password']??'');if(strlen($pass)<12)throw new RuntimeException('Use an admin password of at least 12 characters.');
        $label=mb_substr(trim((string)($_POST['label']??'Mantis Kids Chat')),0,80);if($label===''||preg_match('/[\x00-\x1f\x7f]/',$label))throw new RuntimeException('Invalid instance name.');
        $kp=sodium_crypto_sign_keypair();$config=['installed'=>true,'mode'=>$mode,'instance_id'=>bin2hex(random_bytes(8)),'label'=>$label,'base_url'=>$base,'registry_url'=>$mode==='network'?$registry:'','registry_token'=>'','sign_public_key'=>base64_encode(sodium_crypto_sign_publickey($kp)),'sign_secret_key'=>base64_encode(sodium_crypto_sign_secretkey($kp)),'admin_password_hash'=>password_hash($pass,PASSWORD_DEFAULT),'smtp'=>$smtp,'cron_secret'=>\MantisKids\Core::random(),'status_secret'=>\MantisKids\Core::random(),'dev_mode'=>$dev];
        $path=dirname(__DIR__).'/storage/config.php';if(file_exists($path))throw new RuntimeException('Configuration already exists; refusing overwrite.');
        $handle=fopen($path,'x');if(!$handle)throw new RuntimeException('Cannot write private configuration.');@chmod($path,0600);$content="<?php\nreturn ".var_export($config,true).";\n";try{if(!flock($handle,LOCK_EX)||fwrite($handle,$content)!==strlen($content)||!fflush($handle))throw new RuntimeException('Configuration write failed.');}catch(Throwable $e){fclose($handle);unlink($path);throw $e;}fclose($handle);$core->config=$config;
        $_SESSION['admin_installed']=time();
        if($mode==='network'){
            try{$core->registerNetwork();$_SESSION['install_notice']='Connected to Mantis Network. / Mit dem Mantis-Netzwerk verbunden.';}catch(Throwable){$_SESSION['install_notice']='Installed, but network registration failed. Sign in here and retry; parent email needs the network connection. / Installiert, aber Netzwerkregistrierung fehlgeschlagen. Hier anmelden und erneut versuchen.';}
        }
        header('Location: install.php?admin=1',true,303);exit;
    }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable){$error='Installation failed. Check private storage permissions.';}
}
if($core->installed()&&$_SERVER['REQUEST_METHOD']==='POST'){
    try{mkCsrf();$action=(string)($_POST['action']??'login');if($action==='retry'&&!empty($_SESSION['admin_installed'])&&time()-(int)$_SESSION['admin_installed']<1800){$core->registerNetwork();$_SESSION['install_notice']='Connected to Mantis Network. / Mit dem Mantis-Netzwerk verbunden.';header('Location: install.php?admin=1',true,303);exit;} $core->limit('admin:'.($_SERVER['REMOTE_ADDR']??''),10,3600);if(password_verify((string)($_POST['admin_password']??''),$core->config['admin_password_hash'])){session_regenerate_id(true);$_SESSION['admin_installed']=time();}else{throw new RuntimeException('Invalid admin password.');}}catch(RuntimeException $e){$error=$e->getMessage();}

}
mkHead('Setup / Einrichtung');
echo '<script src="assets/js/setup.js" defer></script>';
if($error)echo '<p role="alert" class="error">'.mkh($error).'</p>';
if($missing)echo '<p class="error">Missing: '.mkh(implode(', ',$missing)).'</p>';
if($core->installed()){
    echo '<section class="card"><h2>Installed / Installiert</h2>';
    if(!empty($_SESSION['admin_installed'])&&time()-(int)$_SESSION['admin_installed']<1800){
        echo '<p>'.mkh($_SESSION['install_notice']??'Save these private operational URLs. / Diese privaten URLs sicher aufbewahren.').'</p>';
        $cfg=$core->config;if(($cfg['mode']??'')==='network')echo '<p>Network / Netzwerk: '.(!empty($cfg['registry_token'])?'Connected / Verbunden':'Not connected / Nicht verbunden').'</p><form method="post">'.mkForm().'<input type="hidden" name="action" value="retry"><button>Reconnect / Erneut verbinden</button></form>'; $links=['Chat'=>$cfg['base_url'].'/index.php','Parents / Eltern'=>$cfg['base_url'].'/parent.php','Cron (1m)'=>$cfg['base_url'].'/cron.php?key='.$cfg['cron_secret'],'Status'=>$cfg['base_url'].'/status.php?key='.$cfg['status_secret'],'Health'=>$cfg['base_url'].'/health.php?key='.$cfg['status_secret']];
        foreach($links as $label=>$url)echo '<p><strong>'.mkh($label).'</strong><br><a class="break" href="'.mkh($url).'">'.mkh($url).'</a></p>';
        echo '<p>Instance ID: <code>'.mkh($cfg['instance_id']).'</code></p><p>Public signing key:<br><code class="break">'.mkh($cfg['sign_public_key']).'</code></p><p>Never back up the live transport database or distribute storage/. / Laufende Transportdatenbank und storage/ nicht veröffentlichen.</p>';
    }else echo '<form method="post">'.mkForm().'<label>Admin password / Admin-Passwort<input type="password" name="admin_password" required autocomplete="current-password"></label><button>Show operational URLs / Betriebs-URLs anzeigen</button></form>';
    echo '</section>';
}else{
    $default=isset($_POST['base_url']) && is_string($_POST['base_url']) ? $_POST['base_url'] : (mkSecureRequest()?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost').rtrim(dirname($_SERVER['SCRIPT_NAME']??''),'/');
    echo '<section class="card"><p>PHP + SQLite + sodium. HTTPS required for real devices. All secrets stay outside the web root. / HTTPS für echte Geräte erforderlich. Zugangsdaten bleiben außerhalb des Webroots.</p><form method="post">'.mkForm();
    foreach(['label'=>['Instance name / Instanzname','Mantis Kids Chat','text'],'base_url'=>['Public base URL / Öffentliche Basis-URL',$default,'url'],'password'=>['Admin password (12+ characters) / Admin-Passwort','', 'password']] as $name=>[$label,$value,$type])echo '<label>'.mkh($label).'<input type="'.mkh($type).'" name="'.mkh($name).'" value="'.mkh($value).'" '.($name==='base_url' && ($_SERVER['REQUEST_METHOD']??'GET')==='GET'?'data-detect-origin="1" ':'').'required autocomplete="'.($type==='password'?'new-password':'off').'"></label>';
    echo '<fieldset><legend>Connection / Verbindung</legend><label class="check"><input type="radio" name="mode" value="network" checked> Mantis Network (recommended / empfohlen)</label><div id="network-fields"><label>Registry URL / Netzwerk-Adresse<input type="url" name="registry_url" value="https://os.telmi-ai.com/hades/bc9cf3238d2685776a0bbe27ee718703/"></label><p>Automatically connects and uses Teleport AI email. / Verbindet automatisch und nutzt Teleport AI E-Mail.</p></div><label class="check"><input type="radio" name="mode" value="standalone"> Standalone / Eigenständig</label><details id="standalone-fields"><summary>Standalone email settings / E-Mail-Einstellungen</summary>';
    foreach(['smtp_host'=>['SMTP server / Server','text',''],'smtp_port'=>['SMTP port','number','587'],'smtp_user'=>['SMTP username / Benutzername','text',''],'smtp_password'=>['SMTP password / Passwort','password',''],'smtp_from'=>['Sender email / Absender','email','']] as $name=>[$label,$type,$value])echo '<label>'.mkh($label).'<input type="'.mkh($type).'" name="'.mkh($name).'" value="'.mkh($value).'" autocomplete="'.($type==='password'?'new-password':'off').'"></label>';
    echo '<label>Connection security / Verbindungssicherheit<select name="smtp_tls"><option value="starttls">STARTTLS</option><option value="implicit">TLS</option></select></label></details></fieldset>';
    echo '<label class="check"><input type="checkbox" name="dev_mode" value="1">Local development only: allow loopback HTTP and private dev-mail log without Brevo. / Nur lokal: HTTP und privates E-Mail-Testprotokoll.</label><button '.($missing?'disabled':'').'>Install / Installieren</button></form></section>';
}
echo mkFooter().'</main></body></html>';
