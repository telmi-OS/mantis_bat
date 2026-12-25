<?php
declare(strict_types=1);
require __DIR__.'/_common.php';mkSession();
$core=require dirname(__DIR__).'/src/bootstrap.php';
// Home-instance selection intentionally redirects a submitted form to another
// registry-approved origin. CSP form-action also governs redirect targets.
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; script-src 'self'; style-src 'self' 'unsafe-inline'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self' https:" . (!empty($core->config['dev_mode']) ? ' http:' : ''));
try{mkTransport($core);}catch(RuntimeException){http_response_code(403);exit('HTTPS is required.');}
if(!$core->installed()){header('Location: install.php',true,303);exit;}
if(isset($_GET['lang'])&&in_array($_GET['lang'],['de','en'],true))$_SESSION['lang']=$_GET['lang'];
$lang=$_SESSION['lang']??'en';$de=$lang==='de';
$t=fn(string $en,string $deText):string=>$de?$deText:$en;
$error='';$notice='';
foreach(['login'=>'pending_login','accept'=>'pending_cap','invitation'=>'pending_cap'] as $query=>$sessionKey){if(isset($_GET[$query])&&is_string($_GET[$query])&&strlen($_GET[$query])<4096){$_SESSION[$sessionKey]=$_GET[$query];header('Location: parent.php',true,303);exit;}}
$cap=null;
if(!empty($_SESSION['pending_cap'])){try{$cap=json_decode(base64_decode(strtr($_SESSION['pending_cap'],'-_','+/'),true)?:'',true,16,JSON_THROW_ON_ERROR);if(!is_array($cap)||!isset($cap['instance'],$cap['invite'],$cap['token'],$cap['email'],$cap['expires'])||!is_string($cap['instance'])||!is_string($cap['invite'])||!is_string($cap['token'])||!is_string($cap['email'])||!is_int($cap['expires'])||$cap['expires']<time())throw new RuntimeException();}catch(Throwable){unset($_SESSION['pending_cap']);$cap=null;$error=$t('Invitation expired or invalid.','Einladung abgelaufen oder ungültig.');}}
$parent=isset($_SESSION['parent_id'])?$core->q('SELECT * FROM parents WHERE id=?',[(int)$_SESSION['parent_id']])->fetch():false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{mkCsrf();$action=(string)($_POST['action']??'');
        if($action==='login'){$core->loginMail((string)($_POST['email']??''),(string)($_SERVER['REMOTE_ADDR']??''));$notice=$t('Check your email for your sign-in link.','Prüfe deine E-Mails für den Anmeldelink.');}
        elseif($action==='confirm_login'){$parent=$core->parentLogin((string)($_SESSION['pending_login']??''));session_regenerate_id(true);$_SESSION['parent_id']=(int)$parent['id'];$_SESSION['parent_auth_at']=time();unset($_SESSION['pending_login']);$notice=$t('Signed in.','Angemeldet.');}
        elseif($action==='choose_home'){$id=(string)($_POST['instance']??'');$peer=$core->peer($id);if(!$cap)throw new RuntimeException('Invitation not found.');$target=rtrim($peer['base_url'],'/').'/parent.php?accept='.rawurlencode($_SESSION['pending_cap']);header('Location: '.$target,true,303);exit;}
        else{
            if(!$parent||time()-(int)($_SESSION['parent_auth_at']??0)>1800){unset($_SESSION['parent_id']);throw new RuntimeException($t('Sign in again to continue.','Bitte erneut anmelden.'));}
            if($action==='logout'){unset($_SESSION['parent_id'],$_SESSION['parent_auth_at']);session_regenerate_id(true);header('Location: parent.php',true,303);exit;}
            elseif($action==='child'){$id=$core->createChild((int)$parent['id'],(string)($_POST['name']??''));$token=$core->issueToken('enroll','',$id,1800);$_SESSION['enroll_link']=$core->config['base_url'].'/chat.php?enroll='.$token;$notice=$t('Child created. Open the enrollment link on the child’s device.','Profil erstellt. Öffne den Einrichtungslink auf dem Gerät des Kindes.');}
            elseif($action==='enrollment'){$child=$core->owned((int)$parent['id'],(string)($_POST['child']??''));if(!empty($child['device_hash']))throw new RuntimeException('A device is already enrolled.');$token=$core->issueToken('enroll','',$child['id'],1800);$_SESSION['enroll_link']=$core->config['base_url'].'/chat.php?enroll='.$token;}
            elseif($action==='pair_sibling'){$core->pairChildren((int)$parent['id'],(string)($_POST['child']??''),(string)($_POST['peer_child']??''));$notice=$t('Children connected. They can now chat.','Kinder verbunden. Sie können jetzt miteinander chatten.');}
            elseif($action==='invite'){$core->invite((int)$parent['id'],(string)($_POST['child']??''),(string)($_POST['email']??''));$notice=$t('Invitation sent. Creating it approves the connection for your child.','Einladung gesendet. Damit stimmst du dem Kontakt für dein Kind zu.');}
            elseif($action==='accept'){if(!$cap)throw new RuntimeException('Invitation not found.');$core->accept((int)$parent['id'],(string)($_POST['child']??''),$cap);unset($_SESSION['pending_cap']);$cap=null;$notice=$t('Connection approved.','Kontakt freigegeben.');}
            elseif($action==='revoke'){$core->revoke((int)$parent['id'],(string)($_POST['child']??''),(string)($_POST['peer']??''));$notice=$t('Contact revoked. Existing local history remains on the devices.','Kontakt widerrufen. Vorhandener lokaler Verlauf bleibt auf den Geräten.');}
            else throw new RuntimeException('Unknown action.');
        }
    }catch(RuntimeException $e){$error=$e->getMessage();}catch(Throwable){$error=$t('Could not complete the request.','Anfrage konnte nicht abgeschlossen werden.');}
}
if($parent&&time()-(int)($_SESSION['parent_auth_at']??0)>1800){$parent=false;unset($_SESSION['parent_id']);}
mkHead($t('Parents','Eltern'));
if($error)echo '<p class="error" role="alert">'.mkh($error).'</p>';
if($notice)echo '<p class="notice" role="status">'.mkh($notice).'</p>';
if($cap){echo '<section class="card"><h2>'.mkh($t('Contact invitation','Kontaktanfrage')).'</h2><p>'.mkh($t('For parent email: ','Für die Eltern-E-Mail: ').$cap['email']).'</p><p>'.mkh($t('Use this instance or choose your home instance ID. Find it in your parent page.','Nutze diese Instanz oder gib die ID deiner eigenen Instanz ein. Du findest sie auf deiner Elternseite.')).'</p><form method="post">'.mkForm().'<input type="hidden" name="action" value="choose_home"><label>'.mkh($t('Home instance ID','ID der Heimatinstanz')).'<input name="instance" pattern="[a-f0-9]{16}" value="'.mkh($core->config['instance_id']).'" required></label><button>'.mkh($t('Continue on home instance','Auf Heimatinstanz fortfahren')).'</button></form></section>';}
if(!$parent){
    if(!empty($_SESSION['pending_login']))echo '<section class="card"><h2>'.mkh($t('Confirm parent sign-in','Elternanmeldung bestätigen')).'</h2><p>'.mkh($t('This opens contact controls only. It does not expose chat history.','Dies öffnet nur die Kontaktverwaltung. Der Chatverlauf wird nicht angezeigt.')).'</p><form method="post">'.mkForm().'<input type="hidden" name="action" value="confirm_login"><button>'.mkh($t('Confirm sign-in','Anmeldung bestätigen')).'</button></form></section>';
    echo '<section class="card"><h2>'.mkh($t('Email sign-in','Per E-Mail anmelden')).'</h2><form method="post">'.mkForm().'<input type="hidden" name="action" value="login"><label>'.mkh($t('Parent email','E-Mail der Eltern')).'<input type="email" name="email" autocomplete="email" required></label><button>'.mkh($t('Send sign-in link','Anmeldelink senden')).'</button></form></section>';
}else{
    echo '<section class="card"><p>'.mkh($parent['email']).'</p><p>Instance ID: <code>'.mkh($core->config['instance_id']).'</code></p><p>'.mkh($t('History is only on the child’s device. Parent controls cannot read it.','Der Verlauf liegt nur auf dem Gerät des Kindes. Die Elternverwaltung kann ihn nicht lesen.')).'</p><form method="post">'.mkForm().'<input type="hidden" name="action" value="logout"><button>'.mkh($t('Sign out','Abmelden')).'</button></form></section>';
    if(!empty($_SESSION['enroll_link'])){echo '<section class="card"><h2>'.mkh($t('Device enrollment','Gerät einrichten')).'</h2><p>'.mkh($t('Single use, valid 30 minutes. Open on the child’s device. Do not share publicly.','Einmalig, 30 Minuten gültig. Auf dem Gerät des Kindes öffnen. Nicht öffentlich teilen.')).'</p><a class="break" href="'.mkh($_SESSION['enroll_link']).'">'.mkh($_SESSION['enroll_link']).'</a></section>';unset($_SESSION['enroll_link']);}
    $children=$core->q('SELECT * FROM children WHERE parent_id=?',[(int)$parent['id']])->fetchAll();
    if($cap&&$parent['email']===$cap['email']){echo '<section class="card"><h2>'.mkh($t('Approve connection','Kontakt freigeben')).'</h2><form method="post">'.mkForm().'<input type="hidden" name="action" value="accept"><label>'.mkh($t('Child','Kind')).'<select name="child" required>';foreach($children as $c)if($c['device_hash'])echo '<option value="'.mkh($c['id']).'">'.mkh($c['display_name']).'</option>';echo '</select></label><button>'.mkh($t('Approve this contact','Diesen Kontakt freigeben')).'</button></form></section>';}
    foreach($children as $c){echo '<section class="card"><h2>'.mkh($c['display_name']).'</h2><p><code>'.mkh($c['id']).'</code></p>';
        if(!$c['device_hash'])echo '<form method="post">'.mkForm().'<input type="hidden" name="action" value="enrollment"><input type="hidden" name="child" value="'.mkh($c['id']).'"><button>'.mkh($t('Create enrollment link','Einrichtungslink erstellen')).'</button></form>';
        else {echo '<form method="post">'.mkForm().'<input type="hidden" name="action" value="invite"><input type="hidden" name="child" value="'.mkh($c['id']).'"><label>'.mkh($t('Invite via other parent’s email','Über E-Mail der anderen Eltern einladen')).'<input type="email" name="email" required></label><button>'.mkh($t('Approve and send invitation','Freigeben und Einladung senden')).'</button></form>';
            $siblings=array_values(array_filter($children,fn($s)=>$s['id']!==$c['id']&&!empty($s['device_hash'])));
            if($siblings){echo '<form method="post">'.mkForm().'<input type="hidden" name="action" value="pair_sibling"><input type="hidden" name="child" value="'.mkh($c['id']).'"><label>'.mkh($t('Connect to another child in your family','Mit einem weiteren Kind in deiner Familie verbinden')).'<select name="peer_child" required>';foreach($siblings as $s)echo '<option value="'.mkh($s['id']).'">'.mkh($s['display_name']).'</option>';echo '</select></label><button>'.mkh($t('Connect children','Kinder verbinden')).'</button></form>';}}
        $contacts=$core->q('SELECT * FROM contacts WHERE owner=?',[$c['id']])->fetchAll();echo '<h3>'.mkh($t('Contacts','Kontakte')).'</h3>';if(!$contacts)echo '<p>'.mkh($t('No contacts yet.','Noch keine Kontakte.')).'</p>';
        foreach($contacts as $ct){echo '<div class="contact"><span>'.mkh($ct['display_name']).' <small>'.mkh($ct['peer']).' · '.mkh($ct['status']).'</small></span>';if($ct['status']==='active')echo '<form method="post">'.mkForm().'<input type="hidden" name="action" value="revoke"><input type="hidden" name="child" value="'.mkh($c['id']).'"><input type="hidden" name="peer" value="'.mkh($ct['peer']).'"><button class="danger">'.mkh($t('Revoke contact','Kontakt widerrufen')).'</button></form>';echo '</div>';}
        echo '</section>';
    }
    echo '<section class="card"><h2>'.mkh($t('Add child','Kind hinzufügen')).'</h2><form method="post">'.mkForm().'<input type="hidden" name="action" value="child"><label>'.mkh($t('Display name','Anzeigename')).'<input name="name" maxlength="40" required></label><button>'.mkh($t('Create child profile','Kinderprofil erstellen')).'</button></form></section>';
}
echo mkFooter().'</main></body></html>';
